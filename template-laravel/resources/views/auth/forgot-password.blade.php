{{-- US15: form to ask for the link to choose a new password. Only visitors can see it. It sends the data to POST /forgot-password. --}}
@extends('layouts.app')

@section('inline_errors', true)

@section('title', 'Forgot your password? | ' . config('app.name', 'GoingOnce'))

@section('content')
<form method="POST" action="{{ route('password.email') }}">
    {{-- security token, required by Laravel for every form --}}
    @csrf

    <div class="max-w-xl mx-auto px-4 py-14">
        <h1 class="mb-4 font-bold text-4xl sm:text-5xl">Forgot your password?</h1>

        <div class="grid grid-cols-1 gap-6 border-2 border-black px-6 sm:px-10 py-10">
            {{-- status message, if there is one in the session --}}
            @if (session('status'))
                <p class="text-sm font-semibold text-green-800" role="status">{{ session('status') }}</p>
            @endif

            <p>Write your email. If it is registered, we send you a link to choose a new password.</p>

            {{-- email field: old('email') keeps the email written if there is an error --}}
            <div>
                <label for="email">Email:</label>
                <input class="border border-black pl-1 w-full"
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    inputmode="email"
                    autocomplete="email"
                    placeholder="name@example.com"
                >
                @error('email')
                    <span id="email-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <x-button type="submit">Send link</x-button>
            </div>

            <p><a href="{{ route('login') }}" class="underline hover:text-indigo-700">Back to log in</a></p>
        </div>
    </div>
</form>
@endsection
