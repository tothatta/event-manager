<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // default: a Customer
            'role_id' => fn () => Role::firstOrCreate(['name' => 'Customer'])->id,
            'company_id' => null,
        ];
    }

    /**
     * @return $this
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => 'SuperAdmin'])->id,
            'company_id' => null,
        ]);
    }

    /**
     * @return $this
     */
    public function customer(?Company $company = null): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => 'Customer'])->id,
            'company_id' => $company?->id ?? Company::factory(),
        ]);
    }
}
