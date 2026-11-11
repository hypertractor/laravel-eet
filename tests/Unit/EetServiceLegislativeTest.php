<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Pomocnik\Eet\Certificates\CertificateManager;
use Pomocnik\Eet\Crypto\BkpGenerator;
use Pomocnik\Eet\Crypto\PkpGenerator;
use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\EetClientServiceProvider;
use Pomocnik\Eet\Exceptions\EetException;
use Pomocnik\Eet\Services\EetService;
use Pomocnik\Eet\Soap\EetSoapClient;
use Pomocnik\Eet\Soap\SoapResponse;

class EetServiceLegislativeTest extends TestCase
{
    private CertificateManager $certManager;

    private EetSoapClient $soapClient;

    protected function setUp(): void
    {
        parent::setUp();

        $certPath = __DIR__.'/../../../../docs/CA_EET-Playground-CZ00000019.p12';

        if (! file_exists($certPath)) {
            $this->markTestSkipped('Playground certificate not found');
        }

        $this->certManager = new CertificateManager($certPath, 'aaaa1111');
        $this->soapClient = $this->createMock(EetSoapClient::class);

        config(['eet.test_mode' => true]);
        config(['eet.endpoint_playground' => 'https://pg.trzbyeet.gov.cz/eet/services/EETServiceSOAP/v4']);
        config(['eet.endpoint_production' => 'https://trzbyeet.gov.cz/eet/services/EETServiceSOAP/v4']);
        config(['eet.eet_off.enabled' => false]);
        config(['eet.verify_response' => true]);
        config(['eet.retries.max_attempts' => 3]);
        config(['eet.retries.delay_ms' => 0]);
    }

    protected function getPackageProviders($app): array
    {
        return [EetClientServiceProvider::class];
    }

    public function test_submit_skipped_in_eet_off_mode(): void
    {
        config(['eet.eet_off.enabled' => true]);

        $this->soapClient->expects($this->never())->method('sendRequest');

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest());

        $this->assertFalse($result->success);
        $this->assertSame(-3, $result->errorCode);
    }

    public function test_submit_rejects_invalid_eic(): void
    {
        $this->soapClient->expects($this->never())->method('sendRequest');

        $service = $this->createService();
        $request = new EetRequest(
            eicPopl: 'CZ123',
            idJednotky: '303',
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '100.00',
        );

        $result = $service->submit($request);

        $this->assertFalse($result->success);
        $this->assertSame(-2, $result->errorCode);
    }

    public function test_submit_rejects_uuid_mismatch(): void
    {
        $response = SoapResponse::fromXml(file_get_contents(__DIR__.'/../fixtures/success_response.xml'));

        $this->soapClient->method('sendRequest')->willReturn($response);

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest('11111111-1111-1111-8111-111111111111'));

        $this->assertFalse($result->success);
        $this->assertSame(-4, $result->errorCode);
    }

    public function test_submit_rejects_success_without_pok(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            new SoapResponse(success: true, errorCode: 0),
        );

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest());

        $this->assertFalse($result->success);
        $this->assertSame(-4, $result->errorCode);
    }

    public function test_submit_accepts_verification_mode_without_pok(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            new SoapResponse(success: true, errorCode: 0),
        );

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest(overeni: true));

        $this->assertTrue($result->success);
        $this->assertNull($result->pokCode);
    }

    public function test_submit_propagates_warnings(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            SoapResponse::fromXml(file_get_contents(__DIR__.'/../fixtures/warning_response.xml')),
        );

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest());

        $this->assertTrue($result->success);
        $this->assertSame(['1', '2'], $result->warningCodes());
        $this->assertSame('1', $result->warningCode);
    }

    public function test_submit_propagates_warnings_on_error_response(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            SoapResponse::fromXml(file_get_contents(__DIR__.'/../fixtures/error_warning_response.xml')),
        );

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest());

        $this->assertFalse($result->success);
        $this->assertSame(3, $result->errorCode);
        $this->assertSame(['6'], $result->warningCodes());
    }

    public function test_submit_adds_local_id_jednotky_warning(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            new SoapResponse(
                success: true,
                pokCode: 'b3a616d6-4f46-464f-b3d2-08e67e3be44e-01',
            ),
        );

        $service = $this->createService();
        $result = $service->submit($this->makeTestRequest(idJednotky: '5'));

        $this->assertTrue($result->success);
        $this->assertSame(['6'], $result->warningCodes());
    }

    public function test_submit_with_retry_returns_uuid_of_successful_attempt(): void
    {
        $this->soapClient->method('sendRequest')->willReturn(
            new SoapResponse(
                success: true,
                pokCode: 'b3a616d6-4f46-464f-b3d2-08e67e3be44e-01',
            ),
        );

        $service = $this->createService();
        $result = $service->submitWithRetry($this->makeTestRequest());

        $this->assertTrue($result->success);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $result->uuidZpravy);
    }

    public function test_submit_with_retry_uses_new_uuid_and_prvni_zaslani_false(): void
    {
        $requests = [];

        $this->soapClient
            ->expects($this->exactly(2))
            ->method('sendRequest')
            ->willReturnCallback(function (EetRequest $request) use (&$requests) {
                $requests[] = $request;

                if (count($requests) === 1) {
                    throw new EetException('timeout');
                }

                return new SoapResponse(
                    success: true,
                    pokCode: 'b3a616d6-4f46-464f-b3d2-08e67e3be44e-01',
                );
            });

        config(['eet.retries.max_attempts' => 2]);

        $service = $this->createService();
        $result = $service->submitWithRetry($this->makeTestRequest());

        $this->assertTrue($result->success);
        $this->assertCount(2, $requests);
        $this->assertTrue($requests[0]->prvniZaslani);
        $this->assertFalse($requests[1]->prvniZaslani);
        $this->assertNotSame($requests[0]->uuidZpravy, $requests[1]->uuidZpravy);
        $this->assertSame($requests[1]->uuidZpravy, $result->uuidZpravy);
        $this->assertSame('b3a616d6-4f46-464f-b3d2-08e67e3be44e-01', $result->pokCode);
    }

    public function test_submit_with_retry_stops_on_validation_error(): void
    {
        $this->soapClient->expects($this->once())->method('sendRequest')->willReturn(
            new SoapResponse(success: false, errorCode: 3, errorMessage: 'Neplatna hodnota'),
        );

        $service = $this->createService();
        $result = $service->submitWithRetry($this->makeTestRequest());

        $this->assertFalse($result->success);
        $this->assertSame(3, $result->errorCode);
    }

    private function createService(): EetService
    {
        return new EetService(
            $this->certManager,
            $this->soapClient,
            new PkpGenerator,
            new BkpGenerator,
        );
    }

    private function makeTestRequest(
        string $uuid = '123e4567-e89b-12d3-a456-426614174000',
        bool $overeni = false,
        string $idJednotky = '303',
    ): EetRequest {
        return new EetRequest(
            eicPopl: 'CZ00000019',
            idJednotky: $idJednotky,
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '188580.00',
            uuidZpravy: $uuid,
            overeni: $overeni,
        );
    }
}
