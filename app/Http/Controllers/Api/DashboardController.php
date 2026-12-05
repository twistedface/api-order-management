<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function revenue()
    {
        $startDate = Carbon::today()->subDays(6);
        $endDate = Carbon::today();

        $orders = Order::selectRaw('DATE(order_date) as date, SUM(total) as revenue')
            ->whereDate('order_date', '>=', $startDate)
            ->whereDate('order_date', '<=', $endDate)
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $data = [];
        $cursor = $startDate->copy();

        while ($cursor->lte($endDate)) {
            $dateString = $cursor->toDateString();
            $data[] = [
                'date' => $dateString,
                'revenue' => isset($orders[$dateString]) ? (float) $orders[$dateString]->revenue : 0,
            ];
            $cursor->addDay();
        }

        return response()->json([
            'last_7_days_revenue' => $data,
        ]);
    }
}
