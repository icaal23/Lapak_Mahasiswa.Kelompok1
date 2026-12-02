@extends('layouts.mahasiswa')

@section('title', 'Beranda - Lapak Kampus')

@section('content')
    <h1 class="text-4xl font-extrabold">Halo, {{ $greetingName }}</h1>
    <p class="mt-3 text-lg">Ini barang-barang terbaru di lapak kampusmu hari ini.</p>

    {{-- Filter kategori --}}
    <div class="mt-6 flex flex-wrap gap-4">
        @foreach ($kategoriList as $k)
            <a href="{{ route('dashboard', array_filter(['kategori' => $k === 'Semua' ? null : $k, 'q' => $q])) }}"
               class="rounded-full border px-5 py-2 text-xl font-semibold transition
                      {{ $aktif === $k ? 'border-brand bg-brand text-white' : 'border-neutral-400 bg-white text-neutral-500 hover:border-neutral-600' }}">
                {{ $k }}
            </a>
        @endforeach
    </div>

    {{-- Grid barang --}}
    <div class="mt-8 grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
        @forelse ($barang as $b)
            <x-kartu-barang :barang="$b" />
        @empty
            <p class="col-span-full text-neutral-500">Belum ada barang yang cocok.</p>
        @endforelse
    </div>
@endsection