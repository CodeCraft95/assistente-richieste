<?php

namespace App\Http\Requests;

use App\Models\ResponseDraft;
use Illuminate\Foundation\Http\FormRequest;

class UpdateResponseDraft extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('body'))) {
            $this->merge(['body' => ResponseDraft::normalizeBody($this->input('body'))]);
        }
    }

    /** @return array{body: list<string>, version: list<string>} */
    public function rules(): array
    {
        return [
            'body' => [...ResponseDraft::TEXT_RULES, 'max:'.ResponseDraft::MAX_BODY_LENGTH],
            'version' => ['bail', 'required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'body.required' => 'Scrivi il testo della risposta.',
            'body.regex' => 'Scrivi il testo della risposta.',
            'body.string' => 'Inserisci un testo valido.',
            'body.max' => 'La risposta può contenere al massimo 5.000 caratteri.',
            'version.*' => 'Ricarica la pagina e rileggi la bozza prima di continuare.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('panel.show', $this->route('customerRequest')).'#bozza';
    }
}
