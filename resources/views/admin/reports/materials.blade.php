@extends('layouts.panel')

@section('title', 'Laporan Bahan')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold text-cyan-300">Laporan penggunaan bahan</h1>

    <a href="{{ route('admin.reports.materials.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
        class="rounded-md border border-pink-500 px-4 py-2 text-sm text-pink-400 shadow-[0_0_12px_rgba(236,72,153,0.5)] hover:bg-pink-500/10">
        Unduh CSV
    </a>
</div>

<form method="GET" action="{{ route('admin.reports.materials') }}" class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end">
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

<div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-zinc-800 text-zinc-400">
            <tr>
                <th class="px-4 py-3">Bahan</th>
                <th class="px-4 py-3">Masuk</th>
                <th class="px-4 py-3">Keluar</th>
                <th class="px-4 py-3">Dipakai produksi</th>
                <th class="px-4 py-3">Koreksi</th>
                <th class="px-4 py-3">Stok sekarang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php($material = $row['material'])
                <tr class="border-b border-zinc-800 last:border-0">
                    <td class="px-4 py-3">
                        <a href="{{ route('staff.materials.show', $material) }}" class="text-cyan-300 hover:underline">{{ $material->name }}</a>
                        <span class="block text-xs text-zinc-500">{{ $material->code }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">{{ \App\Models\Material::formatQuantity($row['in']) }} {{ $material->unit }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ \App\Models\Material::formatQuantity($row['out']) }} {{ $material->unit }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ \App\Models\Material::formatQuantity($row['production']) }} {{ $material->unit }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                        {{ $row['adjustment'] > 0 ? '+' : '' }}{{ \App\Models\Material::formatQuantity($row['adjustment']) }} {{ $material->unit }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ \App\Models\Material::formatQuantity($material->current_stock) }} {{ $material->unit }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-zinc-500">Belum ada bahan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-zinc-500">
    Keluar sudah termasuk bahan yang dipakai produksi. Koreksi adalah selisih hasil hitung fisik (bisa plus atau minus).
    Stok sekarang adalah stok saat ini, bukan akhir rentang tanggal.
</p>
@endsection
