<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Laporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminLaporanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $initials = 'AD';

        if ($user && !empty($user->name)) {
            $parts = preg_split('/\s+/', trim($user->name));

            $initials = strtoupper(
                substr($parts[0], 0, 1) .
                (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0], 1, 1))
            );
        }

        $search = trim((string) $request->get('search', ''));
        $reports = collect([]);

        // Ambil laporan dari tabel laporans jika tersedia
        if (Schema::hasTable('laporans')) {
            $allReports = Laporan::with('pelapor')->latest()->get();

            $reports = $allReports->map(function (Laporan $laporan) {
                $statusKey = strtolower((string) ($laporan->status ?? 'belum_ditindak'));

                $statusLabel = match ($statusKey) {
                    'ditindak_lanjuti', 'ditindaklanjuti' => 'Ditindaklanjuti',
                    'ditolak' => 'Ditolak',
                    default => 'Menunggu',
                };

                return [
                    'id' => $laporan->id,
                    'judul' => $laporan->judul ?? 'Laporan',
                    'pelapor' => optional($laporan->pelapor)->name ?? 'Mahasiswa',
                    'alasan' => $laporan->alasan ?? '-',
                    'tanggal' => $laporan->created_at
                        ? $laporan->created_at->format('d M Y')
                        : '-',
                    'status' => $statusLabel,
                    'status_db' => $statusKey,
                ];
            });
        } elseif (Schema::hasTable('reports')) {
            // Cadangan jika proyek menggunakan tabel reports
            $reports = DB::table('reports')
                ->orderByDesc('id')
                ->get()
                ->map(function ($row) {
                    $tanggal = '-';

                    if (!empty($row->created_at)) {
                        try {
                            $tanggal = Carbon::parse($row->created_at)->format('d M Y');
                        } catch (\Throwable $e) {
                            $tanggal = (string) $row->created_at;
                        }
                    }

                    $statusKey = strtolower((string) ($row->status ?? 'menunggu'));

                    $statusLabel = match ($statusKey) {
                        'ditindak_lanjuti', 'ditindaklanjuti' => 'Ditindaklanjuti',
                        'ditolak' => 'Ditolak',
                        default => 'Menunggu',
                    };

                    return [
                        'id' => $row->id ?? null,
                        'judul' => $row->judul ?? $row->subjek ?? $row->target ?? 'Laporan',
                        'pelapor' => $row->pelapor ?? '-',
                        'alasan' => $row->alasan ?? $row->deskripsi ?? '-',
                        'tanggal' => $tanggal,
                        'status' => $statusLabel,
                        'status_db' => $statusKey,
                    ];
                });
        }

        // Pencarian laporan
        $reports = $reports
            ->when($search !== '', function ($collection) use ($search) {
                $lower = mb_strtolower($search);

                return $collection->filter(function ($item) use ($lower) {
                    return str_contains(mb_strtolower((string) $item['judul']), $lower)
                        || str_contains(mb_strtolower((string) $item['pelapor']), $lower)
                        || str_contains(mb_strtolower((string) $item['alasan']), $lower);
                });
            })
            ->values();

        return view('admin.laporan.index', compact(
            'reports',
            'search',
            'initials'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'nullable|exists:barangs,id',
            'judul' => 'required|string|max:255',
            'alasan' => 'required|string',
        ]);

        $laporan = Laporan::create([
            'pelapor_id' => Auth::id(),
            'barang_id' => $validated['barang_id'] ?? null,
            'judul' => $validated['judul'],
            'alasan' => $validated['alasan'],
            'status' => 'belum_ditindak',
        ]);

        if (Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')) {
            ActivityLog::create([
                'deskripsi' => "Laporan baru pada <strong>{$laporan->judul}</strong>.",
            ]);
        }

        return back()->with('success', 'Laporan berhasil dikirim.');
    }

    public function followUp($id)
    {
        $judul = 'Laporan';

        if (Schema::hasTable('laporans')) {
            $laporan = Laporan::findOrFail($id);
            $laporan->update(['status' => 'ditindak_lanjuti']);
            $judul = $laporan->judul ?? 'Laporan';
        } elseif (Schema::hasTable('reports')) {
            $laporan = DB::table('reports')->where('id', $id)->first();

            abort_if(!$laporan, 404);

            DB::table('reports')
                ->where('id', $id)
                ->update(['status' => 'ditindak_lanjuti']);

            $judul = $laporan->judul ?? $laporan->subjek ?? 'Laporan';
        }

        if (Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')) {
            ActivityLog::create([
                'deskripsi' => "Laporan pada <strong>{$judul}</strong> sedang ditindaklanjuti oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', "Laporan \"{$judul}\" sedang ditindaklanjuti.");
    }

    public function reject($id)
    {
        $judul = 'Laporan';

        if (Schema::hasTable('laporans')) {
            $laporan = Laporan::findOrFail($id);
            $laporan->update(['status' => 'ditolak']);
            $judul = $laporan->judul ?? 'Laporan';
        } elseif (Schema::hasTable('reports')) {
            $laporan = DB::table('reports')->where('id', $id)->first();

            abort_if(!$laporan, 404);

            DB::table('reports')
                ->where('id', $id)
                ->update(['status' => 'ditolak']);

            $judul = $laporan->judul ?? $laporan->subjek ?? 'Laporan';
        }

        if (Schema::hasTable('activity_logs') &&
            Schema::hasColumn('activity_logs', 'deskripsi')) {
            ActivityLog::create([
                'deskripsi' => "Laporan pada <strong>{$judul}</strong> ditolak oleh admin.",
            ]);
        }

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', "Laporan \"{$judul}\" telah ditolak.");
    }
}
