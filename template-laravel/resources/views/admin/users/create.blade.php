{{-- R503: form where the administrator creates a new user account (US51).
     Only admins can see it. It sends the data to R504 (POST /admin/users). --}}
@extends('layouts.app')

@section('inline_errors', true)

@section('content')

<form method="POST" action="{{ route('admin.user.store') }}">
    @csrf
    <h2>Create a user account</h2>

    {{-- Fields of the new user (no balance: it comes from the transactions). --}}
    <label for="name">Name</label>
    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="e.g. Maria Silva">
    @error('name')
    <span id="name-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="email">Email</label>
    <x-help text="The user logs in with this email. It must not be used by another user or administrator." />
    <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="name@example.com">
    @error('email')
    <span id="email-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="password">Password</label>
    <x-help text="Give this password to the user, so they can log in and change it later." />
    <input id="password" type="password" name="password" required minlength="8" aria-describedby="password-hint" placeholder="At least 8 characters">
    <small id="password-hint">At least 8 characters.</small>
    @error('password')
    <span id="password-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="password-confirm">Confirm Password</label>
    <input id="password-confirm" type="password" name="password_confirmation" required>

    <label for="bio">Bio (optional)</label>
    <textarea id="bio" name="bio">{{ old('bio') }}</textarea>
    @error('bio')
    <span id="bio-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    {{-- sends the form to R504 --}}
    <button type="submit">Create account</button>
</form>
@endsection
