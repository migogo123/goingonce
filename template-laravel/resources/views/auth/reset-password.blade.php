{{-- US15: form with the new password. The link of the email opens it. It sends the data to POST /reset-password. --}}
@extends('layouts.app')

@section('inline_errors', true)

@section('title', 'Choose a new password | ' . config('app.name', 'GoingOnce'))

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    {{-- security token, required by Laravel for every form --}}
    @csrf

    {{-- the token of the link: Laravel uses it to check that the link is valid --}}
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="max-w-xl mx-auto px-4 py-14">
        <h1 class="mb-4 font-bold text-4xl sm:text-5xl">Choose a new password</h1>

        <div class="grid grid-cols-1 gap-6 border-2 border-black px-6 sm:px-10 py-10">
            <div>
                <label for="email">Email:</label>
                <input class="border border-black pl-1 w-full"
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $email) }}"
                    required
                    inputmode="email"
                    autocomplete="email"
                    placeholder="name@example.com"
                >
                {{-- error of the link (for example a link that is not valid or has expired) --}}
                @error('email')
                    <span id="email-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="password">New password:</label>
                <input class="border border-black pl-1 w-full"
                    id="password"
                    name="password"
                    type="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    aria-describedby="password-hint"
                    placeholder="At least 8 characters"
                >
                <small id="password-hint" class="mt-1 block text-sm text-gray-600">At least 8 characters.</small>
                @error('password')
                    <span id="password-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="password-confirm">Confirm new password:</label>
                <input class="border border-black pl-1 w-full"
                    id="password-confirm"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Write the password again"
                >
            </div>

            <div>
                <x-button type="submit">Change password</x-button>
            </div>
        </div>
    </div>
</form>
@endsection
