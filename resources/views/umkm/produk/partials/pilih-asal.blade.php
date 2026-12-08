{{-- Product origin (2026-11-29): made with a recipe, bought ready to resell, or a service. --}}
@php
    $asalTerpilih = old('asal', $produk->asal ?? 'dibuat');
    $penjelasan = [
        'dibuat'  => ['Diolah dari bahan.', 'Stok bertambah lewat Produksi (usaha yang mengolah bahan) atau bahan langsung berkurang saat dijual.'],
        'dibeli'  => ['Barang jadi dari pemasok.', 'Stok ditambah lewat tombol "Tambah stok" di daftar produk.'],
        'layanan' => ['Tanpa stok.', 'Tidak memakai stok produk, mis. jasa potong rambut atau ongkos antar.'],
    ];
@endphp
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body" style="padding:1.25rem 1.5rem;">
        <p class="section-label mb-2">Asal produk <span class="text-danger">*</span></p>
        @error('asal')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
        <div class="row g-2">
            @foreach(\App\Models\Produk::ASAL as $nilai => $label)
                <div class="col-md-4">
                    <label class="pilih-kartu h-100 {{ $asalTerpilih === $nilai ? 'terpilih' : '' }}">
                        <input type="radio" name="asal" value="{{ $nilai }}" class="form-check-input me-2 js-asal" @checked($asalTerpilih === $nilai)>
                        <span class="fw-semibold">{{ $label }}</span>
                        @include('partials.info', ['teks' => $penjelasan[$nilai][1]])
                        <span class="d-block text-muted small mt-1">{{ $penjelasan[$nilai][0] }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
</div>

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
        const dipilih = document.querySelector('.js-asal:checked');
        document.querySelectorAll('.js-asal').forEach(function (r) { r.closest('.pilih-kartu').classList.toggle('terpilih', r.checked); });
        // Bought-ready goods have no recipe: hide it (its rows are ignored by the server).
        if (kartuResep) kartuResep.hidden = !!dipilih && dipilih.value === 'dibeli';
    }
    document.querySelectorAll('.js-asal').forEach(function (r) { r.addEventListener('change', segarkan); });
    segarkan();
})();
</script>
@endpush
