<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Администрирование')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-gray-900">
    @php
        $groups = [
            'Обзор' => ['admin.stats' => 'Статистика', 'admin.calendar' => 'Календарь'],
            'Операции' => ['admin.bookings' => 'Брони', 'admin.reviews' => 'Отзывы'],
            'Каталог' => [
                'admin.houses' => 'Домики',
                'admin.house-types' => 'Типы домиков',
                'admin.addons' => 'Аддоны',
                'admin.services' => 'Услуги',
            ],
            'Люди' => ['admin.staff' => 'Сотрудники', 'admin.users' => 'Пользователи'],
        ];
    @endphp

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="bg-sea-900 text-sea-100 md:sticky md:top-0 md:h-screen md:w-60 md:shrink-0 md:overflow-y-auto">
            <div class="flex items-center justify-between px-5 py-4 md:block">
                <div class="text-base font-semibold text-white">Пляжные домики</div>
            </div>

            <nav class="flex flex-wrap gap-x-5 gap-y-3 px-5 pb-4 md:block md:space-y-5 md:px-3">
                @foreach ($groups as $title => $items)
                    <div>
                        <div class="mb-1 px-2 text-[11px] font-semibold tracking-wider text-sea-300/70 uppercase">{{ $title }}</div>
                        @foreach ($items as $name => $label)
                            <a href="{{ route($name) }}"
                               class="block rounded-lg px-2 py-1.5 text-sm transition {{ request()->routeIs($name) ? 'bg-white/15 font-medium text-white' : 'text-sea-100 hover:bg-white/10' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <div class="border-t border-white/10 pt-3 md:mt-2">
                    <a href="{{ route('houses') }}" class="block rounded-lg px-2 py-1.5 text-sm text-sea-100 hover:bg-white/10">← На сайт</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="w-full rounded-lg px-2 py-1.5 text-left text-sm text-sea-100 hover:bg-white/10">Выйти</button>
                    </form>
                </div>
            </nav>
        </aside>

        <main class="min-w-0 flex-1 px-4 py-6 md:px-10 md:py-8">
            <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold tracking-tight">@yield('title')</h1>
                @yield('actions')
            </header>
            <p id="page-error" class="alert alert-error mb-4 hidden"></p>
            @yield('content')
        </main>
    </div>
</body>
</html>
