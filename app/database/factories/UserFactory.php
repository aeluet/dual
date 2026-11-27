<?php

namespace Database\Factories;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password-de-prueba'),
            'active' => true,
            'locale' => 'eu',
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false, 'password' => null, 'email_verified_at' => null]);
    }

    public function withRole(Role ...$roles): static
    {
        return $this->afterCreating(function (User $user) use ($roles): void {
            foreach ($roles as $role) {
                RoleModel::findOrCreate($role->value, 'web');
                $user->assignRole($role->value);
            }
        });
    }

    /** Admin with confirmed TOTP 2FA (mandatory, SEC-09). */
    public function admin(): static
    {
        return $this->withRole(Role::Admin)->withTwoFactor();
    }

    public function tutor(): static
    {
        return $this->withRole(Role::Tutor);
    }

    public function student(): static
    {
        return $this->withRole(Role::Student);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt((string) json_encode(['code-one-aaaa', 'code-two-bbbb'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }
}
