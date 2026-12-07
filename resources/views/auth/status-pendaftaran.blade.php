@extends('layouts.auth')

@section('title', 'Cek Status Pendaftaran | MINECT')

@php($hasil = session('hasil'))

@section('content')
<main class="mn-center">
    <span class="mn-center-logo">@include('partials.logo', ['tinggi' => '48px'])</span>

    <div class="mn-panel">
        <h1 class="mn-title">Cek status pendaftaran</h1>
        <p class="mn-lead">Masukkan email dan nomor WhatsApp yang Anda pakai saat mendaftar.</p>

        @if($errors->any())
            <div class="mn-notice mn-notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if($hasil)
            @if($hasil['status'] === 'menunggu')
                <div class="mn-notice mn-notice-info" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: menunggu verifikasi.</strong><br>
                    Diajukan {{ $hasil['tanggal_pengajuan'] }}. Admin KADIN sedang memeriksa data dan jawaban Anda.
                </div>
            @elseif($hasil['status'] === 'disetujui')
                <div class="mn-notice mn-notice-ok" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: disetujui.</strong><br>
                    Akun aktif sejak {{ $hasil['tanggal_verifikasi'] }}. Silakan masuk memakai email yang Anda daftarkan.
                </div>
                <a href="{{ route('umkm.login') }}" class="mn-submit mn-link-button">Ke halaman masuk</a>
            @else
                <div class="mn-notice mn-notice-warn" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: belum dapat disetujui.</strong><br>
                    Diputuskan {{ $hasil['tanggal_verifikasi'] }}.<br>
                    Alasan: {{ $hasil['alasan'] }}
                </div>
                <p class="mn-lead">Perbaiki data sesuai alasan di atas, lalu ajukan kembali.</p>
                <a href="{{ route('register') }}" class="mn-submit mn-link-button">Ajukan ulang</a>
            @endif
            <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid var(--mn-border, #e5e7eb);">
        @endif

        <form method="POST" action="{{ route('register.status.cek') }}">
            @csrf
            <div class="mn-field">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}"
                       placeholder="contoh@email.com" maxlength="150" required @unless($hasil) autofocus @endunless>
            </div>
            <div class="mn-field">
                <label class="form-label" for="no_wa">Nomor WhatsApp</label>
                <input class="form-control" type="tel" id="no_wa" name="no_wa" value="{{ old('no_wa') }}"
                       placeholder="081234567890" maxlength="20" required>
            </div>
            <button type="submit" class="mn-submit">Cek status</button>
        </form>

        <p class="mn-below">
            Belum mendaftar? <a href="{{ route('register') }}">Daftar UMKM</a> ·
            <a href="{{ route('umkm.login') }}">Masuk</a>
        </p>
    </div>
</main>
@endsection
