<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $hasUsers = Schema::hasTable('users');
        $hasBarangs = Schema::hasTable('barangs');
        $hasLaporans = Schema::hasTable('laporans');
        $hasActivityLogs = Schema::hasTable('activity_logs');

        // Statistik mahasiswa
        $totalMahasiswa = 0;
        $mahasiswaBaruCount = 0;

        if ($hasUsers) {
            $userQuery = User::query();

            if (Schema::hasColumn('users', 'nim')) {
                $userQuery->whereNotNull('nim');
            } elseif (Schema::hasColumn('users', 'role')) {
                $userQuery->where('role', '!=', 'admin');
            }

            $totalMahasiswa = (clone $userQuery)->count();

            if (Schema::hasColumn('users', 'created_at')) {
                $mahasiswaBaruCount = (clone $userQuery)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->count();
            }
        }

        // Statistik barang
        $barangAktifCount = 0;
        $barangBaruCount = 0;
        $menungguModerasi = 0;

        if ($hasBarangs) {
            if (Schema::hasColumn('barangs', 'status')) {
                $barangAktifCount = Barang::where('status', 'aktif')->count();

                $menungguModerasi = Barang::where(
                    'status',
                    'menunggu_moderasi'
                )->count();
            } else {
                $barangAktifCount = Barang::count();
            }

            if (Schema::hasColumn('barangs', 'created_at')) {
                $barangBaruCount = Barang::where(
                    'created_at',
                    '>=',
                    now()->subDays(7)
                )->count();
            }
        }

        // Statistik laporan
        $laporanCount = 0;

        if ($hasLaporans && Schema::hasColumn('laporans', 'status')) {
            $laporanCount = Laporan::where(
                'status',
                'belum_ditindak'
            )->count();
        }

        $stats = [
            'mahasiswa' => [
                'total' => $totalMahasiswa,
                'growth' => '+' . $mahasiswaBaruCount . ' minggu ini',
            ],
            'barang_aktif' => [
                'total' => $barangAktifCount,
                'growth' => '+' . $barangBaruCount . ' minggu ini',
            ],
            'moderasi' => [
                'total' => $menungguModerasi,
                'status' => 'Perlu ditinjau',
            ],
            'laporan' => [
                'total' => $laporanCount,
                'status' => 'Perlu ditinjau',
            ],
        ];

        // Kategori barang
        $daftarKategori = [
            ['nama' => 'Buku', 'warna' => 'bg-[#F8BBD0]'],
            ['nama' => 'Perlengkapan', 'warna' => 'bg-[#FFF176]'],
            ['nama' => 'Elektronik', 'warna' => 'bg-[#7986CB]'],
            ['nama' => 'Pakaian', 'warna' => 'bg-[#EF9A9A]'],
            ['nama' => 'Lainnya', 'warna' => 'bg-[#10B981]'],
        ];

        $nominalPerKategori = [];
        $totalNominalSemua = 0;

        foreach ($daftarKategori as $kategori) {
            $nominal = 0;

            if (
                $hasBarangs &&
                Schema::hasColumn('barangs', 'harga') &&
                Schema::hasColumn('barangs', 'kategori')
            ) {
                $nominal = (int) Barang::where(
                    'kategori',
                    $kategori['nama']
                )->sum('harga');
            }

            $nominalPerKategori[$kategori['nama']] = $nominal;
            $totalNominalSemua += $nominal;
        }

        $kategoriDistribusi = collect($daftarKategori)->map(
            function ($item) use ($nominalPerKategori, $totalNominalSemua) {
                $nominal = $nominalPerKategori[$item['nama']] ?? 0;

                return [
                    'nama' => $item['nama'],
                    'persentase' => $totalNominalSemua > 0
                        ? round(($nominal / $totalNominalSemua) * 100)
                        : 0,
                    'warna' => $item['warna'],
                    'nominal' => 'Rp.' . number_format(
                        $nominal,
                        0,
                        ',',
                        '.'
                    ),
                ];
            }
        )->all();

        // Aktivitas terbaru
        $aktivitasTerbaru = [];

        if ($hasActivityLogs) {
            $aktivitasTerbaru = ActivityLog::latest()
                ->take(10)
                ->pluck('deskripsi')
                ->all();
        } elseif (
            $hasBarangs &&
            Schema::hasColumn('barangs', 'nama_barang')
        ) {
            $barangTerbaru = Barang::latest()->take(4)->get();

            foreach ($barangTerbaru as $barang) {
                $aktivitasTerbaru[] = [
                    'bold' => $barang->nama_barang,
                    'text' => 'ditambahkan ke sistem.',
                    'bold_position' => 'start',
                ];
            }
        }

        return view(
            'admin.ringkasan',
            compact('stats', 'kategoriDistribusi', 'aktivitasTerbaru')
        );
    }
}
