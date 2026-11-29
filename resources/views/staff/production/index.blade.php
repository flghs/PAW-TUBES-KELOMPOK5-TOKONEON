@extends('layouts.panel')

@section('title', 'Produksi')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-semibold text-cyan-300">Produksi</h1>

    <a href="{{ route('staff.production.create') }}"
        class="rounded-md border border-pink-500 px-4 py-2 text-sm text-pink-400 shadow-[0_0_12px_rgba(236,72,153,0.5)] hover:bg-pink-500/10">
        Buat produksi
    </a>
</div>

<form method="GET" action="{{ route('staff.production.index') }}" class="mb-6 flex flex-col gap-3 lg:flex-row">
    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nomor produksi"
        class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm focus:border-cyan-400 focus:outline-none">

    <select name="status"
        class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm focus:border-cyan-400 focus:outline-none">
        <option value="">Semua status</option>
        @foreach (\App\Models\ProductionOrder::STATUS_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <select name="type"
        class="rounded-md border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm focus:border-cyan-400 focus:outline-none">
        <option value="">Semua jenis</option>
        @foreach (\App\Models\ProductionOrder::TYPE_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit"
        class="rounded-md bg-cyan-400 px-4 py-2 text-sm font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
        Filter
    </button>

    @if (! empty($filters['q']) || ! empty($filters['status']) || ! empty($filters['type']))
        <a href="{{ route('staff.production.index') }}" class="self-center text-sm text-zinc-400 hover:text-zinc-200">Reset</a>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-zinc-800 text-zinc-400">
            <tr>
                <th class="px-4 py-3">Nomor</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Untuk</th>
                <th class="px-4 py-3">Target</th>
                <th class="px-4 py-3">Jadi</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Penanggung jawab</th>
                <th class="px-4 py-3">Dibuat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($productions as $production)
                <tr class="border-b border-zinc-800 last:border-0">
                    <td class="px-4 py-3">
                        <a href="{{ route('staff.production.show', $production) }}" class="text-cyan-300 hover:underline">
                            {{ $production->production_number }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-zinc-400">{{ $production->typeLabel() }}</td>
                    <td class="px-4 py-3">
                        {{ $production->product?->name ?? '-' }}
                        @if ($production->order)
                            <span class="block text-xs text-zinc-500">{{ $production->order->order_number }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $production->quantity_target }}</td>
                    <td class="px-4 py-3">{{ $production->quantity_completed }}</td>
                    <td class="px-4 py-3">@include('partials.production-status', ['production' => $production])</td>
                    <td class="px-4 py-3 text-zinc-400">{{ $production->assignee?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-zinc-400">{{ $production->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-6 text-center text-zinc-500">Belum ada produksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pager', ['paginator' => $productions])
@endsection
