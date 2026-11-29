@extends('layouts.admin')

@section('title', 'Календарь')

@php
    $dayNames = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    $query = fn ($date) => ['week' => $date->toDateString(), 'house_id' => $houseId ?: null];
    $now = now();
@endphp

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.calendar', $query($week['prev'])) }}" class="btn btn-ghost" aria-label="Предыдущая неделя">‹</a>
        <a href="{{ route('admin.calendar', ['house_id' => $houseId ?: null]) }}" class="btn btn-ghost">Сегодня</a>
        <a href="{{ route('admin.calendar', $query($week['next'])) }}" class="btn btn-ghost" aria-label="Следующая неделя">›</a>
    </div>
@endsection

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-lg font-medium">{{ $week['start']->translatedFormat('j F') }} — {{ $week['end']->translatedFormat('j F Y') }}</div>
            <div class="text-sm text-gray-500">Броней на неделе: {{ $week['count'] }}</div>
        </div>

        <form method="get" class="flex items-center gap-2 text-sm">
            <input type="hidden" name="week" value="{{ $week['start']->toDateString() }}">
            <select name="house_id" onchange="this.form.submit()">
                <option value="">Все домики</option>
                @foreach ($houses as $house)
                    <option value="{{ $house->id }}" @selected((string) $houseId === (string) $house->id)>{{ $house->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="flex items-center gap-4 text-xs text-gray-600">
            <span class="flex items-center gap-1.5"><i class="inline-block size-3 rounded bg-sea-600"></i>Подтверждена</span>
            <span class="flex items-center gap-1.5"><i class="inline-block size-3 rounded border border-dashed border-amber-500 bg-amber-100"></i>Ожидает</span>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="cal-body max-h-[70vh] overflow-auto" data-scroll-hour="8">
            <div class="grid min-w-[760px] grid-cols-[3.5rem_repeat(7,minmax(0,1fr))]">
                {{-- header --}}
                <div class="sticky top-0 z-20 border-b border-gray-200 bg-white"></div>
                @foreach ($week['days'] as $i => $day)
                    <div class="sticky top-0 z-20 border-b border-l border-gray-200 bg-white py-2 text-center">
                        <div class="text-xs text-gray-500 uppercase">{{ $dayNames[$i] }}</div>
                        <div class="mx-auto mt-0.5 flex size-8 items-center justify-center rounded-full text-base {{ $day['today'] ? 'bg-sea-700 font-semibold text-white' : '' }}">
                            {{ $day['date']->day }}
                        </div>
                    </div>
                @endforeach

                {{-- hours --}}
                <div class="relative" style="height: calc(var(--hour) * 24)">
                    @for ($h = 1; $h < 24; $h++)
                        <div class="absolute right-2 -translate-y-1/2 text-[11px] text-gray-400"
                             style="top: calc(var(--hour) * {{ $h }})">{{ sprintf('%02d:00', $h) }}</div>
                    @endfor
                </div>

                {{-- days --}}
                @foreach ($week['days'] as $day)
                    <div class="cal-day border-l border-gray-200">
                        @if ($day['today'])
                            <div class="absolute right-0 left-0 z-10 border-t-2 border-red-500"
                                 style="top: {{ ($now->hour * 60 + $now->minute) / 1440 * 100 }}%"></div>
                        @endif

                        @foreach ($day['segments'] as $seg)
                            @php
                                $b = $seg['booking'];
                                $confirmed = $b->status === \App\Enums\BookingStatus::Active;
                                $url = route('admin.bookings', ['house_id' => $b->house_id, 'date_from' => $day['date']->toDateString(), 'date_to' => $day['date']->toDateString()]);
                            @endphp
                            <a href="{{ $url }}"
                               class="cal-event {{ $confirmed ? 'bg-sea-600 text-white hover:bg-sea-700' : 'border border-dashed border-amber-500 bg-amber-100 text-amber-900 hover:bg-amber-200' }}"
                               style="top: {{ $seg['top'] }}%; height: {{ $seg['height'] }}%; left: calc({{ $seg['lane'] / $seg['lanes'] * 100 }}% + 1px); width: calc({{ 100 / $seg['lanes'] }}% - 3px)"
                               title="№{{ $b->id }} · {{ $b->house->name }} · {{ $b->user->name }} · {{ $b->time_start->format('d.m H:i') }}—{{ $b->time_end->format('d.m H:i') }}">
                                <div class="truncate font-semibold">{{ $b->house->name }}</div>
                                <div class="truncate opacity-90">{{ $seg['from']->format('H:i') }}—{{ $seg['to']->format('H:i') }}</div>
                                <div class="truncate opacity-90">{{ $b->user->name }}</div>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
