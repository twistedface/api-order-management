<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Country;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Colleen Logan', 'email' => 'colleen@example.com'],
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            ['name' => 'Sarah Smith', 'email' => 'sarah@example.com'],
            ['name' => 'Michael Brown', 'email' => 'michael@example.com'],
        ];

        foreach ($customers as $customer) {
            User::firstOrCreate(
                ['email' => $customer['email']],
                ['name' => $customer['name'], 'password' => 'password']
            );
        }

        $categories = Category::pluck('id', 'slug');
        $countries = Country::pluck('id', 'name');

        $products = [
            [
                'name' => 'Wireless Headphones',
                'price' => 129.99,
                'country' => 'United States',
                'categories' => ['electronics'],
                'description' => '<p>Comfortable over-ear headphones with a long battery life.</p>',
            ],
            [
                'name' => 'Cotton T-Shirt',
                'price' => 24.50,
                'country' => 'Tunisia',
                'categories' => ['clothing'],
                'description' => '<p>Soft cotton t-shirt available in several colors.</p>',
            ],
            [
                'name' => 'Laravel Book',
                'price' => 39.90,
                'country' => 'United States',
                'categories' => ['books'],
                'description' => '<p>A practical guide to building web applications with Laravel.</p>',
            ],
            [
                'name' => 'Coffee Maker',
                'price' => 89.00,
                'country' => 'Germany',
                'categories' => ['home'],
                'description' => '<p>Compact coffee maker with a reusable filter.</p>',
            ],
            [
                'name' => 'Yoga Mat',
                'price' => 35.00,
                'country' => 'Canada',
                'categories' => ['sports'],
                'description' => '<p>Non-slip yoga mat for home workouts.</p>',
            ],
            [
                'name' => 'Smartphone',
                'price' => 699.00,
                'country' => 'France',
                'categories' => ['electronics'],
                'description' => '<p>Modern smartphone with a high-resolution display.</p>',
            ],
            [
                'name' => 'Winter Jacket',
                'price' => 119.00,
                'country' => 'United Kingdom',
                'categories' => ['clothing'],
                'description' => '<p>Warm winter jacket for cold weather.</p>',
            ],
            [
                'name' => 'Desk Lamp',
                'price' => 45.00,
                'country' => 'Germany',
                'categories' => ['home'],
                'description' => '<p>Adjustable desk lamp with warm and cool light modes.</p>',
            ],
        ];

        foreach ($products as $data) {
            if (! isset($countries[$data['country']])) {
                continue;
            }

            $product = Product::firstOrCreate(
                ['name' => $data['name']],
                [
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'country_id' => $countries[$data['country']],
                ]
            );

            $categoryIds = collect($data['categories'])
                ->map(fn ($slug) => $categories[$slug] ?? null)
                ->filter()
                ->values()
                ->all();

            $product->categories()->sync($categoryIds);
        }

        if (Order::count() > 0) {
            return;
        }

        $customerIds = User::whereIn('email', collect($customers)->pluck('email'))->pluck('id')->all();
        $allProducts = Product::all();

        if (empty($customerIds) || $allProducts->isEmpty()) {
            return;
        }

        for ($day = 0; $day < 7; $day++) {
            $orderDate = Carbon::today()->subDays($day)->setTime(10 + $day % 5, 0);

            $subtotal = 0;
            $items = [];

            $lineCount = ($day % 3) + 1;
            $selectedProducts = $allProducts->random(min($lineCount, $allProducts->count()));

            foreach ($selectedProducts as $product) {
                $quantity = ($day % 2) + 1;
                $subtotal += $product->price * $quantity;

                $items[$product->id] = [
                    'quantity' => $quantity,
                    'price' => $product->price,
                ];
            }

            $taxes = round($subtotal * 0.21, 2);
            $total = round($subtotal + $taxes, 2);

            $order = Order::create([
                'user_id' => $customerIds[$day % count($customerIds)],
                'order_date' => $orderDate,
                'subtotal' => $subtotal,
                'taxes' => $taxes,
                'total' => $total,
            ]);

            $order->products()->sync($items);
        }
    }
}
