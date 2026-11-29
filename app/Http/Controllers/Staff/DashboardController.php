<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\DashboardStats;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('staff.dashboard', [
            'stats' => DashboardStats::operational(),
            'recentOrders' => Order::latest()->limit(5)->get(),
        ]);
    }
}
