@extends('layouts.site')

@section('title', 'Домики')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-semibold">Домики</h2>

        <form method="get" class="flex items-center gap-2 text-sm">
            <label for="type" class="text-ink/70">Тип</label>
            <select id="type" name="type" onchange="this.form.submit()">
                <option value="">Все</option>
                @foreach ($types as $t)
                    <option value="{{ $t->id }}" @selected((string) $type === (string) $t->id)>{{ $t->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($houses as $house)
            <a href="{{ route('houses.show', $house) }}"
               class="card-sand group overflow-hidden transition hover:border-sea-300">
                @if ($house->picture_url)
                    <img src="{{ $house->picture_url }}" alt="" class="h-44 w-full object-cover">
                @else
                    <div class="h-44 bg-sea-100"></div>
                @endif
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-semibold text-sea-800">{{ $house->name }}</div>
                        <span class="badge bg-sea-100 text-sea-800">{{ $house->houseType->name }}</span>
                    </div>
                    <div class="mt-1 text-sm text-ink/60">до {{ $house->capacity }} чел.</div>
                    <div class="mt-3 flex items-baseline gap-3 text-sm">
                        <span><b class="text-base">{{ $house->price_hour }}</b> / час</span>
                        <span class="text-ink/60">{{ $house->price_day }} / сутки</span>
                    </div>
                </div>
            </a>
        @empty
            <p class="text-sm text-ink/70">Домиков пока нет.</p>
        @endforelse
    </div>
@endsection
