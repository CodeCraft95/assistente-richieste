@props(['title'])

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }}</title>
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="bg-[#f6f7fc] font-sans text-[#161d39] antialiased selection:bg-indigo-200 selection:text-indigo-950 dark:bg-slate-950 dark:text-slate-100">
        <main class="mx-auto flex min-h-svh max-w-[1192px] flex-col justify-center px-4 py-8 sm:px-8 sm:py-12 lg:px-12">
            {{ $slot }}
        </main>
    </body>
</html>
