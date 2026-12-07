{{-- One login page for admin and UMKM. The tab only swaps the look (the old two pages);
     the account's user_group decides where the user lands. --}}
@extends('layouts.auth')

@php
    $judulTab = ['umkm' => 'Login UMKM | Sistem KADIN', 'admin' => 'Login Admin | KADIN Panel'];
@endphp

@section('title', $judulTab[$peran])
@section('description', 'Login Sistem MINECT KADIN untuk pelaku usaha dan admin')

@push('scripts')
    <script src="https://unpkg.com/@lottiefiles/lottie-player@2.0.8/dist/lottie-player.js"></script>
    <script src="{{ asset('js/login-peran.js') }}"></script>
@endpush

@section('content')
<div class="mn-split" data-peran="{{ $peran }}" data-judul-umkm="{{ $judulTab['umkm'] }}" data-judul-admin="{{ $judulTab['admin'] }}">
    <aside class="mn-brand">
        <span class="mn-brand-logo">@include('partials.logo', ['varian' => 'putih', 'tinggi' => '52px'])</span>
        <div class="mn-only-umkm">
            <div class="mn-brand-art">
                <lottie-player src="{{ asset('assets/lottie/login-umkm.json') }}" background="transparent" speed="1" loop autoplay></lottie-player>
            </div>
            <h2>Portal UMKM Binaan</h2>
            <p>Kelola pencatatan dan pelaporan usaha Anda dalam satu pintu yang terintegrasi.</p>
        </div>
        <div class="mn-only-admin">
            <div class="mn-brand-art">
                <lottie-player src="{{ asset('assets/lottie/login-admin.json') }}" background="transparent" speed="1" loop autoplay></lottie-player>
            </div>
            <h2>Panel KADIN</h2>
            <p>Pantau performa, kesehatan, dan pertumbuhan UMKM binaan secara komprehensif.</p>
        </div>
    </aside>

    <main class="mn-pane">
        <div class="mn-panel">
            <nav class="mn-role-tabs" role="tablist" aria-label="Masuk sebagai">
                <a href="{{ route('login') }}" role="tab" data-peran-tab="umkm" aria-selected="{{ $peran === 'umkm' ? 'true' : 'false' }}">Pelaku usaha</a>
                <a href="{{ route('login', ['peran' => 'admin']) }}" role="tab" data-peran-tab="admin" aria-selected="{{ $peran === 'admin' ? 'true' : 'false' }}">Admin</a>
            </nav>

            <div class="mn-only-umkm">
                <span class="mn-eyebrow">UMKM Access</span>
                <h1 class="mn-title">Masuk ke Akun</h1>
                <p class="mn-lead">Silakan login untuk mengelola bisnis Anda.</p>
            </div>
            <div class="mn-only-admin">
                <span class="mn-eyebrow">Administrator Access</span>
                <h1 class="mn-title">Login Dashboard</h1>
                <p class="mn-lead">Masuk dengan kredensial admin Anda.</p>
            </div>

            @if($errors->any())
                <div class="mn-notice mn-notice-error" role="alert">⚠️ {{ $errors->first() }}</div>
            @endif

            @if(session('error'))
                <div class="mn-notice mn-notice-error" role="alert">⚠️ {{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('login.process') }}">
                @csrf
                <input type="hidden" name="peran" value="{{ $peran }}" data-peran-input>
                <div class="mn-field">
                    <label class="form-label" for="email"><span class="mn-only-umkm">Email Anda</span><span class="mn-only-admin">Email Admin</span></label>
                    <input class="form-control" type="email" id="email" name="email" autocomplete="username" value="{{ old('email') }}"
                        placeholder="{{ $peran === 'admin' ? 'admin@kadin.bengkalis' : 'contoh@email.com' }}"
                        data-placeholder-umkm="contoh@email.com" data-placeholder-admin="admin@kadin.bengkalis" required autofocus />
                </div>

                <div class="mn-field">
                    <label class="form-label" for="passwordInput"><span class="mn-only-umkm">Password</span><span class="mn-only-admin">Kata Sandi</span></label>
                    <div class="mn-password">
                        <input class="form-control" type="password" name="password" id="passwordInput"
                            placeholder="{{ $peran === 'admin' ? 'Masukkan kata sandi' : 'Masukkan password' }}"
                            data-placeholder-umkm="Masukkan password" data-placeholder-admin="Masukkan kata sandi" required />
                        <button type="button" data-toggle-password="passwordInput">Lihat</button>
                    </div>
                </div>

                <label class="mn-check">
                    <input type="checkbox" name="remember">
                    <span class="mn-only-umkm">Ingat login saya</span><span class="mn-only-admin">Biarkan saya tetap login</span>
                </label>

                <button type="submit" class="mn-submit"><span class="mn-only-umkm">Masuk ke Sistem</span><span class="mn-only-admin">Masuk ke Panel</span></button>
            </form>

            <div class="mn-only-umkm">
                <p class="mn-below">Belum mendaftar? <a href="{{ route('register') }}">Buat akun UMKM</a></p>
                <p class="mn-below" style="margin-top: 0.25rem;">Sudah mendaftar? <a href="{{ route('register.status') }}">Cek status pendaftaran</a></p>
                <p class="mn-copy">© {{ date('Y') }} MINECT · MicroConnect</p>
            </div>
            <div class="mn-only-admin">
                <div class="mn-notice mn-notice-warn" style="margin: 1.25rem 0 0; text-align: center;">
                    🔐 Akses terbatas hanya untuk pengurus sah KADIN.<br>Setiap aktivitas akan dicatat dalam log sistem.
                </div>
                <p class="mn-copy">© {{ date('Y') }} MINECT · Hak Cipta Dilindungi</p>
            </div>
        </div>
    </main>
</div>
@endsection
