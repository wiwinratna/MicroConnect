@extends('layouts.umkm')

@section('title', 'Pembelian Baru')

@php
    // One form for materials and bought-ready products (owner decision 2026-12-09).
    $adaProduk = $produkDibeli->isNotEmpty();
    $adaBarang = $adaBahan || $adaProduk;
@endphp

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1"><strong>Pembelian</strong> Baru</h1>
            <p class="text-muted mb-0">
                Catat pembelian per nota. Stok barang bertambah dan jurnal terbentuk otomatis.
            </p>
        </div>
        <a href="{{ route('umkm.pembelian.index') }}" class="btn btn-outline-secondary">
            &larr; Kembali
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$bolehBahan && !$adaProduk)
        @include('umkm.pembelian.partials.panduan-dagang')
    @else
    <form action="{{ route('umkm.pembelian.store') }}" method="POST" enctype="multipart/form-data" id="form-pembelian">
        @csrf

        {{-- HEADER PEMBELIAN --}}
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kode Pembelian (Auto)</label>
                        <input type="text" class="form-control" value="{{ $kode ?? '-' }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nomor Nota Vendor</label>
                        <input type="text" name="nomor_nota" class="form-control"
                               value="{{ old('nomor_nota') }}" placeholder="Contoh: STRUK-8891">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control"
                               value="{{ old('tanggal', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Supplier</label>
                        <input type="text" name="supplier" class="form-control"
                               value="{{ old('supplier') }}" placeholder="Nama toko / pemasok">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Catatan</label>
                        <textarea name="catatan" rows="1" class="form-control"
                                  placeholder="Catatan tambahan">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Bukti Pembelian</label>
                        <input type="file" name="bukti_pembelian" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <small class="text-muted">Maksimal 2MB. Format: JPG, PNG, PDF.</small>
                    </div>
                </div>
            </div>
        </div>

        @unless($adaBarang)
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2" id="pembelian-tanpa-bahan">
                <div>
                    <strong>Belum ada barang di Master Data.</strong>
                    Daftarkan barangnya dulu, lalu catat pembeliannya di sini.
                </div>
                <div class="d-flex gap-2">
                    @if($bolehBahan)
                        <a href="{{ route('umkm.bahan.create') }}" class="btn btn-sm btn-warning">+ Tambah Bahan</a>
                    @endif
                    <a href="{{ route('umkm.produk.create') }}" class="btn btn-sm btn-outline-warning">+ Tambah Produk</a>
                </div>
            </div>
        @endunless

        @include('umkm.pembelian.partials.form-baris')

        <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary btn-lg" @unless($adaBarang) disabled @endunless>
                Simpan Pembelian
            </button>
        </div>
    </form>
    @endif

@endsection

@if($bolehBahan || $adaProduk)
    @include('umkm.pembelian.partials.form-script')
@endif
