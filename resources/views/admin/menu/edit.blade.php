@extends('layouts.app')

@section('title', 'Edit Menu')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">Edit Menu: {{ $menu->nama_menu }}</div>
            <div class="card-body">
                {{-- Form edit menu wajib enctype="multipart/form-data" untuk upload/ganti foto --}}
                <form method="POST" action="{{ route('admin.menu.update', $menu->id_menu) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Menu</label>
                        <input type="text" name="nama_menu" class="form-control" value="{{ old('nama_menu', $menu->nama_menu) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <select name="id_kategori" class="form-select" required>
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id_kategori }}" {{ (string) old('id_kategori', $menu->id_kategori) === (string) $kat->id_kategori ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control" min="500" value="{{ old('harga', (int) $menu->harga) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Stok</label>
                            <input type="number" name="stok" class="form-control" min="0" value="{{ old('stok', $menu->stok) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ukuran (ml)</label>
                            <input type="number" name="ukuran_ml" class="form-control" min="1" value="{{ old('ukuran_ml', $menu->ukuran_ml) }}">
                        </div>
                    </div>

                    {{-- Bagian Pengelolaan Media / Foto Menu: tampilkan foto saat ini, ganti foto, atau hapus foto --}}
                    <div class="mb-3 p-3 rounded border bg-light">
                        <label class="form-label fw-semibold d-block">Foto Menu Saat Ini</label>
                        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mb-3">
                            {{-- Preview foto menu rasio persegi 1:1 --}}
                            <img src="{{ $menu->fotoUrl() }}"
                                 alt="{{ $menu->nama_menu }}"
                                 onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                 class="rounded border bg-white"
                                 style="width: 120px; height: 120px; aspect-ratio: 1 / 1; object-fit: cover; object-position: center;">
                            <div class="small">
                                @if($menu->gambar)
                                    <span class="badge bg-success mb-1">Menggunakan Foto Sendiri</span>
                                    <div class="text-muted">Unggah file baru di bawah untuk <strong>mengganti foto</strong>, atau centang opsi hapus foto.</div>
                                @else
                                    <span class="badge bg-secondary mb-1">Belum Menggunakan Foto (Placeholder Default)</span>
                                    <div class="text-muted">Unggah file gambar di bawah jika ingin menambahkan foto menu.</div>
                                @endif
                            </div>
                        </div>

                        <label for="gambar" class="form-label small fw-semibold">Ganti / Unggah Foto Baru (Opsional)</label>
                        <input type="file" name="gambar" id="gambar" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WEBP maksimal 2 MB.</div>

                        @if($menu->gambar)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hapus_gambar">
                                <label class="form-check-label small text-danger fw-semibold" for="hapus_gambar">
                                    Hapus foto saat ini (tanpa menggunakan media / pakai placeholder default)
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi / Detail Menu</label>
                        <textarea name="deskripsi" rows="3" class="form-control">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-skh"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                        <a href="{{ route('admin.menu.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
