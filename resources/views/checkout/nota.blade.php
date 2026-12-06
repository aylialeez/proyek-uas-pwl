@extends('layouts.app')

@section('title', 'Nota Pesanan ' . $transaksi->kodeNota())

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <a href="{{ auth()->user()->role === 'admin' ? route('admin.transaksi.index') : route('pelanggan.riwayat') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            <button onclick="window.print()" class="btn btn-skh btn-sm">
                <i class="bi bi-printer me-1"></i>Cetak Nota
            </button>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start border-bottom pb-3 mb-4 gap-3">
                    <div>
                        <h4 class="fw-bold text-skh mb-1">Sari Kacang Hijau Bendo</h4>
                        <div class="small text-muted">Nota Pemesanan Resmi</div>
                        <div class="small text-muted">Kota Blitar, Jawa Timur</div>
                    </div>
                    <div class="text-sm-end">
                        <div class="fw-bold fs-5">{{ $transaksi->kodeNota() }}</div>
                        <div class="small text-muted">{{ $transaksi->tanggal->format('d M Y, H:i') }} WIB</div>
                        <span class="badge {{ $transaksi->badgeClass() }} mt-1">{{ $transaksi->status_transaksi }}</span>
                    </div>
                </div>

                <div class="row g-3 mb-4 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Pelanggan</div>
                        <div class="fw-semibold">{{ $transaksi->user->name ?? '-' }}</div>
                        <div>{{ $transaksi->user->no_hp ?? '-' }}</div>
                        @if($transaksi->alamat)
                            <div class="text-muted">{{ $transaksi->alamat }}{{ $transaksi->wilayah ? ' (' . $transaksi->wilayah . ')' : '' }}</div>
                        @endif
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <div class="text-muted">Info Pesanan</div>
                        <div>Pengambilan: <strong>{{ $transaksi->metode_pengambilan }}</strong></div>
                        <div>Pembayaran: <strong>{{ $transaksi->metode_pembayaran }}</strong></div>
                        <div>Kanal: <strong>{{ $transaksi->sumber_pesanan }}</strong></div>
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Menu</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $subtotalMenu = 0; @endphp
                            @foreach($transaksi->detail as $item)
                                @php $subtotalMenu += $item->subtotal; @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->menu->nama_menu ?? 'Menu Dihapus' }}</div>
                                        <div class="small text-muted">{{ $item->menu->kategori->nama_kategori ?? '' }}</div>
                                    </td>
                                    <td class="text-end">Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                                    <td class="text-center">{{ $item->jumlah }}</td>
                                    <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Subtotal Menu</th>
                                <th class="text-end">Rp {{ number_format($subtotalMenu, 0, ',', '.') }}</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Ongkos Kirim</th>
                                <th class="text-end">Rp {{ number_format($transaksi->ongkir, 0, ',', '.') }}</th>
                            </tr>
                            <tr class="table-success">
                                <th colspan="3" class="text-end fs-6">TOTAL BAYAR</th>
                                <th class="text-end fs-5 text-skh">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($transaksi->catatan)
                    <div class="alert alert-light border small mb-3">
                        <strong>Catatan:</strong> {{ $transaksi->catatan }}
                    </div>
                @endif

                <div class="text-center small text-muted pt-3 border-top">
                    Terima kasih telah memesan di <strong>Sari Kacang Hijau Bendo</strong>. Simpan nota ini sebagai bukti pesanan Anda.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
