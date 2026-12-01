<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $greetingName = Auth::user()?->name ?: 'Mahasiswa';
        $kategoriList = ['Semua', 'Buku', 'Elektronik', 'Pakaian', 'Perlengkapan Kuliah', 'Lainnya'];

        $aktif = $request->query('kategori', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $barang = Barang::with('user')
            ->aktif()
            ->when($aktif !== 'Semua', fn ($query) => $query->where('kategori', $aktif))
            ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->latest()
            ->get();

        return view('dashboard', compact('greetingName', 'kategoriList', 'barang', 'aktif', 'q'));
    }
}