@extends('layouts.panel')

@section('title', 'Ubah Staff')

@section('content')
<a href="{{ route('admin.staff-accounts.index') }}" class="text-sm text-zinc-400 hover:text-cyan-300">&larr; Akun staff</a>

<h1 class="mt-6 text-2xl font-semibold text-cyan-300">Ubah staff</h1>

@include('admin.staff-accounts._form', [
    'account' => $account,
    'action' => route('admin.staff-accounts.update', $account),
    'submit' => 'Simpan perubahan',
])

<form method="POST" action="{{ route('admin.staff-accounts.password', $account) }}"
    class="mt-8 max-w-xl space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6"
    onsubmit="return confirm('Reset password staff ini? Ia langsung dikeluarkan dari semua perangkat.')">
    @csrf
    <h2 class="text-lg font-semibold text-zinc-100">Reset password</h2>
    <p class="text-sm text-zinc-400">Isi password baru, lalu berikan ke staff. Password lama tidak berlaku lagi.</p>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="reset_password" class="mb-1 block text-sm">Password baru</label>
            <input id="reset_password" name="password" type="password" required autocomplete="new-password"
                class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            @error('password')
                <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="reset_password_confirmation" class="mb-1 block text-sm">Ulangi password</label>
            <input id="reset_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        </div>
    </div>

    <button type="submit" class="rounded-md border border-red-500 px-4 py-2 text-sm text-red-300 hover:bg-red-500/10">
        Reset password
    </button>
</form>
@endsection
