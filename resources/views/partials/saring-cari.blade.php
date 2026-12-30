{{-- Search box of a filter row. $petunjuk: placeholder; optional $cariNama (default "search") and $cariId. --}}
@php $namaKolom = $cariNama ?? 'search'; @endphp
<div class="saring-cari">
    <i data-lucide="search"></i>
    <input type="search" name="{{ $namaKolom }}" @isset($cariId) id="{{ $cariId }}" @endisset class="form-control" maxlength="100"
           placeholder="{{ $petunjuk }}" aria-label="{{ $petunjuk }}" value="{{ request($namaKolom) }}" autocomplete="off">
</div>
