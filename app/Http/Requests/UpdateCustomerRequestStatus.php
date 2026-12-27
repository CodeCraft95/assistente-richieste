<?php

namespace App\Http\Requests;

use App\Models\CustomerRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class UpdateCustomerRequestStatus extends FormRequest
{
    /**
     * @return array{status: list<string|In>}
     */
    public function rules(): array
    {
        return [
            'status' => ['bail', 'required', 'string', Rule::in(array_keys(CustomerRequest::STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Seleziona uno stato valido.',
            'status.string' => 'Seleziona uno stato valido.',
            'status.in' => 'Seleziona uno stato valido.',
        ];
    }
}
