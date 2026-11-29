@extends('layouts.panel')

@section('title', 'Dashboard Staff')

@section('content')
<h1 class="text-2xl font-semibold text-cyan-300">Dashboard Staff</h1>
<p class="mt-1 mb-6 text-sm text-zinc-400">Halo, {{ auth()->user()->name }}. Ini yang perlu ditangani sekarang.</p>

@include('partials.dashboard-cards', ['stats' => $stats])

@include('partials.recent-orders', ['recentOrders' => $recentOrders])
@endsection
