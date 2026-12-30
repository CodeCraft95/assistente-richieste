@use('App\Models\CustomerRequest')
@use('Illuminate\Support\Str')

<x-panel-layout title="Richieste">
    <div class="mb-7 flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
        <h1 class="flex items-center gap-3 text-3xl font-semibold tracking-[-0.04em] sm:text-4xl">
            Richieste
            <span class="rounded-lg bg-indigo-100 px-2.5 py-1 text-base font-semibold tracking-normal text-indigo-700 dark:bg-indigo-400/15 dark:text-indigo-300">{{ $requests->total() }}</span>
        </h1>
        <nav aria-label="Filtra per stato" class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-200/70 p-1 sm:flex sm:w-fit dark:bg-slate-900">
            @foreach (['' => 'Tutte', ...CustomerRequest::STATUSES] as $value => $label)
                <a href="{{ route('panel.index', $value ? ['stato' => $value] : []) }}"
                    @if ($value === ($status ?? '')) aria-current="page" @endif
                    class="flex min-h-11 items-center justify-center rounded-xl px-3 text-sm font-medium text-slate-600 hover:text-indigo-700 aria-[current=page]:bg-white aria-[current=page]:font-semibold aria-[current=page]:text-indigo-700 aria-[current=page]:shadow-sm sm:px-4 dark:text-slate-300 dark:hover:text-white dark:aria-[current=page]:bg-slate-700 dark:aria-[current=page]:text-white">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    @if (session('request_deleted'))
        <p role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 font-medium text-emerald-900">Richiesta eliminata.</p>
    @endif

    @php($columns = 'md:grid md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_9rem_8rem_1.25rem] md:items-center md:gap-4 md:px-6')
    <section aria-label="Elenco richieste" class="md:overflow-hidden md:rounded-2xl md:border md:border-slate-200 md:bg-white md:shadow-sm dark:md:border-slate-800 dark:md:bg-slate-900">
        <div aria-hidden="true" class="{{ $columns }} hidden border-b border-slate-200 bg-slate-50 py-4 text-xs font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
            <span>Cliente</span>
            <span>Tipo di lavoro</span>
            <span>Stato</span>
            <span class="flex items-center gap-1.5">Ricevuta
                <svg viewBox="0 0 16 16" class="size-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 2v12m-5-5 5 5 5-5"/>
                </svg>
            </span>
        </div>
        <ul class="flex flex-col gap-3 md:gap-0 md:divide-y md:divide-slate-100 dark:md:divide-slate-800">
            @forelse ($requests as $customerRequest)
                @php($receivedAt = $customerRequest->created_at->timezone('Europe/Rome'))
                <li>
                    <a href="{{ route('panel.show', $customerRequest) }}"
                        class="{{ $columns }} group relative flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 hover:bg-indigo-50/60 focus-visible:-outline-offset-2 focus-visible:outline-indigo-600 md:rounded-none md:border-0 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800">
                        <div class="flex min-w-0 items-center gap-3 pr-6 md:pr-0">
                            <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-full bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-400/15 dark:text-indigo-300">
                                {{ Str::upper(Str::substr($customerRequest->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate font-semibold group-hover:text-indigo-700 dark:group-hover:text-indigo-300">{{ $customerRequest->name }}</h2>
                                <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $customerRequest->email }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-medium">{{ CustomerRequest::WORK_TYPES[$customerRequest->work_type] }}</p>
                        <x-request-status :status="$customerRequest->status" />
                        <time datetime="{{ $receivedAt->toIso8601String() }}" class="flex flex-wrap gap-x-2 text-sm text-slate-600 md:flex-col dark:text-slate-300">
                            {{ $receivedAt->format('d/m/Y') }}
                            <span class="text-slate-500 dark:text-slate-400">{{ $receivedAt->format('H:i') }}</span>
                        </time>
                        <svg aria-hidden="true" class="absolute top-7 right-4 size-5 text-slate-400 group-hover:text-indigo-500 md:static" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 6 6 6-6 6"/>
                        </svg>
                    </a>
                </li>
            @empty
                <li class="rounded-2xl bg-white px-5 py-16 text-center dark:bg-slate-900">
                    <h2 class="text-xl font-semibold">Nessuna richiesta</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        {{ $status ? 'Non ci sono richieste con questo stato.' : 'Le richieste inviate dal modulo compariranno qui.' }}
                    </p>
                </li>
            @endforelse
        </ul>
    </section>

    @if ($requests->hasPages() || $requests->currentPage() > 1)
        <nav aria-label="Pagine delle richieste" class="mt-6 flex items-center justify-between gap-2 text-sm font-medium">
            <div class="flex-1">
                @if ($requests->previousPageUrl())
                    <a rel="prev" href="{{ $requests->previousPageUrl() }}" class="inline-flex min-h-11 items-center text-indigo-700 hover:underline dark:text-indigo-300">Precedente</a>
                @endif
            </div>
            <span>Pagina {{ $requests->currentPage() }} di {{ $requests->lastPage() }}</span>
            <div class="flex-1 text-right">
                @if ($requests->nextPageUrl())
                    <a rel="next" href="{{ $requests->nextPageUrl() }}" class="inline-flex min-h-11 items-center text-indigo-700 hover:underline dark:text-indigo-300">Successiva</a>
                @endif
            </div>
        </nav>
    @endif
</x-panel-layout>
