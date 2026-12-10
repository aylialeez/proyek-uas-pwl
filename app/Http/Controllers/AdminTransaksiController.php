<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * AdminTransaksiController: mengelola daftar pesanan, pencatatan pesanan offline, dan perubahan 4 status pesanan.
 */
class AdminTransaksiController extends Controller
{
    /**
     * Menampilkan daftar transaksi dengan filter status, kanal pesanan, tanggal, dan bulan.
     * Ringkasan omzet hanya menghitung transaksi yang sudah berstatus 'Selesai'.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $sumber = $request->query('sumber');
        $tanggal = $request->query('tanggal');
        $bulan = $request->query('bulan');

        $query = Transaksi::with(['user', 'detail.menu'])
            ->when($status, fn ($q) => $q->where('status_transaksi', $status))
            ->when($sumber, fn ($q) => $q->where('sumber_pesanan', $sumber))
            ->when($tanggal, fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->when($bulan, function ($q) use ($bulan) {
                if (preg_match('/^(\d{4})-(\d{2})$/', $bulan, $m)) {
                    $q->whereYear('tanggal', (int) $m[1])->whereMonth('tanggal', (int) $m[2]);
                }
            });

        // Aturan laporan: hanya pesanan berstatus 'Selesai' yang masuk perhitungan omzet & transaksi selesai
        $totalOmzetSelesai = (clone $query)
            ->where('status_transaksi', Transaksi::STATUS_SELESAI)
            ->sum('total_harga');

        $totalTransaksiSelesai = (clone $query)
            ->where('status_transaksi', Transaksi::STATUS_SELESAI)
            ->count();

        $totalSemuaFilter = (clone $query)->count();

        $transaksis = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(12)
            ->withQueryString();

        $menus = Menu::where('stok', '>', 0)->orderBy('nama_menu')->get();

        return view('admin.transaksi.index', compact(
            'transaksis',
            'status',
            'sumber',
            'tanggal',
            'bulan',
            'totalOmzetSelesai',
            'totalTransaksiSelesai',
            'totalSemuaFilter',
            'menus'
        ));
    }

    /**
     * Admin mencatat pesanan langsung (offline / WhatsApp / GrabFood) ke database uas_pwl.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'id_menu' => ['required', 'exists:menu,id_menu'],
            'jumlah' => ['required', 'integer', 'min:1'],
            // Kanal pesanan manual tidak menyertakan 'Website'
            'sumber_pesanan' => ['required', Rule::in(Transaksi::SUMBER_MANUAL)],
            'metode_pengambilan' => ['required', Rule::in(Transaksi::METODE_PENGAMBILAN)],
            'metode_pembayaran' => ['required', Rule::in(Transaksi::METODE_PEMBAYARAN)],
            // Wilayah & alamat wajib diisi hanya ketika metode pengambilan adalah 'Pesan Antar'
            'wilayah' => [
                Rule::requiredIf(fn () => $request->input('metode_pengambilan') === 'Pesan Antar'),
                'nullable',
                Rule::in(array_keys(Transaksi::ONGKIR)),
            ],
            'alamat' => [
                Rule::requiredIf(fn () => $request->input('metode_pengambilan') === 'Pesan Antar'),
                'nullable',
                'string',
                'max:500',
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
            'status_transaksi' => ['required', Rule::in(Transaksi::STATUS)],
        ], [
            'sumber_pesanan.in' => 'Kanal pesanan manual tidak boleh menggunakan Website.',
            'wilayah.required' => 'Pilih wilayah pengiriman untuk Pesan Antar.',
            'alamat.required' => 'Isi alamat lengkap pengiriman untuk Pesan Antar.',
        ]);

        try {
            $transaksi = DB::transaction(function () use ($validated) {
                $menu = Menu::lockForUpdate()->findOrFail($validated['id_menu']);
                $jumlah = (int) $validated['jumlah'];

                // Kurangi stok menu sesuai jumlah pesanan
                $menu->kurangiStok($jumlah);

                // Pastikan wilayah/alamat/ongkir hanya terisi saat metode 'Pesan Antar'
                $metodePengambilan = $validated['metode_pengambilan'];
                $wilayah = $metodePengambilan === 'Pesan Antar' ? ($validated['wilayah'] ?? null) : null;
                $alamat = $metodePengambilan === 'Pesan Antar'
                    ? trim((string) ($validated['alamat'] ?? ''))
                    : 'Ambil di Tempat (Outlet Bendo)';
                $ongkir = Transaksi::hitungOngkir($metodePengambilan, $wilayah);
                $subtotal = $menu->harga * $jumlah;

                $namaPelanggan = trim((string) ($validated['nama_pelanggan'] ?? '')) ?: 'Pembeli Langsung';

                $transaksi = Transaksi::create([
                    'user_id' => null,
                    'nama_pelanggan' => $namaPelanggan,
                    'tanggal' => now(),
                    'metode_pengambilan' => $metodePengambilan,
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'alamat' => $alamat,
                    'wilayah' => $wilayah,
                    'ongkir' => $ongkir,
                    'total_harga' => $subtotal + $ongkir,
                    'sumber_pesanan' => $validated['sumber_pesanan'],
                    'catatan' => $validated['catatan'] ?? null,
                    'status_transaksi' => $validated['status_transaksi'],
                ]);

                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu' => $menu->id_menu,
                    'jumlah' => $jumlah,
                    'harga' => $menu->harga,
                    'subtotal' => $subtotal,
                ]);

                return $transaksi;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.transaksi.show', $transaksi->id_transaksi)
            ->with('success', 'Pesanan berhasil dicatat ke database.');
    }

    /**
     * Menampilkan detail item transaksi dan kontrol perubahan status.
     */
    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['user', 'detail.menu.kategori']);

        return view('admin.transaksi.show', compact('transaksi'));
    }

    /**
     * Mengubah status pesanan (hanya 4 pilihan status: Diproses, Siap Diantar, Dapat Di Pick Up, Selesai).
     */
    public function updateStatus(Request $request, Transaksi $transaksi)
    {
        $validated = $request->validate([
            'status_transaksi' => ['required', Rule::in(Transaksi::STATUS)],
        ]);

        $statusBaru = $validated['status_transaksi'];

        if ($transaksi->status_transaksi === $statusBaru) {
            return back()->with('success', 'Status transaksi tidak berubah.');
        }

        $transaksi->update(['status_transaksi' => $statusBaru]);

        $infoLaporan = $statusBaru === Transaksi::STATUS_SELESAI
            ? ' Transaksi kini dihitung masuk ke laporan keuangan dan grafik.'
            : '';

        return back()->with('success', "Status transaksi {$transaksi->kodeNota()} diubah menjadi {$statusBaru}.{$infoLaporan}");
    }

    /**
     * Menghapus transaksi dari database (mengembalikan stok jika status belum Selesai).
     */
    public function destroy(Transaksi $transaksi)
    {
        DB::transaction(function () use ($transaksi) {
            $transaksi->load('detail');

            if ($transaksi->status_transaksi !== Transaksi::STATUS_SELESAI) {
                foreach ($transaksi->detail as $detail) {
                    $menu = Menu::lockForUpdate()->find($detail->id_menu);
                    if ($menu) {
                        $menu->tambahStok($detail->jumlah);
                    }
                }
            }

            $transaksi->delete();
        });

        return redirect()->route('admin.transaksi.index')->with('success', 'Transaksi berhasil dihapus.');
    }
}
