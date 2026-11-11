<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Soap;

use DOMElement;
use DOMNode;
use DOMXPath;
use Pomocnik\Eet\DTOs\EetWarning;
use Pomocnik\Eet\Exceptions\SoapException;

class SoapResponse
{
    /**
     * @param  array<int, EetWarning>  $warnings
     */
    public function __construct(
        public readonly bool $success,
        public readonly ?string $pokCode = null,
        public readonly ?string $testPok = null,
        public readonly ?int $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?string $warningCode = null,
        public readonly ?string $rawXml = null,
        public readonly ?string $responseUuid = null,
        /** @deprecated Pouzivejte $pokCode (§ 12 ZoET: FIK nahrazen POK). */
        public readonly ?string $fikCode = null,
        /** @deprecated Pouzivejte $testPok. */
        public readonly ?string $testFikCode = null,
        /** @var array<int, EetWarning> */
        public readonly array $warnings = [],
        public readonly ?string $transactionId = null,
    ) {}

    public static function fromXml(string $xml, ?string $transactionId = null): self
    {
        $doc = new \DOMDocument;

        if (! $doc->loadXML($xml)) {
            throw new SoapException('Cannot parse SOAP response XML');
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('v4', 'http://fs.gov.cz/eet/schema/v4');
        $xpath->registerNamespace('soapenv', 'http://schemas.xmlsoap.org/soap/envelope/');

        $odpoved = self::firstNode($xpath, '//v4:Odpoved')
            ?? self::firstNode($xpath, '//*[local-name()="Odpoved"]');

        if ($odpoved === null) {
            throw new SoapException('Odpoved element not found in response');
        }

        $responseUuid = self::readResponseUuid($xpath, $odpoved);
        $warnings = self::readWarnings($xpath, $odpoved);

        $potvrzeni = self::firstNode($xpath, './/v4:Potvrzeni', $odpoved)
            ?? self::firstNode($xpath, './/*[local-name()="Potvrzeni"]', $odpoved);

        if ($potvrzeni !== null) {
            $pokCode = $potvrzeni->getAttribute('pok');
            $testPok = self::nullableAttribute($potvrzeni, 'test');
            $warningCode = self::firstWarningCode($warnings);

            return new self(
                success: true,
                pokCode: $pokCode !== '' ? $pokCode : null,
                testPok: $testPok,
                warningCode: $warningCode,
                rawXml: $xml,
                responseUuid: $responseUuid,
                fikCode: $pokCode !== '' ? $pokCode : null,
                testFikCode: $testPok,
                warnings: $warnings,
                transactionId: $transactionId,
            );
        }

        $chyba = self::firstNode($xpath, './/v4:Chyba', $odpoved)
            ?? self::firstNode($xpath, './/*[local-name()="Chyba"]', $odpoved);

        if ($chyba === null) {
            throw new SoapException('Response contains neither Potvrzeni nor Chyba element');
        }

        $errorCode = (int) $chyba->getAttribute('kod');
        $errorMessage = trim($chyba->textContent);
        $testPok = self::nullableAttribute($chyba, 'test');

        if ($errorCode === 0) {
            return new self(
                success: true,
                pokCode: null,
                testPok: $testPok,
                errorCode: 0,
                errorMessage: $errorMessage,
                warningCode: self::firstWarningCode($warnings),
                rawXml: $xml,
                responseUuid: $responseUuid,
                fikCode: null,
                testFikCode: $testPok,
                warnings: $warnings,
                transactionId: $transactionId,
            );
        }

        return new self(
            success: false,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            warningCode: self::firstWarningCode($warnings),
            rawXml: $xml,
            responseUuid: $responseUuid,
            warnings: $warnings,
            transactionId: $transactionId,
        );
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'pok_code' => $this->pokCode,
            'test_pok' => $this->testPok,
            'fik_code' => $this->fikCode,
            'test_fik_code' => $this->testFikCode,
            'error_code' => $this->errorCode,
            'error_message' => $this->errorMessage,
            'warning_code' => $this->warningCode,
            'warnings' => array_map(
                fn (EetWarning $warning) => ['code' => $warning->code, 'message' => $warning->message],
                $this->warnings,
            ),
            'transaction_id' => $this->transactionId,
        ];
    }

    private static function firstNode(DOMXPath $xpath, string $query, ?DOMNode $context = null): ?DOMElement
    {
        $node = $xpath->query($query, $context)->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    private static function nullableAttribute(DOMElement $element, string $name): ?string
    {
        $value = $element->getAttribute($name);

        return $value !== '' ? $value : null;
    }

    /**
     * @param  array<int, EetWarning>  $warnings
     */
    private static function firstWarningCode(array $warnings): ?string
    {
        return isset($warnings[0]) && $warnings[0]->code !== '' ? $warnings[0]->code : null;
    }

    /**
     * @return array<int, EetWarning>
     */
    private static function readWarnings(DOMXPath $xpath, DOMNode $odpoved): array
    {
        $nodes = $xpath->query('.//v4:Varovani', $odpoved);
        $nodes = $nodes->length > 0 ? $nodes : $xpath->query('.//*[local-name()="Varovani"]', $odpoved);

        $warnings = [];

        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $warnings[] = new EetWarning(
                code: $node->getAttribute('kod_varov'),
                message: trim($node->textContent),
            );
        }

        return $warnings;
    }

    private static function readResponseUuid(DOMXPath $xpath, DOMNode $odpoved): ?string
    {
        $hlavicka = self::firstNode($xpath, './/v4:Hlavicka', $odpoved)
            ?? self::firstNode($xpath, './/*[local-name()="Hlavicka"]', $odpoved);

        if ($hlavicka === null) {
            return null;
        }

        $uuid = $hlavicka->getAttribute('uuid_zpravy');

        return $uuid !== '' ? $uuid : null;
    }
}
