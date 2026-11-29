<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionOrder extends Model
{
    // stock        : membuat produk jadi, hasilnya menambah stok produk di katalog.
    // custom_order : membuat barang untuk satu pembeli (pesanan yang menunggu produksi
    //                atau pekerjaan custom dari WhatsApp), tidak menambah stok produk.
    public const TYPE_CUSTOM_ORDER = 'custom_order';
    public const TYPE_STOCK = 'stock';

    public const TYPE_LABELS = [
        self::TYPE_STOCK => 'Produksi stok',
        self::TYPE_CUSTOM_ORDER => 'Produksi pesanan',
    ];

    public const STATUS_PLANNED = 'planned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_PLANNED => 'Direncanakan',
        self::STATUS_IN_PROGRESS => 'Dikerjakan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'production_number',
        'type',
        'order_id',
        'product_id',
        'assigned_to',
        'quantity_target',
        'quantity_completed',
        'status',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    // Masih bisa dibatalkan: belum selesai dan belum dibatalkan.
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PLANNED, self::STATUS_IN_PROGRESS], true);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Bahan yang dipakai di produksi ini: baris riwayat stok bahan bertipe "out".
    public function materialMovements(): HasMany
    {
        return $this->hasMany(MaterialStockMovement::class);
    }
}
