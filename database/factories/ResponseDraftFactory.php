<?php

namespace Database\Factories;

use App\Models\CustomerRequest;
use App\Models\ResponseDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResponseDraft>
 */
class ResponseDraftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_request_id' => CustomerRequest::factory(),
            'summary' => 'Richiesta di un nuovo sito.',
            'suggested_work_type' => 'sito_nuovo',
            'questions' => ['Quali pagine vorrebbe includere?'],
            'body' => 'Buongiorno, grazie per averci scritto. Quali pagine vorrebbe includere?',
            'version' => 1,
        ];
    }

    public function approved(): static
    {
        return $this->state(['approved_by' => User::factory(), 'approved_at' => now()]);
    }
}
