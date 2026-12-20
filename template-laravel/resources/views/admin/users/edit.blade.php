@extends('layouts.app')

@section('title', 'Edit user: ' . $user->name)

@section('content')
<section id="admin-user-edit">
    <p class="mb-4"><a href="{{ route('admin.user.show', $user) }}" class="underline">Back to user</a></p>

    <h2 class="text-2xl font-semibold mb-6">Edit {{ $user->name }}</h2>

    <form method="POST" action="{{ route('admin.user.update', $user) }}" class="max-w-xl space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255">
        </div>

        <div>
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" rows="4" maxlength="1000">{{ old('bio', $user->bio) }}</textarea>
        </div>

        <div>
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password">
            <p class="text-sm text-gray-600">Leave empty to keep the current password.</p>
        </div>

        <div>
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
        </div>

        <button type="submit">Save</button>
    </form>
</section>
@endsection
