<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Pomocnik\Eet\EetClientServiceProvider;
use Pomocnik\Eet\Exceptions\EetException;
use Pomocnik\Eet\Models\EetSubmission;

class EetSubmissionTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [EetClientServiceProvider::class];
    }

    public function test_fillable_contains_pok_code(): void
    {
        $model = new EetSubmission;

        $this->assertContains('pok_code', $model->getFillable());
        $this->assertContains('fik_code', $model->getFillable());
    }

    public function test_connection_is_configurable(): void
    {
        config(['eet.db_connection' => 'custom']);

        $this->assertSame('custom', (new EetSubmission)->getConnectionName());
    }

    public function test_receipt_relation_requires_config(): void
    {
        config(['eet.models.receipt' => '']);

        $this->expectException(EetException::class);

        (new EetSubmission)->receipt();
    }
}
