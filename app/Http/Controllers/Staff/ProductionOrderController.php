<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialStockMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductionOrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(array_keys(ProductionOrder::STATUS_LABELS))],
            'type' => ['nullable', Rule::in(array_keys(ProductionOrder::TYPE_LABELS))],
        ]);

        $productions = ProductionOrder::query()
            ->with(['product', 'order', 'assignee'])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('production_number', 'ilike', '%' . $term . '%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('staff.production.index', compact('productions', 'filters'));
    }

    public function create(Request $request): View
    {
        $orders = $this->availableOrders()->latest()->limit(50)->get();

        $defaults = [
            'type' => ProductionOrder::TYPE_STOCK,
            'order_id' => null,
            'product_id' => null,
            'quantity_target' => 1,
        ];

        // Datang dari halaman pesanan ("Buat produksi untuk pesanan ini"): isi otomatis.
        if ($request->filled('order')) {
            $order = $orders->firstWhere('id', (int) $request->query('order'));

            if ($order) {
                $item = $order->items->first();

                $defaults = [
                    'type' => ProductionOrder::TYPE_CUSTOM_ORDER,
                    'order_id' => $order->id,
                    'product_id' => $item?->product_id,
                    'quantity_target' => $item?->quantity ?? 1,
                ];
            }
        }

        return view('staff.production.create', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'orders' => $orders,
            'staffUsers' => $this->assignableUsers(),
            'defaults' => $defaults,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isStock = $request->input('type') === ProductionOrder::TYPE_STOCK;
        $isCustomWithoutOrder = $request->input('type') === ProductionOrder::TYPE_CUSTOM_ORDER
            && ! $request->filled('order_id');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ProductionOrder::TYPE_LABELS))],
            'product_id' => [Rule::requiredIf($isStock), 'nullable', Rule::exists('products', 'id')],
            'order_id' => ['nullable', 'prohibited_if:type,stock', Rule::exists('orders', 'id')],
            'quantity_target' => ['required', 'integer', 'min:1', 'max:10000'],
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->whereIn('role', [User::ROLE_STAFF, User::ROLE_ADMIN]),
            ],
            // Produksi pesanan tanpa pesanan di website harus dijelaskan di catatan.
            'notes' => [Rule::requiredIf($isCustomWithoutOrder), 'nullable', 'string', 'max:1000'],
        ], [
            'type.required' => 'Pilih jenis produksi.',
            'product_id.required' => 'Pilih produk yang akan dibuat.',
            'product_id.exists' => 'Produk tidak ditemukan.',
            'order_id.prohibited_if' => 'Produksi stok tidak boleh dikaitkan ke pesanan.',
            'quantity_target.required' => 'Isi jumlah target.',
            'quantity_target.integer' => 'Jumlah target harus berupa angka bulat.',
            'quantity_target.min' => 'Jumlah target minimal 1.',
            'quantity_target.max' => 'Jumlah target maksimal 10.000.',
            'assigned_to.exists' => 'Penanggung jawab tidak valid.',
            'notes.required' => 'Isi catatan: jelaskan apa yang dibuat.',
        ]);

        $order = null;

        if (! empty($data['order_id'])) {
            $order = $this->availableOrders()->whereKey((int) $data['order_id'])->first();

            if (! $order) {
                throw ValidationException::withMessages([
                    'order_id' => 'Pesanan ini tidak bisa dikaitkan: statusnya harus Dibayar atau Diproduksi dan belum punya produksi.',
                ]);
            }
        }

        $production = ProductionOrder::create([
            'production_number' => $this->generateNumber(),
            'type' => $data['type'],
            'order_id' => $order?->id,
            'product_id' => $data['product_id'] ?? $order?->items->first()?->product_id,
            'assigned_to' => $data['assigned_to'] ?? $request->user()->id,
            'quantity_target' => $data['quantity_target'],
            'quantity_completed' => 0,
            'status' => ProductionOrder::STATUS_PLANNED,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()
            ->route('staff.production.show', $production)
            ->with('success', 'Produksi dibuat. Klik Mulai produksi saat pengerjaan dimulai.');
    }

    public function show(ProductionOrder $production): View
    {
        $production->load(['product', 'order', 'assignee']);

        $movements = $production->materialMovements()
            ->with(['material', 'creator'])
            ->latest()
            ->orderByDesc('id')
            ->get();

        $materials = Material::where('is_active', true)->orderBy('name')->get();

        return view('staff.production.show', compact('production', 'movements', 'materials'));
    }

    public function start(ProductionOrder $production): RedirectResponse
    {
        $started = DB::transaction(function () use ($production) {
            $locked = ProductionOrder::whereKey($production->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProductionOrder::STATUS_PLANNED) {
                return false;
            }

            $locked->update([
                'status' => ProductionOrder::STATUS_IN_PROGRESS,
                'started_at' => now(),
            ]);

            return true;
        });

        return $started
            ? back()->with('success', 'Produksi dimulai. Catat bahan yang dipakai selama pengerjaan.')
            : back()->with('error', 'Produksi ini tidak bisa dimulai.');
    }

    // Mencatat bahan yang dipakai: mengurangi stok bahan dan menautkan riwayatnya ke produksi ini.
    public function addMaterial(Request $request, ProductionOrder $production): RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', Rule::exists('materials', 'id')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'material_id.required' => 'Pilih bahan.',
            'material_id.exists' => 'Bahan tidak ditemukan atau nonaktif.',
            'quantity.required' => 'Isi jumlah bahan yang dipakai.',
            'quantity.numeric' => 'Jumlah harus berupa angka.',
            'quantity.decimal' => 'Jumlah maksimal 2 angka di belakang koma.',
            'quantity.min' => 'Jumlah harus lebih dari 0.',
            'quantity.max' => 'Jumlah terlalu besar.',
        ]);

        $movement = DB::transaction(function () use ($request, $production, $data) {
            // Kunci produksi dan baca ulang statusnya, kalau-kalau baru saja selesai atau dibatalkan.
            $locked = ProductionOrder::whereKey($production->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProductionOrder::STATUS_IN_PROGRESS) {
                return null;
            }

            $material = Material::findOrFail($data['material_id']);
            $note = trim((string) ($data['note'] ?? ''));

            return $material->recordMovement(
                MaterialStockMovement::TYPE_OUT,
                $data['quantity'],
                $note !== '' ? $note : 'Dipakai untuk produksi ' . $locked->production_number,
                $request->user()->id,
                $locked->id
            );
        });

        if ($movement === null) {
            return back()->with('error', 'Bahan hanya bisa dicatat saat produksi berstatus Dikerjakan.');
        }

        $movement->load('material');

        $message = 'Pemakaian bahan dicatat. Stok ' . $movement->material->name . ' sekarang '
            . Material::formatQuantity($movement->stock_after) . ' ' . $movement->material->unit . '.';

        if ((float) $movement->stock_after <= (float) $movement->material->minimum_stock) {
            $message .= ' Stok menipis.';
        }

        return back()->with('success', $message);
    }

    // Menyelesaikan produksi. Produksi stok menambah stok produk sebesar jumlah yang jadi.
    // Status pesanan yang terkait tidak diubah otomatis: staff mengubahnya sendiri.
    public function complete(Request $request, ProductionOrder $production): RedirectResponse
    {
        $data = $request->validate([
            'quantity_completed' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'quantity_completed.required' => 'Isi jumlah yang jadi.',
            'quantity_completed.integer' => 'Jumlah yang jadi harus berupa angka bulat.',
            'quantity_completed.min' => 'Jumlah yang jadi minimal 1. Kalau semuanya gagal, batalkan produksi.',
        ]);

        $result = DB::transaction(function () use ($production, $data) {
            $locked = ProductionOrder::whereKey($production->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ProductionOrder::STATUS_IN_PROGRESS) {
                return null;
            }

            if ($data['quantity_completed'] > $locked->quantity_target) {
                throw ValidationException::withMessages([
                    'quantity_completed' => 'Jumlah yang jadi tidak boleh melebihi target (' . $locked->quantity_target . ').',
                ]);
            }

            $addedToStock = false;

            if ($locked->type === ProductionOrder::TYPE_STOCK) {
                $product = Product::whereKey($locked->product_id)->lockForUpdate()->first();

                if (! $product) {
                    throw ValidationException::withMessages([
                        'quantity_completed' => 'Produk untuk produksi ini sudah tidak ada.',
                    ]);
                }

                $product->increment('stock', $data['quantity_completed']);
                $addedToStock = true;
            }

            $locked->update([
                'status' => ProductionOrder::STATUS_COMPLETED,
                'quantity_completed' => $data['quantity_completed'],
                'completed_at' => now(),
            ]);

            return $addedToStock ? 'stock' : 'done';
        });

        if ($result === null) {
            return back()->with('error', 'Produksi ini tidak sedang dikerjakan.');
        }

        if ($result === 'stock') {
            return back()->with('success', 'Produksi selesai. Stok produk bertambah ' . $data['quantity_completed'] . '.');
        }

        return back()->with('success', 'Produksi selesai. Ubah status pesanannya sendiri kalau barang sudah siap dikirim.');
    }

    public function cancel(ProductionOrder $production): RedirectResponse
    {
        $result = DB::transaction(function () use ($production) {
            $locked = ProductionOrder::whereKey($production->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                return null;
            }

            $locked->update(['status' => ProductionOrder::STATUS_CANCELLED]);

            return $locked->materialMovements()->count();
        });

        if ($result === null) {
            return back()->with('error', 'Produksi ini tidak bisa dibatalkan.');
        }

        if ($result > 0) {
            return back()->with('success', 'Produksi dibatalkan. Bahan yang sudah tercatat terpakai tidak dikembalikan otomatis. Kalau ada sisa yang masih bagus, catat sebagai stok masuk di bahannya.');
        }

        return back()->with('success', 'Produksi dibatalkan.');
    }

    // Pesanan yang boleh dikaitkan ke produksi: sudah dibayar (atau sedang diproduksi)
    // dan belum punya produksi yang aktif.
    private function availableOrders(): Builder
    {
        $taken = ProductionOrder::whereNotNull('order_id')
            ->where('status', '!=', ProductionOrder::STATUS_CANCELLED)
            ->pluck('order_id');

        return Order::with('items')
            ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_IN_PRODUCTION])
            ->whereNotIn('id', $taken);
    }

    private function assignableUsers()
    {
        return User::whereIn('role', [User::ROLE_STAFF, User::ROLE_ADMIN])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function generateNumber(): string
    {
        do {
            $number = 'PRD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (ProductionOrder::where('production_number', $number)->exists());

        return $number;
    }
}
