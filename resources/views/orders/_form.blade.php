@php
    $isEdit = isset($order) && $order;
    $formItems = old('items', $initialItems);
    $selectedUser = old('user_id', $isEdit ? $order->user_id : '');
    $selectedDate = old('order_date', $isEdit ? $order->order_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
@endphp

<form id="order-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="user_id" :value="__('Customer')" />
            <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300" required>
                <option value="">Select a customer</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) $selectedUser === (string) $user->id)>
                        {{ $user->name }} ({{ $user->email }})
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="order_date" :value="__('Order date')" />
            <x-text-input id="order_date" name="order_date" type="datetime-local" class="mt-1 block w-full"
                          :value="$selectedDate" required />
            <x-input-error :messages="$errors->get('order_date')" class="mt-2" />
        </div>
    </div>

    <div x-data="{
        items: @js($formItems),
        products: @js($products),
        addItem() {
            this.items.push({ product_id: '', quantity: 1 });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        productFor(item) {
            return this.products.find((product) => String(product.id) === String(item.product_id));
        },
        lineTotal(item) {
            const product = this.productFor(item);
            return product ? product.price * (Number(item.quantity) || 0) : 0;
        },
        get subtotal() {
            return this.items.reduce((total, item) => total + this.lineTotal(item), 0);
        },
        get taxes() {
            return this.subtotal * 0.21;
        },
        get total() {
            return this.subtotal + this.taxes;
        },
        money(value) {
            return '$' + Number(value).toFixed(2);
        }
    }" class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900">Order lines</h3>

            <button type="button" @click="addItem()"
                    class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-xs font-semibold rounded hover:bg-gray-200">
                Add product
            </button>
        </div>

        <x-input-error :messages="$errors->get('items')" class="mt-2" />

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase w-32">Quantity</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase w-32">Line total</th>
                        <th class="px-3 py-3 w-24"></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <template x-for="(item, index) in items" :key="index">
                        <tr>
                            <td class="px-3 py-3">
                                <select :name="`items[${index}][product_id]`" x-model="item.product_id"
                                        class="w-full rounded-md border-gray-300 text-sm" required>
                                    <option value="">Select a product</option>
                                    <template x-for="product in products" :key="product.id">
                                        <option :value="product.id"
                                                x-text="product.name + ' ($' + product.price.toFixed(2) + ')'"></option>
                                    </template>
                                </select>
                            </td>
                            <td class="px-3 py-3">
                                <input type="number" min="1" :name="`items[${index}][quantity]`"
                                       x-model.number="item.quantity"
                                       class="w-full rounded-md border-gray-300 text-sm" required>
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900" x-text="money(lineTotal(item))"></td>
                            <td class="px-3 py-3 text-right">
                                <button type="button" @click="removeItem(index)"
                                        class="text-red-600 hover:text-red-900 text-sm font-medium">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <div class="w-full max-w-xs space-y-2 bg-gray-50 rounded-lg p-4">
                <div class="flex justify-between text-sm text-gray-600">
                    <span>Subtotal</span>
                    <span x-text="money(subtotal)"></span>
                </div>
                <div class="flex justify-between text-sm text-gray-600">
                    <span>Taxes (21%)</span>
                    <span x-text="money(taxes)"></span>
                </div>
                <div class="flex justify-between text-base font-semibold text-gray-900 border-t border-gray-200 pt-2">
                    <span>Total</span>
                    <span x-text="money(total)"></span>
                </div>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('orders.index') }}"
           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
            Cancel
        </a>
        <x-primary-button>{{ $isEdit ? __('Save') : __('Create') }}</x-primary-button>
    </div>
</form>

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new TomSelect('#user_id', {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
            });
        });
    </script>
@endpush
