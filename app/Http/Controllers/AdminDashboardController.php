<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * AdminDashboardController: menyediakan ringkasan laporan keuangan dan grafik batang Chart.js.
 * Aturan penting: hanya transaksi berstatus 'Selesai' yang dihitung ke dalam pendapatan, jumlah transaksi laporan, produk terjual, dan grafik.
 */
class AdminDashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Pemilik dengan filter tanggal mulai & tanggal akhir (sesuai pola Praktikum 9).
     */
    public function index(Request $request)
    {
        // Filter rentang tanggal untuk grafik batang dan rincian laporan keuangan
        $tanggalMulai = $request->query('tanggal_mulai');
        $tanggalAkhir = $request->query('tanggal_akhir');

        // Query dasar: HANYA transaksi dengan status 'Selesai' yang masuk laporan keuangan & grafik
        $querySelesai = Transaksi::selesai();

        if ($tanggalMulai) {
            $querySelesai->whereDate('tanggal', '>=', $tanggalMulai);
        }

        if ($tanggalAkhir) {
            $querySelesai->whereDate('tanggal', '<=', $tanggalAkhir);
        }

        // Ringkasan KPI laporan keuangan (menggunakan clone agar filter query tidak saling memengaruhi)
        $totalTransaksi = (clone $querySelesai)->count();
        $totalPendapatan = (clone $querySelesai)->sum('total_harga');
        $totalOngkir = (clone $querySelesai)->sum('ongkir');

        // Hitung total produk terjual hanya dari transaksi berstatus 'Selesai'
        $totalProduk = DetailTransaksi::whereHas('transaksi', function ($q) use ($tanggalMulai, $tanggalAkhir) {
            $q->where('status_transaksi', Transaksi::STATUS_SELESAI);

            if ($tanggalMulai) {
                $q->whereDate('tanggal', '>=', $tanggalMulai);
            }

            if ($tanggalAkhir) {
                $q->whereDate('tanggal', '<=', $tanggalAkhir);
            }
        })->sum('jumlah');

        // Hitung jumlah pesanan yang masih aktif / belum selesai (Diproses, Siap Diantar, Dapat Di Pick Up)
        $pesananPerluDiproses = Transaksi::whereIn('status_transaksi', [
            Transaksi::STATUS_DIPROSES,
            Transaksi::STATUS_SIAP_DIANTAR,
            Transaksi::STATUS_DAPAT_DIPICKUP,
        ])->count();

        $totalMenu = Menu::count();
        $stokMenipis = Menu::with('kategori')
            ->where('stok', '<=', 5)
            ->orderBy('stok')
            ->get();

        // Data rincian penjualan untuk tabel laporan keuangan (hanya status Selesai)
        $penjualan = (clone $querySelesai)
            ->with(['user', 'detail.menu'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->get();

        // Siapkan data Grafik Batang (pendapatan per hari dari transaksi berstatus Selesai)
        $transaksiGrafik = (clone $querySelesai)
            ->orderBy('tanggal')
            ->get(['id_transaksi', 'tanggal', 'total_harga']);

        $rekapHarian = $transaksiGrafik
            ->groupBy(fn ($item) => $item->tanggal->format('Y-m-d'))
            ->map(function ($group, $tgl) {
                return [
                    'tanggal' => $tgl,
                    'jumlah_pesanan' => $group->count(),
                    'total_omzet' => $group->sum('total_harga'),
                ];
            })
            ->sortKeys();

        // Label tanggal (d-m-Y) dan nilai omzet (Rp) untuk Chart.js Bar Chart
        $labelGrafik = $rekapHarian->keys()->map(function ($tgl) {
            return Carbon::parse($tgl)->format('d-m-Y');
        })->values();

        $dataGrafik = $rekapHarian->pluck('total_omzet')->values();

        // Daftar menu terlaris (hanya dihitung dari transaksi berstatus Selesai)
        $menuTerlaris = DetailTransaksi::query()
            ->select(
                'detail_transaksi.id_menu',
                DB::raw('SUM(detail_transaksi.jumlah) as total_terjual'),
                DB::raw('SUM(detail_transaksi.subtotal) as total_pendapatan')
            )
            ->join('transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status_transaksi', Transaksi::STATUS_SELESAI)
            ->when($tanggalMulai, fn ($q) => $q->whereDate('transaksi.tanggal', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('transaksi.tanggal', '<=', $tanggalAkhir))
            ->groupBy('detail_transaksi.id_menu')
            ->orderByDesc('total_terjual')
            ->with('menu.kategori')
            ->limit(5)
            ->get();

        // Daftar pesanan terbaru semua status agar owner mudah memantau & mengubah status pesanan
        $pesananTerbaru = Transaksi::with(['user', 'detail.menu'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'tanggalMulai',
            'tanggalAkhir',
            'totalTransaksi',
            'totalPendapatan',
            'totalOngkir',
            'totalProduk',
            'pesananPerluDiproses',
            'totalMenu',
            'stokMenipis',
            'penjualan',
            'labelGrafik',
            'dataGrafik',
            'menuTerlaris',
            'pesananTerbaru'
        ));
    }
}
