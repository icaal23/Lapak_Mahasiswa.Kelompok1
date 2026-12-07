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
use Illuminate\Support\Facades\Storage;

class AdminBarangController extends Controller
{
    private function normalizeStatusLabel(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'aktif', 'disetujui' => 'Aktif',
            'terjual' => 'Terjual',
            'menunggu_moderasi', 'menunggu moderasi', 'menunggu', 'pending' => 'Menunggu Moderasi',
            'ditolak' => 'Ditolak',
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
                substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1))
            );
        }

<<<<<<< Updated upstream
        // Ambil seluruh data barang asli dari database (kosong jika belum ada)
        $semuaBarang = Barang::with('penjual')->latest()->get();

        $allItems = $semuaBarang->map(function (Barang $barang) {
            $statusKey = strtolower((string) $barang->status);

            [$statusLabel, $statusStyle] = match ($statusKey) {
                'aktif' => ['Aktif', 'bg-[#16A34A] text-white'],
                'terjual' => ['Terjual', 'bg-[#6B7280] text-white'],
                'ditolak' => ['Ditolak', 'bg-[#991B1B] text-white'],
                default => ['Menunggu Moderasi', 'bg-[#7C2D12] text-white leading-tight text-center'],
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
                'harga' => 'Rp' . number_format((int) $barang->harga, 0, ',', '.'),
                'status' => $statusLabel,
                'status_key' => $statusKey,
                'status_style' => $statusStyle,
                'icon_type' => $iconType,
                'thumb_bg' => $thumbBg,
                'foto' => $fotoUtama,
            ];
        });

        // Hitung jumlah tiap tab status dari data asli
=======
        $allItems = collect([]);

        if (Schema::hasTable('barangs')) {
            $query = Barang::query()->latest();
            if (Schema::hasTable('users') && Schema::hasColumn('barangs', 'user_id')) {
                $query->with('user');
            }

            $allItems = $query->get()->map(function (Barang $b) {
                $statusLabel = $this->normalizeStatusLabel($b->status ?? null);
                $kategori = $b->kategori ?? 'Lainnya';
                $harga = (int) ($b->harga ?? 0);
                $fotoList = is_array($b->foto ?? null) ? $b->foto : [];

                return [
                    'id' => $b->id,
                    'barang' => $b->nama ?? ('Barang #' . $b->id),
                    'penjual' => optional($b->user)->name ?? '-',
                    'kategori' => $kategori,
                    'kategori_style' => $this->kategoriStyle($kategori),
                    'harga' => 'Rp' . number_format($harga, 0, ',', '.'),
                    'status' => $statusLabel,
                    'status_style' => $this->statusStyle($statusLabel),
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
            'Semua' => $allItems->count(),
            'Aktif' => $allItems->where('status', 'Aktif')->count(),
            'Terjual' => $allItems->where('status', 'Terjual')->count(),
            'Menunggu Moderasi' => $allItems->where('status', 'Menunggu Moderasi')->count(),
            'Ditolak' => $allItems->where('status', 'Ditolak')->count(),
        ];

        $activeStatus = $request->get('status', 'Semua');
        $search = trim((string) $request->get('search', ''));

        $items = $allItems
            ->when($activeStatus !== 'Semua', function ($collection) use ($activeStatus) {
                return $collection->where('status', $activeStatus);
            })
            ->when($search !== '', function ($collection) use ($search) {
                $lower = mb_strtolower($search);
                return $collection->filter(function ($item) use ($lower) {
                    return str_contains(mb_strtolower((string) ($item['barang'] ?? '')), $lower)
                        || str_contains(mb_strtolower((string) ($item['penjual'] ?? '')), $lower);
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

    public function edit($id)
    {
        $barang = Barang::findOrFail($id);

        return view('admin.barang.edit', compact('barang'));
    }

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

        ActivityLog::create([
            'deskripsi' => "Data barang <strong>{$barang->nama}</strong> diperbarui oleh admin.",
        ]);

        return redirect()->route('admin.barang.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy($id)
    {
<<<<<<< Updated upstream
        $barang = Barang::findOrFail($id);
        $namaBarang = $barang->nama;
        $barang->delete();

        ActivityLog::create([
            'deskripsi' => "Barang <strong>{$namaBarang}</strong> dihapus oleh admin.",
        ]);
=======
        if (Schema::hasTable('barangs')) {
            $barang = Barang::find($id);
            if ($barang) {
                foreach ($barang->foto ?? [] as $path) {
                    Storage::disk('public')->delete($path);
                }
                $barang->delete();
            }
        }
>>>>>>> Stashed changes

        return redirect()->route('admin.barang.index')->with('success', 'Barang berhasil dihapus.');
    }
}