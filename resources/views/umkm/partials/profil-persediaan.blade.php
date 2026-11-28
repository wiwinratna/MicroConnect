{{-- Inventory method choice with short plain-language explanations (owner request
     2026-11-28: most micro businesses do not know FIFO/Average yet). Shown only when the
     inventory module applies to this UMKM. --}}
@if(modul_boleh('metode_persediaan'))
@php
    $pencatatan = [
        'periodik'  => ['Periodik', 'Stok dihitung di akhir bulan (stock opname). Cocok bila barangnya banyak dan kecil-kecil, mis. warung sembako. Lebih ringan, tetapi angka stok baru tepat setelah dihitung.'],
        'perpetual' => ['Perpetual', 'Stok bertambah dan berkurang otomatis setiap ada pembelian dan penjualan. Stok selalu terlihat. Cocok bila jenis barangnya tidak terlalu banyak.'],
    ];
    $penilaian = [
        'Average' => ['Rata-rata (Average)', 'Harga modal barang dihitung rata-rata dari semua pembelian. Paling mudah dan disarankan bila Anda ragu.', true],
        'FIFO'    => ['FIFO (masuk pertama, keluar pertama)', 'Barang yang lebih dulu dibeli dianggap lebih dulu terjual. Cocok untuk barang yang bisa kedaluwarsa, mis. makanan dan minuman.', false],
        'LIFO'    => ['LIFO (masuk terakhir, keluar pertama)', 'Barang yang terakhir dibeli dianggap lebih dulu terjual. Jarang dipakai dan tidak dianjurkan standar akuntansi di Indonesia.', false],
    ];
    $pilihPencatatan = old('recording_method', $umkm->recording_method ?? 'periodik');
    $pilihPenilaian = old('inventory_method', $umkm->inventory_method ?? 'Average');
@endphp
<div class="mt-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header fw-semibold" style="background: linear-gradient(120deg, var(--mn-success-bg), var(--mn-bg-body));">
            📦 Cara Mencatat Persediaan Barang
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                Pilihan ini menentukan cara sistem menghitung jumlah stok dan harga modal (HPP).
                Tidak yakin? Pakai <b>Periodik</b> dan <b>Rata-rata</b>; nanti bisa diubah lagi.
            </p>

            <h6 class="fw-bold mb-2">1. Kapan stok dihitung?</h6>
            <div class="row g-2 mb-4">
                @foreach($pencatatan as $nilai => [$judul, $penjelasan])
                <div class="col-md-6">
                    <label class="pilih-kartu h-100 {{ $pilihPencatatan === $nilai ? 'terpilih' : '' }}">
                        <input type="radio" name="recording_method" value="{{ $nilai }}" class="form-check-input me-2" @checked($pilihPencatatan === $nilai)>
                        <span class="fw-semibold">{{ $judul }}</span>
                        <span class="d-block text-muted small mt-1">{{ $penjelasan }}</span>
                    </label>
                </div>
                @endforeach
            </div>

            <h6 class="fw-bold mb-2">2. Bagaimana harga modal barang dihitung?</h6>
            <div class="row g-2">
                @foreach($penilaian as $nilai => [$judul, $penjelasan, $saran])
                <div class="col-md-4">
                    <label class="pilih-kartu h-100 {{ $pilihPenilaian === $nilai ? 'terpilih' : '' }}">
                        <input type="radio" name="inventory_method" value="{{ $nilai }}" class="form-check-input me-2" @checked($pilihPenilaian === $nilai)>
                        <span class="fw-semibold">{{ $judul }}</span>
                        @if($saran)<span class="badge bg-success ms-1">Disarankan</span>@endif
                        <span class="d-block text-muted small mt-1">{{ $penjelasan }}</span>
                    </label>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('scripts')
<style>
.pilih-kartu { display: block; border: 2px solid var(--mn-border, #e5e7eb); border-radius: 12px; padding: .85rem 1rem; cursor: pointer; background: #fff; transition: border-color .15s, background .15s; }
.pilih-kartu:hover { border-color: var(--mn-primary, #2563eb); }
.pilih-kartu.terpilih { border-color: var(--mn-primary, #2563eb); background: var(--mn-primary-bg, #eff6ff); }
</style>
<script>
document.querySelectorAll('.pilih-kartu input[type="radio"]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.querySelectorAll('input[name="' + r.name + '"]').forEach(function (lain) {
            lain.closest('.pilih-kartu').classList.toggle('terpilih', lain.checked);
        });
    });
});
</script>
@endpush
@endif
