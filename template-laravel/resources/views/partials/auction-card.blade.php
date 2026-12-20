{{--
    Cartão de um leilão. Usado na pesquisa (R401) e mais tarde na homepage (R201).
    Recebe $auction (um App\Models\Auction).
--}}
@php
    // A imagem vem pronta do search(); se não vier, vai buscá-la à relação.
    $image = $auction->cover_image ?? $auction->images->first()?->path;
    // O número de lances vem pronto do search(); se não vier, conta pela relação.
    $bids = $auction->bids_count ?? $auction->bids()->count();
@endphp
<li class="border border-gray-200 rounded p-4">
    <a href="{{ route('auctions.show', $auction) }}">
        @if ($image)
            <img class="w-full aspect-[4/3] object-cover bg-gray-100" src="{{ asset('storage/' . $image) }}" alt="" loading="lazy">
        @endif
        <h3 class="text-lg font-semibold my-2">{{ $auction->title }}</h3>
    </a>
    <p class="text-sm mb-2">
        {{ $auction->displayPrice() }} credits · {{ trans_choice('{1} :count bid|[0,*] :count bids', $bids) }}
        @if ($auction->category)
            · <a href="{{ route('categories.show', $auction->category) }}" class="underline">{{ $auction->category->name }}</a>
        @endif
    </p>
    @if ($auction->end_date)
        <time class="text-sm text-gray-500" datetime="{{ $auction->end_date->toIso8601String() }}">{{ $auction->endsLabel() }}</time>
    @endif
</li>
