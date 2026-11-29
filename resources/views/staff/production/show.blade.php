@extends('layouts.panel')

@section('title', $production->production_number)

@section('content')
<a href="{{ route('staff.production.index') }}" class="text-sm text-zinc-400 hover:text-cyan-300">&larr; Daftar produksi</a>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-semibold text-cyan-300">{{ $production->production_number }}</h1>
    @include('partials.production-status', ['production' => $production])
</div>
<p class="mt-1 text-sm text-zinc-500">{{ $production->typeLabel() }} &middot; dibuat {{ $production->created_at->format('d/m/Y H:i') }}</p>

<div class="mt-6 grid gap-8 lg:grid-cols-2">
    <div class="space-y-6">
        <dl class="space-y-3 rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm">
            <div>
                <dt class="text-zinc-500">Produk</dt>
                <dd class="mt-1 text-zinc-100">{{ $production->product?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-zinc-500">Pesanan</dt>
                <dd class="mt-1 text-zinc-100">
                    @if ($production->order)
                        <a href="{{ route('staff.orders.show', $production->order) }}" class="text-cyan-300 hover:underline">
                            {{ $production->order->order_number }}
                        </a>
                        ({{ $production->order->recipient_name }})
                    @else
                        -
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-zinc-500">Target dan hasil</dt>
                <dd class="mt-1 text-zinc-100">Target {{ $production->quantity_target }}, jadi {{ $production->quantity_completed }}</dd>
            </div>
            <div>
                <dt class="text-zinc-500">Penanggung jawab</dt>
                <dd class="mt-1 text-zinc-100">{{ $production->assignee?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-zinc-500">Dimulai</dt>
                <dd class="mt-1 text-zinc-100">{{ $production->started_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-zinc-500">Selesai</dt>
                <dd class="mt-1 text-zinc-100">{{ $production->completed_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            @if ($production->notes)
                <div>
                    <dt class="text-zinc-500">Catatan</dt>
                    <dd class="mt-1 whitespace-pre-line text-zinc-100">{{ $production->notes }}</dd>
                </div>
            @endif
        </dl>

        <div>
            <h2 class="mb-3 text-lg font-semibold text-zinc-100">Bahan terpakai</h2>

            <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-800 text-zinc-400">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Bahan</th>
                            <th class="px-4 py-3">Jumlah</th>
                            <th class="px-4 py-3">Catatan</th>
                            <th class="px-4 py-3">Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movements as $movement)
                            <tr class="border-b border-zinc-800 last:border-0">
                                <td class="whitespace-nowrap px-4 py-3 text-zinc-400">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('staff.materials.show', $movement->material) }}" class="text-cyan-300 hover:underline">
                                        {{ $movement->material->name }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ \App\Models\Material::formatQuantity($movement->quantity) }} {{ $movement->material->unit }}
                                </td>
                                <td class="px-4 py-3 text-zinc-300">{{ $movement->note ?: '-' }}</td>
                                <td class="px-4 py-3 text-zinc-400">{{ $movement->creator?->name ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-zinc-500">Belum ada bahan yang dicatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if ($production->status === 'planned')
            <div class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm">
                <h2 class="text-lg font-semibold text-zinc-100">Belum dimulai</h2>
                <p class="text-zinc-400">Mulai produksi dulu supaya bahan yang dipakai bisa dicatat.</p>

                <form method="POST" action="{{ route('staff.production.start', $production) }}">
                    @csrf
                    <button type="submit"
                        class="rounded-md bg-cyan-400 px-4 py-2 font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
                        Mulai produksi
                    </button>
                </form>
            </div>
        @elseif ($production->status === 'in_progress')
            <form method="POST" action="{{ route('staff.production.materials.store', $production) }}"
                class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm">
                @csrf
                <h2 class="text-lg font-semibold text-zinc-100">Catat bahan terpakai</h2>

                <div>
                    <label for="material_id" class="mb-1 block">Bahan</label>
                    <select id="material_id" name="material_id" required
                        class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
                        <option value="">Pilih bahan</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}" @selected((string) old('material_id') === (string) $material->id)>
                                {{ $material->name }} (stok {{ \App\Models\Material::formatQuantity($material->current_stock) }} {{ $material->unit }})
                            </option>
                        @endforeach
                    </select>
                    @error('material_id')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="quantity" class="mb-1 block">Jumlah dipakai</label>
                    <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" value="{{ old('quantity') }}" required
                        class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
                    @error('quantity')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="note" class="mb-1 block">Catatan (opsional)</label>
                    <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}"
                        class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
                    @error('note')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="rounded-md bg-cyan-400 px-4 py-2 font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
                    Catat bahan
                </button>
            </form>

            <form method="POST" action="{{ route('staff.production.complete', $production) }}"
                class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm"
                onsubmit="return confirm('Selesaikan produksi ini?{{ $production->type === 'stock' ? ' Stok produk akan bertambah.' : '' }}')">
                @csrf
                <h2 class="text-lg font-semibold text-zinc-100">Selesaikan produksi</h2>

                <div>
                    <label for="quantity_completed" class="mb-1 block">Jumlah yang jadi (target {{ $production->quantity_target }})</label>
                    <input id="quantity_completed" name="quantity_completed" type="number" min="1" max="{{ $production->quantity_target }}" step="1" required
                        value="{{ old('quantity_completed', $production->quantity_target) }}"
                        class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
                    @error('quantity_completed')
                        <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <p class="text-xs text-zinc-500">
                    @if ($production->type === 'stock')
                        Stok produk di katalog akan bertambah sebesar jumlah yang jadi.
                    @else
                        Stok produk tidak berubah. Setelah ini, ubah status pesanannya sendiri kalau barang sudah siap dikirim.
                    @endif
                </p>

                <button type="submit"
                    class="rounded-md bg-green-400 px-4 py-2 font-semibold text-zinc-950 hover:bg-green-300">
                    Selesaikan
                </button>
            </form>
        @elseif ($production->status === 'completed')
            <div class="rounded-xl border border-green-500/40 bg-green-500/10 p-6 text-sm text-green-300">
                Produksi selesai dengan {{ $production->quantity_completed }} unit jadi.
                @if ($production->type === 'stock')
                    Stok produk sudah bertambah sebesar jumlah itu.
                @elseif ($production->order)
                    Status pesanan diubah manual di halaman pesanan.
                @endif
            </div>
        @else
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm text-zinc-400">
                Produksi ini dibatalkan.
            </div>
        @endif

        @if ($production->isOpen())
            <form method="POST" action="{{ route('staff.production.cancel', $production) }}"
                onsubmit="return confirm('Batalkan produksi ini?{{ $movements->isNotEmpty() ? ' Bahan yang sudah tercatat terpakai tidak dikembalikan otomatis.' : '' }}')">
                @csrf
                <button type="submit" class="text-sm text-red-400 hover:underline">Batalkan produksi</button>
            </form>
        @endif
    </div>
</div>
@endsection
