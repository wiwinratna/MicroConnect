{{-- Tabs shared by the mentoring pages: one per status, plus the option list. --}}
<ul class="nav nav-tabs mb-3 flex-wrap">
  @foreach(\App\Http\Controllers\Admin\PendampinganController::TAB as $kunci => $label)
    <li class="nav-item">
      <a class="nav-link {{ $aktif === $kunci ? 'active' : '' }}" href="{{ route('admin.pendampingan.index', ['status' => $kunci]) }}">
        {{ $label }}
        @if(isset($jumlahTab) && $jumlahTab[$kunci] > 0)
          ({{ $jumlahTab[$kunci] }})
        @endif
      </a>
    </li>
  @endforeach
  <li class="nav-item">
    <a class="nav-link {{ $aktif === 'opsi' ? 'active' : '' }}" href="{{ route('admin.pendampingan.opsi.index') }}">Opsi Pendampingan</a>
  </li>
</ul>
