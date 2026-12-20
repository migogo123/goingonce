{{-- R101: login form. Only visitors can see it. It sends the data to R102 (POST /login). --}}
@extends('layouts.app')

@section('inline_errors', true)

@section('title', 'Log in | ' . config('app.name', 'GoingOnce'))

@section('content')
<form method="POST" action="{{ route('login') }}">
    {{-- security token, required by Laravel for every form --}}
    @csrf

    <div class="max-w-xl mx-auto px-4 py-14">
        {{-- title of the page --}}
        <h1 class="mb-4 font-bold text-4xl sm:text-5xl">Log in to your account</h1>

        <div class="grid grid-cols-1 gap-6 border-2 border-black px-6 sm:px-10 py-10">
            {{-- status message, if there is one in the session (for example after changing the password) --}}
            @if (session('status'))
                <p class="text-sm font-semibold text-green-800" role="status">{{ session('status') }}</p>
            @endif

            {{-- email field: old('email') keeps the email written if the login fails --}}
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
                {{-- error message of the login (for example wrong email or password) --}}
                @error('email')
                    <span id="email-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- password field: it is never written back in the form --}}
            <div>
                <label for="password">Password:</label>
                <x-help text="The password you chose when you created your account (at least 8 characters)." />
                <input class="border border-black pl-1 w-full"
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Your password"
                >
                @error('password')
                    <span id="password-error" class="mt-1 block text-sm text-red-600" role="alert">{{ $message }}</span>
                @enderror
                {{-- link for users who forgot the password (US15) --}}
                <p class="mt-1 text-sm"><a href="{{ route('password.request') }}" class="underline hover:text-indigo-700">Forgot your password?</a></p>
            </div>

            {{-- log in with the password or with Google (US16) --}}
            <div class="flex flex-wrap gap-3">
                <x-button type="submit">Log in</x-button>
                <x-button :href="route('google.redirect')" variant="secondary">Continue with Google</x-button>
            </div>

            {{-- link for visitors who don't have an account yet --}}
            <p>Don't have an account? <a href="{{ route('register') }}" class="underline hover:text-indigo-700">Sign up</a></p>
        </div>
    </div>
</form>
@endsection
