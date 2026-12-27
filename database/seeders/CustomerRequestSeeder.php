<?php

namespace Database\Seeders;

use App\Models\CustomerRequest;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class CustomerRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Dati dimostrativi non consentiti in questo ambiente.');

            return;
        }

        $messages = [
            'sito_nuovo' => 'Vorrei un sito per il mio studio, con una pagina per i servizi e una per i contatti.',
            'modifica' => 'Vorrei aggiornare le foto e rendere il menu più facile da usare sul telefono.',
            'e-commerce' => 'Vorrei vendere i miei prodotti online e gestire le spese di spedizione.',
            'altro' => 'Mi piacerebbe capire come organizzare i contenuti del mio progetto.',
        ];
        $statuses = array_keys(CustomerRequest::STATUSES);

        CustomerRequest::factory()->count(30)->sequence(function (Sequence $sequence) use ($messages, $statuses): array {
            $workType = array_keys($messages)[$sequence->index % count($messages)];
            $date = now()->subHours($sequence->index * 5);

            return [
                'name' => fake('it_IT')->firstName().' '.fake('it_IT')->lastName(),
                'email' => 'cliente'.($sequence->index + 1).'@example.test',
                'work_type' => $workType,
                'message' => $messages[$workType],
                'status' => $statuses[$sequence->index % count($statuses)],
                'privacy_accepted_at' => $date,
                'created_at' => $date,
                'updated_at' => $date,
            ];
        })->create();
    }
}
