<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\Exceptions\EetException;

class EetRequestValidationTest extends TestCase
{
    public function test_valid_request_passes(): void
    {
        $request = new EetRequest(
            eicPopl: 'CZ00000019',
            idJednotky: '303',
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '188580.00',
        );

        $request->validate();

        $this->assertTrue(true);
    }

    public function test_valid_request_with_offset_passes(): void
    {
        $request = new EetRequest(
            eicPopl: 'CZ683555118',
            idJednotky: '1',
            idPokl: '1',
            poradCis: '1',
            datTrzby: '2026-07-13T14:30:00+02:00',
            celkTrzba: '100.00',
        );

        $request->validate();

        $this->assertTrue(true);
    }

    #[DataProvider('invalidProvider')]
    public function test_invalid_requests_fail(array $overrides): void
    {
        $data = array_merge([
            'eicPopl' => 'CZ00000019',
            'idJednotky' => '303',
            'idPokl' => '/5604/MA65',
            'poradCis' => '00/2224/SO57',
            'datTrzby' => '2026-07-01T09:02:18Z',
            'celkTrzba' => '188580.00',
        ], $overrides);

        $request = new EetRequest(
            eicPopl: $data['eicPopl'],
            idJednotky: $data['idJednotky'],
            idPokl: $data['idPokl'],
            poradCis: $data['poradCis'],
            datTrzby: $data['datTrzby'],
            celkTrzba: $data['celkTrzba'],
        );

        $this->expectException(EetException::class);

        $request->validate();
    }

    public static function invalidProvider(): array
    {
        return [
            'DIC misto EIC' => [['eicPopl' => 'CZ123']],
            'EIC bez CZ' => [['eicPopl' => '12345678']],
            'id_jednotky nula (DIS+ prideluje od 1)' => [['idJednotky' => '0']],
            'id_jednotky text' => [['idJednotky' => 'abc']],
            'id_pokl prilis dlouhy' => [['idPokl' => str_repeat('A', 21)]],
            'id_pokl zakazany znak' => [['idPokl' => 'pokladnač.1']],
            'porad_cis prilis dlouhy' => [['poradCis' => str_repeat('A', 26)]],
            'datum bez zony' => [['datTrzby' => '2026-07-01T09:02:18']],
            'castka s carkou' => [['celkTrzba' => '100,00']],
            'castka bez haleru' => [['celkTrzba' => '100']],
            'castka s nulou na zacatku' => [['celkTrzba' => '0100.00']],
            'castka nad limitem' => [['celkTrzba' => '100000000.00']],
        ];
    }
}
