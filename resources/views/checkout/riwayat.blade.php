@extends('layouts.app')

@section('title', 'Riwayat Pesanan Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-clock-history me-2 text-skh"></i>Riwayat Pesanan Saya</h3>
        <p class="text-muted mb-0">Pantau status pesanan Anda dan lihat nota transaksi kapan saja.</p>
    </div>
    <a href="{{ route('menu.index') }}" class="btn btn-skh btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Pesan Lagi
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode Nota</th>
                    <th>Tanggal</th>
                    <th>Menu Dipesan</th>
                    <th>Pengambilan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $trx)
                    <tr>
                        <td class="fw-bold">{{ $trx->kodeNota() }}</td>
                        <td class="small">{{ $trx->tanggal->format('d/m/Y H:i') }}</td>
                        <td class="small">
                            @foreach($trx->detail as $d)
                                <div>{{ $d->menu->nama_menu ?? '-' }} <span class="text-muted">x{{ $d->jumlah }}</span></div>
                            @endforeach
                        </td>
                        <td class="small">
                            <div>{{ $trx->metode_pengambilan }}</div>
                            <span class="text-muted">{{ $trx->metode_pembayaran }}</span>
                        </td>
                        <td class="fw-bold text-skh">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge {{ $trx->badgeClass() }}">{{ $trx->status_transaksi }}</span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('nota', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-skh">
                                    <i class="bi bi-receipt me-1"></i>Nota
                                </a>
                                @if($trx->status_transaksi === 'Baru')
                                    <form method="POST" action="{{ route('pelanggan.batal', $trx->id_transaksi) }}"
                                          onsubmit="return confirm('Batalkan pesanan {{ $trx->kodeNota() }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Anda belum memiliki riwayat pesanan. <a href="{{ route('menu.index') }}" class="text-skh">Mulai pesan sekarang!</a>
                        </td>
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
@endsection
