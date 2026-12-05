<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Shuchkin\SimpleXLSXGen;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['country', 'categories']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category_id')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->category_id);
            });
        }

        if ($request->filled('country_id')) {
            $query->where('country_id', $request->country_id);
        }

        if ($request->filled('price_from')) {
            $query->where('price', '>=', $request->price_from);
        }

        if ($request->filled('price_to')) {
            $query->where('price', '<=', $request->price_to);
        }

        $sortBy = $request->get('sort_by', 'id');
        $sortDir = $request->get('sort_dir', 'desc');
        $sortDir = $sortDir === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'country') {
            $query->join('countries', 'products.country_id', '=', 'countries.id')
                ->orderBy('countries.name', $sortDir)
                ->select('products.*');
        } elseif (in_array($sortBy, ['name', 'price'])) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('id', 'desc');
        }

        $products = $query->get();
        $categories = Category::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'countries', 'sortBy', 'sortDir'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        return view('products.create', compact('categories', 'countries'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);

        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'country_id' => $validated['country_id'],
        ]);

        $product->categories()->sync($validated['category_ids'] ?? []);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'countries'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request);

        $product->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'country_id' => $validated['country_id'],
        ]);

        $product->categories()->sync($validated['category_ids'] ?? []);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }

    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:products,id'],
        ]);

        Product::whereIn('id', $validated['ids'])->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Selected products deleted successfully.');
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'csv');
        $products = Product::with(['country', 'categories'])->orderBy('id')->get();

        if ($format === 'xlsx') {
            return $this->exportXlsx($products);
        }

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('products.pdf', compact('products'));

            return $pdf->download('products.pdf');
        }

        return $this->exportCsv($products);
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'country_id' => ['required', 'exists:countries,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);
    }

    private function exportCsv($products)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products.csv"',
        ];

        return response()->stream(function () use ($products) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['ID', 'Name', 'Description', 'Price', 'Country', 'Categories']);

            foreach ($products as $product) {
                fputcsv($handle, [
                    $product->id,
                    $product->name,
                    strip_tags($product->description ?? ''),
                    $product->price,
                    $product->country ? $product->country->name : '',
                    $product->categories->pluck('name')->implode(', '),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    private function exportXlsx($products)
    {
        $rows = [
            ['ID', 'Name', 'Description', 'Price', 'Country', 'Categories'],
        ];

        foreach ($products as $product) {
            $rows[] = [
                $product->id,
                $product->name,
                strip_tags($product->description ?? ''),
                (float) $product->price,
                $product->country ? $product->country->name : '',
                $product->categories->pluck('name')->implode(', '),
            ];
        }

        $path = storage_path('app/products-' . uniqid() . '.xlsx');

        SimpleXLSXGen::fromArray($rows)->saveAs($path);

        return response()->download($path)->deleteFileAfterSend(true);
    }
}
