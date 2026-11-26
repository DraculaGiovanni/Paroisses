<?php

namespace Database\Factories;

use App\Models\ConversationMessage;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConversationMessage>
 */
class ConversationMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'fidele_id' => User::factory()->fidele(),
            'sens' => ConversationMessage::SENS_FIDELE,
            'type' => 'texte',
            'corps' => fake()->sentence(),
        ];
    }

    public function duCure(): static
    {
        return $this->state(fn (): array => ['sens' => ConversationMessage::SENS_CURE]);
    }
}
