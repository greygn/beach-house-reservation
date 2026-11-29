<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Пляжные домики')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-sand-100 font-sans text-ink">
    <header class="sticky top-0 z-20 border-b border-sand-200 bg-sand-50">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('houses') }}" class="mr-auto text-lg font-semibold tracking-tight text-sea-800">Пляжные домики</a>

            @php
                $link = fn ($active) => 'rounded-full px-3 py-1 text-sm transition '.($active ? 'bg-sea-100 font-medium text-sea-800' : 'hover:bg-sea-50');
            @endphp

            <nav class="flex flex-wrap items-center gap-1">
                <a href="{{ route('houses') }}" class="{{ $link(request()->routeIs('houses*')) }}">Домики</a>
                @auth
                    <a href="{{ route('bookings') }}" class="{{ $link(request()->routeIs('bookings*')) }}">Мои брони</a>
                    @if (auth()->user()->is_staff)
                        <a href="{{ route('staff') }}" class="{{ $link(request()->routeIs('staff')) }}">Мои смены</a>
                    @endif
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.stats') }}" class="{{ $link(false) }}">Администрирование</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <span class="text-sm text-ink/60">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost !py-1">Выйти</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost !py-1">Войти</a>
                    <a href="{{ route('register') }}" class="btn btn-primary !py-1">Регистрация</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        <p id="page-error" class="alert alert-error mb-4 hidden"></p>
        @yield('content')
    </main>
</body>
</html>
