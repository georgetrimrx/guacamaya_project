<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CallFactory extends Factory
{
    public function definition(): array
    {
        $startedAt = $this->faker->dateTimeBetween('-6 months', 'now');
        $duration = $this->faker->numberBetween(0, 3600);
        $endedAt = (clone $startedAt)->modify("+{$duration} seconds");

        return [
            'caller_name' => $this->faker->name(),
            'caller_phone' => $this->faker->e164PhoneNumber(),
            'receiver_name' => $this->faker->name(),
            'receiver_phone' => $this->faker->e164PhoneNumber(),
            'direction' => $this->faker->randomElement(['inbound', 'outbound']),
            'status' => $this->faker->randomElement(['completed', 'missed', 'voicemail', 'failed', 'busy']),
            'duration' => $duration,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'notes' => $this->faker->optional(0.7)->paragraph(),
            'recording_url' => $this->faker->optional(0.5)->url(),
            'agent_id' => User::factory(),
            'tags' => json_encode($this->faker->randomElements(
                ['urgent', 'follow-up', 'support', 'sales', 'billing', 'technical', 'complaint', 'feedback'],
                $this->faker->numberBetween(0, 4)
            )),
            'cost' => $this->faker->randomFloat(4, 0.0010, 5.0000),
        ];
    }
}
