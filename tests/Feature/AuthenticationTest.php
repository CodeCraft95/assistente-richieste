<?php

namespace Tests\Feature;

use App\Models\CustomerRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_is_public_but_registration_is_unavailable(): void
    {
        $this->get('/login')->assertOk()->assertSeeText(['Email', 'Password', 'Accedi']);
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->assertDatabaseEmpty(User::class);
    }

    public function test_login_regenerates_the_session_and_redirects_to_the_panel(): void
    {
        $password = Str::password();
        $user = User::factory()->create(['password' => $password]);
        $this->get('/login');
        $sessionId = session()->getId();

        $this->withCookie(session()->getName(), $sessionId)
            ->post('/login', ['email' => strtoupper($user->email), 'password' => $password])
            ->assertRedirect('/pannello');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->get('/login')->assertRedirect('/pannello');
    }

    public function test_missing_credentials_show_italian_errors(): void
    {
        $this->post('/login')->assertRedirect('/login')->assertSessionHasErrors([
            'email' => 'Inserisci la tua email.',
            'password' => 'Inserisci la password.',
        ]);
        $this->assertGuest();
    }

    public function test_login_returns_the_user_to_the_originally_requested_detail(): void
    {
        $password = Str::password();
        $user = User::factory()->create(['password' => $password]);
        $url = '/pannello/richieste/'.CustomerRequest::factory()->create()->id;
        $this->get($url)->assertRedirect('/login');

        $this->withCookie(session()->getName(), session()->getId())
            ->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertRedirect($url);

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_email_and_non_string_credentials_are_rejected_in_italian(): void
    {
        foreach (['errata', ['demo@example.test']] as $email) {
            $this->post('/login', ['email' => $email, 'password' => ['test']])
                ->assertRedirect('/login')->assertSessionHasErrors([
                    'email' => 'Inserisci un indirizzo email valido.',
                    'password' => 'Inserisci una password valida.',
                ]);
            $this->assertGuest();
        }
    }

    public function test_wrong_password_and_unknown_email_show_the_same_error_without_storing_the_password(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, 'sconosciuto@example.test'] as $email) {
            $this->from('/login')->post('/login', ['email' => $email, 'password' => Str::password()])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['email' => 'Email o password non corrette.'])
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();
        }
    }

    public function test_five_failures_block_even_correct_credentials_for_the_same_email_and_ip_for_one_minute(): void
    {
        $this->freezeTime();
        $password = Str::password();
        $user = User::factory()->create(['password' => $password]);
        $credentials = ['email' => $user->email, 'password' => $password];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => strtoupper($user->email), 'password' => Str::password()])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', $credentials)->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')->assertSeeText('Troppi tentativi di accesso.');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', $credentials)->assertRedirect('/pannello');
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_clears_the_email_and_ip_counter(): void
    {
        $password = Str::password();
        $user = User::factory()->create(['password' => $password]);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => Str::password()])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/pannello');
        $this->post('/logout')->assertRedirect('/login');

        for ($i = 0; $i < 2; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => Str::password()])->assertSessionHasErrors('email');
        }
    }

    public function test_twenty_failures_across_different_emails_block_only_that_ip_for_one_minute(): void
    {
        $this->freezeTime();
        $password = Str::password();
        $user = User::factory()->create(['password' => $password]);
        $credentials = ['email' => $user->email, 'password' => $password];

        for ($i = 0; $i < 19; $i++) {
            $this->post('/login', ['email' => "test{$i}@example.test", 'password' => Str::password()])
                ->assertSessionHasErrors(['email' => 'Email o password non corrette.']);
        }

        $this->travel(10)->seconds();
        $this->post('/login', ['email' => 'ultimo@example.test', 'password' => Str::password()])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'ultimo@example.test', 'password' => Str::password()])
            ->assertTooManyRequests()->assertHeader('Retry-After', '50');

        $this->post('/login', $credentials)->assertTooManyRequests()
            ->assertHeader('Retry-After', '50')->assertSeeText('Troppi tentativi di accesso.');
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post('/login', $credentials)->assertRedirect('/pannello');
        $this->post('/logout');
        $this->travel(51)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/login', $credentials)->assertRedirect('/pannello');
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_the_session_and_prevents_further_access(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['private_data' => 'test']);
        $sessionId = session()->getId();
        $token = session()->token();

        $this->withCookie(session()->getName(), $sessionId)->post('/logout')
            ->assertRedirect('/login')->assertSessionMissing('private_data');

        $this->assertGuest();
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->get('/pannello')->assertRedirect('/login');
    }
}
