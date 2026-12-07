{{-- Module Management tabs: business types, module rules, reports per level. --}}
@php
    $tabs = [
        'jenis'   => ['Jenis Produk', 'admin.jenis-usaha.index', 'briefcase'],
        'aturan'  => ['Aturan Modul', 'admin.aturan-modul.index', 'sliders-horizontal'],
        'laporan' => ['Laporan per Level', 'admin.laporan-level.index', 'file-text'],
    ];
@endphp
<div class="mb-3">
  <div class="text-muted small text-uppercase fw-semibold mb-2" style="letter-spacing:.04em">Manajemen Modul</div>
  <ul class="nav nav-pills gap-2 flex-wrap">
    @foreach($tabs as $kunci => [$label, $rute, $ikon])
      <li class="nav-item">
        <a href="{{ route($rute) }}" class="nav-link d-flex align-items-center gap-1 {{ $aktif === $kunci ? 'active' : 'bg-white border' }}"
           @if($aktif === $kunci) aria-current="page" @endif>
          <i data-lucide="{{ $ikon }}" style="width:16px;height:16px"></i> {{ $label }}
        </a>
      </li>
    @endforeach
  </ul>
</div>
