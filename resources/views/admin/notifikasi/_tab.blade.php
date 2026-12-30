{{-- $aktif: masuk | terkirim --}}
<h1 class="h3 mb-3">Notifikasi</h1>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link {{ $aktif === 'masuk' ? 'active' : '' }}" href="{{ route('admin.notifikasi.index') }}">Masuk</a></li>
  <li class="nav-item"><a class="nav-link {{ $aktif === 'terkirim' ? 'active' : '' }}" href="{{ route('admin.notifikasi.index', ['kotak' => 'terkirim']) }}">Terkirim ke UMKM</a></li>
</ul>
