<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ship CMMS') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased">
    <div class="min-h-full lg:flex">
        <aside class="hidden w-64 shrink-0 border-r border-slate-200 bg-slate-900 text-slate-100 lg:block">
            <div class="px-6 py-5">
                <p class="text-xs uppercase tracking-widest text-emerald-300">MNA4003</p>
                <p class="mt-1 text-lg font-semibold leading-tight">Ship CMMS</p>
                <p class="text-xs text-slate-400">S75213 · Synthetic scenario</p>
            </div>
            @include('partials.navigation')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Ship maintenance control</p>
                    <h1 class="text-lg font-semibold text-slate-900">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->role->label() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Sign out
                        </button>
                    </form>
                </div>
            </header>

            <nav class="border-b border-slate-200 bg-white px-4 py-2 lg:hidden">
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    @include('partials.navigation', ['mobile' => true])
                </div>
            </nav>

            <main class="flex-1 px-4 py-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                        <p class="font-semibold">Please correct the following:</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-xs text-slate-500 lg:px-8">
                Synthetic teaching data only. PostgreSQL-backed Laravel CMMS demonstration for MNA4003.
            </footer>
        </div>
    </div>
</body>
</html>
