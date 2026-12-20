@extends('layouts.app')

@section('title',$user->name.' | Profile')

@section('content')
<div class="px-4 sm:px-8 lg:px-32 py-14" data-id="{{ $user->id }}">
    <h1 class="font-bold text-5xl">Profile</h1>

    <div class="data flex flex-col xl:flex-row xl:justify-between gap-10 px-6 sm:px-10 py-10 border-2 border-black my-10">
        <div class="foto_perfil w-full xl:w-56 shrink-0">
                @if ($user->profile_picture)
                    <img class="w-40 h-40 border rounded-full object-cover text-center leading-[10rem]" src="{{asset('storage/'.$user->profile_picture)}}" alt="Profile picture">
                @else
                    <img class="w-40 h-40 border rounded-full object-cover" src="{{asset('images/default-avatar.webp')}}" alt="Profile picture">
                @endif

                @can('owner', $user)
                    <p class="pt-4 break-words">{{$user->email}}</p>
                @endcan
        </div>

        <div class="todos flex-1 min-w-0">
            <h2 class="text-2xl xl:pt-6 pb-3 font-bold break-words">{{$user->name}}</h2>
            <p class="text-base  pb-2 text-gray-500">Member since: {{$user->registration_date->format('d/m/Y')}}</p>

            @if($number_ratings==0)
                <p class="text-base font-bold">No ratings yet</p><br>
            @else
                <p class="text-base font-bold">{{number_format($rating, 1).'★ ('.$number_ratings.' ratings)'}}</p><br>
            @endif

            @if ($user->bio)
                <p class="break-words">Bio: {{$user->bio}}</p>
            @endif
        </div>
        @can('owner', $user)
            <div class="owner flex gap-4 flex-col self-start w-full sm:w-auto shrink-0 border-2 border-black px-5 py-5">
                <span class="font-bold text-lg">Balance: {{ $user->balance }} credits</span>

                <form method="POST" action="{{ route('users.credit', $user) }}" class="flex flex-col gap-2 pt-2 border-t border-gray-300">
                    @csrf
                    <label for="credit-amount" class="text-sm font-semibold">Add Virtual Credit</label>
                    <div class="flex gap-2">
                        <input
                            id="credit-amount"
                            type="number"
                            name="amount"
                            min="1"
                            max="100000"
                            step="1"
                            required
                            value="{{ old('amount') }}"
                            placeholder="e.g. 500"
                            class="w-32 px-3 py-1.5 border-2 border-black text-sm focus:outline-none"
                        >
                        <button type="submit" class="px-3 py-1.5 bg-black text-white text-sm font-semibold hover:bg-gray-800 cursor-pointer">
                            + Add
                        </button>
                    </div>
                    <p class="text-xs text-gray-500">Enter a whole amount between 1 and 100,000 credits.</p>
                    @error('amount')
                        <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </form>

                <div class="flex flex-col gap-2 pt-2 border-t border-gray-300">
                    <x-button :href="route('users.edit',$user)" variant='secondary'>Edit Profile</x-button>
                    <x-button :href="route('users.auctions',$user)">See auctions</x-button>
                    <x-button :href="route('users.bids',$user)" variant='secondary'>Bidding history</x-button>
                </div>
            </div>
        @endcan
    </div>


    {{-- US27: a logged user can report another user --}}
    @can('reportUser', [App\Models\Report::class, $user])
        <details class="mb-10" @if ($errors->report->any()) open @endif>
            <summary class="cursor-pointer underline">Report this user</summary>

            <form method="POST" action="{{ route('reports.user', $user) }}" class="flex flex-col gap-2 max-w-md mt-2">
                @csrf

                <label for="report-reason">Reason</label>
                <select id="report-reason" name="reason" required class="border border-black pl-1">
                    <option value="">Choose a reason</option>
                    @foreach (\App\Http\Controllers\ReportController::REASONS as $reason)
                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>

                <label for="report-description">Description (optional)</label>
                <textarea id="report-description" name="description" rows="3" maxlength="1000"
                    class="border border-black pl-1">{{ old('description') }}</textarea>

                {{-- the errors of this form are shown here --}}
                @if ($errors->report->any())
                    <span class="text-sm text-red-600" role="alert">{{ $errors->report->first() }}</span>
                @endif

                <x-button type="submit">Send Report</x-button>
            </form>
        </details>
    @endcan
    
    <div class= "active_auctions">
            <h2 class="font-bold text-3xl pb-6">Active auctions</h2>
            <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 p-4 border-2 border-black">
                @forelse ($active_auctions as $auction)
                    @include('partials.auction-card', ['auction' => $auction])
                @empty
                    <li class="text-sm">No active auctions.</li>
                @endforelse
            </ul>
    </div>

</div>

@endsection