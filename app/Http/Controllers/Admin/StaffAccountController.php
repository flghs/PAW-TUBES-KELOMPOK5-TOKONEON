<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Admin mengelola akun staff. Akun tidak dihapus, hanya dinonaktifkan,
// supaya riwayat pesanan dan produksi yang ditangani tetap utuh.
class StaffAccountController extends Controller
{
    public function index(): View
    {
        $accounts = User::where('role', User::ROLE_STAFF)->orderBy('name')->get();

        return view('admin.staff-accounts.index', compact('accounts'));
    }

    public function create(): View
    {
        return view('admin.staff-accounts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);

        $data = $request->validate(
            array_merge($this->rules(), [
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]),
            $this->messages()
        );

        // role dan is_active tidak ada di $fillable, jadi diisi dengan forceFill di kode server ini.
        $account = new User();
        $account->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => User::ROLE_STAFF,
            'is_active' => true,
        ])->save();

        return redirect()
            ->route('admin.staff-accounts.index')
            ->with('success', 'Akun staff dibuat. Berikan email dan password awalnya ke staff, dan minta ia menggantinya.');
    }

    public function edit(User $account): View
    {
        $this->ensureStaff($account);

        return view('admin.staff-accounts.edit', compact('account'));
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $this->ensureStaff($account);
        $this->normalizeEmail($request);

        $data = $request->validate($this->rules($account), $this->messages());

        $account->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        return redirect()
            ->route('admin.staff-accounts.index')
            ->with('success', 'Data staff diperbarui.');
    }

    public function toggle(Request $request, User $account): RedirectResponse
    {
        $this->ensureStaff($account);

        if ($account->id === $request->user()->id) {
            return back()->with('error', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }

        $account->forceFill(['is_active' => ! $account->is_active])->save();

        if (! $account->is_active) {
            // Keluarkan dari semua perangkat saat itu juga.
            $this->endSessions($account);

            return back()->with('success', 'Akun dinonaktifkan dan langsung dikeluarkan dari semua perangkat.');
        }

        return back()->with('success', 'Akun diaktifkan lagi.');
    }

    public function resetPassword(Request $request, User $account): RedirectResponse
    {
        $this->ensureStaff($account);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Isi password baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $account->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        // Password lama tidak boleh dipakai lagi di perangkat mana pun.
        $this->endSessions($account);

        return back()->with('success', 'Password staff direset. Berikan password barunya ke staff.');
    }

    // Halaman ini hanya mengelola akun staff.
    private function ensureStaff(User $account): void
    {
        abort_unless($account->role === User::ROLE_STAFF, 404);
    }

    private function normalizeEmail(Request $request): void
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
    }

    private function endSessions(User $account): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $account->id)
                ->delete();
        }
    }

    private function rules(?User $account = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account?->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Isi nama staff.',
            'email.required' => 'Isi email.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda + atau -.',
            'password.required' => 'Isi password awal.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}
