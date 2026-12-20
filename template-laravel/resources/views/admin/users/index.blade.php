@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<section id="admin-users">
    <h2 class="text-2xl font-semibold mb-6">Users</h2>

    <form method="GET" action="{{ route('admin.user.index') }}" class="flex flex-wrap items-end gap-4 mb-6">
        <div>
            <label for="user-search">Name or email</label>
            <input id="user-search" type="search" name="search" value="{{ $search }}" maxlength="100">
        </div>
        <div>
            <label for="user-status">Status</label>
            <select id="user-status" name="status">
                <option value="">All</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="blocked" @selected($status === 'blocked')>Blocked</option>
                <option value="deleted" @selected($status === 'deleted')>Deleted</option>
            </select>
        </div>
        <button type="submit">Search</button>
    </form>

    <table class="w-full text-left border-collapse mb-6">
        <thead>
            <tr class="border-b border-gray-300">
                <th class="py-2 pr-4">Name</th>
                <th class="py-2 pr-4">Email</th>
                <th class="py-2 pr-4">Status</th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                @php
                    $status = $user->is_deleted ? 'deleted' : ($user->is_blocked ? 'blocked' : 'active');
                @endphp
                <tr class="border-b border-gray-200">
                    <td class="py-2 pr-4">{{ $user->name }}</td>
                    <td class="py-2 pr-4">{{ $user->email ?? '—' }}</td>
                    <td class="py-2 pr-4">{{ $status }}</td>
                    <td class="py-2">
                        <a href="{{ route('admin.user.show', $user) }}" class="underline">Details</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-4">No users found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $users->links() }}
</section>
@endsection
