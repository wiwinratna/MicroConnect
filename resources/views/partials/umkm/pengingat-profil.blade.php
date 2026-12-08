{{-- Dashboard card shown until the owner saves the Profil UMKM form for the first time. --}}
@php $umkmLogin = auth()->user()?->umkm; @endphp
@if($umkmLogin?->profilPerluDilengkapi())
<div class="alert alert-info d-flex flex-column flex-md-row gap-3 align-items-md-center justify-content-between mb-3" role="status">
    <div>
        <strong class="d-block mb-1">👋 Langkah pertama: lengkapi Profil UMKM</strong>
        <span>Cek data usaha{{ modul_boleh('metode_persediaan') ? ' dan cara mencatat stok' : '' }}, lalu klik <b>Simpan</b>.</span>
    </div>
    <a href="{{ route('umkm.profile') }}" class="btn btn-primary text-nowrap">Lengkapi Profil &rarr;</a>
</div>
@endif
