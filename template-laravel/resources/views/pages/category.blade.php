@extends('layouts.app')

@section('title', $category->name)

@section('content')
<section id="category">

    {{-- Breadcrumb: All auctions › parent › this category --}}
    <nav aria-label="Breadcrumb" class="text-sm text-gray-600 mb-2">
        <a href="{{ route('search') }}" class="underline">All auctions</a>
        @if ($category->parent)
            › <a href="{{ route('categories.show', $category->parent) }}" class="underline">{{ $category->parent->name }}</a>
        @endif
        › <span aria-current="page">{{ $category->name }}</span>
    </nav>

    {{-- Category name and description --}}
    <h2 class="text-2xl font-semibold mb-4">{{ $category->name }}</h2>

    @if ($category->description)
        <p class="mb-4">{{ $category->description }}</p>
    @endif

    {{-- Subcategories as round buttons, only shown if there are any --}}
    @if ($category->children->isNotEmpty())
        <h3 class="font-semibold mb-2">Subcategories</h3>
        <ul class="flex flex-wrap gap-3 mb-6">
            @foreach ($category->children as $child)
                <li>
                    <a href="{{ route('categories.show', $child) }}"
                       class="block px-3 py-1 border border-black rounded-full hover:bg-black hover:text-white">
                        {{ $child->name }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Sort: same options as the search page, sent with GET --}}
    <form method="GET" action="{{ route('categories.show', $category) }}" class="flex gap-2 items-end">
        <label class="flex flex-col text-sm">
            Sort by
            <select name="sort">
                <option value="">Default</option>
                @foreach ($sortOptions as $value => $label)
                    @continue($value === 'relevance')
                    <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Sort</button>
    </form>

    {{-- How many auctions there are, or that there are none --}}
    <p id="category-status" class="mt-4" role="status">
        @if ($auctions->total() === 0)
            No active auctions in this category.
        @else
            Showing {{ $auctions->firstItem() }}-{{ $auctions->lastItem() }} of {{ $auctions->total() }} auctions.
        @endif
    </p>

    {{-- Auctions of this category and its subcategories, same card as the search page --}}
    <ul id="category-auctions" class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-6 my-6">
        @foreach ($auctions as $auction)
            @include('partials.auction-card', ['auction' => $auction])
        @endforeach
    </ul>

    {{-- Previous / next page, only when there is more than one page --}}
    @if ($auctions->lastPage() > 1)
        <nav class="flex gap-4 items-center" aria-label="Category result pages">
            @if ($auctions->onFirstPage())
                <span>Previous</span>
            @else
                <a href="{{ $auctions->previousPageUrl() }}" class="underline">Previous</a>
            @endif
            <span>Page {{ $auctions->currentPage() }} of {{ $auctions->lastPage() }}</span>
            @if ($auctions->hasMorePages())
                <a href="{{ $auctions->nextPageUrl() }}" class="underline">Next</a>
            @else
                <span>Next</span>
            @endif
        </nav>
    @endif
</section>
@endsection
