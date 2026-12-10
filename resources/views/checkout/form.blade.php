@extends('layouts.app')

@section('title', 'Check Out Pesanan')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-bag-check me-2 text-skh"></i>Form Check Out Pesanan</h3>
        <p class="text-muted mb-0">Lengkapi data pesanan Anda. Stok menu akan berkurang otomatis setelah pesanan dibuat.</p>
    </div>
    <a href="{{ $mode === 'keranjang' ? route('keranjang.index') : route('menu.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<form method="POST" action="{{ route('checkout.simpan') }}" id="checkoutForm">
    @csrf
    <input type="hidden" name="mode" value="{{ $mode }}">

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-cup-straw me-1 text-skh"></i>1. Daftar Menu yang Dipesan
                </div>
                <div class="card-body">
                    @foreach($items as $idx => $item)
                        @php $menu = $item['menu']; @endphp
                        <input type="hidden" name="items[{{ $idx }}][id_menu]" value="{{ $menu->id_menu }}">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $menu->fotoUrl() }}"
                                     alt="{{ $menu->nama_menu }}"
                                     onerror="this.onerror=null;this.src='{{ asset('images/menu-placeholder.svg') }}';"
                                     class="rounded border"
                                     style="width: 48px; height: 48px; aspect-ratio: 1 / 1; object-fit: cover; object-position: center;">
                                <div>
                                    <div class="fw-semibold">{{ $menu->nama_menu }}</div>
                                    <div class="small text-muted">
                                        Rp {{ number_format($menu->harga, 0, ',', '.') }} &middot; Stok tersedia: {{ $menu->stok }}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <label class="small text-muted mb-0">Jumlah:</label>
                                <input type="number"
                                       name="items[{{ $idx }}][jumlah]"
                                       value="{{ old("items.$idx.jumlah", $item['jumlah']) }}"
                                       min="1"
                                       max="{{ $menu->stok }}"
                                       data-harga="{{ $menu->harga }}"
                                       class="form-control form-control-sm qty-input"
                                       style="width: 85px;">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-truck me-1 text-skh"></i>2. Data Pengambilan & Pembayaran
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Pemesan</label>
                            <input type="text" class="form-control" value="{{ $user->name }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="no_hp" class="form-label fw-semibold">No. HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" name="no_hp" id="no_hp" class="form-control @error('no_hp') is-invalid @enderror"
                                   value="{{ old('no_hp', $user->no_hp) }}" required inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15"
                                   title="Nomor HP hanya boleh berisi angka, maksimal 15 digit"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 15)"
                                   placeholder="08xxxxxxxxxx">
                            @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="metode_pengambilan" class="form-label fw-semibold">Metode Pengambilan <span class="text-danger">*</span></label>
                            <select name="metode_pengambilan" id="metode_pengambilan" class="form-select" required>
                                @foreach(\App\Models\Transaksi::METODE_PENGAMBILAN as $metode)
                                    <option value="{{ $metode }}" {{ old('metode_pengambilan', 'Ambil di Tempat') === $metode ? 'selected' : '' }}>
                                        {{ $metode }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="metode_pembayaran" class="form-label fw-semibold">Metode Pembayaran <span class="text-danger">*</span></label>
                            <select name="metode_pembayaran" id="metode_pembayaran" class="form-select" required>
                                @foreach(\App\Models\Transaksi::METODE_PEMBAYARAN as $bayar)
                                    <option value="{{ $bayar }}" {{ old('metode_pembayaran', 'Tunai (COD)') === $bayar ? 'selected' : '' }}>
                                        {{ $bayar }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12" id="deliveryFields">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="wilayah" class="form-label fw-semibold">Wilayah Pengiriman <span class="text-danger">*</span></label>
                                    <select name="wilayah" id="wilayah" class="form-select">
                                        <option value="">-- Pilih Wilayah --</option>
                                        @foreach(\App\Models\Transaksi::ONGKIR as $wil => $tarif)
                                            <option value="{{ $wil }}" data-ongkir="{{ $tarif }}"
                                                {{ old('wilayah', $user->wilayah) === $wil ? 'selected' : '' }}>
                                                {{ $wil }} ({{ $tarif == 0 ? 'Gratis Ongkir' : 'Rp ' . number_format($tarif, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="alamat" class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="alamat" id="alamat" class="form-control"
                                           value="{{ old('alamat', $user->alamat) }}" placeholder="Jl. / RT RW / Patokan">
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="catatan" class="form-label fw-semibold">Catatan Pesanan (Opsional)</label>
                            <textarea name="catatan" id="catatan" rows="2" class="form-control"
                                      placeholder="Contoh: Tanpa es, gula sedikit, ambil jam 16.00">{{ old('catatan') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-receipt me-1 text-skh"></i>Ringkasan Pembayaran
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal Menu</span>
                        <span class="fw-semibold" id="summarySubtotal">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Ongkos Kirim</span>
                        <span class="fw-semibold" id="summaryOngkir">Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold fs-5">Total Bayar</span>
                        <span class="fw-bold fs-4 text-skh" id="summaryTotal">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>

                    <button type="submit" class="btn btn-skh w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Buat Pesanan & Tampilkan Nota
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
{{-- JavaScript untuk menghitung subtotal, ongkir, dan total bayar secara real-time saat Check Out --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const metodeSelect = document.getElementById('metode_pengambilan');
    const wilayahSelect = document.getElementById('wilayah');
    const alamatInput = document.getElementById('alamat');
    const deliveryFields = document.getElementById('deliveryFields');
    const qtyInputs = document.querySelectorAll('.qty-input');

    // Format angka menjadi mata uang Rupiah
    const formatRupiah = (angka) => 'Rp ' + Math.round(angka).toLocaleString('id-ID');

    // Hitung ulang ringkasan harga setiap kali jumlah atau metode pengiriman berubah
    function updateSummary() {
        let subtotal = 0;
        qtyInputs.forEach(input => {
            const qty = Math.max(1, parseInt(input.value || '1', 10));
            const harga = parseFloat(input.dataset.harga || '0');
            subtotal += qty * harga;
        });

        const isDelivery = metodeSelect.value === 'Pesan Antar';
        deliveryFields.style.display = isDelivery ? 'block' : 'none';
        wilayahSelect.required = isDelivery;
        alamatInput.required = isDelivery;
        wilayahSelect.disabled = !isDelivery;
        alamatInput.disabled = !isDelivery;

        let ongkir = 0;
        if (isDelivery) {
            const selectedOption = wilayahSelect.options[wilayahSelect.selectedIndex];
            ongkir = selectedOption && selectedOption.dataset.ongkir
                ? parseFloat(selectedOption.dataset.ongkir)
                : 0;
        }

        document.getElementById('summarySubtotal').textContent = formatRupiah(subtotal);
        document.getElementById('summaryOngkir').textContent = formatRupiah(ongkir);
        document.getElementById('summaryTotal').textContent = formatRupiah(subtotal + ongkir);
    }

    metodeSelect.addEventListener('change', updateSummary);
    wilayahSelect.addEventListener('change', updateSummary);
    qtyInputs.forEach(input => input.addEventListener('input', updateSummary));
    updateSummary();
});
</script>
@endpush
