<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminBarangController extends Controller
{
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
                    return str_contains(mb_strtolower($item['barang']), $lower)
                        || str_contains(mb_strtolower($item['penjual']), $lower);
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
        $barang = Barang::findOrFail($id);
        $namaBarang = $barang->nama;
        $barang->delete();

        ActivityLog::create([
            'deskripsi' => "Barang <strong>{$namaBarang}</strong> dihapus oleh admin.",
        ]);

        return redirect()->route('admin.barang.index')->with('success', 'Barang berhasil dihapus.');
    }
}