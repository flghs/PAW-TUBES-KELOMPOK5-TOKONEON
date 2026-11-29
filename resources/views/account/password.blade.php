@extends('layouts.panel')

@section('title', 'Ganti Password')

@section('content')
<h1 class="text-2xl font-semibold text-cyan-300">Ganti password</h1>

<form method="POST" action="{{ route('account.password.update') }}"
    class="mt-6 max-w-md space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
    @csrf
    @method('PUT')

    <div>
        <label for="current_password" class="mb-1 block text-sm">Password sekarang</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        @error('current_password')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm">Password baru</label>
        <input id="password" name="password" type="password" required autocomplete="new-password"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        <p class="mt-1 text-xs text-zinc-500">Minimal 8 karakter dan berbeda dari yang sekarang.</p>
        @error('password')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-1 block text-sm">Ulangi password baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
    </div>

    <button type="submit"
        class="rounded-md bg-cyan-400 px-4 py-2 font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
        Simpan password
    </button>
</form>
@endsection
