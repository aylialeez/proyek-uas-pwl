@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaksi->kodeNota())

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Detail Transaksi {{ $transaksi->kodeNota() }}</h3>
        <p class="text-muted mb-0">{{ $transaksi->tanggal->format('d M Y, H:i') }} WIB</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('nota', $transaksi->id_transaksi) }}" class="btn btn-outline-skh btn-sm">
            <i class="bi bi-printer me-1"></i>Lihat / Cetak Nota
        </a>
        <a href="{{ route('admin.transaksi.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold py-3">Item Pesanan</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Menu</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaksi->detail as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->menu->nama_menu ?? '-' }}</div>
                                    <div class="small text-muted">{{ $item->menu->kategori->nama_kategori ?? '' }}</div>
                                </td>
                                <td class="text-end">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                <td class="text-center">{{ $item->jumlah }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Ongkos Kirim</th>
                            <th class="text-end">Rp {{ number_format($transaksi->ongkir, 0, ',', '.') }}</th>
                        </tr>
                        <tr class="table-success">
                            <th colspan="3" class="text-end">TOTAL BAYAR</th>
                            <th class="text-end fs-5 text-skh">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold py-3">Informasi Pelanggan & Pengiriman</div>
            <div class="card-body small">
                <p class="mb-2"><strong>Pelanggan:</strong> {{ $transaksi->user->name ?? '-' }}</p>
                <p class="mb-2"><strong>No. HP:</strong> {{ $transaksi->user->no_hp ?? '-' }}</p>
                <p class="mb-2"><strong>Email:</strong> {{ $transaksi->user->email ?? '-' }}</p>
                <p class="mb-2"><strong>Kanal Pesanan:</strong> {{ $transaksi->sumber_pesanan }}</p>
                <p class="mb-2"><strong>Pengambilan:</strong> {{ $transaksi->metode_pengambilan }}</p>
                <p class="mb-2"><strong>Pembayaran:</strong> {{ $transaksi->metode_pembayaran }}</p>
                <p class="mb-2"><strong>Wilayah:</strong> {{ $transaksi->wilayah ?? '-' }}</p>
                <p class="mb-2"><strong>Alamat:</strong> {{ $transaksi->alamat ?? '-' }}</p>
                @if($transaksi->catatan)
                    <p class="mb-0"><strong>Catatan:</strong> {{ $transaksi->catatan }}</p>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold py-3">Status Transaksi</div>
            <div class="card-body">
                <div class="mb-3">
                    Status saat ini: <span class="badge {{ $transaksi->badgeClass() }}">{{ $transaksi->status_transaksi }}</span>
                </div>
                <form method="POST" action="{{ route('admin.transaksi.status', $transaksi->id_transaksi) }}">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Perbarui Status</label>
                        <select name="status_transaksi" class="form-select">
                            @foreach(\App\Models\Transaksi::STATUS as $st)
                                <option value="{{ $st }}" {{ $transaksi->status_transaksi === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-skh w-100">Simpan Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
