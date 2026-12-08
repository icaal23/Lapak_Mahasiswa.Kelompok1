<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
<<<<<<< Updated upstream
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\Laporan;
use App\Models\User;
=======
use App\Models\Barang;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
>>>>>>> Stashed changes

class DashboardController extends Controller
{
    public function index()
    {
<<<<<<< Updated upstream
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
=======
        $hasUsers = Schema::hasTable('users');
        $hasBarangs = Schema::hasTable('barangs');

        $totalMahasiswa = 0;
        $mahasiswaBaruMingguIni = 0;

        if ($hasUsers) {
            $userQuery = Schema::hasColumn('users', 'role')
                ? User::where('role', '!=', 'admin')
                : User::query();

            $totalMahasiswa = (clone $userQuery)->count();
            if (Schema::hasColumn('users', 'created_at')) {
                $mahasiswaBaruMingguIni = (clone $userQuery)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->count();
            }
        }

        $barangAktif = 0;
        $barangBaruMingguIni = 0;
        $menungguModerasi = 0;

        if ($hasBarangs) {
            if (Schema::hasColumn('barangs', 'status')) {
                $barangAktif = Barang::whereIn('status', ['aktif', 'Aktif', 'disetujui', 'Disetujui'])->count();
                $menungguModerasi = Barang::whereIn('status', ['menunggu', 'Menunggu', 'menunggu moderasi', 'Menunggu Moderasi', 'pending'])->count();
            } else {
                $barangAktif = Barang::count();
            }

            if (Schema::hasColumn('barangs', 'created_at')) {
                $barangBaruMingguIni = Barang::where('created_at', '>=', now()->subDays(7))->count();
            }
        }

        $stats = [
            'mahasiswa' => [
                'total' => $totalMahasiswa,
                'growth' => '+' . $mahasiswaBaruMingguIni . ' minggu ini',
            ],
            'barang_aktif' => [
                'total' => $barangAktif,
                'growth' => '+' . $barangBaruMingguIni . ' minggu ini',
            ],
            'moderasi' => [
                'total' => $menungguModerasi,
                'status' => 'Perlu ditinjau',
            ],
            'laporan' => [
                'total' => 0,
>>>>>>> Stashed changes
                'status' => 'Perlu ditinjau',
            ],
        ];

<<<<<<< Updated upstream
        $daftarKategori = [
=======
        $kategoriList = [
>>>>>>> Stashed changes
            ['nama' => 'Buku', 'warna' => 'bg-[#F8BBD0]'],
            ['nama' => 'Perlengkapan', 'warna' => 'bg-[#FFF176]'],
            ['nama' => 'Elektronik', 'warna' => 'bg-[#7986CB]'],
            ['nama' => 'Pakaian', 'warna' => 'bg-[#EF9A9A]'],
            ['nama' => 'Lainnya', 'warna' => 'bg-[#10B981]'],
        ];

<<<<<<< Updated upstream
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
=======
        $totalNominalSemua = 0;
        $nominalPerKategori = [];

        if ($hasBarangs && Schema::hasColumn('barangs', 'harga')) {
            foreach ($kategoriList as $kat) {
                $query = Barang::query();
                if (Schema::hasColumn('barangs', 'kategori')) {
                    $query->where('kategori', $kat['nama']);
                }
                $sum = (int) $query->sum('harga');
                $nominalPerKategori[$kat['nama']] = $sum;
                $totalNominalSemua += $sum;
            }
        } else {
            foreach ($kategoriList as $kat) {
                $nominalPerKategori[$kat['nama']] = 0;
            }
        }

        $kategoriDistribusi = collect($kategoriList)->map(function ($kat) use ($nominalPerKategori, $totalNominalSemua) {
            $nominal = $nominalPerKategori[$kat['nama']] ?? 0;
            $persentase = $totalNominalSemua > 0 ? (int) round(($nominal / $totalNominalSemua) * 100) : 0;

            return [
                'nama' => $kat['nama'],
                'persentase' => $persentase,
                'warna' => $kat['warna'],
                'nominal' => 'Rp.' . number_format($nominal, 0, ',', '.'),
            ];
        })->all();

        $aktivitasTerbaru = [];

        if ($hasBarangs && Schema::hasColumn('barangs', 'nama_barang')) {
            $barangTerbaru = Barang::latest()->take(4)->get();
            foreach ($barangTerbaru as $b) {
                $aktivitasTerbaru[] = [
                    'bold' => $b->nama_barang,
                    'text' => 'ditambahkan ke sistem.',
                    'bold_position' => 'start',
                ];
            }
        }
>>>>>>> Stashed changes

        return view('admin.ringkasan', compact('stats', 'kategoriDistribusi', 'aktivitasTerbaru'));
    }
}