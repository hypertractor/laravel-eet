<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pomocnik\Eet\Soap\SoapResponse;

class SoapResponseTest extends TestCase
{
    public function test_parse_success_response(): void
    {
        $xml = $this->getFixture('success_response.xml');
        $response = SoapResponse::fromXml($xml);

        $this->assertTrue($response->success);
        $this->assertNotNull($response->pokCode);
        $this->assertSame($response->pokCode, $response->fikCode);
        $this->assertNull($response->errorCode);
        $this->assertSame('03965780-6457-4842-bd80-5f9195c0b8c8', $response->responseUuid);
        $this->assertSame([], $response->warnings);
    }

    public function test_parse_error_response(): void
    {
        $xml = $this->getFixture('error_response.xml');
        $response = SoapResponse::fromXml($xml);

        $this->assertFalse($response->success);
        $this->assertNotNull($response->errorCode);
        $this->assertNotNull($response->errorMessage);
    }

    public function test_parse_test_mode_response(): void
    {
        $xml = $this->getFixture('test_response.xml');
        $response = SoapResponse::fromXml($xml);

        $this->assertTrue($response->success);
        $this->assertNotNull($response->testPok);
        $this->assertSame($response->testPok, $response->testFikCode);
    }

    public function test_parse_warnings_from_confirmation(): void
    {
        $response = SoapResponse::fromXml($this->getFixture('warning_response.xml'));

        $this->assertTrue($response->success);
        $this->assertNotNull($response->pokCode);
        $this->assertCount(2, $response->warnings);
        $this->assertSame('1', $response->warnings[0]->code);
        $this->assertSame('EIC poplatnika v datove zprave se neshoduje s EIC v certifikatu', $response->warnings[0]->message);
        $this->assertSame('2', $response->warnings[1]->code);
        $this->assertSame('1', $response->warningCode);
    }

    public function test_parse_verification_mode_response_with_code_zero(): void
    {
        $response = SoapResponse::fromXml($this->getFixture('verification_response.xml'));

        $this->assertTrue($response->success);
        $this->assertNull($response->pokCode);
        $this->assertSame(0, $response->errorCode);
        $this->assertSame('true', $response->testPok);
        $this->assertCount(1, $response->warnings);
        $this->assertSame('6', $response->warnings[0]->code);
    }

    public function test_to_array_contains_warnings_and_transaction_id(): void
    {
        $response = SoapResponse::fromXml(
            $this->getFixture('warning_response.xml'),
            'abc123',
        );

        $this->assertSame('abc123', $response->transactionId);
        $this->assertSame('1', $response->toArray()['warnings'][0]['code']);
        $this->assertSame('abc123', $response->toArray()['transaction_id']);
    }

    private function getFixture(string $name): string
    {
        $path = __DIR__.'/../fixtures/'.$name;

        if (! file_exists($path)) {
            $this->markTestSkipped("Fixture {$name} not found");
        }

        return file_get_contents($path);
    }
}
