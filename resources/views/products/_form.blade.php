@php
    $isEdit = isset($product) && $product;
    $selectedCategoryIds = old('category_ids', $isEdit ? $product->categories->pluck('id')->all() : []);
    $descriptionValue = old('description', $isEdit ? $product->description : '');
@endphp

<form id="product-form" method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                          :value="old('name', $isEdit ? $product->name : '')" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="price" :value="__('Price')" />
            <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full"
                          :value="old('price', $isEdit ? $product->price : '')" required />
            <x-input-error :messages="$errors->get('price')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="country_id" :value="__('Country')" />
        <select id="country_id" name="country_id" class="mt-1 block w-full rounded-md border-gray-300" required>
            <option value="">Select a country</option>
            @foreach ($countries as $country)
                <option value="{{ $country->id }}" @selected((string) old('country_id', $isEdit ? $product->country_id : '') === (string) $country->id)>
                    {{ $country->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('country_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="category_ids" :value="__('Categories')" />
        <select id="category_ids" name="category_ids[]" multiple class="mt-1 block w-full rounded-md border-gray-300">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(in_array($category->id, $selectedCategoryIds))>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Type to search and select one or more categories.</p>
        <x-input-error :messages="$errors->get('category_ids')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Description')" />
        <input type="hidden" name="description" id="description-input" value="{{ $descriptionValue }}">
        <div id="description-editor" class="mt-1 bg-white">{!! $descriptionValue !!}</div>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
            Cancel
        </a>
        <x-primary-button>{{ $isEdit ? __('Save') : __('Create') }}</x-primary-button>
    </div>
</form>

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new TomSelect('#country_id', {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
            });

            new TomSelect('#category_ids', {
                plugins: ['remove_button'],
                create: false,
                maxItems: null,
            });

            const quill = new Quill('#description-editor', {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ header: [1, 2, 3, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['link'],
                        ['clean'],
                    ],
                },
            });

            const form = document.getElementById('product-form');

            form.addEventListener('submit', function () {
                document.getElementById('description-input').value = quill.root.innerHTML;
            });
        });
    </script>
@endpush
