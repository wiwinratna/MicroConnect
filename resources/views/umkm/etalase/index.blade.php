@extends('layouts.etalase')

@section('title', 'Katalog Produk')

{{-- Inject Search Bar to Navbar Center --}}
@section('navbar_center')
<div class="kasir-cari">
    <i data-feather="search"></i>
    <input type="search" id="searchInput" class="form-control w-100" placeholder="Cari nama produk..." aria-label="Cari nama produk">
</div>
@endsection

@section('content')

<div class="row g-4 position-relative">
    
    {{-- KOLOM KIRI: KATALOG PRODUK --}}
    <div class="col-xl-9 col-lg-8">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0 text-dark">Katalog Produk</h4>
            <span class="badge bg-white text-dark border shadow-sm px-3 py-2 rounded-pill">{{ $produk->count() }} Jenis Produk</span>
        </div>

        
        

        {{-- Grid Produk --}}
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 g-3" id="productGrid">
            @forelse($produk as $p)
                <div class="col product-item" data-name="{{ strtolower($p->nama_produk) }}">
                    <div class="card h-100 product-card shadow-sm border-0 d-flex flex-column" onclick="addToCart({{ $p->id }}, '{{ addslashes($p->nama_produk) }}', {{ $p->harga_jual }}, '{{ $p->foto_path ? asset('storage/'.$p->foto_path) : '' }}')">
                        <div class="product-img-wrapper position-relative" style="background-color: var(--kasir-primary-light);">
                            @if($p->foto_path)
                                <img src="{{ asset('storage/' . $p->foto_path) }}" alt="{{ $p->nama_produk }}" class="product-img">
                            @else
                                <div class="fallback-img fw-bolder" style="color: var(--kasir-primary);">
                                    {{ strtoupper(substr($p->nama_produk, 0, 2)) }}
                                </div>
                            @endif
                        </div>
                        <div class="card-body p-3 d-flex flex-column flex-grow-1">
                            <h6 class="product-title mb-2 fw-bold text-dark">{{ $p->nama_produk }}</h6>
                            <div class="mt-auto">
                                <div class="product-price text-theme fw-bolder mb-2">{{ rupiah($p->harga_jual) }}</div>
                                <button type="button" class="btn btn-theme w-100 fw-bold d-flex justify-content-center align-items-center gap-2 py-2 fs-6">
                                    <i data-feather="shopping-cart" style="width: 18px; height: 18px;"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5">
                    <div class="bg-white p-5 rounded-4 shadow-sm border text-muted">
                        <i data-feather="box" style="width:64px;height:64px; opacity:0.3;" class="mb-3"></i>
                        <h5 class="fw-bold text-dark">Katalog Kosong</h5>
                        <p class="mb-0">Tidak ditemukan produk aktif dengan resep bahan baku.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- KOLOM KANAN: KERANJANG BELANJA --}}
    <div class="col-xl-3 col-lg-4">
        <div class="cart-container bg-white shadow-sm rounded-4 border p-0 position-sticky d-flex flex-column">
            
            {{-- Cart Header --}}
            <div class="cart-head px-3 py-2 border-bottom bg-light bg-opacity-50">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i data-feather="shopping-bag" class="text-theme" style="width:18px;"></i> Keranjang
                    </h6>
                    <span class="badge bg-theme rounded-pill" id="cartCountBadge">0</span>
                </div>
            </div>

            {{-- Cart Items --}}
            <div id="emptyCartMsg" class="cart-body cart-kosong text-center text-muted d-flex flex-column align-items-center justify-content-center p-3">
                <div class="cart-kosong-ikon bg-light rounded-circle mb-2">
                    <i data-feather="shopping-cart" style="width:32px;height:32px;opacity:0.4;"></i>
                </div>
                <h6 class="fw-semibold text-dark">Keranjang Kosong</h6>
                <p class="small mb-0">Klik produk untuk mulai transaksi.</p>
            </div>

            <div class="cart-body cart-items p-2 d-none" id="cartItems">
                <!-- Data di-inject via JS -->
            </div>

            {{-- Cart Footer / Checkout Form --}}
            <div class="cart-summary p-3 border-top bg-white">
                <div class="d-flex justify-content-between mb-1 text-muted small fw-semibold">
                    <span>Subtotal</span>
                    <span id="subtotalText">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 fw-bolder text-dark">Total</h6>
                    <h5 class="mb-0 text-theme fw-bolder" id="totalText">Rp 0</h5>
                </div>

                <form action="{{ route('umkm.etalase.checkout') }}" method="POST" id="checkoutForm">
                    @csrf
                    <input type="hidden" name="items" id="itemsPayload">
                    
                    <div class="input-group mb-2 bg-light rounded-3 p-1 border">
                        <span class="input-group-text border-0 bg-transparent text-muted px-2 py-1"><i data-feather="user" style="width:14px;"></i></span>
                        <input type="text" name="pembeli" class="form-control form-control-sm border-0 bg-transparent fw-semibold px-1" placeholder="Nama Pembeli">
                    </div>
                    
                    <div class="mb-2 position-relative">
                        <label class="form-label text-muted" style="font-size:0.8rem; font-weight:700; margin-bottom:4px;">TUNAI / UANG DIBAYAR</label>
                        <div class="input-group uang-group">
                            <span class="input-group-text bg-white fw-bold text-muted border-end-0 py-1">Rp</span>
                            <input type="text" id="uangDibayarDisplay" 
                                   class="form-control fw-bolder text-end py-1 input-nominal" 
                                   placeholder="0" required inputmode="numeric">
                            <input type="hidden" name="uang_dibayar" id="uangDibayar">
                        </div>
                        <div class="mt-1 text-danger fw-semibold d-none" style="font-size:0.8rem;" id="uangError"><i data-feather="alert-circle" style="width:12px; margin-top:-2px;"></i> Uang kurang!</div>
                        <div class="mt-2 py-1 px-2 bg-success bg-opacity-10 text-success fw-bold rounded-3 d-none d-flex justify-content-between" style="font-size:0.85rem;" id="kembaliText">
                            <span>Kembali:</span> <span id="kembaliVal">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-theme w-100 shadow-sm d-flex align-items-center justify-content-center gap-2 mt-3 p-2 fw-bold" id="btnCheckout" disabled>
                        <span>BAYAR SEKARANG</span> <i data-feather="check-circle" style="width:16px;"></i>
                    </button>
                </form>
            </div>
            
        </div>
    </div>
</div>

@endsection


@push('scripts')
<script>
    // State Keranjang
    let cart = {}; // { id: { name, price, qty, img } }
    let total = 0;

    // Format Rupiah
    function formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
    }

    // Tambah ke keranjang via klik produk
    function addToCart(id, name, price, imgPath) {
        if (cart[id]) {
            cart[id].qty++;
        } else {
            let initials = name.substring(0, 2).toUpperCase();
            cart[id] = { name: name, price: price, qty: 1, img: imgPath || initials, isImg: !!imgPath };
        }
        renderCart();
        
        // Visual feedback (bounce the cart icon slightly)
        const badge = document.getElementById('cartCountBadge');
        badge.style.transform = 'scale(1.3)';
        setTimeout(() => { badge.style.transform = 'scale(1)'; }, 200);
    }

    // Ubah kuantitas (tombol +/-)
    function updateQty(id, change) {
        if (!cart[id]) return;
        cart[id].qty += change;
        if (cart[id].qty <= 0) {
            delete cart[id]; 
        }
        renderCart();
    }

    // Render ulang list keranjang di sidebar
    function renderCart() {
        const cartItemsDiv = document.getElementById('cartItems');
        const emptyMsg = document.getElementById('emptyCartMsg');
        const btnCheckout = document.getElementById('btnCheckout');
        const itemsPayload = document.getElementById('itemsPayload');
        
        cartItemsDiv.innerHTML = '';
        total = 0;
        let count = 0;
        let itemsArray = [];

        const keys = Object.keys(cart);
        if (keys.length === 0) {
            emptyMsg.classList.remove('d-none');
            cartItemsDiv.classList.add('d-none');
            btnCheckout.disabled = true;
            document.getElementById('uangDibayar').required = false;
        } else {
            emptyMsg.classList.add('d-none');
            cartItemsDiv.classList.remove('d-none');
            btnCheckout.disabled = false;
            document.getElementById('uangDibayar').required = true;

            keys.forEach(id => {
                const item = cart[id];
                const sub = item.price * item.qty;
                total += sub;
                count += item.qty;

                itemsArray.push({ id: id, qty: item.qty });

                let mediaHTML = item.isImg 
                    ? `<img src="${item.img}" class="cart-item-img">` 
                    : `<div class="cart-item-img">${item.img}</div>`;

                const div = document.createElement('div');
                div.className = 'cart-item-row flex-column align-items-stretch';
                div.innerHTML = `
                    <div class="d-flex w-100 gap-2">
                        ${mediaHTML}
                        <div class="flex-grow-1 min-w-0 d-flex flex-column justify-content-center">
                            <div class="fw-bold text-dark lh-sm text-truncate" style="font-size: 0.9rem;" title="${item.name}">${item.name}</div>
                            <div class="text-muted mt-1 fw-semibold" style="font-size: 0.8rem;">${formatRupiah(item.price)}</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2 w-100">
                        <div class="qty-control shadow-sm">
                            <button type="button" class="qty-btn" onclick="updateQty(${id}, -1)">-</button>
                            <span class="qty-val">${item.qty}</span>
                            <button type="button" class="qty-btn" onclick="updateQty(${id}, 1)">+</button>
                        </div>
                        <div class="fw-bolder text-theme" style="font-size: 0.95rem;">${formatRupiah(sub)}</div>
                    </div>
                `;
                cartItemsDiv.appendChild(div);
            });
        }

        // Update Text & Badge
        const badge = document.getElementById('cartCountBadge');
        badge.innerText = count;
        
        const totalFormatted = formatRupiah(total);
        document.getElementById('subtotalText').innerText = totalFormatted;
        document.getElementById('totalText').innerText = totalFormatted;
        
        // Update hidden JSON input
        itemsPayload.value = JSON.stringify(itemsArray);

        // Recheck uang
        recalcKembalian();
    }

    // Search functionality live filter
    document.getElementById('searchInput').addEventListener('input', function(e) {
        const keyword = e.target.value.toLowerCase();
        const items = document.querySelectorAll('.product-item');
        let countVisible = 0;
        
        items.forEach(el => {
            if (el.dataset.name.includes(keyword)) {
                el.style.display = 'block';
                countVisible++;
            } else {
                el.style.display = 'none';
            }
        });
    });

    // Validasi Uang Dibayar > Total
    const inputUangDisplay = document.getElementById('uangDibayarDisplay');
    const inputUangHidden = document.getElementById('uangDibayar');
    const errUang = document.getElementById('uangError');
    const txtKembaliContainer = document.getElementById('kembaliText');
    const txtKembaliVal = document.getElementById('kembaliVal');
    const formCheck = document.getElementById('checkoutForm');

    function recalcKembalian() {
        if(total === 0) {
            errUang.classList.add('d-none');
            txtKembaliContainer.classList.add('d-none');
            txtKembaliContainer.classList.remove('d-flex');
            return;
        }
        
        const bayar = parseFloat(inputUangHidden.value) || 0;
        if (bayar >= total) {
            errUang.classList.add('d-none');
            txtKembaliContainer.classList.remove('d-none');
            txtKembaliContainer.classList.add('d-flex');
            txtKembaliVal.innerText = formatRupiah(bayar - total);
        } else {
            txtKembaliContainer.classList.add('d-none');
            txtKembaliContainer.classList.remove('d-flex');
            if (inputUangHidden.value !== '') {
                errUang.classList.remove('d-none');
            }
        }
    }

    inputUangDisplay.addEventListener('input', function() {
        const raw = this.value.replace(/\D/g, '');
        inputUangHidden.value = raw;
        const num = parseInt(raw) || 0;
        this.value = num > 0 ? num.toLocaleString('id-ID') : '';
        recalcKembalian();
    });

    formCheck.addEventListener('submit', function(e) {
        const bayar = parseFloat(inputUangHidden.value) || 0;
        if (bayar < total) {
            e.preventDefault();
            alert('Uang dibayar (Rp ' + bayar + ') tidak mencukupi total belanja (Rp ' + total + ')!');
            inputUangDisplay.focus();
        }
    });

    // Prevent enter on search input from submitting any form
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if(e.key === 'Enter') {
            e.preventDefault();
        }
    });
</script>
@endpush
