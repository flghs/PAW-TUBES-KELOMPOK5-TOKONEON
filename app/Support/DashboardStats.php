<?php

namespace App\Support;

use App\Models\Material;
use App\Models\Order;
use App\Models\ProductionOrder;

// Angka operasional yang dipakai dashboard staff dan admin.
class DashboardStats
{
    public static function operational(): array
    {
        return [
            // Bukti bayar yang menunggu diperiksa staff.
            'pendingReview' => Order::where('status', Order::STATUS_PENDING_PAYMENT)
                ->where('payment_status', Order::PAYMENT_PENDING_REVIEW)
                ->count(),

            // Lunas tapi stok kurang: pembeli perlu dihubungi.
            'stockShort' => Order::where('stock_short', true)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->count(),

            'productionActive' => ProductionOrder::where('status', ProductionOrder::STATUS_IN_PROGRESS)->count(),

            'lowMaterials' => Material::lowStockCount(),
        ];
    }
}
