<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Pomocnik\Eet\Certificates\CertificateManager;
use Pomocnik\Eet\Certificates\JwtRenewalClient;
use Pomocnik\Eet\EetClientServiceProvider;

class JwtRenewalClientTest extends TestCase
{
    private CertificateManager $certManager;

    protected function setUp(): void
    {
        parent::setUp();

        $certPath = __DIR__.'/../../../../docs/CA_EET-Playground-CZ00000019.p12';

        if (! file_exists($certPath)) {
            $this->markTestSkipped('Playground certificate not found');
        }

        $this->certManager = new CertificateManager($certPath, 'aaaa1111');
    }

    protected function getPackageProviders($app): array
    {
        return [EetClientServiceProvider::class];
    }

    public function test_build_renewal_token_has_x5t_header(): void
    {
        $client = new JwtRenewalClient($this->certManager, 'https://ca.test.caeet.gov.cz/api');

        $token = $client->buildRenewalToken();
        [$headerB64] = explode('.', $token);
        $header = json_decode(base64_decode(strtr($headerB64, '-_', '+/')), true);

        $this->assertSame('RS256', $header['alg']);
        $this->assertSame(
            $this->certManager->getCertificateThumbprintS256(),
            $header['x5t#S256'],
        );
    }

    public function test_build_renewal_token_expiry_within_5_minutes(): void
    {
        $client = new JwtRenewalClient($this->certManager, 'https://ca.test.caeet.gov.cz/api');

        $token = $client->buildRenewalToken();
        [, $payloadB64] = explode('.', $token);
        $payload = json_decode(base64_decode(strtr($payloadB64, '-_', '+/')), true);

        $this->assertLessThanOrEqual(300, $payload['exp'] - $payload['iat']);
        $this->assertGreaterThan(0, $payload['exp'] - $payload['iat']);
    }

    public function test_from_config_uses_test_url_in_test_mode(): void
    {
        config(['eet.test_mode' => true]);

        $client = JwtRenewalClient::fromConfig($this->certManager);

        $this->assertStringContainsString('ca.test.caeet.gov.cz', $this->readApiUrl($client));
    }

    public function test_from_config_uses_production_url(): void
    {
        config(['eet.test_mode' => false]);

        $client = JwtRenewalClient::fromConfig($this->certManager);

        $this->assertStringContainsString('ca.caeet.gov.cz', $this->readApiUrl($client));
    }

    public function test_should_renew_when_close_to_expiry(): void
    {
        $client = new JwtRenewalClient($this->certManager, 'https://ca.test.caeet.gov.cz/api');

        $daysLeft = $this->certManager->getInfo()->daysUntilExpiry();

        $this->assertSame($daysLeft <= 14, $client->shouldRenew(14));
        $this->assertFalse($client->shouldRenew(0));
    }

    private function readApiUrl(JwtRenewalClient $client): string
    {
        $prop = new \ReflectionProperty(JwtRenewalClient::class, 'apiUrl');

        return $prop->getValue($client);
    }
}
