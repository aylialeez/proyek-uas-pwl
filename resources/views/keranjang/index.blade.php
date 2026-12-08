@extends('layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-cart3 me-2 text-skh"></i>Keranjang Belanja</h3>
        <p class="text-muted mb-0">Atur jumlah pesanan sebelum melanjutkan ke Check Out.</p>
    </div>
    <a href="{{ route('menu.index') }}" class="btn btn-outline-skh btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Tambah Menu Lain
    </a>
</div>

@if(empty($items))
    <div class="card border-0 shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-cart-x display-3 text-muted"></i>
            <h5 class="mt-3">Keranjang Anda masih kosong</h5>
            <p class="text-muted">Yuk pilih minuman atau bubur sari kacang hijau favorit Anda.</p>
            <a href="{{ route('menu.index') }}" class="btn btn-skh">Lihat Katalog Menu</a>
        </div>
    </div>
@else
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Menu</th>
                                <th>Harga</th>
                                <th style="width: 170px;">Jumlah</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                @php $menu = $item['menu']; @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $menu->fotoUrl() }}"
                                                 alt="{{ $menu->nama_menu }}"
                                                 onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                                 class="rounded border"
                                                 style="width: 48px; height: 48px; aspect-ratio: 1 / 1; object-fit: cover; object-position: center;">
                                            <div>
                                                <div class="fw-semibold">{{ $menu->nama_menu }}</div>
                                                <div class="small text-muted">
                                                    {{ $menu->kategori->nama_kategori ?? '-' }} &middot; Stok tersedia: {{ $menu->stok }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('keranjang.update', $menu->id_menu) }}" class="d-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="jumlah" value="{{ $item['jumlah'] }}"
                                                   min="1" max="{{ $menu->stok }}" class="form-control form-control-sm">
                                            <button type="submit" class="btn btn-sm btn-outline-skh" title="Update">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="fw-bold text-skh">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('keranjang.hapus', $menu->id_menu) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Ringkasan Keranjang</h5>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal Menu</span>
                        <span class="fw-bold">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <p class="small text-muted mb-3">
                        Ongkos kirim (jika Pesan Antar) akan dihitung pada halaman Check Out.
                    </p>
                    <a href="{{ route('checkout.keranjang') }}" class="btn btn-skh w-100 py-2 fw-semibold">
                        <i class="bi bi-bag-check me-1"></i>Lanjut ke Check Out
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
