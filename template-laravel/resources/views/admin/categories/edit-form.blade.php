{{-- Edit and delete forms of one category, opened with the Edit button; reopens if it has errors --}}
@php
    $bag = 'category' . $category->id;
    $fieldId = 'category-' . $category->id;
@endphp
<details class="mt-2" @if ($errors->getBag($bag)->any()) open @endif>
    <summary class="inline-block text-sm underline cursor-pointer">Edit</summary>

    <form method="POST" action="{{ route('admin.category.update', $category) }}" class="flex flex-col gap-2 mt-2">
        @csrf
        @method('PUT')

        <label for="{{ $fieldId }}-name">Name</label>
        <input id="{{ $fieldId }}-name" type="text" name="name" required maxlength="100"
            value="{{ $errors->getBag($bag)->any() ? old('name') : $category->name }}">
        @error('name', $bag)
            <span class="error" role="alert">{{ $message }}</span>
        @enderror

        <label for="{{ $fieldId }}-description">Description (optional)</label>
        <textarea id="{{ $fieldId }}-description" name="description" maxlength="1000">{{ $errors->getBag($bag)->any() ? old('description') : $category->description }}</textarea>

        <label for="{{ $fieldId }}-parent">Parent category (optional)</label>
        <select id="{{ $fieldId }}-parent" name="id_parent">
            <option value="">None (top-level category)</option>
            @foreach ($categories as $parent)
                @continue($parent->id === $category->id)
                <option value="{{ $parent->id }}" @selected(($errors->getBag($bag)->any() ? old('id_parent') : $category->id_parent) == $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
        @error('id_parent', $bag)
            <span class="error" role="alert">{{ $message }}</span>
        @enderror

        <button type="submit">Save</button>
    </form>

    <form method="POST" action="{{ route('admin.category.destroy', $category) }}" class="mt-2"
          onsubmit="return confirm('Delete this category?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-red-600">Delete category</button>
    </form>
</details>
