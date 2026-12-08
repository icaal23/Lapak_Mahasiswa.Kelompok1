<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AdminBarangController extends Controller
{
    private function normalizeStatusLabel(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'aktif', 'disetujui' => 'Aktif',
            'terjual' => 'Terjual',
            'ditolak' => 'Ditolak',
            'menunggu_moderasi', 'menunggu moderasi', 'menunggu', 'pending'
                => 'Menunggu Moderasi',
            default => 'Menunggu Moderasi',
        };
    }

    private function statusStyle(string $label): string
    {
        return match ($label) {
            'Aktif' => 'bg-[#16A34A] text-white',
            'Terjual' => 'bg-[#6B7280] text-white',
            'Ditolak' => 'bg-[#991B1B] text-white',
            default => 'bg-[#7C2D12] text-white leading-tight text-center',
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
        $allItems = collect([]);

        if (Schema::hasTable('barangs')) {
            $query = Barang::query()->latest();

            // Gunakan relasi penjual atau user sesuai model Barang
            if (method_exists(Barang::class, 'penjual')) {
                $query->with('penjual');
            } elseif (method_exists(Barang::class, 'user')) {
                $query->with('user');
            }

            $allItems = $query->get()->map(function (Barang $barang) {

                $statusLabel = $this->normalizeStatusLabel(
                    $barang->status ?? null
                );

                $kategori = $barang->kategori ?? 'Lainnya';

                $penjual = '-';

                if (method_exists(Barang::class, 'penjual')) {
                    $penjual = optional($barang->penjual)->name ?? '-';
                } elseif (method_exists(Barang::class, 'user')) {
                    $penjual = optional($barang->user)->name ?? '-';
                }

                $foto = $barang->foto ?? null;

                if (is_array($foto)) {
                    $foto = $foto[0] ?? null;
                }

                return [
                    'id' => $barang->id,
                    'barang' => $barang->nama
                        ?? $barang->nama_barang
                        ?? ('Barang #' . $barang->id),

                    'penjual' => $penjual,

                    'kategori' => $kategori,
                    'kategori_style' => $this->kategoriStyle($kategori),

                    'harga' => 'Rp' . number_format(
                        (int) ($barang->harga ?? 0),
                        0,
                        ',',
                        '.'
                    ),

                    'status' => $statusLabel,
                    'status_style' => $this->statusStyle($statusLabel),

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
            'Semua' => $allItems->count(),
            'Aktif' => $allItems->where('status', 'Aktif')->count(),
            'Terjual' => $allItems->where('status', 'Terjual')->count(),
            'Menunggu Moderasi' => $allItems
                ->where('status', 'Menunggu Moderasi')->count(),
            'Ditolak' => $allItems->where('status', 'Ditolak')->count(),
        ];

        // Filter status dan pencarian
        $activeStatus = $request->get('status', 'Semua');
        $search = trim((string) $request->get('search', ''));

        $items = $allItems
            ->when($activeStatus !== 'Semua', function ($collection) use ($activeStatus) {
                return $collection->where('status', $activeStatus);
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
                    );
                });
            })
            ->values();

        return view('admin.barang.index', compact(
            'items',
            'counts',
            'activeStatus',
            'search',
            'initials'
        ));
    }

    // Menampilkan halaman edit
    public function edit($id)
    {
        $barang = Barang::findOrFail($id);

        return view('admin.barang.edit', compact('barang'));
    }

    // Memperbarui data barang
    public function update(Request $request, $id)
    {
        $barang = Barang::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'harga' => 'required|numeric|min:0',
            'kondisi' => 'nullable|string|max:100',
            'lokasi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'status' => 'required|in:aktif,terjual,menunggu_moderasi,ditolak',
        ]);

        $barang->update($validated);

        if (
            Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')
        ) {
            ActivityLog::create([
                'deskripsi' => "Data barang <strong>{$barang->nama}</strong> diperbarui oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.barang.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    // Menghapus barang
    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);

        $namaBarang = $barang->nama ?? $barang->nama_barang ?? 'Barang';

        // Hapus foto dari penyimpanan
        $foto = $barang->foto ?? [];

        if (!is_array($foto)) {
            $foto = $foto ? [$foto] : [];
        }

        foreach ($foto as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }

        $barang->delete();

        // Catat aktivitas admin
        if (
            Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')
        ) {
            ActivityLog::create([
                'deskripsi' => "Barang <strong>{$namaBarang}</strong> dihapus oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.barang.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
