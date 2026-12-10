@extends('layouts.app')

@section('title', 'Registrasi Akun Pelanggan')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-skh-soft text-skh mb-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-person-plus fs-3"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Registrasi Akun Pelanggan</h4>
                    <p class="text-muted small mb-0">Daftar untuk memesan langsung tanpa potongan komisi pihak ketiga</p>
                </div>

                <form method="POST" action="{{ route('register') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" required placeholder="Nama Anda">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="no_hp" class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                            <input type="tel" name="no_hp" id="no_hp" class="form-control @error('no_hp') is-invalid @enderror"
                                   value="{{ old('no_hp') }}" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15"
                                   title="Nomor HP hanya boleh berisi angka, maksimal 15 digit"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)"
                                   placeholder="08xxxxxxxxxx">
                            @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" required placeholder="nama@email.com">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="wilayah" class="form-label fw-semibold">Wilayah</label>
                            <select name="wilayah" id="wilayah" class="form-select @error('wilayah') is-invalid @enderror">
                                <option value="">-- Pilih Wilayah --</option>
                                <option value="Kota Blitar" {{ old('wilayah') === 'Kota Blitar' ? 'selected' : '' }}>Kota Blitar (Gratis Ongkir)</option>
                                <option value="Kabupaten Blitar" {{ old('wilayah') === 'Kabupaten Blitar' ? 'selected' : '' }}>Kabupaten Blitar (Ongkir Rp 20.000)</option>
                            </select>
                            @error('wilayah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="alamat" class="form-label fw-semibold">Alamat Lengkap</label>
                            <input type="text" name="alamat" id="alamat" class="form-control @error('alamat') is-invalid @enderror"
                                   value="{{ old('alamat') }}" placeholder="Jl. Contoh No. 10">
                            @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                   required minlength="6" maxlength="6" placeholder="Tepat 6 karakter">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                                   required minlength="6" maxlength="6" placeholder="Ulangi password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-skh w-100 py-2 fw-semibold mt-4">
                        <i class="bi bi-check2-circle me-1"></i>Daftar Sekarang
                    </button>
                </form>

                <hr class="my-4">
                <p class="text-center small mb-0">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="text-skh fw-semibold text-decoration-none">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
