@use('App\Models\CustomerRequest')

<x-panel-layout title="Richiesta #{{ $customerRequest->id }}">
    <a href="{{ route('panel.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300">
        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 12H4m7-7-7 7 7 7"/>
        </svg>
        Tutte le richieste
    </a>
    <div class="mt-3 mb-7 flex flex-wrap items-center gap-4">
        <h1 class="text-3xl font-semibold tracking-[-0.04em] sm:text-4xl">Richiesta #{{ $customerRequest->id }}</h1>
        <x-request-status :status="$customerRequest->status" />
    </div>

    @if (session('status_updated'))
        <p role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 font-medium text-emerald-900">Stato aggiornato.</p>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-7">
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-2xl font-semibold tracking-tight wrap-anywhere">{{ $customerRequest->name }}</h2>
            <p class="mt-1 wrap-anywhere text-slate-600 dark:text-slate-300">{{ $customerRequest->email }}</p>
            <dl class="my-7 grid gap-5 border-y border-slate-200 py-6 sm:grid-cols-2 dark:border-slate-700">
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">Tipo di lavoro</dt>
                    <dd class="mt-1 font-semibold">{{ CustomerRequest::WORK_TYPES[$customerRequest->work_type] }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">Ricevuta il</dt>
                    <dd class="mt-1 font-semibold">{{ $customerRequest->created_at->timezone('Europe/Rome')->format('d/m/Y · H:i') }}</dd>
                </div>
            </dl>
            <h3 class="font-semibold">Messaggio</h3>
            <p class="mt-3 leading-relaxed wrap-anywhere whitespace-pre-wrap text-slate-700 dark:text-slate-200">{{ $customerRequest->message }}</p>
            <p class="mt-8 border-t border-slate-200 pt-5 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                Consenso privacy registrato il {{ $customerRequest->privacy_accepted_at->timezone('Europe/Rome')->format('d/m/Y · H:i') }}
            </p>
        </article>

        <form action="{{ route('panel.update', $customerRequest) }}" method="POST" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 dark:border-slate-800 dark:bg-slate-900">
            @csrf
            @method('PATCH')
            <label for="status" class="block text-lg font-semibold">Stato della richiesta</label>
            <select id="status" name="status" class="mt-4 min-h-12 w-full rounded-xl border border-slate-300 px-3 focus:border-indigo-600 focus:ring-3 focus:ring-indigo-500/15 focus:outline-none dark:border-slate-600 dark:bg-slate-900 dark:scheme-dark"
                @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                @foreach (CustomerRequest::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($customerRequest->status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')
                <p id="status-error" role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            <button type="submit" class="mt-5 min-h-12 w-full cursor-pointer rounded-xl bg-[#5046e5] px-4 py-3 font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-500">
                Salva stato
            </button>
        </form>
    </div>

    @include('panel.requests.draft', ['draft' => $customerRequest->responseDraft])

    <details class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
        <summary class="cursor-pointer font-semibold text-red-700 dark:text-red-300">Elimina richiesta</summary>
        <form action="{{ route('panel.destroy', $customerRequest) }}" method="POST" class="mt-4 flex flex-wrap items-center justify-between gap-5">
            @csrf
            @method('DELETE')
            <p class="max-w-xl leading-relaxed text-slate-600 dark:text-slate-300">
                Verranno eliminati i dati del cliente, il messaggio e l’eventuale bozza. L’operazione non si può annullare.
            </p>
            <button type="submit" class="min-h-12 w-full cursor-pointer rounded-xl bg-red-700 px-5 py-3 font-semibold text-white hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-red-600 sm:w-auto">
                Elimina definitivamente
            </button>
        </form>
    </details>
</x-panel-layout>
