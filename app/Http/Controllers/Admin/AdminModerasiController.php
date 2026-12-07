<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
<<<<<<< Updated upstream
use App\Models\ActivityLog;
=======
>>>>>>> Stashed changes
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminModerasiController extends Controller
{
    private function normalizeModerationStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'aktif', 'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'menunggu_moderasi', 'menunggu moderasi', 'menunggu', 'pending' => 'Menunggu',
            default => 'Menunggu',
        };
    }

    private function kategoriStyle(?string $kategori): string
    {
        return match ($kategori) {
            'Pakaian' => 'bg-[#F9D8D6] text-[#9B2C2C]',
            'Elektronik' => 'bg-[#DBEAFE] text-[#1D4ED8]',
            'Buku' => 'bg-[#FCE7F3] text-[#9D174D]',
            'Perlengkapan Kuliah' => 'bg-[#FEF9C3] text-[#854D0E]',
            default => 'bg-[#E5E7EB] text-[#374151]',
        };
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

<<<<<<< Updated upstream
        // Ambil data asli dari tabel barangs (kosong jika belum ada barang)
        $semuaBarang = Barang::with('penjual')->latest()->get();

        $moderasiItems = $semuaBarang->map(function (Barang $barang) {
            $statusKey = strtolower((string) $barang->status);

            $tabStatus = match ($statusKey) {
                'aktif', 'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
                default => 'Menunggu',
            };

            $kategoriName = (string) ($barang->kategori ?? 'Lainnya');
            $kategoriStyle = match (strtolower($kategoriName)) {
                'pakaian' => 'bg-[#F9D8D6] text-[#9B2C2C]',
                'elektronik' => 'bg-[#DBEAFE] text-[#1D4ED8]',
                default => 'bg-[#E5E7EB] text-[#374151]',
            };

            [$iconType, $thumbBg] = match (strtolower($kategoriName)) {
                'pakaian' => ['shirt', 'bg-[#FF6B6B]'],
                'elektronik' => ['chip', 'bg-[#60A5FA]'],
                default => ['grid', 'bg-[#86EFAC]'],
            };

            $fotoUtama = is_array($barang->foto) ? ($barang->foto[0] ?? null) : $barang->foto;

            return [
                'id' => $barang->id,
                'barang' => $barang->nama,
                'penjual' => $barang->penjual->name ?? ($barang->user->name ?? '-'),
                'kategori' => $kategoriName,
                'kategori_style' => $kategoriStyle,
                'tanggal' => $barang->created_at ? $barang->created_at->format('d M Y') : '-',
                'status' => $tabStatus,
                'status_db' => $statusKey,
                'icon_type' => $iconType,
                'thumb_bg' => $thumbBg,
                'foto' => $fotoUtama,
            ];
        });

        // Hitungan tab asli dari database (0 jika belum ada data)
=======
        $moderasiItems = collect([]);

        if (Schema::hasTable('barangs')) {
            $query = Barang::query()->latest();
            if (Schema::hasTable('users') && Schema::hasColumn('barangs', 'user_id')) {
                $query->with('user');
            }

            $moderasiItems = $query->get()->map(function (Barang $b) {
                $status = $this->normalizeModerationStatus($b->status ?? null);
                $kategori = $b->kategori ?? 'Lainnya';
                $fotoList = is_array($b->foto ?? null) ? $b->foto : [];

                return [
                    'id' => $b->id,
                    'barang' => $b->nama ?? ('Barang #' . $b->id),
                    'penjual' => optional($b->user)->name ?? '-',
                    'kategori' => $kategori,
                    'kategori_style' => $this->kategoriStyle($kategori),
                    'tanggal' => optional($b->created_at)->format('d M Y') ?? '-',
                    'status' => $status,
                    'icon_type' => match ($kategori) {
                        'Pakaian' => 'shirt',
                        'Elektronik' => 'chip',
                        default => 'grid',
                    },
                    'thumb_bg' => match ($kategori) {
                        'Pakaian' => 'bg-[#FF6B6B]',
                        'Elektronik' => 'bg-[#60A5FA]',
                        default => 'bg-[#86EFAC]',
                    },
                    'foto' => $fotoList[0] ?? null,
                ];
            });
        }

>>>>>>> Stashed changes
        $counts = [
            'Menunggu' => $moderasiItems->where('status', 'Menunggu')->count(),
            'Disetujui' => $moderasiItems->where('status', 'Disetujui')->count(),
            'Ditolak' => $moderasiItems->where('status', 'Ditolak')->count(),
            'Semua' => $moderasiItems->count(),
        ];

        $activeTab = $request->get('status', 'Menunggu');
        $search = trim((string) $request->get('search', ''));

        $items = $moderasiItems
            ->when($activeTab !== 'Semua', function ($collection) use ($activeTab) {
                return $collection->where('status', $activeTab);
            })
            ->when($search !== '', function ($collection) use ($search) {
                $lower = mb_strtolower($search);
                return $collection->filter(function ($item) use ($lower) {
                    return str_contains(mb_strtolower((string) ($item['barang'] ?? '')), $lower)
                        || str_contains(mb_strtolower((string) ($item['penjual'] ?? '')), $lower)
                        || str_contains(mb_strtolower((string) ($item['kategori'] ?? '')), $lower);
                });
            })
            ->values();

        return view('admin.moderasi.index', compact(
            'items',
            'counts',
            'activeTab',
            'search',
            'initials'
        ));
    }

    public function approve($id)
    {
<<<<<<< Updated upstream
        $barang = Barang::findOrFail($id);
        $barang->update(['status' => 'aktif']);

        ActivityLog::create([
            'deskripsi' => "Barang <strong>{$barang->nama}</strong> disetujui oleh admin.",
        ]);

        return redirect()
            ->route('admin.moderasi.index')
            ->with('success', "Barang \"{$barang->nama}\" berhasil disetujui dan aktif.");
=======
        if (Schema::hasTable('barangs')) {
            $barang = Barang::findOrFail($id);
            $barang->update(['status' => 'aktif']);
        }

        return redirect()
            ->route('admin.moderasi.index', ['status' => 'Menunggu'])
            ->with('success', "Barang #{$id} berhasil disetujui dan diaktifkan.");
>>>>>>> Stashed changes
    }

    public function reject($id)
    {
<<<<<<< Updated upstream
        $barang = Barang::findOrFail($id);
        $barang->update(['status' => 'ditolak']);

        ActivityLog::create([
            'deskripsi' => "Barang <strong>{$barang->nama}</strong> ditolak oleh admin.",
        ]);

        return redirect()
            ->route('admin.moderasi.index')
            ->with('success', "Barang \"{$barang->nama}\" ditolak.");
=======
        if (Schema::hasTable('barangs')) {
            $barang = Barang::findOrFail($id);
            $barang->update(['status' => 'ditolak']);
        }

        return redirect()
            ->route('admin.moderasi.index', ['status' => 'Menunggu'])
            ->with('success', "Barang #{$id} ditolak.");
>>>>>>> Stashed changes
    }
}