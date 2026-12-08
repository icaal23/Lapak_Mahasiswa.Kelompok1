@props(['barang'])

@php
    $tema = [
        'Buku'                => ['buku', 'bg-c-buku'],
        'Elektronik'          => ['elektronik', 'bg-c-elektronik'],
        'Pakaian'             => ['pakaian', 'bg-c-pakaian'],
        'Perlengkapan Kuliah' => ['tas', 'bg-c-kuliah'],
        'Lainnya'             => ['lainnya', 'bg-c-lain'],
    ];

    [$ikon, $warna] = $tema[$barang->kategori] ?? ['lainnya', 'bg-c-lain'];

    $foto = is_array($barang->foto)
        ? ($barang->foto[0] ?? null)
        : null;

    $nama = $barang->user->name ?? 'Penjual';

    $inisial = collect(explode(' ', $nama))
        ->map(fn ($n) => strtoupper(mb_substr($n, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<a href="{{ route('barang.show', $barang) }}"
   class="group block overflow-hidden rounded-lg border border-neutral-300 bg-white transition hover:-translate-y-1 hover:shadow-lg">

    <div class="{{ $warna }} relative flex h-[110px] items-center justify-center overflow-hidden text-white">

        @if ($foto)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::url($foto) }}"
                alt="{{ $barang->nama }}"
                class="absolute inset-0 size-full object-cover"
                onerror="this.style.display='none'"
            >
        @else
            <x-icon name="{{ $ikon }}" class="size-10" />
        @endif

        <span class="absolute right-3 top-3 flex size-4 items-center justify-center rounded-full bg-white text-red-600">
            <x-icon name="hati" class="size-2.5" />
        </span>
    </div>

    <div class="p-4">
        <div class="text-sm text-neutral-500">{{ $barang->kategori }}</div>

        <div class="font-semibold group-hover:text-brand">
            {{ $barang->nama }}
        </div>

        <div class="mt-1 flex items-center justify-between gap-2">
            <span class="font-bold">
                Rp.{{ number_format($barang->harga, 0, ',', '.') }}
            </span>

            <span class="rounded-full bg-neutral-300 px-2 py-0.5 text-[10px] font-bold text-neutral-600">
                {{ str_replace('-', ' - ', $barang->kondisi) }}
            </span>
        </div>

        <div class="mt-2 flex items-center gap-2 text-[11px] text-neutral-500">
            <span class="{{ $warna }} flex size-5 items-center justify-center rounded-full text-[8px] font-bold text-black">
                {{ $inisial }}
            </span>
            {{ $nama }}
        </div>
    </div>
</a>
