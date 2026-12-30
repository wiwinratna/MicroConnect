@extends('layouts.auth')

@section('title', 'Cek status pendaftaran | MINNECT')

@php($hasil = session('hasil'))

@section('content')
<main class="mn-center">
    <span class="mn-center-logo">@include('partials.logo', ['tinggi' => '48px'])</span>

    <div class="mn-panel">
        <h1 class="mn-title">Cek status pendaftaran</h1>
        @unless($hasil)
            <p class="mn-lead">Masukkan email dan nomor WhatsApp yang Anda pakai saat mendaftar.</p>
        @endunless

        @if($errors->any())
            <div class="mn-notice mn-notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if($hasil)
            @if($hasil['status'] === 'menunggu')
                <div class="mn-notice mn-notice-info" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: menunggu verifikasi.</strong><br>
                    Diajukan {{ $hasil['tanggal_pengajuan'] }}.
                </div>
            @elseif($hasil['status'] === 'disetujui')
                <div class="mn-notice mn-notice-ok" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: disetujui.</strong><br>
                    Akun aktif sejak {{ $hasil['tanggal_verifikasi'] }}.
                </div>
                <a href="{{ route('login') }}" class="mn-submit mn-link-button">Ke halaman masuk</a>
            @else
                <div class="mn-notice mn-notice-warn" role="status">
                    <strong>{{ $hasil['nama_usaha'] }}: belum dapat disetujui.</strong><br>
                    Alasan: {{ $hasil['alasan'] }}
                </div>
                <a href="{{ route('register') }}" class="mn-submit mn-link-button">Ajukan ulang</a>
            @endif
            <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid var(--mn-border, #e5e7eb);">
        @endif

        {{-- After a result the form is only needed to check another registration. --}}
        <details class="mn-cek" @if(!$hasil || $errors->any()) open @endif>
            <summary @unless($hasil) hidden @endunless>Cek pendaftaran lain</summary>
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
        </details>

        <p class="mn-below">
            Belum mendaftar? <a href="{{ route('register') }}">Daftar UMKM</a> ·
            <a href="{{ route('login') }}">Masuk</a>
        </p>
    </div>
</main>
@endsection
