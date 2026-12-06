@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">Edit Kategori</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.kategori.update', $kategori->id_kategori) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label fw-semibold">Nama Kategori</label>
                        <input type="text" name="nama_kategori" id="nama_kategori" class="form-control"
                               value="{{ old('nama_kategori', $kategori->nama_kategori) }}" required>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-skh"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                        <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
