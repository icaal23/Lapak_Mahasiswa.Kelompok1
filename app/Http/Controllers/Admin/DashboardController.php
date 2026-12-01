<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\Laporan;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $mahasiswaBaruCount = User::whereNotNull('nim')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $barangAktifCount = Barang::where('status', 'aktif')->count();
        $barangBaruCount = Barang::where('status', 'aktif')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $stats = [
            'mahasiswa' => [
                'total' => User::whereNotNull('nim')->count(),
                'growth' => '+' . $mahasiswaBaruCount . ' minggu ini',
            ],
            'barang_aktif' => [
                'total' => $barangAktifCount,
                'growth' => '+' . $barangBaruCount . ' minggu ini',
            ],
            'moderasi' => [
                'total' => Barang::where('status', 'menunggu_moderasi')->count(),
                'status' => 'Perlu ditinjau',
            ],
            'laporan' => [
                'total' => Laporan::where('status', 'belum_ditindak')->count(),
                'status' => 'Perlu ditinjau',
            ],
        ];

        $daftarKategori = [
            ['nama' => 'Buku', 'warna' => 'bg-[#F8BBD0]'],
            ['nama' => 'Perlengkapan', 'warna' => 'bg-[#FFF176]'],
            ['nama' => 'Elektronik', 'warna' => 'bg-[#7986CB]'],
            ['nama' => 'Pakaian', 'warna' => 'bg-[#EF9A9A]'],
            ['nama' => 'Lainnya', 'warna' => 'bg-[#10B981]'],
        ];

        $totalPerKategori = collect($daftarKategori)->mapWithKeys(function ($item) {
            $jumlah = Barang::where('status', 'aktif')
                ->where('kategori', $item['nama'])
                ->sum('harga');

            return [$item['nama'] => (int) $jumlah];
        });

        $maxNominal = max(1, (int) $totalPerKategori->max());

        $kategoriDistribusi = collect($daftarKategori)->map(function ($item) use ($totalPerKategori, $maxNominal) {
            $nominalAngka = $totalPerKategori[$item['nama']] ?? 0;

            return [
                'nama' => $item['nama'],
                'persentase' => $nominalAngka > 0 ? round(($nominalAngka / $maxNominal) * 100) : 0,
                'warna' => $item['warna'],
                'nominal' => 'Rp.' . number_format($nominalAngka, 0, ',', '.'),
            ];
        })->all();

        $aktivitasTerbaru = ActivityLog::latest()
            ->take(10)
            ->pluck('deskripsi')
            ->all();

        return view('admin.ringkasan', compact('stats', 'kategoriDistribusi', 'aktivitasTerbaru'));
    }
}