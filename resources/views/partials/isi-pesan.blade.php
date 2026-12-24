{{-- Message text with its "Label: value" lines set in aligned columns; other lines stay as they are. --}}
@foreach(preg_split('/\R/u', $isi) as $baris)
@if(preg_match('/^([A-Z][^:.]{1,18}): (.+)$/u', $baris, $m))
<div class="pn-baris"><span>{{ $m[1] }}</span><b>: {{ $m[2] }}</b></div>
@else
<div class="pn-kalimat">{{ $baris }}</div>
@endif
@endforeach
