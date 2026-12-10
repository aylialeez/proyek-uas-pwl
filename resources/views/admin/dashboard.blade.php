@extends('layouts.app')

@section('title', 'Dashboard Pemilik & Laporan Keuangan')

@section('content')
{{-- Header & Form Filter Rentang Tanggal (sesuai pola Laporan Penjualan Praktikum 9) --}}
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-speedometer2 me-2 text-skh"></i>Dashboard Pemilik & Laporan Keuangan</h3>
        <p class="text-muted mb-0">
            Grafik dan rincian pendapatan dihitung khusus dari transaksi berstatus <span class="badge bg-success">Selesai</span>.
        </p>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label small text-muted mb-1">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control form-control-sm">
        </div>
        <button type="submit" class="btn btn-skh btn-sm"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
    </form>
</div>

{{-- Kartu Ringkasan KPI Laporan Keuangan (Hanya Status Selesai) --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Transaksi Selesai</div>
                <div class="fs-3 fw-bold text-primary">{{ $totalTransaksi }}</div>
                <div class="small text-muted mt-1">Masuk perhitungan laporan</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Pendapatan (Omzet)</div>
                <div class="fs-3 fw-bold text-skh">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">Termasuk ongkir Rp {{ number_format($totalOngkir, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Produk Terjual</div>
                <div class="fs-3 fw-bold text-info-emphasis">{{ $totalProduk }}</div>
                <div class="small text-muted mt-1">Total porsi/botol berstatus Selesai</div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Pesanan Aktif / Belum Selesai</div>
                <div class="fs-3 fw-bold text-warning-emphasis">{{ $pesananPerluDiproses }}</div>
                <a href="{{ route('admin.transaksi.index') }}" class="small text-decoration-none">
                    Kelola Status Pesanan &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Grafik Pendapatan Penjualan menggunakan Chart.js (Pola Praktikum 9) --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up me-2 text-skh"></i>Grafik Pendapatan Penjualan (Status Selesai)</span>
        <span class="badge bg-skh-soft text-skh">{{ count($labelGrafik) }} hari tercatat</span>
    </div>
    <div class="card-body">
        @if(count($labelGrafik) === 0)
            <div class="text-center py-5 text-muted">
                <i class="bi bi-graph-up fs-1 d-block mb-2"></i>
                Belum ada transaksi berstatus <strong>Selesai</strong> pada rentang tanggal yang dipilih.
            </div>
        @else
            <div style="position: relative; height: 350px;">
                <canvas id="grafikPenjualan"></canvas>
            </div>
        @endif
    </div>
</div>

{{-- Rincian Laporan Keuangan (Hanya Status Selesai) & Menu Terlaris + Stok Menipis --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cash-stack me-1 text-skh"></i>Rincian Laporan Keuangan (Status Selesai)</span>
                <span class="small text-muted fw-normal">{{ $penjualan->count() }} transaksi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nota</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penjualan as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-semibold">
                                    <a href="{{ route('admin.transaksi.show', $item->id_transaksi) }}" class="text-decoration-none text-skh">
                                        {{ $item->kodeNota() }}
                                    </a>
                                </td>
                                <td class="small">{{ $item->tanggal->format('d-m-Y H:i') }}</td>
                                <td>{{ $item->namaPembeli() }}</td>
                                <td class="text-end fw-bold text-skh">Rp {{ number_format($item->total_harga, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada transaksi berstatus Selesai.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-4">
        {{-- Daftar Menu Terlaris dari transaksi berstatus Selesai --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">
                <i class="bi bi-trophy me-1 text-warning"></i>Menu Terlaris (Status Selesai)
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
                    <div class="p-3 text-center text-muted small">Belum ada data penjualan selesai.</div>
                @endforelse
            </div>
        </div>

        {{-- Peringatan Stok Menu Menipis --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle me-1 text-danger"></i>Peringatan Stok Menipis (&le; 5)</span>
                <span class="badge bg-light text-dark border">Total Menu: {{ $totalMenu }}</span>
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

{{-- Tabel Pantauan Pesanan Terbaru (Semua Status) agar Owner mudah memproses status pesanan --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
        <span><i class="bi bi-receipt me-1 text-skh"></i>Pesanan Terbaru (Semua Status)</span>
        <a href="{{ route('admin.transaksi.index') }}" class="btn btn-sm btn-outline-skh">Kelola Semua Pesanan</a>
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
                        <td>{{ $trx->namaPembeli() }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $trx->sumber_pesanan }}</span></td>
                        <td class="fw-semibold">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                        <td><span class="badge {{ $trx->badgeClass() }}">{{ $trx->status_transaksi }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.transaksi.show', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-skh">Detail & Status</a>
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

@push('scripts')
{{-- Library Chart.js untuk merender Grafik Garis (Line Chart) sesuai Praktikum 9 --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Ambil data label tanggal dan total pendapatan harian dari controller Laravel
    const labelGrafik = @json($labelGrafik);
    const dataGrafik = @json($dataGrafik);
    const canvasGrafik = document.getElementById('grafikPenjualan');

    // Inisialisasi Grafik Garis jika elemen canvas tersedia dan data tidak kosong
    if (canvasGrafik && Array.isArray(labelGrafik) && labelGrafik.length > 0 && Array.isArray(dataGrafik) && dataGrafik.length > 0) {
        new Chart(canvasGrafik, {
            type: 'line',
            data: {
                labels: labelGrafik,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: dataGrafik,
                    fill: true,
                    backgroundColor: 'rgba(27, 107, 66, 0.14)',
                    borderColor: 'rgba(27, 107, 66, 1)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgba(27, 107, 66, 1)',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            // Format angka tooltip menjadi mata uang Rupiah
                            label: function (context) {
                                return 'Pendapatan: Rp ' + new Intl.NumberFormat('id-ID').format(Number(context.raw ?? 0));
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            // Format sumbu Y menjadi Rupiah
                            callback: function (value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    }
                }
            }
        });
    }
</script>
@endpush
