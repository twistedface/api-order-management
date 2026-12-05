<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Orders') }}
        </h2>
    </x-slot>

    @php
        $sortLink = function (string $column) use ($sortBy, $sortDir) {
            $nextDir = ($sortBy === $column && $sortDir === 'asc') ? 'desc' : 'asc';

            return request()->fullUrlWithQuery(['sort_by' => $column, 'sort_dir' => $nextDir]);
        };
    @endphp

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
                        <h3 class="text-lg font-semibold text-gray-900">All Orders</h3>

                        <a href="{{ route('orders.create') }}"
                           class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold rounded uppercase tracking-widest hover:bg-gray-700">
                            Create order
                        </a>
                    </div>

                    <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Date from</label>
                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                   class="w-full rounded-md border-gray-300 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Date to</label>
                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                   class="w-full rounded-md border-gray-300 text-sm">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Subtotal from</label>
                                <input type="number" step="0.01" name="subtotal_from" value="{{ request('subtotal_from') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Subtotal to</label>
                                <input type="number" step="0.01" name="subtotal_to" value="{{ request('subtotal_to') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                        </div>

                        <div class="flex items-end gap-2">
                            <button type="submit"
                                    class="inline-flex items-center px-3 py-2 bg-gray-800 text-white text-xs font-semibold rounded uppercase tracking-widest hover:bg-gray-700">
                                Filter
                            </button>
                            <a href="{{ route('orders.index') }}" class="text-sm text-gray-600 hover:text-gray-900 pb-2">Reset</a>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Taxes from</label>
                                <input type="number" step="0.01" name="taxes_from" value="{{ request('taxes_from') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Taxes to</label>
                                <input type="number" step="0.01" name="taxes_to" value="{{ request('taxes_to') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Total from</label>
                                <input type="number" step="0.01" name="total_from" value="{{ request('total_from') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Total to</label>
                                <input type="number" step="0.01" name="total_to" value="{{ request('total_to') }}" placeholder="0.00"
                                       class="w-full rounded-md border-gray-300 text-sm">
                            </div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('orders.bulk-delete') }}" id="bulkForm">
                        @csrf

                        <div class="flex items-center justify-between gap-3 mb-2">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600">
                                Select all
                            </label>

                            <button type="submit"
                                    onclick="return confirm('Delete selected orders?')"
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
                                            <a href="{{ $sortLink('order_date') }}" class="hover:text-gray-900">
                                                Order date @if ($sortBy === 'order_date') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Products</th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ $sortLink('subtotal') }}" class="hover:text-gray-900">
                                                Subtotal @if ($sortBy === 'subtotal') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ $sortLink('taxes') }}" class="hover:text-gray-900">
                                                Taxes @if ($sortBy === 'taxes') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                            <a href="{{ $sortLink('total') }}" class="hover:text-gray-900">
                                                Total @if ($sortBy === 'total') ({{ $sortDir }}) @endif
                                            </a>
                                        </th>
                                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @forelse ($orders as $order)
                                        <tr>
                                            <td class="px-3 py-3">
                                                <input type="checkbox" name="ids[]" value="{{ $order->id }}"
                                                       class="order-checkbox rounded border-gray-300 text-indigo-600">
                                            </td>
                                            <td class="px-3 py-3 text-sm text-gray-900">
                                                {{ $order->order_date->format('Y-m-d H:i:s') }}
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @forelse ($order->products as $product)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                                            {{ $product->name }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs text-gray-400">None</span>
                                                    @endforelse
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-sm text-gray-900">${{ number_format($order->subtotal, 2) }}</td>
                                            <td class="px-3 py-3 text-sm text-gray-900">${{ number_format($order->taxes, 2) }}</td>
                                            <td class="px-3 py-3 text-sm font-semibold text-gray-900">${{ number_format($order->total, 2) }}</td>
                                            <td class="px-3 py-3 text-right text-sm space-x-2">
                                                <a href="{{ route('orders.edit', $order) }}" class="text-indigo-600 hover:text-indigo-900 font-medium">Edit</a>
                                                <button type="submit" form="deleteOrderForm{{ $order->id }}"
                                                        onclick="return confirm('Delete this order?')"
                                                        class="text-red-600 hover:text-red-900 font-medium">
                                                    Delete
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-3 py-6 text-center text-sm text-gray-500">
                                                No orders found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </form>

                    @foreach ($orders as $order)
                        <form id="deleteOrderForm{{ $order->id }}" method="POST" action="{{ route('orders.destroy', $order) }}">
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
                document.querySelectorAll('.order-checkbox').forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                });
            });
        }
    </script>
</x-app-layout>
