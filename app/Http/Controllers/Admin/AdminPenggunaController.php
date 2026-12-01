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
        $hasAdminRole = Schema::hasColumn('users', 'role') && strtolower((string) $user->role) === 'admin';
        $isAdminEmail = strtolower((string) $user->email) === strtolower($adminEmail);
        $isAdminNim = in_array((string) $user->nim, ['0', '000000000', '-'], true);

        return $hasAdminRole || $isAdminEmail || $isAdminNim;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $initials = 'AD';
        if ($user && !empty($user->name)) {
            $parts = preg_split('/\s+/', trim($user->name));
            $initials = strtoupper(
                substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1))
            );
        }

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

        $search = trim((string) $request->get('search', ''));

        $users = $allUsers
            ->when($search !== '', function ($collection) use ($search) {
                $lower = mb_strtolower($search);
                return $collection->filter(function ($row) use ($lower) {
                    return str_contains(mb_strtolower($row['nama']), $lower)
                        || str_contains(mb_strtolower($row['nim']), $lower)
                        || str_contains(mb_strtolower($row['prodi']), $lower);
                });
            })
            ->values();

        return view('admin.pengguna.index', compact('users', 'search', 'initials'));
    }

    public function toggleStatus($id)
    {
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

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', "Status {$mahasiswa->name} berhasil diubah menjadi " . ucfirst($nextStatus) . '.');
    }
}