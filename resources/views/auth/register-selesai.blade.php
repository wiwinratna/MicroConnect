@extends('layouts.auth')

@section('title', 'Pendaftaran Diterima | MINECT')

@section('content')
<main class="mn-center">
    <span class="mn-center-logo">@include('partials.logo', ['tinggi' => '48px'])</span>

    <div class="mn-panel" style="text-align: center;">
        <div class="mn-success-icon" aria-hidden="true">✓</div>
        <h1 class="mn-title">Pendaftaran diterima</h1>
        <p class="mn-lead">
            Terima kasih. Data dan jawaban Anda sudah kami terima dan sedang
            menunggu verifikasi dari Admin KADIN.
        </p>
        <p class="mn-lead">
            Setelah disetujui, akun Anda akan diaktifkan. Silakan masuk memakai
            email yang Anda daftarkan.
        </p>
        <p class="mn-lead">
            Hasil verifikasi bisa Anda lihat kapan saja di halaman
            <a href="{{ route('register.status') }}">Cek status pendaftaran</a>.
        </p>
        <a href="{{ route('umkm.login') }}" class="mn-submit"
           style="display: flex; align-items: center; justify-content: center; color: #fff; text-decoration: none;">Ke halaman masuk</a>
    </div>
</main>
@endsection
