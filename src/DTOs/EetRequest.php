<?php

declare(strict_types=1);

namespace Pomocnik\Eet\DTOs;

use Illuminate\Support\Str;
use Pomocnik\Eet\Exceptions\EetException;

class EetRequest
{
    public function __construct(
        public readonly string $eicPopl,
        public readonly string $idJednotky,
        public readonly string $idPokl,
        public readonly string $poradCis,
        public readonly string $datTrzby,
        public readonly string $celkTrzba,
        /** @deprecated EET 2.0 v4.1 atribut rezim neeviduje; parametr je ignorovan a bude odstranen. */
        public readonly int $rezim = 0,
        public readonly bool $prvniZaslani = true,
        public readonly ?string $uuidZpravy = null,
        public readonly bool $overeni = false,
        public readonly ?string $urcenoCerpZuct = null,
        public readonly ?string $cerpZuct = null,
        public readonly ?string $eicPoverujiciho = null,
        public readonly ?bool $povereniVicePopl = null,
    ) {}

    public static function fromReceipt(array $data, string $unitId, string $terminalId): self
    {
        return new self(
            eicPopl: $data['eic_popl'],
            idJednotky: $unitId,
            idPokl: $terminalId,
            poradCis: $data['porad_cis'],
            datTrzby: $data['dat_trzby'] ?? now()->toIso8601String(),
            celkTrzba: number_format((float) $data['celk_trzba'], 2, '.', ''),
            rezim: (int) ($data['rezim'] ?? 0),
            prvniZaslani: (bool) ($data['prvni_zaslani'] ?? true),
            uuidZpravy: $data['uuid_zpravy'] ?? (string) Str::uuid(),
            overeni: (bool) ($data['overeni'] ?? false),
            urcenoCerpZuct: isset($data['urceno_cerp_zuct']) ? number_format((float) $data['urceno_cerp_zuct'], 2, '.', '') : null,
            cerpZuct: isset($data['cerp_zuct']) ? number_format((float) $data['cerp_zuct'], 2, '.', '') : null,
            eicPoverujiciho: $data['eic_poverujiciho'] ?? null,
            povereniVicePopl: isset($data['povereni_vice_popl']) ? (bool) $data['povereni_vice_popl'] : null,
        );
    }

    /**
     * Vrati kopii pozadavku s doplnenym UUID (pokud nebyl zadan).
     */
    public function withUuid(string $uuid): self
    {
        return new self(
            eicPopl: $this->eicPopl,
            idJednotky: $this->idJednotky,
            idPokl: $this->idPokl,
            poradCis: $this->poradCis,
            datTrzby: $this->datTrzby,
            celkTrzba: $this->celkTrzba,
            rezim: $this->rezim,
            prvniZaslani: $this->prvniZaslani,
            uuidZpravy: $uuid,
            overeni: $this->overeni,
            urcenoCerpZuct: $this->urcenoCerpZuct,
            cerpZuct: $this->cerpZuct,
            eicPoverujiciho: $this->eicPoverujiciho,
            povereniVicePopl: $this->povereniVicePopl,
        );
    }

    /**
     * Vytvori kopii pro opakovane zaslani se novym UUID a prvni_zaslani=false.
     *
     * Metodika FS: kazde opakovane zaslani teze trzba musi mit nove UUID;
     * meni se pouze UUID, dat_odesl a prvni_zaslani, data trzby zustavaji.
     */
    public function asRepeatedSubmission(): self
    {
        return new self(
            eicPopl: $this->eicPopl,
            idJednotky: $this->idJednotky,
            idPokl: $this->idPokl,
            poradCis: $this->poradCis,
            datTrzby: $this->datTrzby,
            celkTrzba: $this->celkTrzba,
            rezim: $this->rezim,
            prvniZaslani: false,
            uuidZpravy: (string) Str::uuid(),
            overeni: $this->overeni,
            urcenoCerpZuct: $this->urcenoCerpZuct,
            cerpZuct: $this->cerpZuct,
            eicPoverujiciho: $this->eicPoverujiciho,
            povereniVicePopl: $this->povereniVicePopl,
        );
    }

    /**
     * Propustne kontroly dle metodiky FS (varovani, neblokuji odeslani).
     *
     * @return array<int, EetWarning>
     */
    public function warnings(): array
    {
        $warnings = [];

        if (! preg_match('/^[0-9]{1,8}[1-4]$/', $this->idJednotky)) {
            $warnings[] = new EetWarning(
                code: '6',
                message: 'id_jednotky neodpovida formatem pridelenemu c. evidencni jednotky',
            );
        }

        if ($this->eicPoverujiciho !== null && $this->eicPoverujiciho === $this->eicPopl) {
            $warnings[] = new EetWarning(
                code: '7',
                message: 'EIC poverujiciho se shoduje s EIC poplatnika',
            );
        }

        return $warnings;
    }

    /**
     * @deprecated EET 2.0 v4.1 PKP/BKP neeviduje; metoda ponechana pouze pro
     * zpetnou kompatibilitu lokalniho auditu, FS ji nepozaduje ani neoveruje.
     */
    public function getSignData(): string
    {
        return implode('|', [
            $this->eicPopl,
            $this->idJednotky,
            $this->idPokl,
            $this->poradCis,
            $this->datTrzby,
            $this->celkTrzba,
        ]);
    }

    public function validate(): void
    {
        if (! preg_match('/^CZ[0-9]{8,10}$/', $this->eicPopl)) {
            throw new EetException('Invalid eic_popl: expected CZ + 8-10 digits');
        }

        if (! preg_match('/^[1-9][0-9]{0,8}$/', $this->idJednotky)) {
            throw new EetException('Invalid id_jednotky: expected 1-999999999, assigned by DIS+');
        }

        if (! preg_match('/^[0-9a-zA-Z\.,:;\\/#\\-_ ]{1,20}$/', $this->idPokl)) {
            throw new EetException('Invalid id_pokl: max 20 chars of [0-9a-zA-Z.,:;/#-_ ]');
        }

        if (! preg_match('/^[0-9a-zA-Z\.,:;\\/#\\-_ ]{1,25}$/', $this->poradCis)) {
            throw new EetException('Invalid porad_cis: max 25 chars of [0-9a-zA-Z.,:;/#-_ ]');
        }

        if (! preg_match('/^\\d{4}-\\d\\d-\\d\\dT\\d\\d:\\d\\d:\\d\\d(Z|[+\\-]\\d\\d:\\d\\d)$/', $this->datTrzby)) {
            throw new EetException('Invalid dat_trzby: expected ISO 8601 with Z or offset');
        }

        self::assertAmount($this->celkTrzba, 'celk_trzba');

        if ($this->urcenoCerpZuct !== null) {
            self::assertAmount($this->urcenoCerpZuct, 'urceno_cerp_zuct');
        }

        if ($this->cerpZuct !== null) {
            self::assertAmount($this->cerpZuct, 'cerp_zuct');
        }

        if ($this->eicPoverujiciho !== null && ! preg_match('/^CZ[0-9]{8,10}$/', $this->eicPoverujiciho)) {
            throw new EetException('Invalid eic_poverujiciho: expected CZ + 8-10 digits');
        }

        if ($this->uuidZpravy !== null && ! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-5][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/', $this->uuidZpravy)) {
            throw new EetException('Invalid uuid_zpravy: expected UUID v1-5');
        }
    }

    public function toArray(): array
    {
        return [
            'eic_popl' => $this->eicPopl,
            'id_jednotky' => $this->idJednotky,
            'id_pokl' => $this->idPokl,
            'porad_cis' => $this->poradCis,
            'dat_trzby' => $this->datTrzby,
            'celk_trzba' => $this->celkTrzba,
            'rezim' => $this->rezim,
            'prvni_zaslani' => $this->prvniZaslani,
            'uuid_zpravy' => $this->uuidZpravy,
            'overeni' => $this->overeni,
            'urceno_cerp_zuct' => $this->urcenoCerpZuct,
            'cerp_zuct' => $this->cerpZuct,
            'eic_poverujiciho' => $this->eicPoverujiciho,
            'povereni_vice_popl' => $this->povereniVicePopl,
        ];
    }

    private static function assertAmount(string $value, string $field): void
    {
        if (! preg_match('/^((0|-?[1-9]\\d{0,7})\\.\\d\\d|-0\\.(0[1-9]|[1-9]\\d))$/', $value)) {
            throw new EetException("Invalid {$field}: expected amount with 2 decimals without leading zeros");
        }

        if ((float) $value <= -100000000 || (float) $value >= 100000000) {
            throw new EetException("Invalid {$field}: out of range (-100000000, 100000000)");
        }
    }
}
