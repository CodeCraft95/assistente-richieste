@use('App\Models\CustomerRequest')
@use('App\Models\ResponseDraft')

<section id="bozza" aria-labelledby="draft-title" class="mt-6 scroll-mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="draft-title" class="text-2xl font-semibold tracking-tight">Bozza di risposta</h2>
            <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-800 dark:bg-indigo-400/15 dark:text-indigo-200">Generatore di prova</span>
        </div>
        @if ($draft)
            @if ($draft->approved_at)
                <p class="text-sm font-medium wrap-anywhere text-emerald-800 dark:text-emerald-300">
                    Approvata da {{ $draft->approver->name }} il {{ $draft->approved_at->timezone('Europe/Rome')->format('d/m/Y · H:i') }}
                </p>
            @else
                <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-900 dark:bg-amber-400/15 dark:text-amber-200">Da approvare</span>
            @endif
        @endif
    </div>

    @if (session('draft_status'))
        <p role="status" class="mt-4 text-sm font-medium text-emerald-800 dark:text-emerald-300">{{ session('draft_status') }}</p>
    @endif
    @if (session('draft_error') || $errors->has('version'))
        <p role="alert" class="mt-4 font-medium text-red-700 dark:text-red-300">{{ session('draft_error') ?? $errors->first('version') }}</p>
    @endif
    @if (session()->has('unsaved_body'))
        <details class="mt-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-800">
            <summary class="cursor-pointer font-medium">Le tue modifiche non salvate</summary>
            <p class="mt-3 wrap-anywhere whitespace-pre-wrap">{{ session('unsaved_body') }}</p>
        </details>
    @endif

    @if (! $draft)
        <form action="{{ route('panel.drafts.store', $customerRequest) }}" method="POST" class="mt-4 flex flex-wrap items-center justify-between gap-5">
            @csrf
            <p class="max-w-xl leading-relaxed text-slate-600 dark:text-slate-300">
                Prepara un riassunto, le domande per il cliente e una risposta da rivedere. Nessun messaggio verrà inviato.
            </p>
            <button type="submit" class="min-h-12 w-full cursor-pointer rounded-xl bg-[#5046e5] px-5 py-3 font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500 sm:w-auto">
                Prepara bozza
            </button>
        </form>
    @else
        <div class="mt-6 grid items-start gap-7 border-t border-slate-200 pt-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.65fr)] lg:gap-10 dark:border-slate-700">
            <div class="space-y-5 leading-relaxed wrap-anywhere text-slate-700 dark:text-slate-200">
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-slate-100">Riassunto</h3>
                    <p class="mt-1">{{ $draft->summary }}</p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-slate-100">Tipo di lavoro suggerito</h3>
                    <p class="mt-1">{{ CustomerRequest::WORK_TYPES[$draft->suggested_work_type] }}</p>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-slate-100">Domande per il cliente</h3>
                    <ol class="mt-2 list-decimal space-y-2 pl-5 marker:font-semibold marker:text-indigo-600 dark:marker:text-indigo-300">
                        @foreach ($draft->questions as $question)
                            <li class="pl-1">{{ $question }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.drafts.update', $customerRequest) }}" class="min-w-0">
                @csrf
                <input type="hidden" name="version" value="{{ $draft->version }}">
                <label for="draft-body" class="block font-semibold">Testo della risposta</label>
                <textarea id="draft-body" name="body" rows="13" required maxlength="{{ ResponseDraft::MAX_BODY_LENGTH }}"
                    aria-describedby="draft-hint @error('body') draft-body-error @enderror" @error('body') aria-invalid="true" @enderror
                    class="mt-2 block w-full resize-y rounded-xl border border-slate-300 p-4 leading-relaxed focus:border-indigo-600 focus:ring-3 focus:ring-indigo-500/15 focus:outline-none dark:border-slate-600 dark:bg-slate-950">{{ is_string(old('body')) && old('version') == $draft->version ? old('body') : $draft->body }}</textarea>
                @error('body')
                    <p id="draft-body-error" role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
                <p id="draft-hint" class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                    {{ $draft->approved_at ? 'Se modifichi e salvi il testo, dovrai approvarlo di nuovo.' : 'Salva eventuali modifiche prima di approvare. Nessun messaggio verrà inviato.' }}
                </p>
                <div class="mt-5 grid gap-3 sm:flex sm:flex-wrap sm:justify-end">
                    <button id="draft-save" type="submit" name="_method" value="PATCH"
                        class="min-h-12 cursor-pointer rounded-xl border border-slate-300 px-5 py-3 font-semibold hover:bg-slate-50 disabled:cursor-default disabled:opacity-50 dark:border-slate-600 dark:hover:bg-slate-800">
                        Salva bozza
                    </button>
                    @if ($draft->approved_at)
                        <button id="draft-copy" type="button" class="min-h-12 cursor-pointer rounded-xl bg-[#5046e5] px-5 py-3 font-semibold text-white hover:bg-indigo-700">
                            Copia testo approvato
                        </button>
                    @else
                        <button id="draft-approve" type="submit" formaction="{{ route('panel.drafts.approve', $customerRequest) }}"
                            class="min-h-12 cursor-pointer rounded-xl bg-[#5046e5] px-5 py-3 font-semibold text-white hover:bg-indigo-700 disabled:cursor-default disabled:opacity-50">
                            Approva
                        </button>
                    @endif
                </div>
                @if ($draft->approved_at)
                    <p id="copy-result" role="status" class="mt-2 text-sm text-slate-600 dark:text-slate-300"></p>
                @endif
            </form>
        </div>

        <script>
            (() => {
                const savedBody = {{ Js::from($draft->body) }};
                const body = document.getElementById('draft-body');
                const save = document.getElementById('draft-save');
                const approve = document.getElementById('draft-approve');
                const copy = document.getElementById('draft-copy');
                const result = document.getElementById('copy-result');

                function updateActions() {
                    const changed = body.value !== savedBody;
                    save.disabled = !changed;
                    if (approve) {
                        approve.disabled = changed;
                    }
                    if (copy) {
                        copy.hidden = changed;
                        result.textContent = '';
                    }
                }

                body.addEventListener('input', updateActions);
                window.addEventListener('pageshow', updateActions);
                updateActions();

                copy?.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(savedBody);
                        result.textContent = 'Testo approvato copiato.';
                    } catch {
                        body.select();
                        result.textContent = 'Copia automatica non disponibile. Copia manualmente il testo selezionato.';
                    }
                });
            })();
        </script>
    @endif
</section>
