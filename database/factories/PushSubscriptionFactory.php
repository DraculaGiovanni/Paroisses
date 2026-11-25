<?php

namespace Database\Factories;

use App\Models\Paroisse;
use App\Models\PushSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PushSubscription>
 */
class PushSubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'device_id' => $this->faker->uuid(),
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$this->faker->unique()->regexify('[A-Za-z0-9_-]{40}'),
            'p256dh_key' => $this->faker->regexify('[A-Za-z0-9_-]{87}'),
            'auth_token' => $this->faker->regexify('[A-Za-z0-9_-]{22}'),
        ];
    }
}
