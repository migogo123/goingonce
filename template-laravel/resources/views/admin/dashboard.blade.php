@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<section id="admin-dashboard">
    <h2 class="text-2xl font-semibold mb-6">Administration</h2>

    <div class="grid grid-cols-2 gap-6 max-w-xl mb-8">
        <div class="border border-gray-200 rounded p-4">
            <p class="text-sm text-gray-600">Users</p>
            <p class="text-3xl font-semibold">{{ $users }}</p>
        </div>
        <div class="border border-gray-200 rounded p-4">
            <p class="text-sm text-gray-600">Active auctions</p>
            <p class="text-3xl font-semibold">{{ $activeAuctions }}</p>
        </div>
    </div>

    <div class="flex gap-6">
        <a href="{{ route('admin.user.index') }}" class="underline">Manage users</a>
        <a href="{{ route('admin.category.index') }}" class="underline">Manage categories</a>
        <a href="{{ route('admin.auctions.index') }}" class="underline">Manage auctions</a>
        <a href="{{ route('admin.reports.index') }}" class="underline">Manage reports</a>
    </div>
</section>
@endsection