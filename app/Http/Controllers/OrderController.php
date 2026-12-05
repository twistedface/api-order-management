<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'products']);

        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        if ($request->filled('user')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->user . '%');
            });
        }

        foreach (['subtotal', 'taxes', 'total'] as $field) {
            if ($request->filled($field . '_from')) {
                $query->where($field, '>=', $request->input($field . '_from'));
            }

            if ($request->filled($field . '_to')) {
                $query->where($field, '<=', $request->input($field . '_to'));
            }
        }

        $sortBy = $request->get('sort_by', 'order_date');
        $sortDir = $request->get('sort_dir', 'desc');
        $sortDir = $sortDir === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['order_date', 'subtotal', 'taxes', 'total'])) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('order_date', 'desc');
        }

        $orders = $query->get();

        return view('orders.index', compact('orders', 'sortBy', 'sortDir'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get();
        $products = $this->productOptions();

        return view('orders.create', [
            'users' => $users,
            'products' => $products,
            'order' => null,
            'initialItems' => [['product_id' => '', 'quantity' => 1]],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateOrder($request);

        $order = DB::transaction(function () use ($validated) {
            [$subtotal, $itemsData] = $this->calculateItems($validated['items']);
            $taxes = round($subtotal * 0.21, 2);
            $total = round($subtotal + $taxes, 2);

            $order = Order::create([
                'user_id' => $validated['user_id'],
                'order_date' => $validated['order_date'],
                'subtotal' => $subtotal,
                'taxes' => $taxes,
                'total' => $total,
            ]);

            $order->products()->sync($itemsData);

            return $order;
        });

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order #' . $order->id . ' created successfully.');
    }

    public function edit(Order $order)
    {
        $order->load('products');

        $users = User::orderBy('name')->get();
        $products = $this->productOptions();

        $initialItems = $order->products->map(function ($product) {
            return [
                'product_id' => $product->id,
                'quantity' => $product->pivot->quantity,
            ];
        })->values()->all();

        if (empty($initialItems)) {
            $initialItems = [['product_id' => '', 'quantity' => 1]];
        }

        return view('orders.edit', compact('order', 'users', 'products', 'initialItems'));
    }

    public function update(Request $request, Order $order)
    {
        $validated = $this->validateOrder($request);

        DB::transaction(function () use ($validated, $order) {
            [$subtotal, $itemsData] = $this->calculateItems($validated['items']);
            $taxes = round($subtotal * 0.21, 2);
            $total = round($subtotal + $taxes, 2);

            $order->update([
                'user_id' => $validated['user_id'],
                'order_date' => $validated['order_date'],
                'subtotal' => $subtotal,
                'taxes' => $taxes,
                'total' => $total,
            ]);

            $order->products()->sync($itemsData);
        });

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order #' . $order->id . ' updated successfully.');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order deleted successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        Order::whereIn('id', $validated['ids'])->delete();

        return redirect()
            ->route('orders.index')
            ->with('success', 'Selected orders deleted successfully.');
    }

    private function validateOrder(Request $request): array
    {
        return $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'order_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
    }

    private function calculateItems(array $items): array
    {
        $subtotal = 0;
        $itemsData = [];

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $quantity = (int) $item['quantity'];

            $subtotal += $product->price * $quantity;

            $itemsData[$product->id] = [
                'quantity' => $quantity,
                'price' => $product->price,
            ];
        }

        return [round($subtotal, 2), $itemsData];
    }

    private function productOptions()
    {
        return Product::orderBy('name')->get()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->price,
            ];
        })->values();
    }
}
