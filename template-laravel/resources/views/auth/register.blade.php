{{-- R104: registration form. Only visitors can see it. It sends the data to R105 (POST /register). --}}
@extends('layouts.app')

@section('inline_errors', true)

@section('title', 'Register | ' . config('app.name', 'GoingOnce'))

@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="max-w-xl mx-auto px-4 py-14">
        {{-- 1. Title of the page --}}
        <h1 class="mb-4 font-bold text-4xl sm:text-5xl">Create your account</h1>

        <div class="grid grid-cols-1 gap-6 border-2 border-black px-6 sm:px-10 py-10">
            <div>
                <label for="name">Name:</label>
                <x-help text="This name is shown on your profile and on your auctions." />
                <input class="border border-black pl-1 w-full"
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="e.g. Maria Silva"
                >
                @error('name')
                    <span id="name-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="email">Email:</label>
                <x-help text="You use it to log in. It is not shown to other users." />
                <input class="border border-black pl-1 w-full"
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    inputmode="email"
                    placeholder="name@example.com"
                >
                @error('email')
                    <span id="email-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="password">Password:</label>
                <input class="border border-black pl-1 w-full"
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    minlength="8"
                    aria-describedby="password-hint"
                    placeholder="At least 8 characters"
                >
                {{-- 2. Hint: the password rule (min:8 in the controller) --}}
                <small id="password-hint" class="mt-1 block text-sm text-gray-600">At least 8 characters.</small>
                @error('password')
                    <span id="password-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="password-confirm">Confirm Password:</label>
                <input class="border border-black pl-1 w-full"
                    id="password-confirm"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Write the password again"
                >
            </div>

            <div>
                <x-button type="submit">Register</x-button>
            </div>

            {{-- Link for users who already have an account --}}
            <p>Already have an account? <a href="{{ route('login') }}" class="underline hover:text-indigo-700">Log in</a></p>
        </div>
    </div>
</form>
@endsection
