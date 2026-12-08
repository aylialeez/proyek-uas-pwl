@extends('layouts.app')

@section('title', 'Kelola Menu & Stok')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-cup-hot me-2 text-skh"></i>Mengelola Menu, Foto & Stok</h3>
        <p class="text-muted mb-0">Kelola daftar menu, foto produk, harga, kategori, serta penambahan stok harian.</p>
    </div>
    <button class="btn btn-skh btn-sm" data-bs-toggle="modal" data-bs-target="#tambahMenuModal">
        <i class="bi bi-plus-circle me-1"></i>Tambah Menu Baru
    </button>
</div>

{{-- Form Filter & Pencarian Menu --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.menu.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">-- Semua Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id_kategori }}" {{ (string) $kategoriId === (string) $kat->id_kategori ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Cari nama menu...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-skh btn-sm flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Tabel Daftar Menu Admin --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Foto</th>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Ukuran</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th style="width: 210px;">Tambah Stok Cepat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $menu)
                    <tr>
                        <td>
                            <img src="{{ $menu->fotoUrl() }}"
                                 alt="{{ $menu->nama_menu }}"
                                 onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                 class="rounded border"
                                 style="width: 56px; height: 56px; aspect-ratio: 1 / 1; object-fit: cover; object-position: center;">
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $menu->nama_menu }}</div>
                            @if($menu->deskripsi)
                                <div class="small text-muted text-truncate" style="max-width: 240px;">{{ $menu->deskripsi }}</div>
                            @endif
                        </td>
                        <td><span class="badge bg-skh-soft text-skh">{{ $menu->kategori->nama_kategori ?? '-' }}</span></td>
                        <td>{{ $menu->ukuran_ml ? $menu->ukuran_ml . ' ml' : '1 Porsi' }}</td>
                        <td>Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge {{ $menu->stok == 0 ? 'bg-danger' : ($menu->stok <= 5 ? 'bg-warning text-dark' : 'bg-success') }}">
                                {{ $menu->stok }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.menu.stok', $menu->id_menu) }}" class="d-flex gap-1">
                                @csrf
                                <input type="number" name="tambah_stok" min="1" value="10" class="form-control form-control-sm" style="width: 75px;" required>
                                <button type="submit" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-plus-lg"></i> Stok
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.menu.edit', $menu->id_menu) }}" class="btn btn-sm btn-outline-primary" title="Edit Menu & Foto">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.menu.destroy', $menu->id_menu) }}"
                                      onsubmit="return confirm('Hapus menu {{ $menu->nama_menu }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Menu">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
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

{{-- Modal Tambah Menu Baru (mendukung upload file foto dengan enctype="multipart/form-data") --}}
<div class="modal fade" id="tambahMenuModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.menu.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Menu Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                    <input type="text" name="nama_menu" class="form-control" required placeholder="Contoh: Sari Kacang Ijo Pandan">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <select name="id_kategori" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id_kategori }}">{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="harga" class="form-control" min="500" step="500" required placeholder="10000">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Stok Awal <span class="text-danger">*</span></label>
                        <input type="number" name="stok" class="form-control" min="0" value="20" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ukuran (ml)</label>
                        <input type="number" name="ukuran_ml" class="form-control" min="1" placeholder="350">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Foto Menu (Opsional)</label>
                    <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">Format JPG, PNG, atau WEBP (maks. 2 MB). Jika dikosongkan, tampil gambar placeholder default.</div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Deskripsi / Detail Menu</label>
                    <textarea name="deskripsi" rows="2" class="form-control" placeholder="Keterangan komposisi atau varian rasa"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-skh btn-sm"><i class="bi bi-save me-1"></i>Simpan Menu</button>
            </div>
        </form>
    </div>
</div>
@endsection
