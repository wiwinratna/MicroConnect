{{-- Tabs shared by the pending list and the decision history. --}}
<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link @if(request()->routeIs('admin.pengajuan.index')) active @endif" href="{{ route('admin.pengajuan.index') }}">
      Menunggu
      @if(($jumlahMenunggu ?? 0) > 0)<span class="badge bg-secondary ms-1">{{ $jumlahMenunggu }}</span>@endif
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link @if(request()->routeIs('admin.pengajuan.riwayat')) active @endif" href="{{ route('admin.pengajuan.riwayat') }}">
      Riwayat keputusan
    </a>
  </li>
</ul>
