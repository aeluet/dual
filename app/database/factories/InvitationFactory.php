<?php

namespace Database\Factories;

use App\Domain\Identity\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->inactive(),
            'email' => fake()->unique()->safeEmail(),
            'token_hash' => Invitation::hashToken(Str::random(64)),
            'expires_at' => now()->addDays(7),
        ];
    }

    public function withToken(string $plainToken): static
    {
        return $this->state(fn () => ['token_hash' => Invitation::hashToken($plainToken)]);
    }
}
