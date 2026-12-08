@extends('layouts.app')

@section('title', 'Daftar Menu dan Stok')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Informasi Menu & Ketersediaan Stok</h3>
        <p class="text-muted mb-0">Data stok terupdate otomatis setiap ada pesanan masuk atau penambahan stok oleh pemilik.</p>
    </div>
    <a href="{{ route('menu.index') }}" class="btn btn-skh btn-sm">
        <i class="bi bi-grid me-1"></i>Kembali ke Katalog
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Foto</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Ukuran</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $i => $menu)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <img src="{{ $menu->fotoUrl() }}"
                                 alt="{{ $menu->nama_menu }}"
                                 onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                 class="rounded border"
                                 style="width: 48px; height: 48px; aspect-ratio: 1 / 1; object-fit: cover; object-position: center;">
                        </td>
                        <td class="fw-semibold">{{ $menu->nama_menu }}</td>
                        <td><span class="badge bg-skh-soft text-skh">{{ $menu->kategori->nama_kategori ?? '-' }}</span></td>
                        <td>{{ $menu->ukuran_ml ? $menu->ukuran_ml . ' ml' : '1 Porsi' }}</td>
                        <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                        <td class="fw-bold">{{ $menu->stok }}</td>
                        <td>
                            @if($menu->stok > 5)
                                <span class="badge bg-success">Tersedia</span>
                            @elseif($menu->stok > 0)
                                <span class="badge bg-warning text-dark">Stok Menipis</span>
                            @else
                                <span class="badge bg-danger">Habis</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada data menu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
