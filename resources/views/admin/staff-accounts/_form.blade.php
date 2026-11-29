{{-- Dipakai oleh create dan edit. $account bernilai null saat membuat staff baru. --}}
<form method="POST" action="{{ $action }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6">
    @csrf
    @if ($account)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1 block text-sm">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name', $account?->name) }}" required
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        @error('name')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-1 block text-sm">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $account?->email) }}" required
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        @error('email')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="mb-1 block text-sm">Telepon (opsional)</label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $account?->phone) }}"
            class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
        @error('phone')
            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </div>

    @unless ($account)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm">Password awal</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
                <p class="mt-1 text-xs text-zinc-500">Minimal 8 karakter.</p>
                @error('password')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm">Ulangi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                    class="w-full rounded-md border border-zinc-700 bg-zinc-950 px-3 py-2 focus:border-cyan-400 focus:outline-none">
            </div>
        </div>
    @endunless

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-cyan-400 px-4 py-2 font-semibold text-zinc-950 shadow-[0_0_16px_rgba(34,211,238,0.6)] hover:bg-cyan-300">
            {{ $submit }}
        </button>
        <a href="{{ route('admin.staff-accounts.index') }}" class="text-sm text-zinc-400 hover:text-zinc-200">Batal</a>
    </div>
</form>
