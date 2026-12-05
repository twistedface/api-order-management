<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'products']);

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        // Filter by user name
        if ($request->filled('user')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->user . '%');
            });
        }

        // Filter by subtotal range
        if ($request->filled('subtotal_from')) {
            $query->where('subtotal', '>=', $request->subtotal_from);
        }
        if ($request->filled('subtotal_to')) {
            $query->where('subtotal', '<=', $request->subtotal_to);
        }

        // Filter by taxes range
        if ($request->filled('taxes_from')) {
            $query->where('taxes', '>=', $request->taxes_from);
        }
        if ($request->filled('taxes_to')) {
            $query->where('taxes', '<=', $request->taxes_to);
        }

        // Filter by total range
        if ($request->filled('total_from')) {
            $query->where('total', '>=', $request->total_from);
        }
        if ($request->filled('total_to')) {
            $query->where('total', '<=', $request->total_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'order_date');
        $sortDir = $request->get('sort_dir', 'desc');
        $allowedSorts = ['order_date', 'subtotal', 'taxes', 'total'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('order_date', 'desc');
        }

        $orders = $query->get();

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'order_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $lineTotal = $product->price * $item['quantity'];
                $subtotal += $lineTotal;

                $itemsData[$product->id] = [
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                ];
            }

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

        $order->load(['user', 'products']);

        return response()->json([
            'message' => 'Order created successfully.',
            'order' => $order,
        ], 201);
    }

    public function show(Order $order)
    {
        $order->load(['user', 'products']);

        return response()->json($order);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'order_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($validated, $order) {
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $lineTotal = $product->price * $item['quantity'];
                $subtotal += $lineTotal;

                $itemsData[$product->id] = [
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                ];
            }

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

            return $order;
        });

        $order->load(['user', 'products']);

        return response()->json([
            'message' => 'Order updated successfully.',
            'order' => $order,
        ]);
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully.',
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:orders,id'],
        ]);

        Order::whereIn('id', $validated['ids'])->delete();

        return response()->json([
            'message' => 'Selected orders deleted successfully.',
        ]);
    }
}
