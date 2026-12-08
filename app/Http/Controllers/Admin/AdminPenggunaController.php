<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminPenggunaController extends Controller
{
    private function isAdminUser(User $user): bool
    {
        $adminEmail = 'admin@kampus.ac.id';

        $hasAdminRole = Schema::hasColumn('users', 'role')
            && strtolower((string) $user->role) === 'admin';

        $isAdminEmail = strtolower((string) $user->email) === $adminEmail;

        $isAdminNim = in_array(
            (string) ($user->nim ?? ''),
            ['0', '000000000', '-'],
            true
        );

        return $hasAdminRole || $isAdminEmail || $isAdminNim;
    }

    public function index(Request $request)
    {
        $admin = Auth::user();

        $initials = 'AD';

        if ($admin && !empty($admin->name)) {
            $parts = preg_split('/\s+/', trim($admin->name));

            $initials = strtoupper(
                substr($parts[0], 0, 1) .
                (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1))
            );
        }

        $search = trim((string) $request->get('search', ''));
        $users = collect([]);

        if (Schema::hasTable('users')) {
            $query = User::query();

            // Kecualikan akun admin
            if (Schema::hasColumn('users', 'role')) {
                $query->where(function ($q) {
                    $q->whereNull('role')
                        ->orWhereRaw('LOWER(role) != ?', ['admin']);
                });
            }

            if (Schema::hasColumn('users', 'email')) {
                $query->whereRaw('LOWER(email) != ?', ['admin@kampus.ac.id']);
            }

            if (Schema::hasColumn('users', 'nim')) {
                $query->whereNotNull('nim')
                    ->where('nim', '!=', '')
                    ->whereNotIn('nim', ['0', '000000000', '-']);
            } elseif ($admin) {
                $query->where('id', '!=', $admin->id);
            }

            // Pencarian mahasiswa
            if ($search !== '') {
                $lower = mb_strtolower($search);

                $query->where(function ($q) use ($lower) {
                    if (Schema::hasColumn('users', 'name')) {
                        $q->whereRaw('LOWER(name) LIKE ?', ["%{$lower}%"]);
                    }

                    if (Schema::hasColumn('users', 'nim')) {
                        $q->orWhereRaw('LOWER(nim) LIKE ?', ["%{$lower}%"]);
                    }

                    if (Schema::hasColumn('users', 'prodi')) {
                        $q->orWhereRaw('LOWER(prodi) LIKE ?', ["%{$lower}%"]);
                    }

                    if (Schema::hasColumn('users', 'program_studi')) {
                        $q->orWhereRaw('LOWER(program_studi) LIKE ?', ["%{$lower}%"]);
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
                    $isAktif = strtolower((string) $u->status) === 'aktif';
                }

                return [
                    'id' => $u->id,
                    'nama' => $u->name ?? '-',
                    'nim' => $u->nim ?? '-',
                    'prodi' => $u->program_studi ?? $u->prodi ?? '-',
                    'status' => $isAktif ? 'Aktif' : 'Nonaktif',
                ];
            })->values();
        }

        return view('admin.pengguna.index', compact(
            'users',
            'search',
            'initials'
        ));
    }

    public function toggleStatus($id)
    {
        $mahasiswa = User::findOrFail($id);

        // Pastikan akun admin tidak bisa diubah
        if ($this->isAdminUser($mahasiswa)) {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('error', 'Akun admin tidak dapat diubah statusnya di menu Kelola Pengguna.');
        }

        // Ubah status akun
        if (Schema::hasColumn('users', 'status')) {
            $currentStatus = strtolower((string) ($mahasiswa->status ?? 'aktif'));
            $nextStatus = $currentStatus === 'aktif' ? 'nonaktif' : 'aktif';

            $mahasiswa->status = $nextStatus;
            $mahasiswa->save();

        } elseif (Schema::hasColumn('users', 'is_active')) {
            $nextStatus = (bool) $mahasiswa->is_active ? 'nonaktif' : 'aktif';

            $mahasiswa->is_active = $nextStatus === 'aktif';
            $mahasiswa->save();

        } else {
            return redirect()
                ->route('admin.pengguna.index')
                ->with('error', 'Kolom status pengguna belum tersedia di database.');
        }

        $labelStatus = $nextStatus === 'aktif'
            ? 'diaktifkan'
            : 'dinonaktifkan';

        // Catat aktivitas admin jika tabel tersedia
        if (
            Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')
        ) {
            ActivityLog::create([
                'deskripsi' => "Akun mahasiswa <strong>{$mahasiswa->name}</strong> ({$mahasiswa->nim}) {$labelStatus} oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', "Status {$mahasiswa->name} berhasil diubah menjadi " . ucfirst($nextStatus) . '.');
    }
}
