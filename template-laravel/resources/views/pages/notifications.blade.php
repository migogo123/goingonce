@extends('layouts.app')
@section('title',$user->name.' | Notifications')

@push('scripts')
    <script src="{{ asset('js/read.js') }}" defer></script>
@endpush

@section('content')
<div class="px-4 sm:px-8 lg:px-32 py-14">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <h1 class="font-bold text-4xl sm:text-5xl">Notifications</h1>
        <form id="readAll-form"
            data-url="{{ route('api.notifications.readAll') }}">
            @csrf
            <x-button type="submit">Mark all as read</x-button>
            <p id="readAll-message" class="text-sm" role="status" aria-live="polite"></p>
        </form>
    </div>
    <ul class="flex flex-col gap-4">
        @forelse ($notifications as $notification)
            <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4 sm:p-6 border-2 border-black">
                 <div class="flex flex-col gap-2 min-w-0 break-words">
                    @if ($notification->type() === 'Deleted')
                        <div class="text-red-800">
                            <p class="font-semibold">{{ $notification->message() }}</p>
                            <p class="text-sm text-gray-600">{{ $notification->date->diffForHumans() }}</p>
                        </div>
                    @elseif ($notification->type() === 'Stopped')
                        <a href="{{ route('auctions.show', $notification->auction()) }}" class="text-amber-900">
                            <p class="font-semibold">{{ $notification->message() }}</p>
                            <p class="text-sm text-gray-600">{{ $notification->date->diffForHumans() }}</p>
                        </a>
                    @else
                        <a href="{{ route('auctions.show', $notification->auction()) }}">
                            <p>{{ $notification->message() }}</p>
                            <p>{{ $notification->date->diffForHumans() }}</p>
                        </a>
                    @endif
                    @if ($notification->winnerId())
                        <a href="{{ route('users.show', $notification->winnerId()) }}" class="underline hover:text-indigo-700">
                            See the winner's profile
                        </a>
                    @endif
                </div>

                @if (!$notification->is_read)
                    <form class="read-form flex flex-col gap-2 shrink-0"
                        data-url="{{ route('api.notifications.read', $notification) }}">
                        @csrf
                        <x-button type="submit">Mark as read</x-button>
                        <p class="read-message text-sm" role="status" aria-live="polite"></p>
                    </form>
                @endif
            </li>
        @empty
            <li>You don't have any notifications.</li>
        @endforelse
    </ul>

</div>

@endsection