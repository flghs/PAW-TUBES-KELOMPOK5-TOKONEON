@extends('layouts.panel')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-cyan-300">Laporan penjualan</h1>

    <a href="{{ route('admin.reports.sales.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
        class="rounded-md border border-pink-500 px-4 py-2 text-sm text-pink-400 shadow-[0_0_12px_rgba(236,72,153,0.5)] hover:bg-pink-500/10">
        Unduh CSV
    </a>
</div>

<form method="GET" action="{{ route('admin.reports.sales') }}" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end">
    <div>
        <label for="from" class="mb-1 block text-sm text-zinc-400">Dari</label>
        <input id="from" name="from" type="date" value="{{ $from->toDateString() }}"
            class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm focus:border-cyan-400 focus:outline-none">
    </div>
    <div>
        <label for="to" class="mb-1 block text-sm text-zinc-400">Sampai</label>
        <input id="to" name="to" type="date" value="{{ $to->toDateString() }}"
            class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm focus:border-cyan-400 focus:outline-none">
    </div>
    <button type="submit"
        class="rounded-md bg-cyan-400 px-4 py-2 text-sm font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
        Terapkan
    </button>
</form>
@error('from')
    <p class="mb-4 text-sm text-red-400">{{ $message }}</p>
@enderror
@error('to')
    <p class="mb-4 text-sm text-red-400">{{ $message }}</p>
@enderror

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
        <p class="text-sm text-zinc-400">Omzet</p>
        <p class="mt-2 text-2xl font-semibold text-cyan-300">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
    </div>
    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
        <p class="text-sm text-zinc-400">Jumlah pesanan</p>
        <p class="mt-2 text-2xl font-semibold text-cyan-300">{{ $count }}</p>
    </div>
    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
        <p class="text-sm text-zinc-400">Rata-rata per pesanan</p>
        <p class="mt-2 text-2xl font-semibold text-cyan-300">Rp {{ number_format($average, 0, ',', '.') }}</p>
    </div>
</div>
<p class="mt-2 text-xs text-zinc-500">
    Yang dihitung: pesanan yang pembayarannya disetujui pada rentang tanggal ini dan tidak dibatalkan.
    Pesanan yang uangnya dikembalikan (dibatalkan) tidak masuk.
</p>

<div class="mt-8 grid gap-8 lg:grid-cols-2">
    <div>
        <h2 class="mb-3 text-lg font-semibold text-zinc-100">Produk terlaris</h2>
        <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-800 text-zinc-400">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Terjual</th>
                        <th class="px-4 py-3 text-right">Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topProducts as $product)
                        <tr class="border-b border-zinc-800 last:border-0">
                            <td class="px-4 py-3">{{ $product['name'] }}</td>
                            <td class="px-4 py-3">{{ $product['quantity'] }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($product['revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-zinc-500">Belum ada penjualan di rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <h2 class="mb-3 text-lg font-semibold text-zinc-100">Per hari</h2>
        <div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-800 text-zinc-400">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pesanan</th>
                        <th class="px-4 py-3 text-right">Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daily as $day => $row)
                        <tr class="border-b border-zinc-800 last:border-0">
                            <td class="px-4 py-3">{{ \Carbon\Carbon::parse($day)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $row['orders'] }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-zinc-500">Belum ada penjualan di rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
