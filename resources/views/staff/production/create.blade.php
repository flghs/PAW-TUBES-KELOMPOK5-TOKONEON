@extends('layouts.panel')

@section('title', 'Buat Produksi')

@section('content')
<a href="{{ route('staff.production.index') }}" class="text-sm text-zinc-400 hover:text-cyan-300">&larr; Daftar produksi</a>

<h1 class="mt-6 text-2xl font-semibold text-cyan-300">Buat produksi</h1>

<form method="POST" action="{{ route('staff.production.store') }}"
    class="mt-6 max-w-xl space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-sm">
    @csrf

    <div>
        <label for="type" class="mb-1 block">Jenis produksi</label>
        <select id="type" name="type" required
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            @foreach (\App\Models\ProductionOrder::TYPE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $defaults['type']) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-zinc-500">
            Produksi stok: hasilnya menambah stok produk di katalog.
            Produksi pesanan: barang untuk satu pembeli (pesanan yang menunggu atau custom dari WhatsApp), tidak menambah stok.
        </p>
        @error('type')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="product_id" class="mb-1 block">Produk</label>
        <select id="product_id" name="product_id"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            <option value="">Tidak ada</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected((string) old('product_id', $defaults['product_id']) === (string) $product->id)>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-zinc-500">Wajib untuk produksi stok.</p>
        @error('product_id')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="order_id" class="mb-1 block">Pesanan (opsional)</label>
        <select id="order_id" name="order_id"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            <option value="">Tidak terkait pesanan di website</option>
            @foreach ($orders as $order)
                @php($item = $order->items->first())
                <option value="{{ $order->id }}" @selected((string) old('order_id', $defaults['order_id']) === (string) $order->id)>
                    {{ $order->order_number }} - {{ $order->recipient_name }}@if ($item) ({{ $item->item_name }} x{{ $item->quantity }})@endif
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-zinc-500">Hanya untuk produksi pesanan. Daftar berisi pesanan berstatus Dibayar atau Diproduksi yang belum punya produksi.</p>
        @error('order_id')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="quantity_target" class="mb-1 block">Jumlah target</label>
        <input id="quantity_target" name="quantity_target" type="number" min="1" step="1" required
            value="{{ old('quantity_target', $defaults['quantity_target']) }}"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        @error('quantity_target')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="assigned_to" class="mb-1 block">Penanggung jawab</label>
        <select id="assigned_to" name="assigned_to"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            @foreach ($staffUsers as $staffUser)
                <option value="{{ $staffUser->id }}" @selected((string) old('assigned_to', auth()->id()) === (string) $staffUser->id)>
                    {{ $staffUser->name }}
                </option>
            @endforeach
        </select>
        @error('assigned_to')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="notes" class="mb-1 block">Catatan</label>
        <textarea id="notes" name="notes" rows="3"
            placeholder="Contoh: Neon 'Good Vibes' pink 60 x 30 cm, pesanan dari WhatsApp"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">{{ old('notes') }}</textarea>
        <p class="mt-1 text-xs text-zinc-500">Wajib untuk produksi pesanan yang tidak terkait pesanan di website.</p>
        @error('notes')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-cyan-400 px-4 py-2 font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
            Buat produksi
        </button>
        <a href="{{ route('staff.production.index') }}" class="text-zinc-400 hover:text-zinc-200">Batal</a>
    </div>
</form>
@endsection
