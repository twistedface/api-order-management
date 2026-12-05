<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Products') }}
        </h2>
    </x-slot>

    <div class="py-8">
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
                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-900">All Products</h3>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('products.export', ['format' => 'csv']) }}"
                               class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-xs font-semibold rounded hover:bg-gray-200">
                                CSV
                            </a>
                            <a href="{{ route('products.export', ['format' => 'xlsx']) }}"
                               class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-xs font-semibold rounded hover:bg-gray-200">
                                XLSX
                            </a>
                            <a href="{{ route('products.export', ['format' => 'pdf']) }}"
                               class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-xs font-semibold rounded hover:bg-gray-200">
                                PDF
                            </a>

                            <a href="{{ route('products.create') }}"
                               class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold rounded uppercase tracking-widest hover:bg-gray-700">
                                Create product
                            </a>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('products.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name"
                               class="rounded-md border-gray-300 text-sm">

                        <select name="category_id" class="rounded-md border-gray-300 text-sm">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>

                        <select name="country_id" class="rounded-md border-gray-300 text-sm">
                            <option value="">All countries</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected((string) request('country_id') === (string) $country->id)>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>

                        <input type="number" step="0.01" name="price_from" value="{{ request('price_from') }}" placeholder="Price from"
                               class="rounded-md border-gray-300 text-sm">

                        <input type="number" step="0.01" name="price_to" value="{{ request('price_to') }}" placeholder="Price to"
                               class="rounded-md border-gray-300 text-sm">

                        <div class="flex items-center gap-2">
                            <button type="submit"
                                    class="inline-flex items-center px-3 py-2 bg-gray-800 text-white text-xs font-semibold rounded uppercase tracking-widest hover:bg-gray-700">
                                Filter
                            </button>
                            <a href="{{ route('products.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Reset</a>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('products.bulk-delete') }}" id="bulkForm">
                        @csrf

                        <div class="flex items-center justify-between gap-3 mb-2">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600">
                                Select all
                            </label>

                            <button type="submit"
                                    onclick="return confirm('Delete selected products?')"
                                    class="inline-flex items-center px-3 py-2 bg-red-600 text-white text-xs font-semibold rounded uppercase tracking-widest hover:bg-red-500">
                                Delete selected
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 w-8"></th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_dir' => ($sortBy === 'name' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-gray-900">
                                                Name
                                                @if ($sortBy === 'name') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categories</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'country', 'sort_dir' => ($sortBy === 'country' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-gray-900">
                                                Country
                                                @if ($sortBy === 'country') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'price', 'sort_dir' => ($sortBy === 'price' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-gray-900">
                                                Price
                                                @if ($sortBy === 'price') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @forelse ($products as $product)
                                        <tr>
                                            <td class="px-3 py-3">
                                                <input type="checkbox" name="ids[]" value="{{ $product->id }}"
                                                       class="product-checkbox rounded border-gray-300 text-indigo-600">
                                            </td>
                                            <td class="px-3 py-3 text-sm text-gray-900">{{ $product->name }}</td>
                                            <td class="px-3 py-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @forelse ($product->categories as $category)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                                            {{ $category->name }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs text-gray-400">None</span>
                                                    @endforelse
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-sm text-gray-600">{{ $product->country?->name }}</td>
                                            <td class="px-3 py-3 text-sm text-gray-900">${{ number_format($product->price, 2) }}</td>
                                            <td class="px-3 py-3 text-right text-sm space-x-2">
                                                <a href="{{ route('products.edit', $product) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Edit</a>
                                                <button type="submit" form="deleteProductForm{{ $product->id }}"
                                                        onclick="return confirm('Delete this product?')"
                                                        class="text-red-600 hover:text-red-900 font-medium">
                                                    Delete
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-3 py-6 text-center text-sm text-gray-500">
                                                No products found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>

                    @foreach ($products as $product)
                        <form id="deleteProductForm{{ $product->id }}" method="POST" action="{{ route('products.destroy', $product) }}">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        const selectAll = document.getElementById('selectAll');

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('.product-checkbox').forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });
            });
        }
    </script>
</x-app-layout>
