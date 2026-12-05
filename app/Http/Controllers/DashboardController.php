<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $startDate = Carbon::today()->subDays(6);
        $endDate = Carbon::today();

        $revenueByDay = Order::selectRaw('DATE(order_date) as date, SUM(total) as revenue')
            ->whereDate('order_date', '>=', $startDate)
            ->whereDate('order_date', '<=', $endDate)
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $chartLabels = [];
        $chartRevenue = [];
        $cursor = $startDate->copy();

        while ($cursor->lte($endDate)) {
            $dateString = $cursor->toDateString();

            $chartLabels[] = $cursor->format('M d');
            $chartRevenue[] = isset($revenueByDay[$dateString])
                ? round((float) $revenueByDay[$dateString]->revenue, 2)
                : 0;

            $cursor->addDay();
        }

        return view('dashboard', [
            'chartLabels' => $chartLabels,
            'chartRevenue' => $chartRevenue,
            'totalRevenue' => Order::sum('total'),
            'totalOrders' => Order::count(),
            'totalProducts' => Product::count(),
            'totalCustomers' => User::count(),
        ]);
    }
}
