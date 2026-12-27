@props(['title'])

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · Area privata</title>
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-svh bg-[#f6f7fc] font-sans text-[#161d39] antialiased dark:bg-slate-950 dark:text-slate-100">
        <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto flex min-h-18 max-w-6xl items-center justify-between gap-5 px-4 sm:px-8">
                <a href="{{ route('panel.index') }}" class="flex shrink-0 items-center gap-2.5 text-lg font-semibold tracking-tight">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-6 stroke-indigo-600 dark:stroke-indigo-400" stroke-width="3.5">
                        <path d="M12 0v24M0 12h24M3.5 3.5l17 17m0-17-17 17"/>
                    </svg>
                    Area privata
                </a>
                <div class="flex min-w-0 items-center gap-5">
                    <span class="hidden truncate text-sm font-medium text-slate-600 sm:block dark:text-slate-300">{{ auth()->user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 px-4 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" type="submit">
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-4.5" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 4H5q-2 0-2 2v12q0 2 2 2h5m5-13 5 5-5 5M9 12h11"/>
                            </svg>
                            Esci
                        </button>
                    </form>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-12">
            {{ $slot }}
        </main>
    </body>
</html>
