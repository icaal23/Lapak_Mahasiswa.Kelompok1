<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Keranjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class KeranjangController extends Controller
{
    public function index()
    {
        $items = collect([]);
        $subtotal = 0;
        $totalPerkiraan = 0;

        if (Auth::check() && Schema::hasTable('keranjangs')) {
            $query = Keranjang::query();

            if (Schema::hasColumn('keranjangs', 'user_id')) {
                $query->where('user_id', Auth::id());
            } else {
                $query->whereRaw('1 = 0');
            }

            if (Schema::hasTable('barangs') && Schema::hasColumn('keranjangs', 'barang_id')) {
                $query->with(['barang.user']);
            }

            $items = $query->latest()->get()->map(function ($row) {
                $barang = $row->barang ?? null;
                $qty = max(1, (int) ($row->qty ?? $row->jumlah ?? 1));
                $harga = (int) ($barang->harga ?? $row->harga ?? 0);

                return [
                    'id' => $row->id,
                    'barang_id' => $barang->id ?? ($row->barang_id ?? null),
                    'nama' => $barang->nama ?? ($row->nama ?? 'Barang'),
                    'kategori' => $barang->kategori ?? ($row->kategori ?? 'Lainnya'),
                    'penjual' => optional($barang->user)->name ?? ($row->penjual ?? '-'),
                    'lokasi' => $barang->lokasi ?? ($row->lokasi ?? '-'),
                    'harga' => $harga,
                    'qty' => $qty,
                    'jumlah' => $qty,
                    'subtotal' => $harga * $qty,
                ];
            })->values();

            $subtotal = (int) $items->sum('subtotal');
            $totalPerkiraan = $subtotal;
        }

        return view('keranjang.index', compact('items', 'subtotal', 'totalPerkiraan'));
    }

    public function store(Request $request, Barang $barang)
    {
        abort_unless($barang->status === 'aktif', 404);
        abort_if($barang->user_id === Auth::id(), 403, 'Tidak bisa memasukkan barang sendiri ke keranjang.');

        if (Schema::hasTable('keranjangs') && Schema::hasColumn('keranjangs', 'user_id') && Schema::hasColumn('keranjangs', 'barang_id')) {
            $existing = Keranjang::where('user_id', Auth::id())
                ->where('barang_id', $barang->id)
                ->first();

            if ($existing) {
                $qtyBaru = max(1, (int) ($existing->qty ?? $existing->jumlah ?? 1)) + 1;
                $payload = Schema::hasColumn('keranjangs', 'qty')
                    ? ['qty' => $qtyBaru]
                    : (Schema::hasColumn('keranjangs', 'jumlah') ? ['jumlah' => $qtyBaru] : []);
                if (!empty($payload)) {
                    $existing->update($payload);
                }
            } else {
                $payload = [
                    'user_id' => Auth::id(),
                    'barang_id' => $barang->id,
                ];
                if (Schema::hasColumn('keranjangs', 'qty')) {
                    $payload['qty'] = 1;
                } elseif (Schema::hasColumn('keranjangs', 'jumlah')) {
                    $payload['jumlah'] = 1;
                }
                Keranjang::create($payload);
            }
        }

        return redirect()->route('keranjang.index')->with('sukses', 'Barang ditambahkan ke keranjang.');
    }

    public function destroy($id)
    {
        if (Auth::check() && Schema::hasTable('keranjangs')) {
            $query = Keranjang::where('id', $id);
            if (Schema::hasColumn('keranjangs', 'user_id')) {
                $query->where('user_id', Auth::id());
            }
            $query->delete();
        }

        return redirect()->route('keranjang.index')->with('sukses', 'Barang dihapus dari keranjang.');
    }
}