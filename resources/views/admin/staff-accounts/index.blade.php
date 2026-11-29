@extends('layouts.panel')

@section('title', 'Akun Staff')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-2xl font-semibold text-cyan-300">Akun staff</h1>

    <a href="{{ route('admin.staff-accounts.create') }}"
        class="rounded-md border border-pink-500 px-4 py-2 text-sm text-pink-400 shadow-[0_0_12px_rgba(236,72,153,0.5)] hover:bg-pink-500/10">
        Tambah staff
    </a>
</div>

<div class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-zinc-800 text-zinc-400">
            <tr>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Email</th>
                <th class="px-4 py-3">Telepon</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Dibuat</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($accounts as $account)
                <tr class="border-b border-zinc-800 last:border-0">
                    <td class="px-4 py-3">{{ $account->name }}</td>
                    <td class="px-4 py-3 text-zinc-400">{{ $account->email }}</td>
                    <td class="px-4 py-3 text-zinc-400">{{ $account->phone ?: '-' }}</td>
                    <td class="px-4 py-3">
                        @if ($account->is_active)
                            <span class="rounded-full border border-green-500/50 px-2 py-0.5 text-xs text-green-300">Aktif</span>
                        @else
                            <span class="rounded-full border border-zinc-600 px-2 py-0.5 text-xs text-zinc-400">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-zinc-400">{{ $account->created_at->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-4">
                            <a href="{{ route('admin.staff-accounts.edit', $account) }}" class="text-cyan-300 hover:underline">Ubah</a>

                            <form method="POST" action="{{ route('admin.staff-accounts.toggle', $account) }}"
                                onsubmit="return confirm('{{ $account->is_active ? 'Nonaktifkan akun ini? Staff langsung dikeluarkan dari semua perangkat.' : 'Aktifkan akun ini lagi?' }}')">
                                @csrf
                                <button type="submit" class="{{ $account->is_active ? 'text-red-400' : 'text-green-300' }} hover:underline">
                                    {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-zinc-500">Belum ada akun staff.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
