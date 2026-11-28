{{-- Dashboard card shown until the owner saves the Profil UMKM form for the first time. --}}
@php $umkmLogin = auth()->user()?->umkm; @endphp
@if($umkmLogin?->profilPerluDilengkapi())
<div class="alert alert-info d-flex flex-column flex-md-row gap-3 align-items-md-center justify-content-between mb-3" role="status">
    <div>
        <strong class="d-block mb-1">👋 Langkah pertama: lengkapi Profil UMKM</strong>
        <span>Periksa data usaha Anda (nama usaha, alamat, nomor WhatsApp)
            @if(modul_boleh('metode_persediaan')) dan pilih cara mencatat persediaan barang @endif
            lalu klik <b>Simpan</b>. Data ini dipakai untuk laporan dan perhitungan stok.</span>
    </div>
    <a href="{{ route('umkm.profile') }}" class="btn btn-primary text-nowrap">Lengkapi Profil &rarr;</a>
</div>
@endif
