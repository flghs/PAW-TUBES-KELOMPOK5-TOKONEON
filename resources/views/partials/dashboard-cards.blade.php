@php
    $cards = [
        [
            'label' => 'Bukti bayar menunggu pemeriksaan',
            'value' => $stats['pendingReview'],
            'url' => route('staff.orders.index', ['status' => 'pending_payment', 'payment_status' => 'pending_review']),
        ],
        [
            'label' => 'Pesanan perlu dihubungi (stok kurang)',
            'value' => $stats['stockShort'],
            'url' => route('staff.orders.index', ['attention' => 1]),
        ],
        [
            'label' => 'Produksi sedang dikerjakan',
            'value' => $stats['productionActive'],
            'url' => route('staff.production.index', ['status' => 'in_progress']),
            'info' => true,
        ],
        [
            'label' => 'Bahan stok menipis',
            'value' => $stats['lowMaterials'],
            'url' => route('staff.materials.index', ['low' => 1]),
        ],
    ];
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($cards as $card)
        @php($needsAttention = empty($card['info']) && $card['value'] > 0)
        <a href="{{ $card['url'] }}"
            class="block rounded-xl border p-5 hover:border-cyan-400 {{ $needsAttention ? 'border-yellow-500/50 bg-yellow-500/5' : 'border-zinc-800 bg-zinc-900' }}">
            <p class="text-sm text-zinc-400">{{ $card['label'] }}</p>
            <p class="mt-2 text-3xl font-semibold {{ $needsAttention ? 'text-yellow-300' : 'text-cyan-300' }}">{{ $card['value'] }}</p>
        </a>
    @endforeach
</div>
