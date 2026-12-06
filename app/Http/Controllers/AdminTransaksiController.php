<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminTransaksiController extends Controller
{
    /**
     * Menampilkan daftar laporan transaksi dengan filter status, tanggal, bulan, dan sumber pesanan.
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

        $totalOmzetFilter = (clone $query)
            ->where('status_transaksi', '!=', 'Dibatalkan')
            ->sum('total_harga');

        $totalTransaksiFilter = (clone $query)->count();

        $transaksis = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(12)
            ->withQueryString();

        $pelanggans = User::where('role', 'pelanggan')->orderBy('name')->get();
        $menus = Menu::where('stok', '>', 0)->orderBy('nama_menu')->get();

        return view('admin.transaksi.index', compact(
            'transaksis',
            'status',
            'sumber',
            'tanggal',
            'bulan',
            'totalOmzetFilter',
            'totalTransaksiFilter',
            'pelanggans',
            'menus'
        ));
    }

    /**
     * Admin mencatat pesanan langsung (offline / WhatsApp / GrabFood) ke sistem terpusat.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id'            => ['required', 'exists:users,id'],
            'id_menu'            => ['required', 'exists:menu,id_menu'],
            'jumlah'             => ['required', 'integer', 'min:1'],
            'sumber_pesanan'     => ['required', Rule::in(Transaksi::SUMBER)],
            'metode_pengambilan' => ['required', Rule::in(Transaksi::METODE_PENGAMBILAN)],
            'metode_pembayaran'  => ['required', Rule::in(Transaksi::METODE_PEMBAYARAN)],
            'wilayah'            => ['nullable', Rule::in(array_keys(Transaksi::ONGKIR))],
            'alamat'             => ['nullable', 'string', 'max:500'],
            'catatan'            => ['nullable', 'string', 'max:500'],
            'status_transaksi'   => ['required', Rule::in(Transaksi::STATUS)],
        ]);

        try {
            $transaksi = DB::transaction(function () use ($validated) {
                $menu = Menu::lockForUpdate()->findOrFail($validated['id_menu']);
                $jumlah = (int) $validated['jumlah'];

                if ($validated['status_transaksi'] !== 'Dibatalkan') {
                    $menu->kurangiStok($jumlah);
                }

                $ongkir = Transaksi::hitungOngkir($validated['metode_pengambilan'], $validated['wilayah'] ?? null);
                $subtotal = $menu->harga * $jumlah;

                $transaksi = Transaksi::create([
                    'user_id'            => $validated['user_id'],
                    'tanggal'            => now(),
                    'metode_pengambilan' => $validated['metode_pengambilan'],
                    'metode_pembayaran'  => $validated['metode_pembayaran'],
                    'alamat'             => ($validated['alamat'] ?? null) ?: 'Ambil di Tempat (Outlet Bendo)',
                    'wilayah'            => $validated['metode_pengambilan'] === 'Pesan Antar' ? ($validated['wilayah'] ?? null) : null,
                    'ongkir'             => $ongkir,
                    'total_harga'        => $subtotal + $ongkir,
                    'sumber_pesanan'     => $validated['sumber_pesanan'],
                    'catatan'            => $validated['catatan'] ?? null,
                    'status_transaksi'   => $validated['status_transaksi'],
                ]);

                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_menu'      => $menu->id_menu,
                    'jumlah'       => $jumlah,
                    'harga'        => $menu->harga,
                    'subtotal'     => $subtotal,
                ]);

                return $transaksi;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.transaksi.show', $transaksi->id_transaksi)
            ->with('success', 'Pesanan berhasil dicatat ke laporan transaksi.');
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['user', 'detail.menu.kategori']);

        return view('admin.transaksi.show', compact('transaksi'));
    }

    public function updateStatus(Request $request, Transaksi $transaksi)
    {
        $validated = $request->validate([
            'status_transaksi' => ['required', Rule::in(Transaksi::STATUS)],
        ]);

        $statusLama = $transaksi->status_transaksi;
        $statusBaru = $validated['status_transaksi'];

        if ($statusLama === $statusBaru) {
            return back()->with('success', 'Status transaksi tidak berubah.');
        }

        try {
            DB::transaction(function () use ($transaksi, $statusLama, $statusBaru) {
                $transaksi->load('detail');

                // Jika dibatalkan dari status aktif -> kembalikan stok
                if ($statusLama !== 'Dibatalkan' && $statusBaru === 'Dibatalkan') {
                    foreach ($transaksi->detail as $detail) {
                        $menu = Menu::lockForUpdate()->find($detail->id_menu);
                        if ($menu) {
                            $menu->tambahStok($detail->jumlah);
                        }
                    }
                }

                // Jika diaktifkan lagi dari Dibatalkan -> kurangi stok lagi dengan pengecekan
                if ($statusLama === 'Dibatalkan' && $statusBaru !== 'Dibatalkan') {
                    foreach ($transaksi->detail as $detail) {
                        $menu = Menu::lockForUpdate()->find($detail->id_menu);
                        if ($menu) {
                            $menu->kurangiStok($detail->jumlah);
                        }
                    }
                }

                $transaksi->update(['status_transaksi' => $statusBaru]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status transaksi {$transaksi->kodeNota()} diubah menjadi {$statusBaru}.");
    }

    public function destroy(Transaksi $transaksi)
    {
        DB::transaction(function () use ($transaksi) {
            $transaksi->load('detail');

            if ($transaksi->status_transaksi !== 'Dibatalkan') {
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
