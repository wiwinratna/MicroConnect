{{-- Product origin (2026-11-29): made with a recipe, bought ready to resell, or a service.
     Only the origins of the business profile are offered (2026-12-09); with one, no picker. --}}
@php
    $asalBoleh ??= array_keys(\App\Models\Produk::ASAL);
    $asalTerpilih = old('asal', $produk->asal ?? $asalBoleh[0]);
    if (!in_array($asalTerpilih, $asalBoleh, true)) {
        $asalTerpilih = $asalBoleh[0];
    }
    $penjelasan = [
        'dibuat'  => ['Diolah dari bahan.', 'Stok bertambah lewat Produksi (usaha yang mengolah bahan) atau bahan langsung berkurang saat dijual.'],
        'dibeli'  => ['Barang jadi dari pemasok.', 'Stok ditambah lewat tombol "Tambah stok" di daftar produk.'],
        'layanan' => ['Tanpa stok.', 'Tidak memakai stok produk, mis. jasa potong rambut atau ongkos antar.'],
    ];
@endphp
@if(count($asalBoleh) === 1)
<input type="hidden" name="asal" value="{{ $asalBoleh[0] }}" class="js-asal">
@else
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body" style="padding:1.25rem 1.5rem;">
        <p class="section-label mb-2">Asal produk <span class="text-danger">*</span></p>
        @error('asal')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
        <div class="row g-2">
            @foreach($asalBoleh as $nilai)
                @php $label = \App\Models\Produk::ASAL[$nilai]; @endphp
                <div class="col-md-{{ count($asalBoleh) === 2 ? 6 : 4 }}">
                    <label class="pilih-kartu h-100 {{ $asalTerpilih === $nilai ? 'terpilih' : '' }}">
                        <input type="radio" name="asal" value="{{ $nilai }}" class="form-check-input me-2 js-asal" @checked($asalTerpilih === $nilai)>
                        <span class="fw-semibold">{{ $label }}</span>
                        @include('partials.info', ['teks' => $penjelasan[$nilai][1]])
                        <span class="d-block text-muted mt-1" style="font-size:0.8rem;">{{ $penjelasan[$nilai][0] }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

@push('scripts')
<style>
.pilih-kartu { display: block; border: 2px solid var(--mn-border-color, #e3eaf5); border-radius: 12px; padding: .8rem 1rem; cursor: pointer; background: var(--mn-surface); }
.pilih-kartu:hover, .pilih-kartu.terpilih { border-color: var(--mn-secondary, #4a7fd4); }
.pilih-kartu.terpilih { background: var(--mn-primary-soft, #e3edfb); }
</style>
<script>
(function () {
    const kartuResep = document.getElementById('kartuResep');
    function segarkan() {
        const dipilih = document.querySelector('.js-asal:checked') || document.querySelector('input[type=hidden].js-asal');
        document.querySelectorAll('.js-asal[type=radio]').forEach(function (r) { r.closest('.pilih-kartu').classList.toggle('terpilih', r.checked); });
        // Bought-ready goods have no recipe: hide it (its rows are ignored by the server).
        if (kartuResep) kartuResep.hidden = !!dipilih && dipilih.value === 'dibeli';
        // Cost estimate only for made goods, or services that use materials (2026-12-09).
        const asal = dipilih ? dipilih.value : 'dibuat';
        const adaBahan = !!kartuResep && [...kartuResep.querySelectorAll('input[name="bahan_id[]"]')].some(function (i) { return i.value; });
        const perluHpp = asal === 'dibuat' || (asal === 'layanan' && adaBahan);
        document.querySelectorAll('.js-hpp-estimasi').forEach(function (el) { el.style.display = perluHpp ? '' : 'none'; });
    }
    document.querySelectorAll('.js-asal[type=radio]').forEach(function (r) { r.addEventListener('change', segarkan); });
    ['click', 'input', 'change'].forEach(function (ev) { kartuResep?.addEventListener(ev, function () { setTimeout(segarkan, 0); }); });
    segarkan();
})();
</script>
@endpush
