@extends('layouts.admin')

@section('title', 'Брони')

@php
    use App\Enums\BookingStatus;
    $badge = fn ($s) => match ($s) {
        BookingStatus::Active => 'badge-ok',
        BookingStatus::Pending => 'badge-wait',
        BookingStatus::Cancelled => 'badge-off',
    };
@endphp

@section('actions')
    <a href="{{ route('admin.calendar') }}" class="btn btn-ghost">Открыть календарь</a>
@endsection

@section('content')
    <form method="get" class="card mb-5 flex flex-wrap items-end gap-3 p-4 text-sm">
        <label><span class="field-label">Домик</span>
            <select name="house_id">
                <option value="">Все</option>
                @foreach ($houses as $house)
                    <option value="{{ $house->id }}" @selected((string) ($filters['house_id'] ?? '') === (string) $house->id)>{{ $house->name }}</option>
                @endforeach
            </select>
        </label>
        <label><span class="field-label">С</span><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
        <label><span class="field-label">По</span><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
        <label><span class="field-label">Статус</span>
            <select name="status">
                <option value="">Все</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary">Показать</button>
        <a href="{{ route('admin.bookings') }}" class="btn btn-ghost">Сбросить</a>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-gray-200">
                    <th class="px-4 py-3">№</th>
                    <th class="px-3 py-3">Домик</th>
                    <th class="px-3 py-3">Гость</th>
                    <th class="px-3 py-3">Период</th>
                    <th class="px-3 py-3">Гостей</th>
                    <th class="px-3 py-3">Аддоны</th>
                    <th class="px-3 py-3">Услуги и сотрудники</th>
                    <th class="px-3 py-3">Сумма</th>
                    <th class="px-3 py-3">Статус</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    @php
                        $plan = $plans[$booking->id] ?? null;
                        $pending = $booking->status === BookingStatus::Pending;
                    @endphp
                    <tr class="border-b border-gray-100 align-top">
                        <td class="px-4 py-3 text-gray-500">{{ $booking->id }}</td>
                        <td class="px-3 py-3 font-medium">{{ $booking->house->name }}</td>
                        <td class="px-3 py-3">{{ $booking->user->name }}<br><span class="text-gray-500">{{ $booking->user->phone }}</span></td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ $booking->time_start->format('d.m.Y H:i') }}<br><span class="text-gray-500">{{ $booking->time_end->format('d.m.Y H:i') }}</span></td>
                        <td class="px-3 py-3">{{ $booking->guests }}</td>
                        <td class="px-3 py-3">{{ $booking->addons->map(fn ($a) => $a->addon_name.' × '.$a->pivot->quantity)->join(', ') ?: '—' }}</td>
                        <td class="min-w-64 px-3 py-3">
                            @forelse ($booking->services as $slot)
                                <div class="mb-1.5">
                                    <div class="whitespace-nowrap">
                                        <span class="font-medium">{{ $slot->service->name }}</span>
                                        <span class="text-gray-500">{{ $slot->time_start->format('d.m H:i') }}—{{ $slot->time_end->format('H:i') }}</span>
                                    </div>
                                    @if ($plan)
                                        @php $options = $plan['slots'][$slot->id]; @endphp
                                        @if ($options->isEmpty())
                                            <div class="text-xs font-medium text-red-700">нет сотрудников на смене</div>
                                        @else
                                            <select form="approve-{{ $booking->id }}" name="assignments[{{ $slot->id }}]" required class="mt-0.5 w-full">
                                                <option value="">Сотрудник…</option>
                                                @foreach ($options as $member)
                                                    <option value="{{ $member->id }}">{{ $member->name }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    @else
                                        <div class="text-gray-500">{{ $slot->staff?->name ?? '—' }}</div>
                                    @endif
                                </div>
                            @empty
                                —
                            @endforelse

                            @if ($plan && ! $plan['ready'])
                                <div class="alert alert-warn mt-2 text-xs">
                                    @if ($plan['slots']->contains(fn ($o) => $o->isEmpty()))
                                        <b>Некого назначить.</b> На период {{ $booking->time_start->format('d.m H:i') }}—{{ $booking->time_end->format('d.m H:i') }}
                                        нет свободных сотрудников со сменой.
                                    @else
                                        <b>Не хватает сотрудников:</b> нужно {{ $plan['needed'] }}, свободно {{ $plan['free'] }}.
                                    @endif
                                    <a href="{{ route('admin.staff') }}" class="font-medium underline">Добавить смену</a>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ $booking->total_price }}@if ($booking->paid_at)<br><span class="badge badge-ok mt-1">оплачено</span>@endif</td>
                        <td class="px-3 py-3"><span class="badge {{ $badge($booking->status) }}">{{ $booking->status->label() }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex gap-2">
                                @if ($pending && $booking->time_end->isFuture())
                                    <form id="approve-{{ $booking->id }}" data-api="/api/admin/bookings/{{ $booking->id }}/approve" data-method="PATCH">
                                        <button class="btn btn-primary !px-3" @disabled($plan && ! $plan['ready'])>Подтвердить</button>
                                    </form>
                                @endif
                                @if ($booking->status !== BookingStatus::Cancelled && $booking->time_end->isFuture())
                                    <form data-api="/api/admin/bookings/{{ $booking->id }}/cancel" data-method="PATCH"
                                          data-confirm="Отменить бронь №{{ $booking->id }}?">
                                        <button class="btn btn-danger !px-3">Отменить</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Броней не найдено.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection
