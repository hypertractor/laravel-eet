<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Certificates;

use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Pomocnik\Eet\Exceptions\CertificateException;

class JwtRenewalClient
{
    private Client $httpClient;

    public function __construct(
        private readonly CertificateManager $certManager,
        private readonly string $apiUrl = '',
        private readonly float $timeout = 10.0,
    ) {
        $this->httpClient = new Client([
            'timeout' => $this->timeout,
            'headers' => ['Accept' => 'application/json'],
        ]);
    }

    public static function fromConfig(CertificateManager $certManager): self
    {
        $testMode = (bool) config('eet.test_mode', true);

        $apiUrl = $testMode
            ? (string) config('eet.jwt_renewal.api_url_test', 'https://ca.test.caeet.gov.cz/api')
            : (string) config('eet.jwt_renewal.api_url', 'https://ca.caeet.gov.cz/api');

        return new self(
            $certManager,
            $apiUrl,
            (float) config('eet.timeouts.jwt', 10.0),
        );
    }

    public function buildRenewalToken(): string
    {
        $now = time();

        $payload = [
            'iat' => $now,
            'exp' => $now + 300,
        ];

        return JWT::encode(
            $payload,
            $this->certManager->getOpenSslPrivateKey(),
            'RS256',
            null,
            ['x5t#S256' => $this->certManager->getCertificateThumbprintS256(), 'typ' => 'JWT'],
        );
    }

    /**
     * @return array{reqId: string}
     */
    public function requestRenew(): array
    {
        try {
            $response = $this->httpClient->post(
                rtrim($this->apiUrl, '/').'/request/renew',
                ['headers' => ['Authorization' => 'Bearer '.$this->buildRenewalToken()]],
            );
        } catch (GuzzleException $e) {
            throw new CertificateException('Certificate renewal request failed: '.$e->getMessage(), previous: $e);
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! is_array($data) || empty($data['reqId'])) {
            throw new CertificateException('Certificate renewal request failed: invalid response');
        }

        return ['reqId' => (string) $data['reqId']];
    }

    /**
     * @return array{state: string, pollAfterSeconds?: int, rejectedReason?: string}
     */
    public function getStatus(string $reqId): array
    {
        try {
            $response = $this->httpClient->get(
                rtrim($this->apiUrl, '/').'/request/'.urlencode($reqId).'/status',
                ['headers' => ['Authorization' => 'Bearer '.$this->buildRenewalToken()]],
            );
        } catch (GuzzleException $e) {
            throw new CertificateException('Certificate renewal status failed: '.$e->getMessage(), previous: $e);
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! is_array($data) || empty($data['state'])) {
            throw new CertificateException('Certificate renewal status failed: invalid response');
        }

        return $data;
    }

    /**
     * @return array{pkcs12: string, password: string}
     */
    public function claimDownload(string $reqId): array
    {
        try {
            $response = $this->httpClient->post(
                rtrim($this->apiUrl, '/').'/request/'.urlencode($reqId).'/claim-download',
                ['headers' => ['Authorization' => 'Bearer '.$this->buildRenewalToken()]],
            );
        } catch (GuzzleException $e) {
            throw new CertificateException('Certificate download failed: '.$e->getMessage(), previous: $e);
        }

        $data = json_decode((string) $response->getBody(), true);

        if (! is_array($data) || empty($data['pkcs12']) || empty($data['password'])) {
            throw new CertificateException('Certificate download failed: invalid response');
        }

        return ['pkcs12' => (string) $data['pkcs12'], 'password' => (string) $data['password']];
    }

    public function ackDownload(string $reqId): void
    {
        try {
            $this->httpClient->post(
                rtrim($this->apiUrl, '/').'/request/'.urlencode($reqId).'/ack-download',
                ['headers' => ['Authorization' => 'Bearer '.$this->buildRenewalToken()]],
            );
        } catch (GuzzleException $e) {
            throw new CertificateException('Certificate download ack failed: '.$e->getMessage(), previous: $e);
        }
    }

    public function shouldRenew(int $daysBeforeExpiry = 14): bool
    {
        return $this->certManager->getInfo()->daysUntilExpiry() <= $daysBeforeExpiry;
    }
}
