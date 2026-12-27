@use('App\Models\CustomerRequest')

<x-public-layout title="Invia una richiesta">
    <div class="mx-auto grid w-full max-w-xl items-center gap-7 lg:max-w-none lg:grid-cols-[1fr_1.35fr] lg:gap-14 xl:gap-24">
        <header class="relative px-1 lg:px-0">
            <div class="flex items-center gap-2 text-xs font-semibold tracking-[0.16em] text-[#4946dc] uppercase dark:text-indigo-300">
                <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 stroke-current" stroke-width="3.5">
                    <path d="M12 0v24M0 12h24M3.5 3.5l17 17m0-17-17 17"/>
                </svg>
                Contatti
            </div>
            <h1 class="mt-4 text-[clamp(2rem,8.7vw,3.2rem)] leading-[1.06] font-semibold tracking-[-0.055em] lg:mt-6 lg:text-[clamp(3.2rem,5.4vw,4.35rem)]">
                Parliamo del<br>
                tuo <span class="text-[#5046e5] dark:text-indigo-400">progetto.</span>
            </h1>
            <p class="mt-4 max-w-sm text-base leading-relaxed text-pretty text-slate-600 lg:mt-6 lg:text-lg dark:text-slate-300">
                Vuoi creare un sito o migliorare quello che hai? Raccontaci la tua idea, anche in poche righe.
            </p>
            @include('requests.illustration')
        </header>

        <div class="min-w-0 rounded-3xl border border-[#e4e6f0] bg-white p-5 shadow-[0_12px_42px_-14px_rgba(27,39,94,0.12)] sm:p-9 lg:p-8 xl:p-10 dark:border-slate-700 dark:bg-slate-900">
            @if (session('request_sent') && empty($rateLimited))
                <div role="status" class="flex flex-col items-center gap-6 py-10 text-center">
                    <svg aria-hidden="true" class="size-16 rounded-full bg-emerald-100 p-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m4 12 5 5L20 6"/>
                    </svg>
                    <h2 class="max-w-sm text-2xl font-semibold tracking-tight">Grazie! Abbiamo ricevuto la tua richiesta.</h2>
                    <a href="{{ route('requests.create') }}" class="font-medium text-indigo-700 underline underline-offset-4 dark:text-indigo-300">Invia un’altra richiesta</a>
                </div>
            @else
                @php
                    $fields = array_filter($submitted ?? old(), 'is_string');
                    $controlClass = 'w-full rounded-xl border border-slate-300 bg-transparent py-3 pr-4 text-base placeholder:text-slate-500 focus:border-indigo-600 focus:ring-3 focus:ring-indigo-500/15 focus:outline-none aria-invalid:border-red-500 dark:border-slate-600 dark:placeholder:text-slate-400';
                @endphp
                <form method="POST" action="{{ route('requests.store') }}" class="flex flex-col gap-5 sm:gap-6" novalidate>
                    @csrf
                    <div hidden>
                        <label for="website">Lascia vuoto questo campo</label>
                        <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    @if (! empty($rateLimited))
                        <p role="alert" class="rounded-xl bg-amber-50 p-4 font-medium text-amber-950">Troppi tentativi. Attendi un minuto e riprova.</p>
                    @endif

                    <div>
                        <label class="block text-[15px] font-semibold" for="name">Nome</label>
                        <div class="relative mt-2">
                            <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4.5 21a7.5 6 0 0 1 15 0"/>
                            </svg>
                            <input id="name" name="name" type="text" autocomplete="name" required maxlength="100"
                                value="{{ $fields['name'] ?? '' }}" placeholder="Il tuo nome" class="{{ $controlClass }} pl-12"
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        </div>
                        @error('name')
                            <p id="name-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-[15px] font-semibold" for="email">Email</label>
                        <div class="relative mt-2">
                            <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                                <rect x="2.5" y="4.5" width="19" height="15" rx="3"/>
                                <path d="m3 7 8 5.7q1 .7 2 0L21 7"/>
                            </svg>
                            <input id="email" name="email" type="email" autocomplete="email" required maxlength="255"
                                value="{{ $fields['email'] ?? '' }}" placeholder="nome@esempio.it" class="{{ $controlClass }} pl-12"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        </div>
                        @error('email')
                            <p id="email-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset @error('work_type') aria-invalid="true" aria-describedby="work-type-error" @enderror>
                        <legend class="text-[15px] font-semibold">Tipo di lavoro</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            @foreach (CustomerRequest::WORK_TYPES as $value => $label)
                                <label class="flex min-h-13 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-slate-300 px-1 py-3 text-sm font-medium transition-colors min-[360px]:max-sm:flex-row sm:min-h-21
                                    hover:border-indigo-400 has-checked:border-indigo-600 has-checked:bg-indigo-50 has-checked:text-indigo-700 has-checked:ring-1 has-checked:ring-indigo-600
                                    has-focus-visible:outline-2 has-focus-visible:outline-offset-3 has-focus-visible:outline-indigo-600
                                    dark:border-slate-600 dark:has-checked:border-indigo-400 dark:has-checked:bg-indigo-950 dark:has-checked:text-indigo-200">
                                    <input type="radio" name="work_type" value="{{ $value }}" required class="sr-only" @checked(($fields['work_type'] ?? null) === $value)>
                                    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 shrink-0 text-[#5046e5] sm:size-6 dark:text-indigo-300" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        @switch($value)
                                            @case('sito_nuovo')
                                                <rect x="2" y="3" width="20" height="18" rx="3"/>
                                                <path d="M2 8h20m-16-2.5h.01M9 5.5h.01M12 12v5m-2.5-2.5h5"/>
                                                @break
                                            @case('modifica')
                                                <path d="m15 5 4 4M3 21l4.8-1.2L20.5 7.1a2.8 2.8 0 0 0-4-4L3.9 15.8 3 21Z"/>
                                                @break
                                            @case('e-commerce')
                                                <path d="M5 7h14l2 12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2L5 7Zm3 3V6a4 4 0 0 1 8 0v4"/>
                                                @break
                                            @case('altro')
                                                <circle cx="12" cy="12" r="9.5"/>
                                                <path d="M8 12h.01M12 12h.01M16 12h.01" stroke-width="2.5"/>
                                        @endswitch
                                    </svg>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('work_type')
                            <p id="work-type-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label class="block text-[15px] font-semibold" for="message">Messaggio</label>
                        <textarea id="message" name="message" rows="4" required maxlength="5000" placeholder="Descrivi il tuo progetto…"
                            class="{{ $controlClass }} mt-2 block min-h-28 resize-y pl-4"
                            @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ $fields['message'] ?? '' }}</textarea>
                        @error('message')
                            <p id="message-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-start gap-3">
                            <input id="privacy" name="privacy" type="checkbox" value="1" required @checked(($fields['privacy'] ?? '') === '1')
                                class="mt-0.5 size-[18px] shrink-0 cursor-pointer accent-indigo-600 dark:scheme-dark"
                                @error('privacy') aria-invalid="true" aria-describedby="privacy-error" @enderror>
                            <label for="privacy" class="cursor-pointer text-sm leading-relaxed text-pretty text-slate-600 dark:text-slate-300">
                                Ho letto l’<a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-medium text-indigo-700 underline underline-offset-2 dark:text-indigo-300">informativa sulla privacy<span class="sr-only"> (si apre in una nuova scheda)</span></a>
                                e acconsento al trattamento dei dati.
                            </label>
                        </div>
                        @error('privacy')
                            <p id="privacy-error" role="alert" class="mt-1.5 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <button id="submit-request" type="submit" class="flex min-h-13 w-full cursor-pointer items-center justify-center gap-2.5 rounded-xl bg-[#5046e5] px-5 py-3 font-semibold text-white transition-colors hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600 active:bg-indigo-800 disabled:cursor-wait disabled:opacity-70">
                        <span aria-live="polite">Invia richiesta</span>
                        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21.5 2.5 2.6 10a.8.8 0 0 0 .1 1.5L10 14l2.5 7.3a.8.8 0 0 0 1.5.1L21.5 2.5ZM10 14 21.5 2.5"/>
                        </svg>
                    </button>
                </form>

                <script>
                    const submitButton = document.getElementById('submit-request');
                    const submitLabel = submitButton.querySelector('span');
                    const initialLabel = submitLabel.textContent;

                    submitButton.form.addEventListener('submit', (event) => {
                        if (submitButton.disabled) {
                            event.preventDefault();
                            return;
                        }

                        submitButton.disabled = true;
                        submitLabel.textContent = 'Invio in corso…';
                    });

                    window.addEventListener('pageshow', () => {
                        submitButton.disabled = false;
                        submitLabel.textContent = initialLabel;
                    });
                </script>
            @endif
        </div>
    </div>
</x-public-layout>
