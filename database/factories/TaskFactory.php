<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_name' => fake()->company(),
            'service_type' => fake()->randomElement(['Internet Dedicated', 'Broadband', 'Data Center']),
            'payment_term' => fake()->randomElement(['PERBULAN', 'OTC', 'TRIWULAN', 'PERSEMESTER', '1X BAYAR DI AKHIR TAHUN']),
            'province' => fake()->randomElement(['SUMSEL', 'BABEL', 'JAMBI', 'LAMPUNG', 'BENGKULU']),
            'level' => fake()->randomElement(['Easy', 'Normal', 'Hard']),
            'created_by' => User::factory()->state(['role' => 'sales']),
            'assigned_to' => User::factory()->state(['role' => 'collection']),
            'deadline' => now()->addDays(10)->toDateString(),
        ];
    }
}
