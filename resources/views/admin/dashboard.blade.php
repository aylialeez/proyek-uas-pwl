@extends('layouts.app')

@section('title', 'Dashboard Pemilik & Laporan Penjualan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-speedometer2 me-2 text-skh"></i>Dashboard Pemilik & Laporan Penjualan</h3>
        <p class="text-muted mb-0">Rekap penjualan otomatis per hari dan per bulan, menu terlaris, serta pantauan stok.</p>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2 align-items-center">
        <div>
            <input type="date" name="tanggal" value="{{ $tanggalFilter }}" class="form-control form-control-sm" title="Filter Harian">
        </div>
        <div>
            <input type="month" name="bulan" value="{{ $bulanFilter }}" class="form-control form-control-sm" title="Filter Bulanan">
        </div>
        <button type="submit" class="btn btn-skh btn-sm"><i class="bi bi-funnel me-1"></i>Terapkan</button>
    </form>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Omzet Tanggal {{ \Carbon\Carbon::parse($tanggalFilter)->format('d/m/Y') }}</div>
                <div class="fs-4 fw-bold text-skh">Rp {{ number_format($pendapatanHariIni, 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">{{ $pesananHariIni }} transaksi aktif</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Omzet Bulan {{ \Carbon\Carbon::createFromFormat('Y-m', $bulanFilter)->translatedFormat('F Y') }}</div>
                <div class="fs-4 fw-bold text-primary">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">{{ $pesananBulanIni }} transaksi aktif</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Pesanan Perlu Diproses</div>
                <div class="fs-4 fw-bold text-warning-emphasis">{{ $pesananPerluDiproses }}</div>
                <a href="{{ route('admin.transaksi.index') }}" class="small text-decoration-none">Kelola Pesanan &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Menu / Stok Menipis</div>
                <div class="fs-4 fw-bold">
                    {{ $totalMenu }}
                    <span class="fs-6 {{ $stokMenipis->count() > 0 ? 'text-danger' : 'text-success' }}">
                        ({{ $stokMenipis->count() }} menipis)
                    </span>
                </div>
                <a href="{{ route('admin.menu.index') }}" class="small text-decoration-none">Kelola Menu & Stok &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Rekap Harian & Bulanan -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-day me-1 text-skh"></i>Laporan Penjualan Harian ({{ $bulanFilter }})</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-center">Jumlah Transaksi</th>
                            <th class="text-end">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapHarian as $row)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($row['tanggal'])->format('d M Y') }}</td>
                                <td class="text-center">{{ $row['jumlah_pesanan'] }}</td>
                                <td class="text-end fw-semibold text-skh">Rp {{ number_format($row['total_omzet'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">Belum ada transaksi di bulan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-calendar-month me-1 text-skh"></i>Laporan Penjualan Bulanan (Tahun {{ $tahun }})
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bulan</th>
                            <th class="text-center">Jumlah Transaksi</th>
                            <th class="text-end">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapBulanan as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-center">{{ $row['jumlah_pesanan'] }}</td>
                                <td class="text-end fw-semibold text-primary">Rp {{ number_format($row['total_omzet'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">Belum ada transaksi di tahun {{ $tahun }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Menu Terlaris, Pelanggan Loyal & Stok Menipis -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-trophy me-1 text-warning"></i>Daftar Menu Terlaris
            </div>
            <div class="list-group list-group-flush">
                @forelse($menuTerlaris as $idx => $item)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $idx + 1 }}. {{ $item->menu->nama_menu ?? '-' }}</div>
                            <div class="small text-muted">Omzet: Rp {{ number_format($item->total_pendapatan, 0, ',', '.') }}</div>
                        </div>
                        <span class="badge bg-skh-soft text-skh fs-6">{{ $item->total_terjual }} terjual</span>
                    </div>
                @empty
                    <div class="p-3 text-center text-muted small">Belum ada data penjualan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-people me-1 text-skh"></i>Pelanggan Sering Memesan
            </div>
            <div class="list-group list-group-flush">
                @forelse($pelangganSetia as $row)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $row->user->name ?? '-' }}</div>
                            <div class="small text-muted">{{ $row->user->no_hp ?? $row->user->email ?? '' }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary">{{ $row->jumlah_order }}x pesan</span>
                            <div class="small text-muted">Rp {{ number_format($row->total_belanja, 0, ',', '.') }}</div>
                        </div>
                    </div>
                @empty
                    <div class="p-3 text-center text-muted small">Belum ada pelanggan yang memesan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-exclamation-triangle me-1 text-danger"></i>Peringatan Stok Menipis (&le; 5)
            </div>
            <div class="list-group list-group-flush">
                @forelse($stokMenipis as $menu)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $menu->nama_menu }}</div>
                            <div class="small text-muted">{{ $menu->kategori->nama_kategori ?? '-' }}</div>
                        </div>
                        <span class="badge {{ $menu->stok == 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                            Stok: {{ $menu->stok }}
                        </span>
                    </div>
                @empty
                    <div class="p-3 text-center text-success small">Semua stok menu aman (&gt; 5).</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Pesanan Terbaru -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-receipt me-1 text-skh"></i>Pesanan Terbaru</span>
        <a href="{{ route('admin.transaksi.index') }}" class="btn btn-sm btn-outline-skh">Lihat Semua Transaksi</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nota</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kanal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesananTerbaru as $trx)
                    <tr>
                        <td class="fw-bold">{{ $trx->kodeNota() }}</td>
                        <td class="small">{{ $trx->tanggal->format('d/m/Y H:i') }}</td>
                        <td>{{ $trx->user->name ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $trx->sumber_pesanan }}</span></td>
                        <td class="fw-semibold">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $trx->badgeClass() }}">{{ $trx->status_transaksi }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.transaksi.show', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-skh">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-3 text-muted">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
