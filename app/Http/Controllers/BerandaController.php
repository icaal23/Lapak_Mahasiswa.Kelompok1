<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\User;

class BerandaController extends Controller
{
    public function index()
    {
        // Jumlah barang aktif per kategori, contoh: ['Buku' => 3, 'Pakaian' => 1]
        $jumlahPerKategori = Barang::aktif()
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $kategori = collect([
            ['nama' => 'Buku',                'ikon' => 'buku',       'warna' => 'c-buku'],
            ['nama' => 'Elektronik',          'ikon' => 'elektronik', 'warna' => 'c-elektronik'],
            ['nama' => 'Pakaian',             'ikon' => 'pakaian',    'warna' => 'c-pakaian'],
            ['nama' => 'Perlengkapan Kuliah', 'ikon' => 'tas',        'warna' => 'c-kuliah'],
            ['nama' => 'Lainnya',             'ikon' => 'lainnya',    'warna' => 'c-lain'],
        ])->map(fn ($k) => $k + ['jumlah' => $jumlahPerKategori[$k['nama']] ?? 0])
          ->all();

        $statistik = [
            ['angka' => Barang::aktif()->count(), 'label' => 'Barang Aktif'],
            ['angka' => User::count(),            'label' => 'Mahasiswa Terdaftar'],
            ['angka' => count($kategori),         'label' => 'Kategori Barang'],
        ];

        $barang = Barang::with('user')
            ->aktif()
            ->latest()
            ->take(4)
            ->get();

        $langkah = [
            ['no' => '01', 'judul' => 'Daftar dengan akun kampus',  'isi' => 'Gunakan email kampus dan NIM supaya sesama mahasiswa saling percaya.'],
            ['no' => '02', 'judul' => 'Unggah atau cari barang',    'isi' => 'Jual barang yang sudah tidak dipakai, atau cari kebutuhanmu lewat kategori dan filter.'],
            ['no' => '03', 'judul' => 'Sepakati & ambil di kampus', 'isi' => 'Chat penjual, sepakati harga dan lokasi bertemu di kampus'],
        ];

        return view('beranda', compact('statistik', 'kategori', 'barang', 'langkah'));
    }
}