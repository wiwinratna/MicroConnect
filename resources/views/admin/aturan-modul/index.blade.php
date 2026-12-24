@extends('layouts.admin')
@section('title', 'Aturan Modul')

@section('content')
<div class="container-fluid p-0">

  @include('admin.manajemen-modul._tab', ['aktif' => 'aturan'])

  <div class="mb-4">
    <h1 class="h3 mb-0">Aturan <strong>Modul</strong> @include('partials.info', ['teks' => 'UMKM yang jenis usahanya belum dilengkapi tetap melihat semua fitur.'])</h1>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.aturan-modul.update') }}">
    @csrf
    @method('PUT')

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:18%">Modul</th>
              @foreach($rumpun as $r)
                <th>Jenis {{ strtolower($r->nama) }}@unless($r->aktif) <span class="badge bg-secondary">Nonaktif</span>@endunless</th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach($modul as $m)
              <tr>
                <td class="fw-semibold">{{ $m->nama }}</td>
                @foreach($rumpun->pluck('kode') as $kodeRumpun)
                  @php $a = ($aturan[$m->id] ?? collect())->firstWhere('rumpun', $kodeRumpun); @endphp
                  <td>
                    <select name="aturan[{{ $m->id }}][{{ $kodeRumpun }}][kondisi]" class="form-select form-select-sm mb-1">
                      @foreach($kondisi as $nilai => $nama)
                        <option value="{{ $nilai }}" @selected(old("aturan.{$m->id}.{$kodeRumpun}.kondisi", $a?->kondisi) === $nilai)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @php $label = old("aturan.{$m->id}.{$kodeRumpun}.label_tampil", $a?->label_tampil); @endphp
                    <details class="pn-label" @if($label) open @endif>
                      <summary>Ganti nama menu</summary>
                      <input type="text" name="aturan[{{ $m->id }}][{{ $kodeRumpun }}][label_tampil]" maxlength="150"
                             class="form-control form-control-sm" placeholder="{{ $m->nama }}" aria-label="Nama menu {{ $m->nama }}"
                             value="{{ $label }}">
                    </details>
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      <button type="submit" class="btn btn-primary">Simpan aturan</button>
    </div>
  </form>

</div>
@endsection
