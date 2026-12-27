<?php

namespace App\Http\Controllers\Panel;

use App\Contracts\DraftGenerator;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateResponseDraft;
use App\Models\CustomerRequest;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Throwable;

class ResponseDraftController extends Controller
{
    public function store(CustomerRequest $customerRequest, DraftGenerator $generator): RedirectResponse
    {
        $redirect = to_route('panel.show', $customerRequest)->withFragment('bozza');
        if ($customerRequest->responseDraft()->exists()) {
            return $redirect;
        }

        try {
            $generated = $generator->generate($customerRequest->work_type, $customerRequest->message);
            $attributes = $generated->validatedAttributes();
        } catch (Throwable $exception) {
            report(new RuntimeException('Generazione della bozza fallita ('.$exception::class.').'));

            return $redirect->with('draft_error', 'Non è stato possibile preparare la bozza. La richiesta è intatta. Riprova.');
        }

        $customerRequest->responseDraft()->firstOrCreate([], $attributes);

        return $redirect;
    }

    public function update(UpdateResponseDraft $request, CustomerRequest $customerRequest): RedirectResponse
    {
        $draft = $customerRequest->responseDraft()->firstOrFail();
        $version = $request->integer('version');
        $body = $request->validated('body');

        if ($draft->version !== $version) {
            return $this->conflict($customerRequest, $body);
        }

        if ($draft->body !== $body) {
            $saved = $customerRequest->responseDraft()->where('version', $version)->update([
                'body' => $body,
                'version' => $version + 1,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            if (! $saved) {
                return $this->conflict($customerRequest, $body);
            }
        }

        return to_route('panel.show', $customerRequest)->withFragment('bozza')->with('draft_status', 'Bozza salvata.');
    }

    public function approve(UpdateResponseDraft $request, CustomerRequest $customerRequest): RedirectResponse
    {
        $draft = $customerRequest->responseDraft()->firstOrFail();
        $version = $request->integer('version');
        $body = $request->validated('body');

        if ($draft->version !== $version || $draft->approved_at !== null) {
            return $this->conflict($customerRequest);
        }

        if ($draft->body !== $body) {
            return to_route('panel.show', $customerRequest)->withFragment('bozza')
                ->withInput($request->only('body', 'version'))
                ->with('draft_error', 'Salva le modifiche prima di approvare la bozza.');
        }

        $approved = $customerRequest->responseDraft()->where('version', $version)
            ->whereNull('approved_at')->where('body', $body)->update([
                'approved_by' => $request->user()->getKey(),
                'approved_at' => now(),
                'version' => $version + 1,
            ]);

        if (! $approved) {
            return $this->conflict($customerRequest);
        }

        return to_route('panel.show', $customerRequest)->withFragment('bozza')->with('draft_status', 'Bozza approvata.');
    }

    private function conflict(CustomerRequest $customerRequest, ?string $unsavedBody = null): RedirectResponse
    {
        return to_route('panel.show', $customerRequest)->withFragment('bozza')
            ->with('draft_error', 'La bozza è cambiata. Rileggi il testo aggiornato prima di continuare.')
            ->with('unsaved_body', $unsavedBody);
    }
}
