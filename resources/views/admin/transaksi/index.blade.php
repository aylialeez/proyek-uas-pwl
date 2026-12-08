@extends('layouts.app')

@section('title', 'Laporan & Kelola Transaksi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-receipt me-2 text-skh"></i>Kelola Pesanan & Riwayat Transaksi</h3>
        <p class="text-muted mb-0">
            Owner dapat mengubah status pesanan (4 status: Diproses, Siap Diantar, Dapat Di Pick Up, Selesai).
            Pesanan baru masuk laporan omzet setelah berstatus <span class="badge bg-success">Selesai</span>.
        </p>
    </div>
    <button class="btn btn-skh btn-sm" data-bs-toggle="modal" data-bs-target="#catatPesananModal">
        <i class="bi bi-plus-circle me-1"></i>Catat Pesanan Langsung / Offline
    </button>
</div>

{{-- Filter Bar Transaksi --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.transaksi.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\Transaksi::STATUS as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Kanal Pesanan</label>
                <select name="sumber" class="form-select form-select-sm">
                    <option value="">Semua Kanal</option>
                    @foreach(\App\Models\Transaksi::SUMBER as $sm)
                        <option value="{{ $sm }}" {{ $sumber === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <input type="month" name="bulan" value="{{ $bulan }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-skh btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('admin.transaksi.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Ringkasan Filter: hanya menghitung omzet transaksi berstatus Selesai --}}
<div class="alert alert-light border shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        Pesanan ditampilkan: <strong>{{ $totalSemuaFilter }}</strong>
        &middot; Berstatus Selesai: <strong class="text-success">{{ $totalTransaksiSelesai }}</strong>
    </div>
    <div>
        Total Omzet (Khusus Status Selesai):
        <strong class="text-skh fs-5">Rp {{ number_format($totalOmzetSelesai, 0, ',', '.') }}</strong>
    </div>
</div>

{{-- Tabel Transaksi & Kontrol Ubah 4 Status --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nota</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kanal</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Ubah Status (4 Status)</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $trx)
                    <tr>
                        <td class="fw-bold">{{ $trx->kodeNota() }}</td>
                        <td class="small">{{ $trx->tanggal->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $trx->namaPembeli() }}</div>
                            <div class="small text-muted">{{ $trx->user->no_hp ?? '' }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $trx->sumber_pesanan }}</span></td>
                        <td class="small">
                            @foreach($trx->detail as $d)
                                <div>{{ $d->menu->nama_menu ?? '-' }} x{{ $d->jumlah }}</div>
                            @endforeach
                        </td>
                        <td class="fw-bold text-skh">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                        <td>
                            {{-- Dropdown hanya menampilkan 4 status: Diproses, Siap Diantar, Dapat Di Pick Up, Selesai --}}
                            <form method="POST" action="{{ route('admin.transaksi.status', $trx->id_transaksi) }}" class="d-flex gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="status_transaksi" class="form-select form-select-sm" style="width: 155px;">
                                    @foreach(\App\Models\Transaksi::STATUS as $st)
                                        <option value="{{ $st }}" {{ $trx->status_transaksi === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-skh" title="Simpan Status">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.transaksi.show', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-primary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.transaksi.destroy', $trx->id_transaksi) }}"
                                      onsubmit="return confirm('Hapus transaksi {{ $trx->kodeNota() }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada data transaksi sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transaksis->hasPages())
        <div class="card-footer bg-white">
            {{ $transaksis->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

{{-- Modal Catat Pesanan Manual (Offline / WhatsApp / GrabFood) --}}
<div class="modal fade" id="catatPesananModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.transaksi.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Catat Pesanan Langsung / Offline</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Akun Pelanggan (Opsional)</label>
                        <select name="user_id" class="form-select">
                            <option value="">-- Pembeli Langsung / Tanpa Akun --</option>
                            @foreach($pelanggans as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Pembeli (jika tanpa akun)</label>
                        <input type="text" name="nama_pelanggan" class="form-control" placeholder="Contoh: Pembeli Outlet">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Menu</label>
                        <select name="id_menu" class="form-select" required>
                            @foreach($menus as $m)
                                <option value="{{ $m->id_menu }}">{{ $m->nama_menu }} — Rp {{ number_format($m->harga, 0, ',', '.') }} (Stok: {{ $m->stok }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Jumlah</label>
                        <input type="number" name="jumlah" min="1" value="1" class="form-control" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kanal Pesanan</label>
                        <select name="sumber_pesanan" class="form-select" required>
                            @foreach(\App\Models\Transaksi::SUMBER as $sm)
                                <option value="{{ $sm }}">{{ $sm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status Awal</label>
                        <select name="status_transaksi" class="form-select" required>
                            @foreach(\App\Models\Transaksi::STATUS as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Pengambilan</label>
                        <select name="metode_pengambilan" class="form-select" required>
                            @foreach(\App\Models\Transaksi::METODE_PENGAMBILAN as $mp)
                                <option value="{{ $mp }}">{{ $mp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Pembayaran</label>
                        <select name="metode_pembayaran" class="form-select" required>
                            @foreach(\App\Models\Transaksi::METODE_PEMBAYARAN as $mb)
                                <option value="{{ $mb }}">{{ $mb }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Catatan</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Opsional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-skh btn-sm"><i class="bi bi-save me-1"></i>Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>
@endsection
