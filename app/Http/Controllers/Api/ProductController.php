<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['country', 'categories']);

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter by category
        if ($request->filled('category_id')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->category_id);
            });
        }

        // Filter by country
        if ($request->filled('country_id')) {
            $query->where('country_id', $request->country_id);
        }

        // Filter by price range
        if ($request->filled('price_from')) {
            $query->where('price', '>=', $request->price_from);
        }

        if ($request->filled('price_to')) {
            $query->where('price', '<=', $request->price_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'id');
        $sortDir = $request->get('sort_dir', 'asc');
        $allowedSorts = ['name', 'price', 'country'];

        if (in_array($sortBy, $allowedSorts)) {
            if ($sortBy === 'country') {
                $query->join('countries', 'products.country_id', '=', 'countries.id')
                    ->orderBy('countries.name', $sortDir)
                    ->select('products.*');
            } else {
                $query->orderBy($sortBy, $sortDir);
            }
        } else {
            $query->orderBy('id', 'desc');
        }

        $products = $query->get();

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'country_id' => ['required', 'exists:countries,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'country_id' => $validated['country_id'],
        ]);

        if (! empty($validated['category_ids'])) {
            $product->categories()->sync($validated['category_ids']);
        }

        $product->load(['country', 'categories']);

        return response()->json([
            'message' => 'Product created successfully.',
            'product' => $product,
        ], 201);
    }

    public function show(Product $product)
    {
        $product->load(['country', 'categories']);

        return response()->json($product);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'country_id' => ['required', 'exists:countries,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $product->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'country_id' => $validated['country_id'],
        ]);

        $product->categories()->sync($validated['category_ids'] ?? []);

        $product->load(['country', 'categories']);

        return response()->json([
            'message' => 'Product updated successfully.',
            'product' => $product,
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:products,id'],
        ]);

        Product::whereIn('id', $validated['ids'])->delete();

        return response()->json([
            'message' => 'Selected products deleted successfully.',
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'csv');
        $products = Product::with(['country', 'categories'])->orderBy('id')->get();

        if ($format === 'pdf') {
            return $this->exportPdf($products);
        }

        // Default: CSV (also used for xlsx as a simple spreadsheet-friendly format)
        return $this->exportCsv($products, $format);
    }

    private function exportCsv($products, string $format = 'csv')
    {
        $filename = 'products.' . ($format === 'xlsx' ? 'csv' : 'csv');

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, ['ID', 'Name', 'Description', 'Price', 'Country', 'Categories']);

            foreach ($products as $product) {
                $categoryNames = $product->categories->pluck('name')->implode(', ');

                fputcsv($handle, [
                    $product->id,
                    $product->name,
                    strip_tags($product->description ?? ''),
                    $product->price,
                    $product->country ? $product->country->name : '',
                    $categoryNames,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPdf($products)
    {
        $html = '<h1>Products List</h1>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%">';
        $html .= '<thead><tr><th>ID</th><th>Name</th><th>Categories</th><th>Country</th><th>Price</th></tr></thead><tbody>';

        foreach ($products as $product) {
            $categoryNames = $product->categories->pluck('name')->implode(', ');
            $countryName = $product->country ? $product->country->name : '';
            $html .= '<tr>';
            $html .= '<td>' . $product->id . '</td>';
            $html .= '<td>' . e($product->name) . '</td>';
            $html .= '<td>' . e($categoryNames) . '</td>';
            $html .= '<td>' . e($countryName) . '</td>';
            $html .= '<td>' . $product->price . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        // If DomPDF is installed, use it. Otherwise return printable HTML.
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            return $pdf->download('products.pdf');
        }

        return response($html, 200, [
            'Content-Type' => 'text/html',
        ]);
    }
}
