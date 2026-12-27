<?php

namespace App\Http\Requests;

use App\Models\CustomerRequest;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

#[RedirectToRoute('requests.create')]
class StoreCustomerRequest extends FormRequest
{
    public function hasFilledHoneypot(): bool
    {
        return $this->filled('website');
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    public function rules(): array
    {
        if ($this->hasFilledHoneypot()) {
            return [];
        }

        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'max:255', 'email'],
            'work_type' => ['bail', 'required', 'string', Rule::in(array_keys(CustomerRequest::WORK_TYPES))],
            'message' => ['bail', 'required', 'string', 'max:5000'],
            'privacy' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Inserisci il tuo nome.',
            'name.string' => 'Inserisci un nome valido.',
            'name.max' => 'Il nome può contenere al massimo 100 caratteri.',
            'email.required' => 'Inserisci la tua email.',
            'email.string' => 'Inserisci un indirizzo email valido.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.max' => 'L’email può contenere al massimo 255 caratteri.',
            'work_type.required' => 'Seleziona il tipo di lavoro.',
            'work_type.string' => 'Seleziona uno dei tipi di lavoro disponibili.',
            'work_type.in' => 'Seleziona uno dei tipi di lavoro disponibili.',
            'message.required' => 'Scrivi un messaggio.',
            'message.string' => 'Inserisci un messaggio valido.',
            'message.max' => 'Il messaggio può contenere al massimo 5.000 caratteri.',
            'privacy.accepted' => 'Per inviare la richiesta devi dare il consenso al trattamento dei dati.',
        ];
    }
}
