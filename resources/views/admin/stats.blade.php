@extends('layouts.admin')

@section('title', 'Статистика')

@php
    $money = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', ' ');
    $stars = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', '').' / 5';
    $t = $stats['total'];
@endphp

@section('content')
    <form method="get" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
        <label><span class="field-label">Заезд с</span><input type="date" name="date_from" value="{{ $period['date_from'] ?? '' }}"></label>
        <label><span class="field-label">Заезд по</span><input type="date" name="date_to" value="{{ $period['date_to'] ?? '' }}"></label>
        <button class="btn btn-primary">Показать</button>
        <a href="{{ route('admin.stats') }}" class="btn btn-ghost">За всё время</a>
    </form>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <div class="text-xs font-medium text-gray-500 uppercase">Брони</div>
            <div class="mt-2 text-3xl font-semibold">{{ $t['total'] }}</div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <span class="badge badge-ok">{{ $t['confirmed'] }} подтв.</span>
                <span class="badge badge-wait">{{ $t['pending'] }} ожид.</span>
                <span class="badge badge-off">{{ $t['cancelled'] }} отм.</span>
            </div>
        </div>
        <div class="card p-5">
            <div class="text-xs font-medium text-gray-500 uppercase">Выручка</div>
            <div class="mt-2 text-3xl font-semibold">{{ $money($t['revenue']) }}</div>
            <div class="mt-2 text-xs text-gray-500">подтверждённые брони</div>
        </div>
        <div class="card p-5">
            <div class="text-xs font-medium text-gray-500 uppercase">Средний чек</div>
            <div class="mt-2 text-3xl font-semibold">{{ $money($t['avg_check']) }}</div>
            <div class="mt-2 text-xs text-gray-500">выручка / подтверждённые брони</div>
        </div>
        <div class="card p-5">
            <div class="text-xs font-medium text-gray-500 uppercase">Средняя оценка</div>
            <div class="mt-2 text-3xl font-semibold">{{ $stars($t['rating']) }}</div>
            <div class="mt-2 text-xs text-gray-500">отзывов: {{ $t['reviews'] }} (опубликованные)</div>
        </div>
    </div>

    <section class="card overflow-x-auto">
        <h2 class="px-5 pt-4 font-semibold">По домикам</h2>
        <table class="mt-2 w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200">
                    <th class="px-5 py-2">Домик</th>
                    <th class="px-3 py-2">Брони</th>
                    <th class="px-3 py-2">Подтв.</th>
                    <th class="px-3 py-2">Средний чек</th>
                    <th class="px-3 py-2">Оценка</th>
                    <th class="px-5 py-2">Выручка</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stats['houses'] as $row)
                    <tr class="border-b border-gray-100">
                        <td class="px-5 py-3 font-medium">{{ $row['name'] }}</td>
                        <td class="px-3 py-3">{{ $row['total'] }}</td>
                        <td class="px-3 py-3">{{ $row['confirmed'] }}</td>
                        <td class="px-3 py-3">{{ $money($row['avg_check']) }}</td>
                        <td class="px-3 py-3">
                            {{ $stars($row['rating']) }}
                            @if ($row['reviews']) <span class="text-xs text-gray-500">({{ $row['reviews'] }})</span> @endif
                        </td>
                        <td class="min-w-48 px-5 py-3">
                            <div>{{ $money($row['revenue']) }}</div>
                            <div class="mt-1 h-1.5 rounded-full bg-gray-100">
                                <div class="h-1.5 rounded-full bg-sea-500"
                                     style="width: {{ $stats['maxRevenue'] > 0 ? round($row['revenue'] / $stats['maxRevenue'] * 100) : 0 }}%"></div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-6 text-gray-500">За выбранный период данных нет.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

@endsection
