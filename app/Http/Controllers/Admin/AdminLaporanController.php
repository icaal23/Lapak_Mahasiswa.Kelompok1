<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminLaporanController extends Controller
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

        // Ambil laporan asli dari tabel laporans (kosong jika belum ada laporan)
        $semuaLaporan = Laporan::with('pelapor')->latest()->get();

        $allReports = $semuaLaporan->map(function (Laporan $laporan) {
            $statusKey = strtolower((string) ($laporan->status ?? 'belum_ditindak'));

            $statusLabel = match ($statusKey) {
                'ditindak_lanjuti' => 'Ditindaklanjuti',
                'ditolak' => 'Ditolak',
                default => 'Menunggu',
            };

            return [
                'id' => $laporan->id,
                'judul' => $laporan->judul,
                'pelapor' => $laporan->pelapor->name ?? 'Mahasiswa',
                'alasan' => $laporan->alasan,
                'tanggal' => $laporan->created_at ? $laporan->created_at->format('d M Y') : '-',
                'status' => $statusLabel,
                'status_db' => $statusKey,
            ];
        });

        $search = trim((string) $request->get('search', ''));

        $reports = $allReports
            ->when($search !== '', function ($collection) use ($search) {
                $lower = mb_strtolower($search);
                return $collection->filter(function ($item) use ($lower) {
                    return str_contains(mb_strtolower($item['judul']), $lower)
                        || str_contains(mb_strtolower($item['pelapor']), $lower)
                        || str_contains(mb_strtolower($item['alasan']), $lower);
                });
            })
            ->values();

        return view('admin.laporan.index', compact('reports', 'search', 'initials'));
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

        ActivityLog::create([
            'deskripsi' => "Laporan baru pada <strong>{$laporan->judul}</strong>.",
        ]);

        return back()->with('success', 'Laporan berhasil dikirim.');
    }

    public function followUp($id)
    {
        $laporan = Laporan::findOrFail($id);
        $laporan->update(['status' => 'ditindak_lanjuti']);

        ActivityLog::create([
            'deskripsi' => "Laporan pada <strong>{$laporan->judul}</strong> sedang ditindaklanjuti oleh admin.",
        ]);

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', "Laporan \"{$laporan->judul}\" sedang ditindaklanjuti.");
    }

    public function reject($id)
    {
        $laporan = Laporan::findOrFail($id);
        $laporan->update(['status' => 'ditolak']);

        ActivityLog::create([
            'deskripsi' => "Laporan pada <strong>{$laporan->judul}</strong> ditolak oleh admin.",
        ]);

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', "Laporan \"{$laporan->judul}\" telah ditolak.");
    }
}