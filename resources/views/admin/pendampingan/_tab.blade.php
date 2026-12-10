{{-- Tabs shared by the mentoring pages. --}}
<ul class="nav nav-pills mb-3">
  <li class="nav-item">
    <a class="nav-link {{ $aktif === 'dipilih' ? 'active' : '' }}" href="{{ route('admin.pendampingan.index', ['status' => 'dipilih']) }}">Diminta</a>
  </li>
  <li class="nav-item">
    <a class="nav-link {{ $aktif === 'selesai' ? 'active' : '' }}" href="{{ route('admin.pendampingan.index', ['status' => 'selesai']) }}">Selesai</a>
  </li>
  <li class="nav-item">
    <a class="nav-link {{ $aktif === 'opsi' ? 'active' : '' }}" href="{{ route('admin.pendampingan.opsi.index') }}">Opsi Pendampingan</a>
  </li>
</ul>
