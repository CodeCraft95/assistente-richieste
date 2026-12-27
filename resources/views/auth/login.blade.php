<x-public-layout title="Accedi al pannello">
    <section class="mx-auto w-full max-w-[444px] rounded-3xl border border-[#e4e6f0] bg-white p-6 shadow-[0_12px_42px_-14px_rgba(27,39,94,0.12)] sm:p-10 dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-center gap-2 text-xs font-semibold tracking-[0.16em] text-[#4946dc] uppercase dark:text-indigo-300">
            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 stroke-current" stroke-width="3.5">
                <path d="M12 0v24M0 12h24M3.5 3.5l17 17m0-17-17 17"/>
            </svg>
            Area privata
        </div>
        <h1 class="mt-5 text-3xl font-semibold tracking-[-0.04em] sm:text-4xl">Pannello richieste</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Accedi con la tua email e la password.</p>

        @isset($retryAfter)
            <p role="alert" class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-950">
                Troppi tentativi di accesso. Riprova tra {{ $retryAfter }} {{ $retryAfter === 1 ? 'secondo' : 'secondi' }}.
            </p>
        @endisset

        @php
            $email = $email ?? old('email');
            $inputClass = 'mt-2 w-full rounded-xl border border-slate-300 bg-transparent px-4 py-3 focus:border-indigo-600 focus:ring-3 focus:ring-indigo-500/15 focus:outline-none aria-invalid:border-red-500 dark:border-slate-600';
        @endphp
        <form action="{{ route('login.store') }}" method="POST" class="mt-8 flex flex-col gap-6" novalidate>
            @csrf
            <div>
                <label for="email" class="text-[15px] font-semibold">Email</label>
                <input id="email" name="email" type="email" autocomplete="username" required value="{{ is_string($email) ? $email : '' }}"
                    class="{{ $inputClass }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p id="email-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="text-[15px] font-semibold">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                    class="{{ $inputClass }}" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p id="password-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="mt-1 flex min-h-13 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#5046e5] px-5 py-3 font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500">
                Accedi
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 12h16m-7-7 7 7-7 7"/>
                </svg>
            </button>
        </form>
    </section>
</x-public-layout>
