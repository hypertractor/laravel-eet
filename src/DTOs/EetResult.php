<?php

declare(strict_types=1);

namespace Pomocnik\Eet\DTOs;

class EetResult
{
    /**
     * @param  array<int, EetWarning>  $warnings
     */
    public function __construct(
        public readonly bool $success,
        public readonly ?string $pokCode = null,
        public readonly ?string $bkpCode = null,
        public readonly ?string $pkpCode = null,
        public readonly ?string $testPok = null,
        public readonly ?int $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?string $warningCode = null,
        public readonly ?string $rawResponse = null,
        public readonly ?string $uuidZpravy = null,
        /** @deprecated Pouzivejte $pokCode (§ 12 ZoET: FIK nahrazen POK). */
        public readonly ?string $fikCode = null,
        /** @deprecated Pouzivejte $testPok. */
        public readonly ?string $testFikCode = null,
        /** @var array<int, EetWarning> */
        public readonly array $warnings = [],
        public readonly ?string $transactionId = null,
    ) {}

    /**
     * @param  array<int, EetWarning>  $warnings
     */
    public static function success(
        ?string $pokCode,
        ?string $testPok,
        ?string $bkpCode,
        ?string $pkpCode,
        string $uuidZpravy,
        array $warnings = [],
        ?string $transactionId = null,
    ): self {
        return new self(
            success: true,
            pokCode: $pokCode,
            testPok: $testPok,
            bkpCode: $bkpCode,
            pkpCode: $pkpCode,
            warningCode: isset($warnings[0]) && $warnings[0]->code !== '' ? $warnings[0]->code : null,
            uuidZpravy: $uuidZpravy,
            fikCode: $pokCode,
            testFikCode: $testPok,
            warnings: $warnings,
            transactionId: $transactionId,
        );
    }

    /**
     * @param  array<int, EetWarning>  $warnings
     */
    public static function failure(
        int $errorCode,
        string $errorMessage,
        ?string $uuidZpravy,
        ?string $rawResponse = null,
        array $warnings = [],
        ?string $transactionId = null,
    ): self {
        return new self(
            success: false,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            warningCode: isset($warnings[0]) && $warnings[0]->code !== '' ? $warnings[0]->code : null,
            uuidZpravy: $uuidZpravy,
            rawResponse: $rawResponse,
            warnings: $warnings,
            transactionId: $transactionId,
        );
    }

    /**
     * @return array<int, string>
     */
    public function warningCodes(): array
    {
        return array_map(
            fn (EetWarning $warning) => $warning->code,
            $this->warnings,
        );
    }
}
