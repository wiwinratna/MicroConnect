@extends('layouts.auth')

@section('title', 'Pendaftaran Diterima | MINNECT')

@section('content')
<main class="mn-center">
    <span class="mn-center-logo">@include('partials.logo', ['tinggi' => '48px'])</span>

    <div class="mn-panel" style="text-align: center;">
        <div class="mn-success-icon" aria-hidden="true">✓</div>
        <h1 class="mn-title">Pendaftaran diterima</h1>
        <p class="mn-lead">
            Admin KADIN akan memeriksa data Anda. Akun baru bisa dipakai setelah disetujui.
        </p>
        <a href="{{ route('register.status') }}" class="mn-submit mn-link-button">Cek status pendaftaran</a>
        <p class="mn-below"><a href="{{ route('login') }}">Ke halaman masuk</a></p>
    </div>
</main>
@endsection
