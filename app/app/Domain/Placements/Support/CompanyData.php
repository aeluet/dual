<?php

namespace App\Domain\Placements\Support;

final readonly class CompanyData
{
    public function __construct(
        public string $cif,
        public string $name,
        public ?string $territory = null,
    ) {}
}
