<?php

namespace Tests\Feature;

use App\Models\CustomerRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CustomerRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withCookie(session()->getName(), session()->getId());
    }

    public function test_guests_can_see_the_request_form_and_privacy_link(): void
    {
        $this->get('/richiesta')
            ->assertOk()
            ->assertSeeTextInOrder(['Nome', 'Email', 'Tipo di lavoro', 'Sito nuovo', 'Modifica', 'E-commerce', 'Altro', 'Messaggio'])
            ->assertSee('name="website"', false)
            ->assertSee('href="'.url('/privacy').'"', false)
            ->assertSeeText('Invia richiesta');
    }

    public function test_the_public_privacy_notice_is_clearly_marked_as_a_placeholder(): void
    {
        $this->get('/privacy')
            ->assertOk()
            ->assertSeeText('Informativa sulla privacy')
            ->assertSeeText('Testo segnaposto')
            ->assertSee('href="'.url('/richiesta').'"', false);
    }

    #[TestWith(['sito_nuovo'])]
    #[TestWith(['modifica'])]
    #[TestWith(['e-commerce'])]
    #[TestWith(['altro'])]
    public function test_valid_requests_are_saved_with_server_consent_time_and_confirmed(string $workType): void
    {
        $this->freezeTime();
        $data = $this->validData();
        $data['work_type'] = $workType;
        $data['status'] = 'chiusa';
        $data['privacy_accepted_at'] = '2000-01-01 00:00:00';

        $this->post('/richiesta', $data)
            ->assertRedirect('/richiesta')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount(CustomerRequest::class, 1);
        $this->assertDatabaseHas(CustomerRequest::class, [
            'name' => $data['name'],
            'email' => $data['email'],
            'work_type' => $workType,
            'status' => 'nuova',
            'message' => $data['message'],
            'privacy_accepted_at' => now(),
        ]);
        $this->get('/richiesta')->assertOk()->assertSeeText('Grazie! Abbiamo ricevuto la tua richiesta.');
    }

    public function test_long_valid_values_are_accepted(): void
    {
        $data = $this->validData();
        $data['name'] = str_repeat('a', 100);
        $data['email'] = str_repeat('a', 64).'@'.str_repeat('b.', 93).'org';
        $data['message'] = str_repeat('è', 5000);

        $this->post('/richiesta', $data)->assertRedirect('/richiesta')->assertSessionHasNoErrors();

        $this->assertDatabaseHas(CustomerRequest::class, ['email' => $data['email'], 'message' => $data['message']]);
    }

    public function test_required_errors_appear_in_italian_at_the_corresponding_fields(): void
    {
        $this->post('/richiesta')->assertRedirect('/richiesta')
            ->assertSessionHasErrors(['name', 'email', 'work_type', 'message', 'privacy']);

        $this->get('/richiesta')->assertOk()->assertSeeTextInOrder([
            'Nome', 'Inserisci il tuo nome.',
            'Email', 'Inserisci la tua email.',
            'Tipo di lavoro', 'Seleziona il tipo di lavoro.',
            'Messaggio', 'Scrivi un messaggio.',
            'informativa sulla privacy', 'Per inviare la richiesta devi dare il consenso al trattamento dei dati.',
        ]);
        $this->assertDatabaseEmpty(CustomerRequest::class);
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_fields_are_rejected_without_saving(string $field, mixed $value, string $error): void
    {
        $data = $this->validData();
        $data[$field] = $value;

        $this->post('/richiesta', $data)->assertRedirect('/richiesta')
            ->assertSessionHasErrors([$field => $error]);

        $this->get('/richiesta')->assertOk()->assertSeeText($error);
        $this->assertDatabaseEmpty(CustomerRequest::class);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidFields(): array
    {
        return [
            'name too long' => ['name', str_repeat('a', 101), 'Il nome può contenere al massimo 100 caratteri.'],
            'invalid email' => ['email', 'errata', 'Inserisci un indirizzo email valido.'],
            'email above valid byte length' => ['email', str_repeat('a', 64).'@'.str_repeat('b.', 93).'test', 'Inserisci un indirizzo email valido.'],
            'email too long' => ['email', str_repeat('a', 256), 'L’email può contenere al massimo 255 caratteri.'],
            'missing work type' => ['work_type', '', 'Seleziona il tipo di lavoro.'],
            'unknown work type' => ['work_type', 'logo', 'Seleziona uno dei tipi di lavoro disponibili.'],
            'message too long' => ['message', str_repeat('a', 5001), 'Il messaggio può contenere al massimo 5.000 caratteri.'],
            'consent declined' => ['privacy', '0', 'Per inviare la richiesta devi dare il consenso al trattamento dei dati.'],
            'invalid name format' => ['name', ['test'], 'Inserisci un nome valido.'],
            'invalid email format' => ['email', ['test'], 'Inserisci un indirizzo email valido.'],
            'invalid work type format' => ['work_type', ['altro'], 'Seleziona uno dei tipi di lavoro disponibili.'],
            'invalid message format' => ['message', ['test'], 'Inserisci un messaggio valido.'],
        ];
    }

    public function test_the_form_preserves_and_escapes_input_after_an_error(): void
    {
        $data = $this->validData();
        $data['name'] = '<b>Nome</b>';
        $data['email'] = 'email<nonvalida>';
        $data['message'] = '<script>alert(1)</script>';

        $this->post('/richiesta', $data)->assertSessionHasErrors('email');

        $this->get('/richiesta')->assertOk()
            ->assertSee([$data['name'], $data['email'], $data['message']])
            ->assertDontSee([$data['name'], $data['email'], $data['message']], false);
    }

    public function test_a_filled_honeypot_shows_the_same_confirmation_without_saving(): void
    {
        $data = $this->validData();
        $data['website'] = 'https://example.test';

        $this->post('/richiesta', $data)->assertRedirect('/richiesta')->assertSessionHasNoErrors();

        $this->get('/richiesta')->assertOk()->assertSeeText('Grazie! Abbiamo ricevuto la tua richiesta.');
        $this->assertDatabaseEmpty(CustomerRequest::class);
    }

    public function test_a_filled_honeypot_also_hides_validation_errors_from_bots(): void
    {
        $this->followingRedirects()->post('/richiesta', ['website' => 'spam'])
            ->assertOk()->assertSeeText('Grazie! Abbiamo ricevuto la tua richiesta.');

        $this->assertDatabaseEmpty(CustomerRequest::class);
    }

    public function test_the_sixth_attempt_per_ip_is_blocked_in_italian_and_the_limit_expires(): void
    {
        $this->freezeTime();
        $data = $this->validData();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/richiesta', $data)->assertRedirect('/richiesta')->assertSessionHasNoErrors();
        }

        $this->post('/richiesta', $data)->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertSeeText('Troppi tentativi. Attendi un minuto e riprova.')
            ->assertSee($data['message'])
            ->assertDontSeeText('Grazie! Abbiamo ricevuto la tua richiesta.');
        $this->assertDatabaseCount(CustomerRequest::class, 5);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post('/richiesta', $data)
            ->assertRedirect('/richiesta');
        $this->travel(61)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/richiesta', $data)
            ->assertRedirect('/richiesta');
        $this->assertDatabaseCount(CustomerRequest::class, 7);
    }

    /**
     * @return array{name: string, email: string, work_type: string, message: string, privacy: string}
     */
    private function validData(): array
    {
        $data = CustomerRequest::factory()->raw();
        unset($data['privacy_accepted_at']);
        $data['privacy'] = '1';

        return $data;
    }
}
