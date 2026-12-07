@extends('layouts.mahasiswa')

@section('title', $barang->nama . ' - Lapak Kampus')

@section('content')
    @php
        $warnaKategori = [
            'Buku' => 'bg-c-buku', 'Elektronik' => 'bg-c-elektronik', 'Pakaian' => 'bg-c-pakaian',
            'Perlengkapan Kuliah' => 'bg-c-kuliah', 'Lainnya' => 'bg-c-lain',
        ];
        $warna = $warnaKategori[$barang->kategori] ?? 'bg-c-lain';
        $fotos = collect($barang->foto ?? [])->map(fn ($f) => asset('storage/' . $f))->values();
        $penjual = $barang->user;
        $inisial = collect(explode(' ', $penjual->name))->map(fn ($n) => strtoupper(mb_substr($n, 0, 1)))->take(2)->implode('');
        $milikSendiri = $penjual->id === auth()->id();
    @endphp

    <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}"
       class="inline-flex items-center gap-1 font-semibold text-neutral-500 hover:text-black">
        <x-icon name="chevron" class="size-4 rotate-90" /> Kembali
    </a>

    @if ($barang->status !== 'aktif')
        <div class="mt-4 rounded-xl border border-amber-300 bg-amber-100 px-5 py-3 font-semibold text-amber-900">
            Barang ini belum aktif ({{ str_replace('_', ' ', $barang->status) }}), jadi hanya kamu yang bisa melihatnya.
        </div>
    @endif

    <div class="mt-6 grid gap-10 rounded-[40px] border border-neutral-400 bg-white p-8 lg:grid-cols-2 lg:p-12">

        {{-- Foto --}}
        <div x-data="{ fotos: @js($fotos), aktif: 0 }">
            <div class="{{ $warna }} flex aspect-[4/3] items-center justify-center overflow-hidden rounded-2xl">
                <template x-if="fotos.length">
                    <img :src="fotos[aktif]" alt="{{ $barang->nama }}" class="size-full object-cover">
                </template>
                <template x-if="!fotos.length">
                    <span class="text-lg font-semibold text-white/80">Belum ada foto</span>
                </template>
            </div>
            <div class="mt-3 flex gap-2" x-show="fotos.length > 1">
                <template x-for="(f, i) in fotos" :key="i">
                    <button type="button" @click="aktif = i"
                            :class="aktif === i ? 'ring-2 ring-brand' : 'opacity-70'"
                            class="size-16 overflow-hidden rounded-lg">
                        <img :src="f" alt="" class="size-full object-cover">
                    </button>
                </template>
            </div>
        </div>

        {{-- Info --}}
        <div>
            <span class="{{ $warna }} inline-block rounded-full px-3 py-1 text-sm font-semibold">{{ $barang->kategori }}</span>
            <h1 class="mt-3 text-4xl font-extrabold">{{ $barang->nama }}</h1>
            <p class="mt-2 text-3xl font-bold">Rp.{{ number_format($barang->harga, 0, ',', '.') }}</p>

            <dl class="mt-6 space-y-3 text-lg">
                <div class="flex gap-3"><dt class="w-40 text-neutral-500">Kondisi</dt><dd class="font-semibold">{{ str_replace('-', ' - ', $barang->kondisi) }}</dd></div>
                <div class="flex gap-3"><dt class="w-40 text-neutral-500">Lokasi ambil</dt><dd class="font-semibold">{{ $barang->lokasi }}</dd></div>
                <div class="flex gap-3"><dt class="w-40 text-neutral-500">Dipasang</dt><dd class="font-semibold">{{ $barang->created_at->diffForHumans() }}</dd></div>
            </dl>

            <div class="mt-6">
                <h2 class="text-lg font-semibold text-neutral-500">Deskripsi</h2>
                <p class="mt-1 whitespace-pre-line">{{ $barang->deskripsi ?: 'Penjual belum menambahkan deskripsi.' }}</p>
            </div>

            {{-- Penjual --}}
            <div class="mt-8 flex items-center gap-4 rounded-2xl border border-neutral-300 p-4">
                <span class="{{ $warna }} flex size-14 items-center justify-center rounded-full text-lg font-bold">{{ $inisial }}</span>
                <div>
                    <div class="text-lg font-bold">{{ $penjual->name }}</div>
                    <div class="text-sm text-neutral-500">{{ $penjual->program_studi }}</div>
                </div>
            </div>

            {{-- Aksi --}}
            <div class="mt-6 space-y-3">
                @if ($milikSendiri)
                    <p class="text-neutral-500">Ini barang milikmu.</p>
                    <a href="{{ route('barang.edit', $barang) }}"
                       class="mt-3 inline-block rounded-full border border-neutral-500 px-6 py-3 text-lg font-bold hover:bg-neutral-100">Ubah barang</a>
                @else
                    @if ($barang->status === 'aktif')
                        <form action="{{ route('keranjang.store', $barang->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-full bg-brand px-8 py-4 text-xl font-bold text-white hover:opacity-90">
                                + Tambah ke Keranjang
                            </button>
                        </form>
                    @endif

                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 rounded-full border border-neutral-500 px-8 py-4 text-xl font-bold hover:bg-neutral-100">
                            <x-icon name="chat" class="size-6" /> Hubungi Penjual via WhatsApp
                        </a>
                    @else
                        <p class="rounded-xl bg-neutral-200 px-4 py-3 text-neutral-600">
                            Penjual belum mencantumkan nomor WhatsApp.
                        </p>
                    @endif
                @endif
            </div>

            <div class="mt-6 flex gap-3 rounded-2xl border border-red-300 bg-red-200/70 p-4 text-sm text-red-800/70">
                <x-icon name="peringatan" class="mt-0.5 size-5 shrink-0" />
                <p>Pembayaran dan pengambilan barang dilakukan langsung sesuai kesepakatan antara kamu dan penjual — Lapak Kampus tidak menangani pembayaran.</p>
            </div>
        </div>
    </div>
@endsection