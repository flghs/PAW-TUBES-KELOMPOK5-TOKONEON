<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialStockMovement;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    // ---- Penjualan ----

    public function sales(Request $request): View
    {
        [$from, $to] = $this->period($request);

        return view('admin.reports.sales', array_merge(
            $this->salesData($from, $to),
            ['from' => $from, 'to' => $to]
        ));
    }

    public function salesExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $orders = $this->salesOrders($from, $to)->with('items')->get();

        return $this->csv(
            'laporan-penjualan-' . $from->toDateString() . '-sd-' . $to->toDateString() . '.csv',
            ['Tanggal bayar', 'Nomor pesanan', 'Pembeli', 'Produk', 'Jumlah item', 'Total (Rp)'],
            function ($out) use ($orders) {
                foreach ($orders as $order) {
                    $this->csvRow($out, [
                        $order->paid_at->format('d/m/Y H:i'),
                        $order->order_number,
                        $this->safe($order->recipient_name),
                        $this->safe($order->items->pluck('item_name')->implode(', ')),
                        (int) $order->items->sum('quantity'),
                        (int) $order->total,
                    ]);
                }
            }
        );
    }

    // ---- Penggunaan bahan ----

    public function materials(Request $request): View
    {
        [$from, $to] = $this->period($request);

        return view('admin.reports.materials', [
            'rows' => $this->materialsData($from, $to),
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function materialsExport(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = $this->materialsData($from, $to);

        return $this->csv(
            'laporan-bahan-' . $from->toDateString() . '-sd-' . $to->toDateString() . '.csv',
            ['Kode', 'Bahan', 'Satuan', 'Masuk', 'Keluar', 'Dipakai produksi', 'Koreksi', 'Stok sekarang'],
            function ($out) use ($rows) {
                foreach ($rows as $row) {
                    $this->csvRow($out, [
                        $this->safe($row['material']->code),
                        $this->safe($row['material']->name),
                        $this->safe($row['material']->unit),
                        $this->number($row['in']),
                        $this->number($row['out']),
                        $this->number($row['production']),
                        $this->number($row['adjustment']),
                        $this->number((float) $row['material']->current_stock),
                    ]);
                }
            }
        );
    }

    // ---- Perhitungan ----

    // Pesanan yang dihitung sebagai penjualan: sudah lunas, tidak dibatalkan,
    // dan disetujui pembayarannya dalam rentang tanggal.
    private function salesOrders(Carbon $from, Carbon $to)
    {
        return Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('paid_at');
    }

    private function salesData(Carbon $from, Carbon $to): array
    {
        $orders = $this->salesOrders($from, $to)->with('items')->get();

        $revenue = (int) $orders->sum('total');
        $count = $orders->count();

        // Pesanan sudah terurut dari yang paling lama, jadi hari-harinya juga berurutan.
        $daily = $orders
            ->groupBy(fn (Order $order) => $order->paid_at->format('Y-m-d'))
            ->map(fn (Collection $day) => [
                'orders' => $day->count(),
                'revenue' => (int) $day->sum('total'),
            ]);

        // Dikelompokkan per nama item (nama disalin saat pesan, tetap ada walau produk dihapus).
        $topProducts = $orders
            ->flatMap(fn (Order $order) => $order->items)
            ->groupBy('item_name')
            ->map(fn (Collection $items, $name) => [
                'name' => $name,
                'quantity' => (int) $items->sum('quantity'),
                'revenue' => (int) $items->sum('subtotal'),
            ])
            ->sortByDesc('quantity')
            ->take(10)
            ->values();

        return [
            'revenue' => $revenue,
            'count' => $count,
            'average' => $count > 0 ? intdiv($revenue, $count) : 0,
            'daily' => $daily,
            'topProducts' => $topProducts,
        ];
    }

    private function materialsData(Carbon $from, Carbon $to): Collection
    {
        $movements = MaterialStockMovement::query()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get(['material_id', 'type', 'quantity', 'production_order_id'])
            ->groupBy('material_id');

        // Dijumlahkan dalam satuan seperseratus supaya tidak ada selisih pembulatan desimal.
        $total = fn (Collection $rows) => $rows->sum(fn ($movement) => (int) round((float) $movement->quantity * 100)) / 100;

        return Material::orderBy('name')->get()->map(function (Material $material) use ($movements, $total) {
            $rows = $movements->get($material->id, collect());
            $out = $rows->where('type', MaterialStockMovement::TYPE_OUT);

            return [
                'material' => $material,
                'in' => $total($rows->where('type', MaterialStockMovement::TYPE_IN)),
                'out' => $total($out),
                'production' => $total($out->whereNotNull('production_order_id')),
                'adjustment' => $total($rows->where('type', MaterialStockMovement::TYPE_ADJUSTMENT)),
            ];
        });
    }

    // Rentang tanggal dari ?from=...&to=... (bawaan: awal bulan ini sampai hari ini).
    private function period(Request $request): array
    {
        $rules = [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $data = $request->validate($rules, [
            'from.date_format' => 'Tanggal awal tidak valid.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $from = ! empty($data['from'])
            ? Carbon::createFromFormat('Y-m-d', $data['from'])->startOfDay()
            : now()->startOfMonth();

        $to = ! empty($data['to'])
            ? Carbon::createFromFormat('Y-m-d', $data['to'])->startOfDay()
            : now()->startOfDay();

        // Hanya salah satu tanggal diisi dan bertabrakan dengan bawaan.
        if ($to->lt($from)) {
            if (! empty($data['from'])) {
                $to = $from->copy();
            } else {
                $from = $to->copy()->startOfMonth();
            }
        }

        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'to' => 'Rentang tanggal maksimal 1 tahun.',
            ]);
        }

        return [$from, $to];
    }

    // ---- CSV ----

    private function csv(string $filename, array $header, callable $writeRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $writeRows) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca huruf UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            $this->csvRow($out, $header);
            $writeRows($out);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Pemisah kolom titik koma, supaya terbaca benar di Excel berbahasa Indonesia.
    private function csvRow($out, array $row): void
    {
        fputcsv($out, $row, ';', '"', '\\');
    }

    // Teks yang diawali = + - @ bisa dibaca Excel sebagai rumus. Nama pembeli diketik
    // oleh pengunjung, jadi diberi tanda petik di depan supaya aman.
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    // Angka desimal dengan koma (format Indonesia), tanpa pemisah ribuan.
    private function number(float $value): string
    {
        return number_format($value, 2, ',', '');
    }
}
