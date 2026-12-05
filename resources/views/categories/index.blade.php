<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Categories') }}
        </h2>
    </x-slot>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div class="py-8" x-data="{
        createOpen: false,
        editOpen: false,
        editItem: { id: null, name: '', slug: '', is_active: true },
        openEdit(item) {
            this.editItem = { ...item };
            this.editOpen = true;
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded">
                    <ul class="list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">All Categories</h3>
                            <p class="text-sm text-gray-500">Drag rows to change their order.</p>
                        </div>

                        <button type="button" @click="createOpen = true"
                                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            Add Category
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-3 w-8"></th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Slug</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="categoryRows" class="bg-white divide-y divide-gray-200">
                                @forelse ($categories as $category)
                                    <tr data-id="{{ $category->id }}">
                                        <td class="px-3 py-3 drag-handle cursor-move text-gray-400" title="Drag to reorder">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16" />
                                            </svg>
                                        </td>
                                        <td class="px-3 py-3 text-sm text-gray-900">{{ $category->name }}</td>
                                        <td class="px-3 py-3 text-sm text-gray-500">{{ $category->slug }}</td>
                                        <td class="px-3 py-3">
                                            <form method="POST" action="{{ route('categories.toggle-active', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $category->is_active ? 'bg-indigo-600' : 'bg-gray-300' }}"
                                                        title="{{ $category->is_active ? 'Active' : 'Inactive' }}">
                                                    <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $category->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="px-3 py-3 text-right text-sm space-x-2">
                                            <button type="button"
                                                    data-name="{{ $category->name }}"
                                                    data-slug="{{ $category->slug }}"
                                                    data-active="{{ $category->is_active ? '1' : '0' }}"
                                                    @click="openEdit({
                                                        id: {{ $category->id }},
                                                        name: $el.dataset.name,
                                                        slug: $el.dataset.slug,
                                                        is_active: $el.dataset.active === '1'
                                                    })"
                                                    class="text-indigo-600 hover:text-indigo-900 font-medium">
                                                Edit
                                            </button>

                                            <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline"
                                                  onsubmit="return confirm('Delete this category?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900 font-medium">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-6 text-center text-sm text-gray-500">
                                            No categories yet. Add your first category.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Create modal --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 opacity-75" @click="createOpen = false"></div>

                <div class="relative bg-white rounded-lg shadow-xl w-full max-w-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Create Category</h3>

                    <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <x-input-label for="create_name" :value="__('Name')" />
                            <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full"
                                          :value="old('name')" required />
                        </div>

                        <div>
                            <x-input-label for="create_slug" :value="__('Slug')" />
                            <x-text-input id="create_slug" name="slug" type="text" class="mt-1 block w-full"
                                          :value="old('slug')" required />
                        </div>

                        <div class="flex items-center gap-2">
                            <input id="create_is_active" name="is_active" type="checkbox" value="1"
                                   class="rounded border-gray-300 text-indigo-600" checked>
                            <label for="create_is_active" class="text-sm text-gray-700">Active</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <x-secondary-button type="button" @click="createOpen = false">Close</x-secondary-button>
                            <x-primary-button>Create</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Edit modal --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 opacity-75" @click="editOpen = false"></div>

                <div class="relative bg-white rounded-lg shadow-xl w-full max-w-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Edit Category</h3>

                    <form method="POST" :action="`/categories/${editItem.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <x-input-label for="edit_name" :value="__('Name')" />
                            <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full"
                                          x-model="editItem.name" required />
                        </div>

                        <div>
                            <x-input-label for="edit_slug" :value="__('Slug')" />
                            <x-text-input id="edit_slug" name="slug" type="text" class="mt-1 block w-full"
                                          x-model="editItem.slug" required />
                        </div>

                        <div class="flex items-center gap-2">
                            <input id="edit_is_active" name="is_active" type="checkbox" value="1"
                                   class="rounded border-gray-300 text-indigo-600" x-model="editItem.is_active">
                            <label for="edit_is_active" class="text-sm text-gray-700">Active</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <x-secondary-button type="button" @click="editOpen = false">Close</x-secondary-button>
                            <x-primary-button>Save</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        const categoryRows = document.getElementById('categoryRows');

        if (categoryRows) {
            new Sortable(categoryRows, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function () {
                    const rows = Array.from(categoryRows.querySelectorAll('tr[data-id]'));
                    const categories = rows.map((row, index) => ({
                        id: Number(row.dataset.id),
                        position: index + 1,
                    }));

                    fetch('{{ route('categories.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ categories: categories }),
                    });
                },
            });
        }
    </script>
</x-app-layout>
