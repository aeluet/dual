<?php

namespace App\Domain\Reflections\Support;

/** What the student writes in the guided form (RF-REF-02). */
final class ReflectionData
{
    public function __construct(
        public readonly ?string $done,
        public readonly ?string $learned,
        public readonly ?string $difficulties,
        public readonly ?int $rating,
        public readonly bool $wantsMeeting,
    ) {}

    /** @return array{done: string|null, learned: string|null, difficulties: string|null} */
    public function answers(): array
    {
        return [
            'done' => self::clean($this->done),
            'learned' => self::clean($this->learned),
            'difficulties' => self::clean($this->difficulties),
        ];
    }

    /** All questions answered and a rating 1-5: required to submit. */
    public function isComplete(): bool
    {
        foreach ($this->answers() as $answer) {
            if ($answer === null) {
                return false;
            }
        }

        return $this->rating !== null && $this->rating >= 1 && $this->rating <= 5;
    }

    private static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
