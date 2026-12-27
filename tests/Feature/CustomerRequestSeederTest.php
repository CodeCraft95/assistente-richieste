<?php

namespace Tests\Feature;

use App\Models\CustomerRequest;
use App\Models\User;
use Database\Seeders\CustomerRequestSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CustomerRequestSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_data_covers_all_work_types_and_statuses_without_creating_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseCount(CustomerRequest::class, 30);
        $this->assertDatabaseEmpty(User::class);
        foreach (['nuova', 'in_lavorazione', 'chiusa'] as $status) {
            $this->assertDatabaseHas(CustomerRequest::class, ['status' => $status]);
        }
        foreach (['sito_nuovo', 'modifica', 'e-commerce', 'altro'] as $workType) {
            $this->assertDatabaseHas(CustomerRequest::class, ['work_type' => $workType]);
        }
    }

    #[TestWith([DatabaseSeeder::class])]
    #[TestWith([CustomerRequestSeeder::class])]
    public function test_even_forced_seeding_cannot_create_demo_data_in_production(string $seeder): void
    {
        $this->assertDatabaseEmpty(CustomerRequest::class);
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', ['--class' => $seeder, '--force' => true, '--no-interaction' => true])
            ->expectsOutputToContain('Dati dimostrativi non consentiti in questo ambiente.')
            ->assertSuccessful();

        $this->assertDatabaseEmpty(CustomerRequest::class);
        $this->assertDatabaseEmpty(User::class);
    }
}
