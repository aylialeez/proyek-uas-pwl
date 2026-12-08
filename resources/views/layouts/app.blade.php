{{-- Master Template Aplikasi (mengikuti pola Blade Layout + Bootstrap 5 pada Praktikum 5 & 10) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sari Kacang Hijau Bendo') — Pemesanan & Manajemen Penjualan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --skh-primary: #1b6b42;
            --skh-primary-dark: #134e30;
            --skh-soft: #eef7f1;
            --skh-accent: #d97706;
        }
        body {
            background-color: #f6faf7;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-skh {
            background: linear-gradient(135deg, var(--skh-primary-dark), var(--skh-primary));
        }
        .btn-skh {
            background-color: var(--skh-primary);
            border-color: var(--skh-primary);
            color: #fff;
        }
        .btn-skh:hover {
            background-color: var(--skh-primary-dark);
            border-color: var(--skh-primary-dark);
            color: #fff;
        }
        .btn-outline-skh {
            color: var(--skh-primary);
            border-color: var(--skh-primary);
        }
        .btn-outline-skh:hover {
            background-color: var(--skh-primary);
            color: #fff;
        }
        .bg-skh-soft {
            background-color: var(--skh-soft);
        }
        .text-skh {
            color: var(--skh-primary);
        }
        .card-menu {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .card-menu:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08) !important;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .card { border: 1px solid #ddd !important; box-shadow: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-skh shadow-sm no-print">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('menu.index') }}">
                <i class="bi bi-cup-straw fs-4"></i>
                <span>Sari Kacang Hijau Bendo</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('menu.index') ? 'active fw-semibold' : '' }}" href="{{ route('menu.index') }}">
                            <i class="bi bi-grid me-1"></i>Katalog Menu
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('menu.stok') ? 'active fw-semibold' : '' }}" href="{{ route('menu.stok') }}">
                            <i class="bi bi-box-seam me-1"></i>Info Stok
                        </a>
                    </li>

                    @if(!auth()->check() || auth()->user()->role === 'pelanggan')
                        @php $cartCount = array_sum(session('keranjang', [])); @endphp
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('keranjang.*') ? 'active fw-semibold' : '' }}" href="{{ route('keranjang.index') }}">
                                <i class="bi bi-cart3 me-1"></i>Keranjang
                                @if($cartCount > 0)
                                    <span class="badge rounded-pill bg-warning text-dark">{{ $cartCount }}</span>
                                @endif
                            </a>
                        </li>
                    @endif

                    @auth
                        @if(auth()->user()->role === 'pelanggan')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('pelanggan.riwayat') ? 'active fw-semibold' : '' }}" href="{{ route('pelanggan.riwayat') }}">
                                    <i class="bi bi-clock-history me-1"></i>Riwayat Pesanan
                                </a>
                            </li>
                        @elseif(auth()->user()->role === 'admin')
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('admin.dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i>Dashboard & Laporan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.kategori.index') }}">
                                    <i class="bi bi-tags me-1"></i>Kategori
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.menu.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.menu.index') }}">
                                    <i class="bi bi-cup-hot me-1"></i>Menu & Stok
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.transaksi.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.transaksi.index') }}">
                                    <i class="bi bi-receipt me-1"></i>Transaksi
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-warning btn-sm fw-semibold px-3" href="{{ route('register') }}">
                                <i class="bi bi-person-plus me-1"></i>Daftar Pelanggan
                            </a>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-1" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                                <span>{{ auth()->user()->name }}</span>
                                <span class="badge bg-light text-dark ms-1 text-uppercase" style="font-size: .7rem;">{{ auth()->user()->role }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @if(auth()->user()->role === 'admin')
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                                @else
                                    <li><a class="dropdown-item" href="{{ route('pelanggan.riwayat') }}"><i class="bi bi-clock-history me-2"></i>Riwayat Pesanan</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-2"></i>Periksa kembali isian Anda:</div>
                <ul class="mb-0 small">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto no-print">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-muted">
            <div>
                <strong class="text-skh">UMKM Sari Kacang Hijau Bendo</strong> — Kuliner Minuman & Bubur Sari Kacang Hijau
            </div>
            <div>
                Kanal Resmi:
                <a href="{{ route('menu.index') }}" class="text-decoration-none text-skh fw-semibold">Website Pemesanan</a>
                &middot;
                <a href="https://app.grab.com/s/U1x9Dkvv" target="_blank" rel="noopener" class="text-decoration-none text-success">GrabFood</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
