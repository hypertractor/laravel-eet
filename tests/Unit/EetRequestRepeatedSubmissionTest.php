<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pomocnik\Eet\DTOs\EetRequest;

class EetRequestRepeatedSubmissionTest extends TestCase
{
    public function test_as_repeated_submission_changes_uuid_and_prvni_zaslani(): void
    {
        $original = $this->makeRequest();
        $repeated = $original->asRepeatedSubmission();

        $this->assertFalse($repeated->prvniZaslani);
        $this->assertNotSame($original->uuidZpravy, $repeated->uuidZpravy);
        $this->assertSame($original->eicPopl, $repeated->eicPopl);
        $this->assertSame($original->poradCis, $repeated->poradCis);
        $this->assertSame($original->celkTrzba, $repeated->celkTrzba);
        $this->assertSame($original->datTrzby, $repeated->datTrzby);
    }

    public function test_with_uuid_keeps_other_fields_and_prvni_zaslani(): void
    {
        $original = $this->makeRequest(uuid: null);
        $copy = $original->withUuid('123e4567-e89b-12d3-a456-426614174000');

        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $copy->uuidZpravy);
        $this->assertTrue($copy->prvniZaslani);
        $this->assertSame($original->idJednotky, $copy->idJednotky);
    }

    public function test_warnings_pass_when_id_jednotky_matches_dis_plus_format(): void
    {
        foreach (['11', '303', '1551', '35871', '555002'] as $id) {
            $this->assertSame([], $this->makeRequest(idJednotky: $id)->warnings(), "id {$id} should be valid");
        }
    }

    public function test_warnings_flag_suspicious_id_jednotky(): void
    {
        foreach (['1', '50', '55', '1234567890'] as $id) {
            $warnings = $this->makeRequest(idJednotky: $id)->warnings();

            $this->assertCount(1, $warnings, "id {$id} should produce warning");
            $this->assertSame('6', $warnings[0]->code);
        }
    }

    private function makeRequest(
        string $idJednotky = '303',
        ?string $uuid = '123e4567-e89b-12d3-a456-426614174000',
    ): EetRequest {
        return new EetRequest(
            eicPopl: 'CZ00000019',
            idJednotky: $idJednotky,
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '188580.00',
            uuidZpravy: $uuid,
        );
    }
}
