<?php

namespace Database\Factories;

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
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'lecturer',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Attach a deterministic 128-d face descriptor sample for biometric auth tests.
     */
    public function withFace(float $seed = 0.25): static
    {
        $vector = array_fill(0, 128, $seed);

        return $this->state(fn (array $attributes) => [
            'face_embedding' => $vector,
            'face_descriptor' => $vector,
            'face_registered_at' => now(),
        ]);
    }
}
