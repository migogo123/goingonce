@extends('layouts.app')

@section('title', $q === '' ? 'Search' : 'Search: ' . $q)

{{-- Carrega o search.js só nesta página; o layout tem @stack('scripts') no <head>. --}}
@push('scripts')
    <script src="{{ asset('js/search.js') }}" defer></script>
@endpush

@section('content')
<section id="search">
    <h2>Search auctions</h2>

    {{--
        Sem JavaScript, o form faz GET a /search (R401) e o servidor desenha os resultados.
        Com JavaScript, o search.js chama o data-api (R402) e atualiza a lista enquanto se escreve.
    --}}
    <form id="search-form" method="GET" action="{{ route('search') }}"
          data-api="{{ route('api.auctions.search') }}"
          data-image-base="{{ asset('storage') }}/"
          role="search">
        <label for="search-q">Search text</label>
        <input id="search-q" type="search" name="q" value="{{ $q }}" maxlength="100" autocomplete="off">

        {{-- Marcada: pesquisa exata (US03). Desmarcada: full-text (US05). --}}
        <label for="search-exact" class="inline-flex items-center gap-2">
            <input id="search-exact" type="checkbox" name="exact" value="1" @checked($exact)>
            Exact title match
        </label>

        <fieldset id="search-filters" class="flex flex-wrap gap-4 items-end my-4">
            <legend class="font-semibold">Filters</legend>

            <label class="flex flex-col text-sm">
                Category
                <select name="category">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] == $category->id)>{{ $category->name }}</option>
                        @foreach ($category->children as $child)
                            <option value="{{ $child->id }}" @selected($filters['category'] == $child->id)>&nbsp;&nbsp;{{ $child->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col text-sm">
                Min price
                <input type="number" name="min_price" min="0" step="1" value="{{ $filters['min_price'] }}" class="w-28">
            </label>

            <label class="flex flex-col text-sm">
                Max price
                <input type="number" name="max_price" min="0" step="1" value="{{ $filters['max_price'] }}" class="w-28">
            </label>

            <label class="flex flex-col text-sm">
                Condition
                <select name="condition">
                    <option value="">Any</option>
                    <option value="New" @selected($filters['condition'] === 'New')>New</option>
                    <option value="Used" @selected($filters['condition'] === 'Used')>Used</option>
                </select>
            </label>

            <label class="flex flex-col text-sm">
                Status
                <select name="status">
                    <option value="Active" @selected($filters['status'] === 'Active')>Active</option>
                    <option value="Closed" @selected($filters['status'] === 'Closed')>Closed</option>
                </select>
            </label>

            <label class="flex flex-col text-sm">
                Sort by
                <select name="sort">
                    <option value="">Default</option>
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </fieldset>

        {{-- US58: campos extra que se juntam aos filtros; fica aberto se já houver um vendedor na pesquisa --}}
        <details id="search-advanced" class="my-4" @if ($filters['seller'] !== null) open @endif>
            <summary class="font-semibold cursor-pointer">Advanced search</summary>

            <label class="flex flex-col text-sm mt-2">
                Seller
                <input type="text" name="seller" value="{{ $filters['seller'] }}" maxlength="100" autocomplete="off" class="w-64">
            </label>
        </details>

        <button type="submit">Search</button>
    </form>

    {{-- Diz quantos leilões estão a aparecer, ou que não há nenhum. --}}
    <p id="search-status" role="status" aria-live="polite">
        @if ($auctions->total() === 0)
            No auctions found.
        @else
            Showing {{ $auctions->firstItem() }}-{{ $auctions->lastItem() }} of {{ $auctions->total() }} auctions.
        @endif
    </p>

    {{-- Um cartão por leilão; o HTML do cartão está em partials/auction-card. --}}
    <ul id="search-results" class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-6 my-6">
        @foreach ($auctions as $auction)
            @include('partials.auction-card', ['auction' => $auction])
        @endforeach
    </ul>

    {{-- Links entre páginas, só quando há mais de uma. --}}
    <nav id="search-pages" class="flex gap-4 items-center" aria-label="Search result pages">
        @if ($auctions->lastPage() > 1)
            @if ($auctions->onFirstPage())
                <span>Previous</span>
            @else
                <a href="{{ $auctions->previousPageUrl() }}">Previous</a>
            @endif
            <span>Page {{ $auctions->currentPage() }} of {{ $auctions->lastPage() }}</span>
            @if ($auctions->hasMorePages())
                <a href="{{ $auctions->nextPageUrl() }}">Next</a>
            @else
                <span>Next</span>
            @endif
        @endif
    </nav>
</section>
@endsection
