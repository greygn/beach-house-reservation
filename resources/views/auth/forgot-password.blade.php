@extends('layouts.site')

@section('title', 'Восстановление пароля')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="card mx-auto max-w-sm space-y-4 p-6">
        @csrf
        <h1 class="text-xl font-semibold">Восстановление пароля</h1>

        @if (session('status'))
            <p class="text-sm text-green-700">{{ session('status') }}</p>
        @endif

        <label class="block text-sm">Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 block w-full">
            @error("email")<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </label>

        <button class="btn btn-primary w-full !py-2.5">Отправить ссылку</button>
    </form>
@endsection
