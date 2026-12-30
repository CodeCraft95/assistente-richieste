<?php

namespace Tests\Feature;

use App\Models\CustomerRequest;
use App\Models\ResponseDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PanelCustomerRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_cannot_list_read_or_modify_requests(): void
    {
        $request = CustomerRequest::factory()->create();
        $url = '/pannello/richieste/'.$request->id;

        $this->get('/pannello')->assertRedirect('/login')->assertDontSee($request->email);
        $this->get($url)->assertRedirect('/login')->assertDontSee($request->message);
        $this->patch($url.'/stato', ['status' => 'chiusa'])->assertRedirect('/login');
        $this->getJson($url)->assertUnauthorized()->assertDontSee($request->message);
        $this->patchJson($url.'/stato', ['status' => 'chiusa'])->assertUnauthorized();
        $this->delete($url)->assertRedirect('/login');
        $this->deleteJson($url)->assertUnauthorized();

        $this->assertSame('nuova', $request->fresh()->status);
    }

    public function test_the_list_shows_an_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/pannello')
            ->assertOk()->assertSeeText('Nessuna richiesta');
    }

    public function test_requests_are_ordered_by_date_then_id_and_paginated_by_fifteen(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());
        $latest = CustomerRequest::factory()->create(['created_at' => now()]);
        CustomerRequest::factory()->count(13)->create(['created_at' => now()->subDay()]);
        $oldest = CustomerRequest::factory()->create(['created_at' => now()->subDays(2)]);
        $sameTime = CustomerRequest::factory()->create(['created_at' => now()]);

        $this->get('/pannello')->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeTextInOrder([$sameTime->email, $latest->email])
            ->assertDontSeeText($oldest->email)
            ->assertSeeText('Pagina 1 di 2');

        $this->get('/pannello?page=2')->assertOk()->assertSeeText($oldest->email)->assertDontSeeText($latest->email);
    }

    public function test_filter_is_kept_on_subsequent_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $other = CustomerRequest::factory()->create();
        $oldest = CustomerRequest::factory()->create(['status' => 'chiusa', 'created_at' => now()->subDay()]);
        CustomerRequest::factory()->count(15)->create(['status' => 'chiusa']);

        $this->get('/pannello?stato=chiusa')->assertOk()
            ->assertDontSeeText($other->email)->assertDontSeeText($oldest->email)
            ->assertSee('stato=chiusa&page=2');
        $this->get('/pannello?stato=chiusa&page=2')->assertOk()
            ->assertSeeText($oldest->email)->assertDontSeeText($other->email);
    }

    #[TestWith(['stato=inesistente'])]
    #[TestWith(['stato='])]
    #[TestWith(['stato[]=chiusa'])]
    public function test_invalid_status_filter_shows_all_requests_without_errors(string $query): void
    {
        $this->actingAs(User::factory()->create());
        $new = CustomerRequest::factory()->create();
        $working = CustomerRequest::factory()->create(['status' => 'in_lavorazione']);
        $closed = CustomerRequest::factory()->create(['status' => 'chiusa']);

        $this->get('/pannello?'.$query)->assertOk()->assertSessionHasNoErrors()
            ->assertSeeText([$new->email, $working->email, $closed->email]);
    }

    public function test_details_include_contact_work_message_and_privacy_date_and_escape_user_input(): void
    {
        $request = CustomerRequest::factory()->create([
            'name' => '<b>Cliente</b>',
            'work_type' => 'sito_nuovo',
            'message' => '<script>alert(1)</script>',
            'privacy_accepted_at' => '2025-11-03 15:00:00',
        ]);
        $this->actingAs(User::factory()->create());

        $this->get('/pannello/richieste/'.$request->id)->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSeeText([$request->name, $request->email, 'Sito nuovo', $request->message, '03/11/2025', 'Nuova'])
            ->assertDontSee([$request->name, $request->message], false);
    }

    public function test_unknown_request_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())->get('/pannello/richieste/999')->assertNotFound();
    }

    #[TestWith(['nuova', 'in_lavorazione'])]
    #[TestWith(['in_lavorazione', 'chiusa'])]
    #[TestWith(['chiusa', 'nuova'])]
    public function test_an_authenticated_user_can_update_only_the_status(string $from, string $to): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create(['status' => $from]);
        $url = '/pannello/richieste/'.$request->id;

        $this->patch($url.'/stato', [
            'status' => $to, 'name' => 'Modificato', 'email' => 'other@example.test', 'message' => 'Sostituito',
        ])->assertRedirect($url)->assertSessionHasNoErrors();

        $this->assertDatabaseHas(CustomerRequest::class, [
            'id' => $request->id, 'status' => $to, 'name' => $request->name, 'email' => $request->email, 'message' => $request->message,
        ]);
        $this->get($url)->assertOk()->assertSeeText('Stato aggiornato.');
    }

    #[TestWith(['archiviata'])]
    #[TestWith([null])]
    #[TestWith([['chiusa']])]
    public function test_rejects_an_invalid_or_missing_status(mixed $status): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create();
        $url = '/pannello/richieste/'.$request->id;

        $this->from($url)->patch($url.'/stato', ['status' => $status])
            ->assertRedirect($url)->assertSessionHasErrors(['status' => 'Seleziona uno stato valido.']);

        $this->assertSame('nuova', $request->fresh()->status);
    }

    public function test_deleting_a_request_removes_its_draft_and_leaves_the_others(): void
    {
        $draft = ResponseDraft::factory()->approved()->create();
        $request = $draft->customerRequest;
        $otherDraft = ResponseDraft::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/pannello/richieste/'.$request->id)->assertOk()->assertSeeText('Elimina definitivamente');
        $this->delete('/pannello/richieste/'.$request->id)->assertRedirect('/pannello');
        $this->get('/pannello')->assertOk()
            ->assertSeeText('Richiesta eliminata.')->assertDontSeeText($request->email);

        $this->assertModelMissing($request);
        $this->assertModelMissing($draft);
        $this->assertModelExists($otherDraft);
        $this->assertModelExists($otherDraft->customerRequest);
    }

    public function test_a_request_without_a_draft_can_be_deleted(): void
    {
        $request = CustomerRequest::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete('/pannello/richieste/'.$request->id)->assertRedirect('/pannello');

        $this->assertModelMissing($request);
    }
}
