<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Signature('admin:create')]
#[Description('Crea un amministratore per il pannello delle richieste')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $validator = Validator::make([
            'name' => trim((string) $this->ask('Nome')),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password (almeno 12 caratteri)', false),
            'password_confirmation' => $this->secret('Conferma password', false),
        ], [
            'name' => ['required', 'max:255'],
            'email' => ['bail', 'required', 'email', Rule::unique(User::class)],
            'password' => ['bail', 'required', 'min:12', 'confirmed'],
        ], [
            'name.required' => 'Inserisci il nome.',
            'name.max' => 'Il nome può contenere al massimo 255 caratteri.',
            'email.required' => 'Inserisci l’email.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.unique' => 'Email già in uso.',
            'password.required' => 'Inserisci la password.',
            'password.min' => 'La password deve contenere almeno 12 caratteri.',
            'password.confirmed' => 'Le password non coincidono.',
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $data = $validator->validated();
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        $this->info('Amministratore creato.');

        return self::SUCCESS;
    }
}
