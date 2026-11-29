<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\DashboardStats;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        // Omzet = pesanan yang sudah lunas dan tidak dibatalkan, menurut tanggal pembayaran disetujui.
        $paidThisMonth = fn () => Order::where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where('paid_at', '>=', $monthStart);

        return view('admin.dashboard', [
            'stats' => DashboardStats::operational(),
            'monthRevenue' => (int) $paidThisMonth()->sum('total'),
            'monthOrders' => $paidThisMonth()->count(),
            'outOfStock' => Product::where('is_active', true)->where('stock', '<=', 0)->count(),
            'activeStaff' => User::where('role', User::ROLE_STAFF)->where('is_active', true)->count(),
            'recentOrders' => Order::latest()->limit(5)->get(),
        ]);
    }
}
