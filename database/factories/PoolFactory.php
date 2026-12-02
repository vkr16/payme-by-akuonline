<?php

namespace Database\Factories;

use App\Models\Pool;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pool>
 */
class PoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'slug' => Str::lower(Str::random(10)),
            'title' => fake()->sentence(3),
            'mode' => Pool::MODE_FREE,
            'auto_close' => true,
            'status' => 'active',
        ];
    }

    public function fixed(float $amount = 50000): static
    {
        return $this->state(fn () => ['mode' => Pool::MODE_FIXED, 'fixed_amount' => $amount]);
    }
}
