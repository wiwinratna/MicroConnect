{{-- Module Management tabs: business types, module rules, reports per level. --}}
@php
    $tabs = [
        'jenis'   => ['Jenis Usaha', 'admin.jenis-usaha.index'],
        'aturan'  => ['Aturan Modul', 'admin.aturan-modul.index'],
        'laporan' => ['Laporan per Level', 'admin.laporan-level.index'],
    ];
@endphp
<div class="mb-3">
  <ul class="nav nav-tabs flex-wrap">
    @foreach($tabs as $kunci => [$label, $rute])
      <li class="nav-item">
        <a href="{{ route($rute) }}" class="nav-link {{ $aktif === $kunci ? 'active' : '' }}"
           @if($aktif === $kunci) aria-current="page" @endif>
          {{ $label }}
        </a>
      </li>
    @endforeach
  </ul>
</div>
