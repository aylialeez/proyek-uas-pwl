@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-skh-soft text-skh mb-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-person-lock fs-3"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Masuk ke Akun</h4>
                    <p class="text-muted small mb-0">Silakan masuk sebagai Pelanggan atau Pemilik (Admin)</p>
                </div>

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" required autofocus placeholder="nama@email.com">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                               required placeholder="Masukkan password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-skh w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                    </button>
                </form>

                <hr class="my-4">
                <p class="text-center small mb-3">
                    Belum punya akun pelanggan?
                    <a href="{{ route('register') }}" class="text-skh fw-semibold text-decoration-none">Registrasi Akun Baru</a>
                </p>

                <div class="bg-skh-soft rounded p-3 small">
                    <div class="fw-semibold text-skh mb-1"><i class="bi bi-info-circle me-1"></i>Akun Demo Pengujian:</div>
                    <div><strong>Admin:</strong> <code>admin@kacanghijau.test</code> / <code>admin123</code></div>
                    <div><strong>Pelanggan:</strong> <code>pelanggan@kacanghijau.test</code> / <code>pelanggan123</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
