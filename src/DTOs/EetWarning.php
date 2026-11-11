<?php

declare(strict_types=1);

namespace Pomocnik\Eet\DTOs;

readonly class EetWarning
{
    public function __construct(
        public string $code,
        public string $message,
    ) {}
}
