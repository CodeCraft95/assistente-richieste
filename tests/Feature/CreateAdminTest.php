<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_an_admin_with_a_hashed_twelve_character_password(): void
    {
        $password = Str::password(12);

        $this->createAdmin('Admin@example.test', $password, $password)
            ->doesntExpectOutputToContain($password)->assertSuccessful();

        $user = User::sole();
        $this->assertSame('admin@example.test', $user->email);
        $this->assertSame('Amministratore', $user->name);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_rejects_a_password_shorter_than_twelve_characters(): void
    {
        $password = Str::password(11);

        $this->createAdmin('admin@example.test', $password, $password)
            ->expectsOutputToContain('almeno 12 caratteri')->assertFailed();

        $this->assertDatabaseEmpty(User::class);
    }

    public function test_rejects_a_different_confirmation(): void
    {
        $this->createAdmin('admin@example.test', Str::password(), Str::password())
            ->expectsOutputToContain('Le password non coincidono.')->assertFailed();

        $this->assertDatabaseEmpty(User::class);
    }

    public function test_duplicate_email_does_not_replace_an_existing_password(): void
    {
        $user = User::factory()->create();
        $password = Str::password();

        $this->createAdmin(strtoupper($user->email), $password, $password)
            ->expectsOutputToContain('Email già in uso.')->assertFailed();

        $this->assertDatabaseCount(User::class, 1);
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_rejects_an_invalid_email(): void
    {
        $password = Str::password();

        $this->createAdmin('errata', $password, $password)->assertFailed();

        $this->assertDatabaseEmpty(User::class);
    }

    private function createAdmin(string $email, string $password, string $confirmation): PendingCommand
    {
        return $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Amministratore')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (almeno 12 caratteri)', $password)
            ->expectsQuestion('Conferma password', $confirmation);
    }
}
