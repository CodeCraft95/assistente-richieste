<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[RedirectToRoute('login')]
class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Inserisci la tua email.',
            'email.string' => 'Inserisci un indirizzo email valido.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'password.required' => 'Inserisci la password.',
            'password.string' => 'Inserisci una password valida.',
        ];
    }

    public function authenticate(): void
    {
        $ipKey = 'login:ip:'.$this->ip();
        $accountKey = 'login:account:'.hash('sha256', $this->validated('email').'|'.$this->ip());

        $retryAfter = max(
            RateLimiter::tooManyAttempts($ipKey, 20) ? RateLimiter::availableIn($ipKey) : 0,
            RateLimiter::tooManyAttempts($accountKey, 5) ? RateLimiter::availableIn($accountKey) : 0,
        );

        if ($retryAfter > 0) {
            throw new HttpResponseException(response()->view('auth.login', [
                'retryAfter' => $retryAfter,
                'email' => $this->validated('email'),
            ], 429, ['Retry-After' => $retryAfter]));
        }

        if (! Auth::attempt($this->validated())) {
            RateLimiter::hit($ipKey, 60);
            RateLimiter::hit($accountKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Email o password non corrette.',
            ])->redirectTo(route('login'));
        }

        RateLimiter::clear($accountKey);
    }
}
