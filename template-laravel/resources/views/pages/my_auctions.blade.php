@extends('layouts.app')
@section('title',$user->name.' | Auctions')
    
@section('content')
<div class="px-4 sm:px-8 lg:px-32 py-14" data-id="{{ $user->id }}">
    <h1 class="font-bold text-4xl sm:text-5xl">Auctions</h1>
    
    <div>
        @foreach (['Active', 'Draft', 'Closed', 'Cancelled', 'Stopped'] as $status)
            <h2 class=" mt-10 mb-2 font-bold text-3xl">{{$status}}</h2>
            <ul class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 border-2 border-black">
                @forelse ($my_auctions->get($status,collect()) as $auction)
                    @include('partials.auction-card', ['auction' => $auction])
                @empty
                    <li>No {{$status}} auctions.</li>
                @endforelse
            </ul>
        @endforeach
    </div>

</div>

@endsection