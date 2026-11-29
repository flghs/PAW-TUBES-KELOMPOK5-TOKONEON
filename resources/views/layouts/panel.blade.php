<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel') - Neon Store</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased">
    @php($user = auth()->user())
    @php($lowMaterials = \App\Models\Material::lowStockCount())

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="w-full shrink-0 border-b border-zinc-800 bg-zinc-900 p-4 md:w-60 md:border-b-0 md:border-r">
            <a href="{{ route('dashboard') }}" class="block text-xl font-bold text-cyan-300 drop-shadow-[0_0_8px_rgba(34,211,238,0.9)]">Neon Store</a>
            <p class="mt-1 text-xs uppercase tracking-widest text-pink-400">{{ $user->role }}</p>

            <nav class="mt-6 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}"
                    class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.dashboard', 'staff.dashboard') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                    Dashboard
                </a>

                <a href="{{ route('staff.orders.index') }}"
                    class="block rounded-md px-3 py-2 {{ request()->routeIs('staff.orders.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                    Pesanan
                </a>

                <a href="{{ route('staff.production.index') }}"
                    class="block rounded-md px-3 py-2 {{ request()->routeIs('staff.production.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                    Produksi
                </a>

                <a href="{{ route('staff.materials.index') }}"
                    class="flex items-center justify-between rounded-md px-3 py-2 {{ request()->routeIs('staff.materials.*', 'admin.materials.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                    <span>Bahan baku</span>
                    @if ($lowMaterials > 0)
                        <span class="rounded-full border border-yellow-500/50 px-2 py-0.5 text-xs text-yellow-300">{{ $lowMaterials }}</span>
                    @endif
                </a>

                @if ($user->isAdmin())
                    <a href="{{ route('admin.products.index') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.products.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Produk
                    </a>
                    <a href="{{ route('admin.categories.index') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.categories.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Kategori
                    </a>
                    <a href="{{ route('admin.gallery.index') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.gallery.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Galeri custom
                    </a>

                    <p class="px-3 pt-4 text-xs uppercase tracking-widest text-zinc-500">Admin</p>
                    <a href="{{ route('admin.reports.sales') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.reports.sales*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Laporan penjualan
                    </a>
                    <a href="{{ route('admin.reports.materials') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.reports.materials*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Laporan bahan
                    </a>
                    <a href="{{ route('admin.staff-accounts.index') }}"
                        class="block rounded-md px-3 py-2 {{ request()->routeIs('admin.staff-accounts.*') ? 'bg-cyan-400/10 text-cyan-300' : 'text-zinc-300 hover:bg-zinc-800' }}">
                        Akun staff
                    </a>
                @endif
            </nav>

            <div class="mt-6 space-y-2 text-sm">
                <a href="{{ route('account.password.edit') }}"
                    class="block {{ request()->routeIs('account.*') ? 'text-cyan-300' : 'text-zinc-400 hover:text-cyan-300' }}">
                    Ganti password
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-zinc-400 hover:text-pink-400">Keluar</button>
                </form>
            </div>
        </aside>

        <main class="flex-1 p-6 md:p-10">
            @if (session('success'))
                <div class="mb-6 rounded-md border border-cyan-500/40 bg-cyan-500/10 px-4 py-3 text-sm text-cyan-200">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 rounded-md border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
