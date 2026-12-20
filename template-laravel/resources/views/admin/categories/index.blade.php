@extends('layouts.app')

@section('title', 'Manage categories')

@section('content')
<section id="admin-categories">

    {{-- Page title --}}
    <h2 class="text-2xl font-semibold mb-6">Categories</h2>

    {{-- Form to create category, hidden behind the button until it is clicked (or has errors) --}}
    <details class="max-w-xl mb-8" @if ($errors->hasAny(['name', 'description', 'id_parent'])) open @endif>
        <summary class="inline-block px-4 py-2 border border-black rounded cursor-pointer hover:bg-black hover:text-white">New category</summary>
        <form method="POST" action="{{ route('admin.category.store') }}" class="flex flex-col gap-2 mt-4">
            @csrf

            <label for="category-name">Name</label>
            <input id="category-name" type="text" name="name" value="{{ old('name') }}" required maxlength="100">
            @error('name')
                <span class="error" role="alert">{{ $message }}</span>
            @enderror

            <label for="category-description">Description (optional)</label>
            <textarea id="category-description" name="description" maxlength="1000">{{ old('description') }}</textarea>

            <label for="category-parent">Parent category (optional)</label>
            <select id="category-parent" name="id_parent">
                <option value="">None (top-level category)</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('id_parent') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('id_parent')
                <span class="error" role="alert">{{ $message }}</span>
            @enderror

            <button type="submit">Create</button>
        </form>
    </details>

    @error('delete')
        <p class="error mb-4" role="alert">{{ $message }}</p>
    @enderror

    {{-- Top-level categories --}}
    <ul class="flex flex-col gap-4 max-w-xl">
        @foreach ($categories as $category)
            <li class="border border-gray-200 rounded p-4">
                <p class="font-semibold">{{ $category->name }}</p>

                @if ($category->description)
                    <p class="text-sm text-gray-600">{{ $category->description }}</p>
                @endif

                @include('admin.categories.edit-form', ['category' => $category, 'categories' => $categories])

                {{-- Subcategories --}}
                @if ($category->children->isNotEmpty())
                    <ul class="ml-6 mt-2 list-disc">
                        @foreach ($category->children as $child)
                            <li>
                                {{ $child->name }}
                                @include('admin.categories.edit-form', ['category' => $child, 'categories' => $categories])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</section>
@endsection