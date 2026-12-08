<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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
                substr($parts[0], 0, 1) .
                (isset($parts[1])
                    ? substr($parts[1], 0, 1)
                    : substr($parts[0], 1, 1))
            );
        }

        // Ambil data barang
        $moderasiItems = collect([]);

        if (Schema::hasTable('barangs')) {
            $query = Barang::query()->latest();

            if (
                Schema::hasColumn('barangs', 'user_id') &&
                Schema::hasTable('users')
            ) {
                $query->with('user');
            }

            $moderasiItems = $query->get()->map(function (Barang $barang) {

                $kategori = $barang->kategori ?? 'Lainnya';

                $foto = $barang->foto ?? null;

                if (is_array($foto)) {
                    $foto = $foto[0] ?? null;
                }

                $status = $this->normalizeModerationStatus(
                    $barang->status ?? null
                );

                return [
                    'id' => $barang->id,
                    'barang' => $barang->nama
                        ?? $barang->nama_barang
                        ?? ('Barang #' . $barang->id),

                    'penjual' => optional($barang->user)->name ?? '-',

                    'kategori' => $kategori,

                    'kategori_style' => $this->kategoriStyle($kategori),

                    'tanggal' => optional($barang->created_at)
                        ->format('d M Y') ?? '-',

                    'status' => $status,

                    'icon_type' => match (strtolower($kategori)) {
                        'pakaian' => 'shirt',
                        'elektronik' => 'chip',
                        default => 'grid',
                    },

                    'thumb_bg' => match (strtolower($kategori)) {
                        'pakaian' => 'bg-[#FF6B6B]',
                        'elektronik' => 'bg-[#60A5FA]',
                        default => 'bg-[#86EFAC]',
                    },

                    'foto' => $foto,
                ];
            });
        }

        // Hitung jumlah barang berdasarkan status
        $counts = [
            'Menunggu' => $moderasiItems->where('status', 'Menunggu')->count(),
            'Disetujui' => $moderasiItems->where('status', 'Disetujui')->count(),
            'Ditolak' => $moderasiItems->where('status', 'Ditolak')->count(),
            'Semua' => $moderasiItems->count(),
        ];

        // Filter dan pencarian
        $activeTab = $request->get('status', 'Menunggu');
        $search = trim((string) $request->get('search', ''));

        $items = $moderasiItems
            ->when($activeTab !== 'Semua', function ($collection) use ($activeTab) {
                return $collection->where('status', $activeTab);
            })
            ->when($search !== '', function ($collection) use ($search) {

                $lower = mb_strtolower($search);

                return $collection->filter(function ($item) use ($lower) {

                    return str_contains(
                        mb_strtolower((string) $item['barang']),
                        $lower
                    ) || str_contains(
                        mb_strtolower((string) $item['penjual']),
                        $lower
                    ) || str_contains(
                        mb_strtolower((string) $item['kategori']),
                        $lower
                    );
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

    // Menyetujui barang
    public function approve($id)
    {
        $barang = Barang::findOrFail($id);

        $barang->update([
            'status' => 'aktif',
        ]);

        if (
            Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')
        ) {
            ActivityLog::create([
                'deskripsi' => "Barang <strong>{$barang->nama}</strong> disetujui oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.moderasi.index', ['status' => 'Menunggu'])
            ->with(
                'success',
                "Barang berhasil disetujui dan diaktifkan."
            );
    }

    // Menolak barang
    public function reject($id)
    {
        $barang = Barang::findOrFail($id);

        $barang->update([
            'status' => 'ditolak',
        ]);

        if (
            Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')
        ) {
            ActivityLog::create([
                'deskripsi' => "Barang <strong>{$barang->nama}</strong> ditolak oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.moderasi.index', ['status' => 'Menunggu'])
            ->with(
                'success',
                "Barang berhasil ditolak."
            );
    }
}
