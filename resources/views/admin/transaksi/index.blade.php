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
                <div class="mb-3">
                    <label for="admin_nama_pelanggan" class="form-label fw-semibold">Nama Pembeli</label>
                    <input type="text" name="nama_pelanggan" id="admin_nama_pelanggan"
                           value="{{ old('nama_pelanggan') }}"
                           class="form-control @error('nama_pelanggan') is-invalid @enderror"
                           placeholder="Contoh: Budi / Pembeli Outlet (kosongkan untuk 'Pembeli Langsung')">
                    @error('nama_pelanggan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label for="admin_id_menu" class="form-label fw-semibold">Menu</label>
                        <select name="id_menu" id="admin_id_menu" class="form-select" required>
                            @foreach($menus as $m)
                                <option value="{{ $m->id_menu }}" data-harga="{{ $m->harga }}"
                                    {{ (string) old('id_menu') === (string) $m->id_menu ? 'selected' : '' }}>
                                    {{ $m->nama_menu }} — Rp {{ number_format($m->harga, 0, ',', '.') }} (Stok: {{ $m->stok }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="admin_jumlah" class="form-label fw-semibold">Jumlah</label>
                        <input type="number" name="jumlah" id="admin_jumlah" min="1" value="{{ old('jumlah', 1) }}" class="form-control" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="admin_sumber_pesanan" class="form-label fw-semibold">Kanal Pesanan</label>
                        <select name="sumber_pesanan" id="admin_sumber_pesanan" class="form-select @error('sumber_pesanan') is-invalid @enderror" required>
                            @foreach(\App\Models\Transaksi::SUMBER_MANUAL as $sm)
                                <option value="{{ $sm }}" {{ old('sumber_pesanan') === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                            @endforeach
                        </select>
                        @error('sumber_pesanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="admin_status_transaksi" class="form-label fw-semibold">Status Awal</label>
                        <select name="status_transaksi" id="admin_status_transaksi" class="form-select" required>
                            @foreach(\App\Models\Transaksi::STATUS as $st)
                                <option value="{{ $st }}" {{ old('status_transaksi') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="admin_metode_pengambilan" class="form-label fw-semibold">Pengambilan</label>
                        <select name="metode_pengambilan" id="admin_metode_pengambilan" class="form-select" required>
                            @foreach(\App\Models\Transaksi::METODE_PENGAMBILAN as $mp)
                                <option value="{{ $mp }}" {{ old('metode_pengambilan', 'Ambil di Tempat') === $mp ? 'selected' : '' }}>{{ $mp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="admin_metode_pembayaran" class="form-label fw-semibold">Pembayaran</label>
                        <select name="metode_pembayaran" id="admin_metode_pembayaran" class="form-select" required>
                            @foreach(\App\Models\Transaksi::METODE_PEMBAYARAN as $mb)
                                <option value="{{ $mb }}" {{ old('metode_pembayaran') === $mb ? 'selected' : '' }}>{{ $mb }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Wilayah & alamat tampil dinamis hanya ketika memilih metode 'Pesan Antar' --}}
                <div id="adminDeliveryFields" class="row g-3 mb-3" style="display: none;">
                    <div class="col-md-6">
                        <label for="admin_wilayah" class="form-label fw-semibold">Wilayah Pengiriman <span class="text-danger">*</span></label>
                        <select name="wilayah" id="admin_wilayah" class="form-select @error('wilayah') is-invalid @enderror">
                            <option value="">-- Pilih Wilayah --</option>
                            @foreach(\App\Models\Transaksi::ONGKIR as $wil => $tarif)
                                <option value="{{ $wil }}" data-ongkir="{{ $tarif }}" {{ old('wilayah') === $wil ? 'selected' : '' }}>
                                    {{ $wil }} ({{ $tarif == 0 ? 'Gratis Ongkir' : 'Rp ' . number_format($tarif, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        @error('wilayah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="admin_alamat" class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="alamat" id="admin_alamat"
                               value="{{ old('alamat') }}"
                               class="form-control @error('alamat') is-invalid @enderror"
                               placeholder="Jl. / RT RW / Patokan">
                        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="admin_catatan" class="form-label fw-semibold">Catatan</label>
                    <input type="text" name="catatan" id="admin_catatan" value="{{ old('catatan') }}" class="form-control" placeholder="Opsional">
                </div>

                <div class="bg-light border rounded p-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Subtotal Menu</span>
                        <span class="fw-semibold" id="adminSummarySubtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Ongkos Kirim</span>
                        <span class="fw-semibold" id="adminSummaryOngkir">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between border-top mt-1 pt-1">
                        <span class="fw-bold">Total Bayar</span>
                        <span class="fw-bold text-skh" id="adminSummaryTotal">Rp 0</span>
                    </div>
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

@push('scripts')
{{-- JavaScript logika dinamis pengambilan Pesan Antar / Ambil di Tempat & estimasi ongkir --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const metodeSelect = document.getElementById('admin_metode_pengambilan');
    const deliveryFields = document.getElementById('adminDeliveryFields');
    const wilayahSelect = document.getElementById('admin_wilayah');
    const alamatInput = document.getElementById('admin_alamat');
    const menuSelect = document.getElementById('admin_id_menu');
    const jumlahInput = document.getElementById('admin_jumlah');

    const formatRupiah = (angka) => 'Rp ' + Math.round(angka).toLocaleString('id-ID');

    function syncAdminOrderForm() {
        const isDelivery = metodeSelect.value === 'Pesan Antar';

        deliveryFields.style.display = isDelivery ? 'flex' : 'none';
        wilayahSelect.required = isDelivery;
        alamatInput.required = isDelivery;
        wilayahSelect.disabled = !isDelivery;
        alamatInput.disabled = !isDelivery;

        if (!isDelivery) {
            wilayahSelect.value = '';
            alamatInput.value = '';
        }

        const menuOpt = menuSelect.options[menuSelect.selectedIndex];
        const harga = menuOpt && menuOpt.dataset.harga ? parseFloat(menuOpt.dataset.harga) : 0;
        const qty = Math.max(1, parseInt(jumlahInput.value || '1', 10));
        const subtotal = harga * qty;

        let ongkir = 0;
        if (isDelivery) {
            const wilOpt = wilayahSelect.options[wilayahSelect.selectedIndex];
            ongkir = wilOpt && wilOpt.dataset.ongkir ? parseFloat(wilOpt.dataset.ongkir) : 0;
        }

        document.getElementById('adminSummarySubtotal').textContent = formatRupiah(subtotal);
        document.getElementById('adminSummaryOngkir').textContent = formatRupiah(ongkir);
        document.getElementById('adminSummaryTotal').textContent = formatRupiah(subtotal + ongkir);
    }

    metodeSelect.addEventListener('change', syncAdminOrderForm);
    wilayahSelect.addEventListener('change', syncAdminOrderForm);
    menuSelect.addEventListener('change', syncAdminOrderForm);
    jumlahInput.addEventListener('input', syncAdminOrderForm);
    syncAdminOrderForm();

    @if($errors->any())
        const modalEl = document.getElementById('catatPesananModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    @endif
});
</script>
@endpush
