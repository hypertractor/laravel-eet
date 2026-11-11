<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Orchestra\Testbench\TestCase;
use Pomocnik\Eet\EetClientServiceProvider;
use Pomocnik\Eet\Models\Concerns\HasEetFields;

class HasEetFieldsStub extends Model
{
    use HasEetFields;

    protected $table = 'receipts';

    protected $guarded = [];
}

class HasEetFieldsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [EetClientServiceProvider::class];
    }

    public function test_fillable_and_casts_contain_eet_fields(): void
    {
        $model = new HasEetFieldsStub;

        $this->assertContains('pok_code', $model->getFillable());
        $this->assertContains('fik_code', $model->getFillable());
        $this->assertContains('eet_status', $model->getFillable());
        $this->assertSame('datetime', $model->getCasts()['eet_submitted_at']);
        $this->assertSame('boolean', $model->getCasts()['eet_first_send']);
    }

    public function test_creating_boot_sets_defaults(): void
    {
        config(['eet.test_mode' => true]);

        $model = new HasEetFieldsStub;
        $this->fireEvent($model, 'creating', false);

        $this->assertSame('pending', $model->eet_status);
        $this->assertTrue($model->eet_first_send);
        $this->assertTrue($model->eet_test_mode);
    }

    public function test_pok_and_fik_codes_stay_in_sync(): void
    {
        $model = new HasEetFieldsStub;
        $model->pok_code = 'b3a616d6-4f46-464f-b3d2-08e67e3be44e-01';
        $this->fireEvent($model, 'saving', false);

        $this->assertSame('b3a616d6-4f46-464f-b3d2-08e67e3be44e-01', $model->fik_code);
    }

    public function test_accessors(): void
    {
        $model = new HasEetFieldsStub;
        $model->eet_status = 'sent';

        $this->assertTrue($model->is_eet_registered);
        $this->assertFalse($model->is_eet_pending);
        $this->assertFalse($model->is_eet_failed);
    }

    public function test_scopes_constrain_status(): void
    {
        $this->assertStringContainsString(
            'eet_status',
            HasEetFieldsStub::query()->eetPending()->toSql(),
        );
        $this->assertStringContainsString(
            'eet_status',
            HasEetFieldsStub::query()->eetSent()->toSql(),
        );
        $this->assertStringContainsString(
            'eet_status',
            HasEetFieldsStub::query()->eetFailed()->toSql(),
        );
    }

    private function fireEvent(HasEetFieldsStub $model, string $event, bool $halt): mixed
    {
        $method = new \ReflectionMethod($model, 'fireModelEvent');

        return $method->invoke($model, $event, $halt);
    }
}
