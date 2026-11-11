<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\Exceptions\XmlValidationException;
use Pomocnik\Eet\Soap\ResponseVerifier;
use Pomocnik\Eet\Soap\SoapResponse;

class ResponseVerifierTest extends TestCase
{
    private ResponseVerifier $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verifier = new ResponseVerifier;
    }

    public function test_verify_ok_with_matching_uuid(): void
    {
        $request = $this->makeRequest('03965780-6457-4842-bd80-5f9195c0b8c8');
        $response = SoapResponse::fromXml($this->getFixture('success_response.xml'));

        $this->verifier->verify($response, $request);

        $this->assertTrue(true);
    }

    public function test_verify_skips_uuid_check_when_response_has_none(): void
    {
        $request = $this->makeRequest('123e4567-e89b-12d3-a456-426614174000');
        $response = new SoapResponse(
            success: true,
            pokCode: 'b3a616d6-4f46-464f-b3d2-08e67e3be44e-01',
        );

        $this->verifier->verify($response, $request);

        $this->assertTrue(true);
    }

    public function test_verify_rejects_invalid_pok(): void
    {
        $request = $this->makeRequest('123e4567-e89b-12d3-a456-426614174000');
        $response = new SoapResponse(success: true, pokCode: 'not-a-pok');

        $this->expectException(XmlValidationException::class);

        $this->verifier->verify($response, $request);
    }

    public function test_verify_rejects_missing_pok_outside_verification_mode(): void
    {
        $request = $this->makeRequest('123e4567-e89b-12d3-a456-426614174000');
        $response = new SoapResponse(success: true);

        $this->expectException(XmlValidationException::class);

        $this->verifier->verify($response, $request);
    }

    public function test_verify_allows_missing_pok_in_verification_mode(): void
    {
        $request = $this->makeRequest('123e4567-e89b-12d3-a456-426614174000', overeni: true);
        $response = new SoapResponse(success: true, errorCode: 0);

        $this->verifier->verify($response, $request);

        $this->assertTrue(true);
    }

    public function test_verify_rejects_uuid_mismatch(): void
    {
        $request = $this->makeRequest('123e4567-e89b-12d3-a456-426614174000');
        $response = SoapResponse::fromXml($this->getFixture('success_response.xml'));

        $this->expectException(XmlValidationException::class);

        $this->verifier->verify($response, $request);
    }

    public function test_verify_ignores_failed_response(): void
    {
        $request = $this->makeRequest('00000000-0000-1000-8000-000000000000');
        $response = SoapResponse::fromXml($this->getFixture('error_response.xml'));

        $this->verifier->verify($response, $request);

        $this->assertFalse($response->success);
    }

    private function makeRequest(string $uuid, bool $overeni = false): EetRequest
    {
        return new EetRequest(
            eicPopl: 'CZ00000019',
            idJednotky: '303',
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '188580.00',
            uuidZpravy: $uuid,
            overeni: $overeni,
        );
    }

    private function getFixture(string $name): string
    {
        return file_get_contents(__DIR__.'/../fixtures/'.$name);
    }
}
