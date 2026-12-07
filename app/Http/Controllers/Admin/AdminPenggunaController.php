<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
<<<<<<< Updated upstream
use App\Models\ActivityLog;
=======
>>>>>>> Stashed changes
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminPenggunaController extends Controller
{
    private function isAdminUser(User $user): bool
    {
        $adminEmail = 'admin@kampus.ac.id';
        $hasAdminRole = Schema::hasColumn('users', 'role') && strtolower((string) $user->role) === 'admin';
        $isAdminEmail = strtolower((string) $user->email) === strtolower($adminEmail);
        $isAdminNim = in_array((string) $user->nim, ['0', '000000000', '-'], true);

        return $hasAdminRole || $isAdminEmail || $isAdminNim;
    }

    public function index(Request $request)
    {
        $admin = Auth::user();
        $initials = 'AD';
        if ($admin && !empty($admin->name)) {
            $parts = preg_split('/\s+/', trim($admin->name));
            $initials = strtoupper(
                substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1))
            );
        }

<<<<<<< Updated upstream
        // Ambil khusus mahasiswa (kecualikan akun admin tunggal)
        $semuaMahasiswa = User::whereNotNull('nim')
            ->where('nim', '!=', '')
            ->whereNotIn('nim', ['0', '000000000', '-'])
            ->whereRaw('LOWER(email) != ?', ['admin@kampus.ac.id'])
            ->when(
                Schema::hasColumn('users', 'role'),
                fn ($q) => $q->where(function ($sub) {
                    $sub->whereNull('role')->orWhereRaw('LOWER(role) != ?', ['admin']);
                })
            )
            ->latest()
            ->get();

        $allUsers = $semuaMahasiswa->map(function (User $mahasiswa) {
            $isAktif = strtolower((string) ($mahasiswa->status ?? 'aktif')) === 'aktif';

            return [
                'id' => $mahasiswa->id,
                'nama' => $mahasiswa->name,
                'nim' => $mahasiswa->nim,
                'prodi' => $mahasiswa->program_studi ?? $mahasiswa->prodi ?? '-',
                'status' => $isAktif ? 'Aktif' : 'Nonaktif',
                'is_aktif' => $isAktif,
            ];
        });

=======
>>>>>>> Stashed changes
        $search = trim((string) $request->get('search', ''));
        $users = collect([]);

        if (Schema::hasTable('users')) {
            $query = User::query();

            if (Schema::hasColumn('users', 'role')) {
                $query->where('role', '!=', 'admin');
            } elseif ($admin) {
                $query->where('id', '!=', $admin->id);
            }

            if ($search !== '') {
                $lower = mb_strtolower($search);
                $query->where(function ($q) use ($lower) {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$lower}%"]);
                    if (Schema::hasColumn('users', 'nim')) {
                        $q->orWhereRaw('LOWER(nim) LIKE ?', ["%{$lower}%"]);
                    }
                    if (Schema::hasColumn('users', 'prodi')) {
                        $q->orWhereRaw('LOWER(prodi) LIKE ?', ["%{$lower}%"]);
                    }
                });
            }

            $hasIsActive = Schema::hasColumn('users', 'is_active');
            $hasStatus = Schema::hasColumn('users', 'status');

            $users = $query->latest()->get()->map(function (User $u) use ($hasIsActive, $hasStatus) {
                $isAktif = true;
                if ($hasIsActive) {
                    $isAktif = (bool) $u->is_active;
                } elseif ($hasStatus) {
                    $isAktif = strtolower((string) $u->status) !== 'nonaktif';
                }

                return [
                    'id' => $u->id,
                    'nama' => $u->name ?? '-',
                    'nim' => $u->nim ?? '-',
                    'prodi' => $u->prodi ?? '-',
                    'status' => $isAktif ? 'Aktif' : 'Nonaktif',
                ];
            })->values();
        }

        return view('admin.pengguna.index', compact('users', 'search', 'initials'));
    }

    public function toggleStatus($id)
    {
<<<<<<< Updated upstream
        $mahasiswa = User::findOrFail($id);

        if ($this->isAdminUser($mahasiswa)) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('error', 'Akun admin tidak dapat diubah statusnya di menu Kelola Pengguna.');
        }

        $currentStatus = strtolower((string) ($mahasiswa->status ?? 'aktif'));
        $nextStatus = $currentStatus === 'aktif' ? 'nonaktif' : 'aktif';

        $mahasiswa->status = $nextStatus;
        $mahasiswa->save();

        $labelStatus = $nextStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::create([
            'deskripsi' => "Akun mahasiswa <strong>{$mahasiswa->name}</strong> ({$mahasiswa->nim}) {$labelStatus} oleh admin.",
        ]);
=======
        if (Schema::hasTable('users')) {
            $mahasiswa = User::findOrFail($id);

            if (Schema::hasColumn('users', 'is_active')) {
                $mahasiswa->update(['is_active' => !((bool) $mahasiswa->is_active)]);
            } elseif (Schema::hasColumn('users', 'status')) {
                $current = strtolower((string) $mahasiswa->status);
                $mahasiswa->update(['status' => $current === 'nonaktif' ? 'aktif' : 'nonaktif']);
            }
        }
>>>>>>> Stashed changes

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', "Status {$mahasiswa->name} berhasil diubah menjadi " . ucfirst($nextStatus) . '.');
    }
}