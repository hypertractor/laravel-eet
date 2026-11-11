<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Pomocnik\Eet\Certificates\CertificateManager;
use Pomocnik\Eet\Crypto\BkpGenerator;
use Pomocnik\Eet\Crypto\PkpGenerator;
use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\DTOs\EetResult;
use Pomocnik\Eet\Events\EetSubmissionFailed;
use Pomocnik\Eet\Events\EetSubmissionSucceeded;
use Pomocnik\Eet\Exceptions\EetException;
use Pomocnik\Eet\Soap\EetSoapClient;
use Pomocnik\Eet\Soap\ResponseVerifier;

class EetService
{
    public function __construct(
        protected CertificateManager $certificates,
        protected EetSoapClient $soapClient,
        protected PkpGenerator $pkpGenerator,
        protected BkpGenerator $bkpGenerator,
        protected ResponseVerifier $responseVerifier = new ResponseVerifier,
    ) {}

    public function submit(EetRequest $request): EetResult
    {
        if ($this->isEetOffEnabled()) {
            return EetResult::failure(
                errorCode: -3,
                errorMessage: 'EET OFF mode enabled, submission skipped (§ 11 ZoET)',
                uuidZpravy: $request->uuidZpravy,
            );
        }

        try {
            $request->validate();
        } catch (EetException $e) {
            return EetResult::failure(
                errorCode: -2,
                errorMessage: $e->getMessage(),
                uuidZpravy: $request->uuidZpravy,
            );
        }

        if ($request->uuidZpravy === null) {
            $request = $request->withUuid((string) Str::uuid());
        }

        $pkp = $this->pkpGenerator->generate($request, $this->certificates);
        $bkp = $this->bkpGenerator->generate($pkp);

        $endpoint = $this->getEndpoint();

        try {
            $response = $this->soapClient->sendRequest($request, $endpoint);
        } catch (EetException $e) {
            Log::error('EET submission failed', [
                'uuid' => $request->uuidZpravy,
                'error' => $e->getMessage(),
            ]);

            return EetResult::failure(
                errorCode: -1,
                errorMessage: $e->getMessage(),
                uuidZpravy: $request->uuidZpravy,
            );
        }

        if ($response->success && (bool) config('eet.verify_response', true)) {
            try {
                $this->responseVerifier->verify($response, $request);
            } catch (EetException $e) {
                $result = EetResult::failure(
                    errorCode: -4,
                    errorMessage: $e->getMessage(),
                    uuidZpravy: $request->uuidZpravy,
                    rawResponse: $response->rawXml,
                    warnings: array_merge($request->warnings(), $response->warnings),
                    transactionId: $response->transactionId,
                );

                event(new EetSubmissionFailed($result));

                return $result;
            }
        }

        if ($response->success) {
            $result = EetResult::success(
                pokCode: $response->pokCode,
                testPok: $response->testPok,
                bkpCode: $bkp,
                pkpCode: $pkp,
                uuidZpravy: $request->uuidZpravy,
                warnings: array_merge($request->warnings(), $response->warnings),
                transactionId: $response->transactionId,
            );

            event(new EetSubmissionSucceeded($result));

            return $result;
        }

        $result = EetResult::failure(
            errorCode: $response->errorCode,
            errorMessage: $response->errorMessage,
            uuidZpravy: $request->uuidZpravy,
            rawResponse: $response->rawXml,
            warnings: array_merge($request->warnings(), $response->warnings),
            transactionId: $response->transactionId,
        );

        event(new EetSubmissionFailed($result));

        return $result;
    }

    public function submitWithRetry(EetRequest $request): EetResult
    {
        $attempts = max(1, (int) config('eet.retries.max_attempts', 3));
        $delayMs = max(0, (int) config('eet.retries.delay_ms', 2000));

        $result = $this->submit($request);

        for ($attempt = 1; $attempt < $attempts; $attempt++) {
            if ($result->success || ! $this->isRetryable($result)) {
                break;
            }

            if ($delayMs > 0) {
                usleep($delayMs * 1000);
            }

            $request = $request->asRepeatedSubmission();
            $result = $this->submit($request);
        }

        return $result;
    }

    public function isEetOffEnabled(): bool
    {
        return (bool) config('eet.eet_off.enabled', false);
    }

    public function getEndpoint(): string
    {
        return config('eet.test_mode')
            ? config('eet.endpoint_playground')
            : config('eet.endpoint_production');
    }

    public function createRequestFromReceipt(array $receiptData): EetRequest
    {
        return EetRequest::fromReceipt(
            data: $receiptData,
            unitId: config('eet.unit_id', '1'),
            terminalId: config('eet.terminal_id', '1'),
        );
    }

    private function isRetryable(EetResult $result): bool
    {
        return in_array($result->errorCode, [-1, -4], true);
    }
}
