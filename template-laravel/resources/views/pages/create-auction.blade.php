@extends('layouts.app')

@section('inline_errors', true)

@section('title', 'Create Auction | ' . config('app.name', 'GoingOnce'))

@section('content')
<section class="max-w-3xl mx-auto px-4 py-8">
    <header class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Create New Auction</h2>
        <p class="text-sm text-gray-600 mt-1">Fill in the details below to list your item for auction.</p>
    </header>

    @if ($errors->any())
        <div class="mb-6 border border-red-400 bg-red-50 text-red-800 px-4 py-3 text-sm" role="alert">
            <strong class="font-bold">Please fix the following errors:</strong>
            <ul class="list-disc list-inside mt-1 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="create-auction-form" method="POST" action="{{ route('auctions.store') }}" enctype="multipart/form-data">
        @csrf

        <fieldset class="space-y-5">
            {{-- Título --}}
            <div>
                <label for="title" class="block text-sm font-bold text-gray-800 mb-1">
                    Title <span aria-hidden="true" class="text-red-600">*</span>
                </label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="{{ old('title') }}"
                    placeholder="e.g., Vintage Leica M6 Camera"
                    maxlength="200"
                    required
                    class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                >
                @error('title')
                    <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                @enderror
            </div>

            {{-- Categoria e Condição --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="id_category" class="block text-sm font-bold text-gray-800 mb-1">
                        Category <span aria-hidden="true" class="text-red-600">*</span>
                    </label>
                    <select
                        id="id_category"
                        name="id_category"
                        required
                        class="w-full border border-black bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                        <option value="" disabled {{ old('id_category') ? '' : 'selected' }}>Select a category...</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) old('id_category') === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->parent ? $category->parent->name . ' — ' . $category->name : $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_category')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="item_condition" class="block text-sm font-bold text-gray-800 mb-1">
                        Item Condition <span aria-hidden="true" class="text-red-600">*</span>
                    </label>
                    <select
                        id="item_condition"
                        name="item_condition"
                        required
                        class="w-full border border-black bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                        <option value="" disabled {{ old('item_condition') ? '' : 'selected' }}>Select condition...</option>
                        <option value="New" {{ old('item_condition') === 'New' ? 'selected' : '' }}>New</option>
                        <option value="Used" {{ old('item_condition') === 'Used' ? 'selected' : '' }}>Used</option>
                    </select>
                    @error('item_condition')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            {{-- Descrição --}}
            <div>
                <label for="description" class="block text-sm font-bold text-gray-800 mb-1">
                    Description <span aria-hidden="true" class="text-red-600">*</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="5"
                    placeholder="Describe the item, its history, included accessories, and any wear or defects..."
                    required
                    class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                >{{ old('description') }}</textarea>
                @error('description')
                    <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                @enderror
            </div>

            {{-- Preço Inicial e Incremento Mínimo --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="starting_price" class="block text-sm font-bold text-gray-800 mb-1">
                        Starting Price (credits) <span aria-hidden="true" class="text-red-600">*</span>
                        <x-help text="The first bid must be at least this value." />
                    </label>
                    <input
                        type="number"
                        id="starting_price"
                        name="starting_price"
                        value="{{ old('starting_price', 10) }}"
                        min="1"
                        step="1"
                        placeholder="e.g. 10"
                        required
                        class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                    @error('starting_price')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="min_increment" class="block text-sm font-bold text-gray-800 mb-1">
                        Minimum Increment (credits) <span aria-hidden="true" class="text-red-600">*</span>
                        <x-help text="Every new bid must be higher than the current price by at least this value." />
                    </label>
                    <input
                        type="number"
                        id="min_increment"
                        name="min_increment"
                        value="{{ old('min_increment', 1) }}"
                        min="1"
                        step="1"
                        placeholder="e.g. 5"
                        required
                        class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                    @error('min_increment')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            {{-- Data de Início e Data de Fim --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="block text-sm font-bold text-gray-800 mb-1">
                        Start Date &amp; Time <span class="font-normal text-xs text-gray-500">(leave blank to start immediately)</span>
                    </label>
                    <input
                        type="datetime-local"
                        id="start_date"
                        name="start_date"
                        value="{{ old('start_date') }}"
                        class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                    @error('start_date')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="scheduled_end_date" class="block text-sm font-bold text-gray-800 mb-1">
                        End Date &amp; Time <span aria-hidden="true" class="text-red-600">*</span>
                        <span class="font-normal text-xs text-gray-500">(1 hour to 30 days after start)</span>
                        <x-help text="If someone bids in the last minutes, the end time is extended, so everyone has time to answer (anti-sniping)." />
                    </label>
                    <input
                        type="datetime-local"
                        id="scheduled_end_date"
                        name="scheduled_end_date"
                        value="{{ old('scheduled_end_date', now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                        required
                        class="w-full border border-black px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600"
                    >
                    @error('scheduled_end_date')
                        <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            {{-- Upload de Imagens --}}
            <div>
                <label for="images" class="block text-sm font-bold text-gray-800 mb-1">
                    Photos <span class="font-normal text-xs text-gray-500">(required to publish; up to 5 images: JPG, PNG, WEBP, max 4MB each)</span>
                    <x-help text="You can save a draft without photos, but you need at least 1 photo to publish." />
                </label>
                <input
                    type="file"
                    id="images"
                    name="images[]"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    multiple
                    class="w-full border border-black px-3 py-2 text-sm bg-white file:mr-4 file:py-1 file:px-3 file:border file:border-black file:text-sm file:font-bold file:bg-white hover:file:bg-gray-100"
                >
                @error('images')
                    <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                @enderror
                @error('images.*')
                    <small class="block text-red-600 text-xs mt-1">{{ $message }}</small>
                @enderror
            </div>

            {{-- Botões de Submissão: Publicar Agora vs. Guardar Rascunho --}}
            <div class="flex flex-wrap items-center gap-3 pt-4">
            <x-help text="Publish: the auction is visible and open for bids. Draft: only you can see it, and you can edit it later." />
                <x-button type="submit" name="status" value="Active" variant="primary">
                    Publish Auction
                </x-button>
                <x-button type="submit" name="status" value="Draft" variant="secondary">
                    Save as Draft
                </x-button>
                <a href="{{ route('home.index') }}" class="px-4 py-2 text-sm font-bold text-gray-700 hover:text-black underline">
                    Cancel
                </a>
            </div>
        </fieldset>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('create-auction-form');
    if (!form) return;

    let isSubmitting = false;
    form.addEventListener('submit', function (e) {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }
        isSubmitting = true;

        const submitter = e.submitter;
        if (submitter && submitter.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value;
            form.appendChild(hidden);
        }

        form.querySelectorAll('button[type="submit"]').forEach(btn => {
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-not-allowed');
        });
    });
});
</script>
@endpush