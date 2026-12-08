@extends('layouts.app')

@section('title', 'Katalog Menu & Pemesanan Online')

@section('content')
{{-- Banner Hero Katalog Pelanggan --}}
<div class="p-4 p-md-5 mb-4 rounded-4 text-white shadow-sm" style="background: linear-gradient(135deg, #134e30, #1e7c4c);">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark mb-2">UMKM Kuliner Blitar • Pesan Langsung Tanpa Potongan Komisi</span>
            <h1 class="fw-bold display-6 mb-2">Katalog Sari Kacang Hijau Bendo</h1>
            <p class="mb-3 opacity-90">
                Pesan minuman dan bubur sari kacang hijau segar langsung dari website resmi kami.
                Harga transparan, stok terpantau otomatis, dan nota pesanan langsung tercatat.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="#daftar-menu" class="btn btn-warning fw-semibold">
                    <i class="bi bi-bag-heart me-1"></i>Lihat Menu Sekarang
                </a>
                @if(!auth()->check() || auth()->user()->role === 'pelanggan')
                    <a href="{{ route('keranjang.index') }}" class="btn btn-outline-light">
                        <i class="bi bi-cart3 me-1"></i>Keranjang ({{ $jumlahKeranjang }})
                    </a>
                @endif
            </div>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="bg-white bg-opacity-10 rounded-3 p-3 text-start small">
                <div class="fw-semibold mb-1"><i class="bi bi-share me-1"></i>Tautan Promosi Katalog:</div>
                <div class="text-break opacity-90 mb-2"><code>{{ url('/') }}</code></div>
                <div class="opacity-75"><i class="bi bi-truck me-1"></i>Gratis ongkir area Kota Blitar &middot; Ambil di tempat tersedia</div>
            </div>
        </div>
    </div>
</div>

{{-- Filter Kategori & Pencarian Menu --}}
<div id="daftar-menu" class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('menu.index') }}" class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('menu.index', ['q' => $cari]) }}"
                       class="btn btn-sm {{ empty($kategoriId) ? 'btn-skh' : 'btn-outline-skh' }}">
                        Semua Menu
                    </a>
                    @foreach($kategoris as $kat)
                        <a href="{{ route('menu.index', ['kategori' => $kat->id_kategori, 'q' => $cari]) }}"
                           class="btn btn-sm {{ (string) $kategoriId === (string) $kat->id_kategori ? 'btn-skh' : 'btn-outline-skh' }}">
                            {{ $kat->nama_kategori }} ({{ $kat->menu_count }})
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-5">
                <div class="input-group">
                    @if($kategoriId)
                        <input type="hidden" name="kategori" value="{{ $kategoriId }}">
                    @endif
                    <input type="text" name="q" value="{{ $cari }}" class="form-control" placeholder="Cari menu sari kacang ijo...">
                    <button class="btn btn-skh" type="submit"><i class="bi bi-search"></i></button>
                    @if($cari || $kategoriId)
                        <a href="{{ route('menu.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Daftar Kartu Menu dengan Visualisasi Foto / Placeholder Default --}}
@if($menus->isEmpty())
    <div class="text-center py-5 bg-white rounded-3 shadow-sm">
        <i class="bi bi-cup-straw display-4 text-muted"></i>
        <h5 class="mt-3">Menu belum ditemukan</h5>
        <p class="text-muted">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
        <a href="{{ route('menu.index') }}" class="btn btn-skh btn-sm">Tampilkan Semua Menu</a>
    </div>
@else
    <div class="row g-4">
        @foreach($menus as $menu)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm overflow-hidden card-menu {{ $menu->stok <= 0 ? 'opacity-75' : '' }}">
                    {{-- Foto Menu persegi 1:1 (otomatis memakai placeholder jika tidak memakai media foto) --}}
                    <div class="position-relative bg-light ratio ratio-1x1 overflow-hidden">
                        <img src="{{ $menu->fotoUrl() }}"
                             alt="{{ $menu->nama_menu }}"
                             onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                             class="w-100 h-100"
                             style="object-fit: cover; object-position: center;">
                        @if(!$menu->gambar)
                            <span class="position-absolute bottom-0 end-0 m-2 badge bg-dark bg-opacity-50 fw-normal">
                                Ilustrasi Menu
                            </span>
                        @endif
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-skh-soft text-skh">{{ $menu->kategori->nama_kategori ?? '-' }}</span>
                            @if($menu->stok > 5)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i>Stok: {{ $menu->stok }}
                                </span>
                            @elseif($menu->stok > 0)
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    <i class="bi bi-exclamation-circle me-1"></i>Sisa {{ $menu->stok }}
                                </span>
                            @else
                                <span class="badge bg-danger">
                                    <i class="bi bi-x-circle me-1"></i>Habis
                                </span>
                            @endif
                        </div>

                        <h5 class="card-title fw-bold mb-1">{{ $menu->nama_menu }}</h5>
                        <div class="text-muted small mb-2">
                            <i class="bi bi-rulers me-1"></i>
                            {{ $menu->ukuran_ml ? $menu->ukuran_ml . ' ml / botol' : '1 Porsi' }}
                        </div>

                        <p class="card-text text-muted small flex-grow-1">
                            {{ $menu->deskripsi ?: 'Olahan sari kacang hijau segar pilihan khas Bendo.' }}
                        </p>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                            <div>
                                <div class="small text-muted">Harga</div>
                                <div class="fs-5 fw-bold text-skh">Rp {{ number_format($menu->harga, 0, ',', '.') }}</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#detailMenuModal{{ $menu->id_menu }}">
                                <i class="bi bi-info-circle me-1"></i>Detail
                            </button>
                        </div>

                        <div class="mt-3 d-grid gap-2">
                            @if($menu->stok > 0)
                                @if(!auth()->check() || auth()->user()->role === 'pelanggan')
                                    <div class="d-flex gap-2">
                                        <form method="POST" action="{{ route('keranjang.tambah', $menu->id_menu) }}" class="flex-grow-1">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-skh btn-sm w-100">
                                                <i class="bi bi-cart-plus me-1"></i>+ Keranjang
                                            </button>
                                        </form>
                                        <a href="{{ route('checkout.pilih', $menu->id_menu) }}" class="btn btn-skh btn-sm flex-grow-1">
                                            <i class="bi bi-bag-check me-1"></i>Pesan
                                        </a>
                                    </div>
                                @else
                                    <a href="{{ route('admin.menu.edit', $menu->id_menu) }}" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil me-1"></i>Kelola Menu (Admin)
                                    </a>
                                @endif
                            @else
                                <button class="btn btn-secondary btn-sm" disabled>
                                    <i class="bi bi-slash-circle me-1"></i>Stok Habis — Tidak Bisa Dipesan
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal Detail Menu beserta Foto / Placeholder --}}
            <div class="modal fade" id="detailMenuModal{{ $menu->id_menu }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content overflow-hidden">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">{{ $menu->nama_menu }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            {{-- Preview foto persegi 1:1 pada modal detail menu --}}
                            <div class="mx-auto mb-3 rounded overflow-hidden border bg-light" style="width: 100%; max-width: 280px; aspect-ratio: 1 / 1;">
                                <img src="{{ $menu->fotoUrl() }}"
                                     alt="{{ $menu->nama_menu }}"
                                     onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                     class="w-100 h-100"
                                     style="object-fit: cover; object-position: center;">
                            </div>
                            <p class="mb-2"><span class="badge bg-skh-soft text-skh">{{ $menu->kategori->nama_kategori ?? '-' }}</span></p>
                            <p class="text-muted">{{ $menu->deskripsi ?: 'Minuman / olahan sari kacang hijau segar khas UMKM Sari Kacang Hijau Bendo.' }}</p>
                            <ul class="list-group list-group-flush small">
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span>Harga</span>
                                    <strong class="text-skh">Rp {{ number_format($menu->harga, 0, ',', '.') }}</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span>Ukuran / Kemasan</span>
                                    <strong>{{ $menu->ukuran_ml ? $menu->ukuran_ml . ' ml' : '1 Porsi' }}</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span>Ketersediaan Stok</span>
                                    <strong>{{ $menu->stok > 0 ? $menu->stok . ' tersedia' : 'Habis' }}</strong>
                                </li>
                            </ul>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                            @if($menu->stok > 0 && (!auth()->check() || auth()->user()->role === 'pelanggan'))
                                <a href="{{ route('checkout.pilih', $menu->id_menu) }}" class="btn btn-skh btn-sm">
                                    <i class="bi bi-bag-check me-1"></i>Check Out Sekarang
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
