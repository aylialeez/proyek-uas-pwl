@extends('layouts.app')

@section('title', 'Edit Menu')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">Edit Menu: {{ $menu->nama_menu }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.menu.update', $menu->id_menu) }}">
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
