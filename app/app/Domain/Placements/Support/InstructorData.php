<?php

namespace App\Domain\Placements\Support;

/** RF-INS-01: instructor fields (phone is encrypted at rest by the model cast). */
final readonly class InstructorData
{
    public function __construct(
        public string $firstName,
        public string $lastNames,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $position = null,
    ) {}

    /** @return array<string, string|null> */
    public function attributes(): array
    {
        return [
            'first_name' => $this->firstName,
            'last_names' => $this->lastNames,
            'phone' => $this->phone,
            'email' => $this->email,
            'position' => $this->position,
        ];
    }
}
