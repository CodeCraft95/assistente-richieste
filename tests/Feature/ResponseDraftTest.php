<?php

namespace Tests\Feature;

use App\Contracts\DraftGenerator;
use App\Contracts\GeneratedDraft;
use App\Models\CustomerRequest;
use App\Models\ResponseDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class ResponseDraftTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withCookie(session()->getName(), session()->getId());
    }

    public function test_guests_cannot_see_generate_edit_or_approve_drafts(): void
    {
        $request = CustomerRequest::factory()->create();
        $draft = ResponseDraft::factory()->create();
        $url = route('panel.show', $draft->customerRequest);
        $this->mock(DraftGenerator::class)->shouldNotReceive('generate');

        $this->get($url)->assertRedirect('/login')->assertDontSee($draft->body);
        $this->post(route('panel.drafts.store', $request))->assertRedirect('/login');
        $this->patch($url.'/bozza', ['body' => 'Modifica', 'version' => 1])->assertRedirect('/login');
        $this->post($url.'/bozza/approva', ['body' => $draft->body, 'version' => 1])->assertRedirect('/login');

        $this->assertDatabaseCount(ResponseDraft::class, 1);
        $this->assertSame($draft->body, $draft->fresh()->body);
        $this->assertNull($draft->fresh()->approved_at);
    }

    public function test_the_panel_prepares_a_draft_locally_and_displays_all_four_fields(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create(['work_type' => 'altro', 'message' => 'Vorrei un negozio online.'])->refresh();
        $url = route('panel.show', $request);

        $this->get($url)->assertOk()->assertSeeText(['Generatore di prova', 'Prepara bozza'])
            ->assertDontSeeText('Approva')->assertDontSeeText('Copia testo approvato');

        $this->post($url.'/bozza')->assertRedirect($url.'#bozza')->assertSessionHasNoErrors();

        $draft = $request->responseDraft;
        $this->assertSame('e-commerce', $draft->suggested_work_type);
        $this->assertSame(1, $draft->version);
        $this->assertNull($draft->approved_at);
        $this->assertNull($draft->approved_by);
        $this->assertSame($request->getAttributes(), $request->fresh()->getAttributes());
        $this->get($url)->assertOk()->assertSeeText(['Generatore di prova', 'Da approvare', $draft->summary, 'E-commerce', ...$draft->questions, $draft->body, 'Salva bozza', 'Approva'])
            ->assertDontSeeText('Prepara bozza')->assertDontSeeText('Copia testo approvato');
        Http::assertNothingSent();
    }

    public function test_the_generator_only_receives_work_type_and_message_and_the_result_is_escaped(): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create();
        $generated = new GeneratedDraft('<b>Riassunto</b>', 'altro', ['<i>Domanda?</i>'], '</textarea><script>alert(1)</script>');
        $this->mock(DraftGenerator::class)->shouldReceive('generate')->once()
            ->with($request->work_type, $request->message)->andReturn($generated);

        $this->post(route('panel.drafts.store', $request))->assertRedirect();
        $this->assertSame($generated->questions, $request->responseDraft->questions);
        $this->assertSame($generated->body, $request->responseDraft->body);
        $this->get(route('panel.show', $request))->assertOk()
            ->assertSee([$generated->summary, $generated->questions[0], $generated->body])
            ->assertDontSee([$generated->summary, $generated->questions[0], $generated->body], false);
    }

    public function test_a_second_generation_never_overwrites_an_existing_draft(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->approved()->create()->refresh();
        $this->mock(DraftGenerator::class)->shouldNotReceive('generate');

        $this->post(route('panel.drafts.store', $draft->customerRequest))->assertRedirect();

        $this->assertDatabaseCount(ResponseDraft::class, 1);
        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());
    }

    public function test_generation_failure_preserves_the_request_and_allows_a_retry(): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create()->refresh();
        $url = route('panel.show', $request);
        $this->mock(DraftGenerator::class)->shouldReceive('generate')->once()->andThrow(new RuntimeException('Errore interno'));

        $this->post($url.'/bozza')->assertRedirect($url.'#bozza')->assertSessionHas('draft_error');

        $this->assertDatabaseCount(ResponseDraft::class, 0);
        $this->assertSame($request->getAttributes(), $request->fresh()->getAttributes());
        $this->get($url)->assertOk()->assertSeeText([$request->message, 'Non è stato possibile preparare la bozza.', 'Prepara bozza'])
            ->assertDontSeeText('Errore interno');
    }

    public function test_generation_failure_is_reported_without_the_customer_message(): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create(['message' => 'Dettaglio riservato del progetto']);
        Exceptions::fake();
        $this->mock(DraftGenerator::class)->shouldReceive('generate')->once()
            ->andThrow(new RuntimeException('Errore interno per '.$request->message));

        $this->post(route('panel.drafts.store', $request))
            ->assertRedirect(route('panel.show', $request).'#bozza')
            ->assertSessionHas('draft_error', 'Non è stato possibile preparare la bozza. La richiesta è intatta. Riprova.');

        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(function (RuntimeException $reported) use ($request): bool {
            return $reported->getMessage() === 'Generazione della bozza fallita (RuntimeException).'
                && ! str_contains((string) $reported, $request->message);
        });
    }

    #[DataProvider('invalidDrafts')]
    public function test_invalid_results_are_treated_as_generation_failures(GeneratedDraft $invalid): void
    {
        $this->actingAs(User::factory()->create());
        $request = CustomerRequest::factory()->create()->refresh();
        $this->mock(DraftGenerator::class)->shouldReceive('generate')->once()->andReturn($invalid);

        $this->post(route('panel.drafts.store', $request))->assertRedirect()
            ->assertSessionHas('draft_error', 'Non è stato possibile preparare la bozza. La richiesta è intatta. Riprova.');

        $this->assertDatabaseCount(ResponseDraft::class, 0);
        $this->assertSame($request->getAttributes(), $request->fresh()->getAttributes());
    }

    /** @return iterable<string, array{GeneratedDraft}> */
    public static function invalidDrafts(): iterable
    {
        $valid = ['summary' => 'Sintesi', 'suggestedWorkType' => 'altro', 'questions' => ['Quali obiettivi ha?'], 'body' => 'Buongiorno'];
        $cases = [
            'summary' => ['   ', "\u{00a0}", str_repeat('a', 501)],
            'suggestedWorkType' => ['', 'consulenza'],
            'questions' => [[], ['  '], ["\xFF"], [42], ['key' => 'Domanda?'], [str_repeat('a', 301)], array_fill(0, 7, 'Domanda?')],
            'body' => ["\n ", "\u{200B}", str_repeat('a', 5001), str_repeat('a', 5000).' '],
        ];

        foreach ($cases as $field => $values) {
            foreach ($values as $index => $value) {
                yield $field.' '.$index => [new GeneratedDraft(...[$field => $value] + $valid)];
            }
        }
    }

    public function test_approval_records_the_authenticated_reviewer_and_time_for_the_saved_text_only(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $this->actingAs($user);
        $draft = ResponseDraft::factory()->create(['body' => "Prima riga\nSeconda riga"]);
        $url = route('panel.show', $draft->customerRequest);

        $this->post($url.'/bozza/approva', [
            'version' => 1, 'body' => "Prima riga\r\nSeconda riga",
            'approved_by' => 999, 'approved_at' => '2000-01-01',
        ])->assertRedirect($url.'#bozza');

        $draft->refresh();
        $this->assertTrue($draft->approver->is($user));
        $this->assertTrue($draft->approved_at->isSameSecond(now()));
        $this->assertSame(2, $draft->version);
        $this->get($url)->assertOk()->assertSeeText(['Approvata da '.$user->name, $draft->body, 'Copia testo approvato'])
            ->assertDontSee('id="draft-approve"', false)->assertDontSee('testo-approvato');
        $this->get($url.'/bozza/testo-approvato')->assertNotFound();
    }

    public function test_a_second_approval_cannot_replace_the_original_reviewer_or_date(): void
    {
        $draft = ResponseDraft::factory()->approved()->create()->refresh();
        $this->actingAs(User::factory()->create());
        $this->travel(10)->minutes();

        $this->post(route('panel.drafts.approve', $draft->customerRequest), [
            'body' => $draft->body,
            'version' => $draft->version,
        ])->assertSessionHas('draft_error');

        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());
    }

    public function test_approval_requires_both_text_and_version(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->create();
        $url = route('panel.drafts.approve', $draft->customerRequest);

        $this->post($url, ['body' => $draft->body])->assertSessionHasErrors('version');
        $this->post($url, ['version' => $draft->version])->assertSessionHasErrors('body');

        $this->assertNull($draft->fresh()->approved_at);
    }

    public function test_approval_refuses_text_which_has_not_been_saved(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->create()->refresh();
        $url = route('panel.show', $draft->customerRequest);

        $this->post($url.'/bozza/approva', ['version' => 1, 'body' => 'Ancora da salvare'])
            ->assertRedirect($url.'#bozza')->assertSessionHasInput('body', 'Ancora da salvare');

        $this->get($url)->assertSeeText(['Salva le modifiche prima di approvare la bozza.', 'Ancora da salvare']);
        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());
    }

    public function test_approval_from_a_stale_tab_requires_rereading_even_within_the_same_second(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->create();
        $url = route('panel.show', $draft->customerRequest);
        $original = ['version' => $draft->version, 'body' => $draft->body];

        $this->get($url)->assertSeeText($draft->body);
        $this->patch($url.'/bozza', ['version' => 1, 'body' => 'Testo dalla seconda scheda'])->assertRedirect();
        $this->post($url.'/bozza/approva', $original)->assertRedirect($url.'#bozza')->assertSessionHas('draft_error');

        $this->get($url)->assertSeeText(['Rileggi il testo aggiornato', 'Testo dalla seconda scheda'])
            ->assertDontSeeText('Copia testo approvato');
        $draft->refresh();
        $this->assertSame(2, $draft->version);
        $this->assertNull($draft->approved_at);
        $this->assertNull($draft->approved_by);
        $this->assertSame('Testo dalla seconda scheda', $draft->body);

        $this->post($url.'/bozza/approva', ['version' => 1, 'body' => $draft->body])->assertSessionHas('draft_error');
        $this->assertNull($draft->fresh()->approved_at);
    }

    public function test_a_stale_edit_cannot_overwrite_the_current_draft_and_can_be_recovered(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->create(['version' => 2])->refresh();
        $url = route('panel.show', $draft->customerRequest);

        $this->patch($url.'/bozza', ['version' => 1, 'body' => 'Testo non salvato'])
            ->assertSessionHas('draft_error')->assertSessionHas('unsaved_body', 'Testo non salvato');

        $this->get($url)->assertSeeText(['Testo non salvato', $draft->body]);
        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());
    }

    public function test_an_edit_revokes_approval_but_saving_the_same_text_does_not(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->approved()->create()->refresh();
        $url = route('panel.show', $draft->customerRequest);

        $this->patch($url.'/bozza', ['version' => 1, 'body' => $draft->body])->assertRedirect();
        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());

        $this->patch($url.'/bozza', ['version' => 1, 'body' => 'Risposta rivista', 'approved_by' => $draft->approved_by, 'summary' => 'Altro'])
            ->assertRedirect($url.'#bozza');

        $this->get($url)->assertSeeText(['Da approvare', 'Risposta rivista', 'Approva', $draft->summary])
            ->assertDontSeeText('Copia testo approvato');
        $draft->refresh();
        $this->assertSame('Risposta rivista', $draft->body);
        $this->assertSame(2, $draft->version);
        $this->assertNull($draft->approved_by);
        $this->assertNull($draft->approved_at);
    }

    #[TestWith(['body', '   ', 'Scrivi il testo della risposta.'])]
    #[TestWith(['body', "\u{200B}", 'Scrivi il testo della risposta.'])]
    #[TestWith(['body', [], 'Scrivi il testo della risposta.'])]
    #[TestWith(['body', ['testo'], 'Inserisci un testo valido.'])]
    #[TestWith(['version', null, 'Ricarica la pagina'])]
    public function test_invalid_edits_leave_approved_drafts_in_place(string $field, mixed $invalid, string $error): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->approved()->create()->refresh();
        $url = route('panel.show', $draft->customerRequest);

        $this->patch($url.'/bozza', [$field => $invalid] + ['body' => 'Modifica', 'version' => 1])
            ->assertRedirect($url.'#bozza')->assertSessionHasErrors($field);

        $this->get($url)->assertOk()->assertSeeText($error);
        $this->assertSame($draft->getAttributes(), $draft->fresh()->getAttributes());
    }

    public function test_an_excessively_long_edit_is_preserved_for_correction(): void
    {
        $this->actingAs(User::factory()->create());
        $draft = ResponseDraft::factory()->create();
        $url = route('panel.show', $draft->customerRequest);
        $text = str_repeat('a', 5001);

        $this->patch($url.'/bozza', ['version' => 1, 'body' => $text])->assertSessionHasErrors('body');

        $this->get($url)->assertSeeText(['La risposta può contenere al massimo 5.000 caratteri.', $text]);
        $this->assertSame($draft->body, $draft->fresh()->body);
    }
}
