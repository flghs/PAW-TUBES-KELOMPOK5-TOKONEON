@extends('layouts.panel')

@section('title', 'Dashboard Admin')

@section('content')
<h1 class="text-2xl font-semibold text-cyan-300">Dashboard Admin</h1>
<p class="mt-1 mb-6 text-sm text-zinc-400">Halo, {{ auth()->user()->name }}.</p>

<h2 class="mb-3 text-lg font-semibold text-zinc-100">Perlu ditangani</h2>
@include('partials.dashboard-cards', ['stats' => $stats])

<h2 class="mb-3 mt-10 text-lg font-semibold text-zinc-100">Bulan ini</h2>
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <a href="{{ route('admin.reports.sales') }}" class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-cyan-400">
        <p class="text-sm text-zinc-400">Omzet</p>
        <p class="mt-2 text-2xl font-semibold text-cyan-300">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</p>
    </a>

    <a href="{{ route('admin.reports.sales') }}" class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-cyan-400">
        <p class="text-sm text-zinc-400">Pesanan lunas</p>
        <p class="mt-2 text-3xl font-semibold text-cyan-300">{{ $monthOrders }}</p>
    </a>

    <a href="{{ route('admin.products.index') }}"
        class="block rounded-xl border p-5 hover:border-cyan-400 {{ $outOfStock > 0 ? 'border-yellow-500/50 bg-yellow-500/5' : 'border-zinc-800 bg-zinc-900' }}">
        <p class="text-sm text-zinc-400">Produk aktif stok habis</p>
        <p class="mt-2 text-3xl font-semibold {{ $outOfStock > 0 ? 'text-yellow-300' : 'text-cyan-300' }}">{{ $outOfStock }}</p>
    </a>

    <a href="{{ route('admin.staff-accounts.index') }}" class="block rounded-xl border border-zinc-800 bg-zinc-900 p-5 hover:border-cyan-400">
        <p class="text-sm text-zinc-400">Staff aktif</p>
        <p class="mt-2 text-3xl font-semibold text-cyan-300">{{ $activeStaff }}</p>
    </a>
</div>
<p class="mt-2 text-xs text-zinc-500">Omzet dan pesanan lunas dihitung dari pesanan yang pembayarannya disetujui bulan ini dan tidak dibatalkan.</p>

@include('partials.recent-orders', ['recentOrders' => $recentOrders])
@endsection
