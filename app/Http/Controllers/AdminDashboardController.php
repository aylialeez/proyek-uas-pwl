<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard pemilik: ringkasan usaha, laporan penjualan harian/bulanan, menu terlaris, dan pelanggan loyal.
     */
    public function index(Request $request)
    {
        $tanggalFilter = $request->query('tanggal', now()->toDateString());
        $bulanFilter = $request->query('bulan', now()->format('Y-m'));

        $parsedBulan = Carbon::createFromFormat('Y-m', $bulanFilter) ?: now();
        $tahun = $parsedBulan->year;
        $bulan = $parsedBulan->month;

        $transaksiAktif = Transaksi::where('status_transaksi', '!=', 'Dibatalkan');

        $pendapatanHariIni = (clone $transaksiAktif)
            ->whereDate('tanggal', $tanggalFilter)
            ->sum('total_harga');

        $pesananHariIni = (clone $transaksiAktif)
            ->whereDate('tanggal', $tanggalFilter)
            ->count();

        $pendapatanBulanIni = (clone $transaksiAktif)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->sum('total_harga');

        $pesananBulanIni = (clone $transaksiAktif)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->count();

        $pesananPerluDiproses = Transaksi::whereIn('status_transaksi', ['Baru', 'Diproses'])->count();
        $totalMenu = Menu::count();
        $stokMenipis = Menu::with('kategori')
            ->where('stok', '<=', 5)
            ->orderBy('stok')
            ->get();

        // Rekap penjualan per hari pada bulan terpilih (agregasi di PHP agar kompatibel MySQL & SQLite)
        $transaksiBulan = (clone $transaksiAktif)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->orderBy('tanggal')
            ->get(['id_transaksi', 'tanggal', 'total_harga', 'ongkir']);

        $rekapHarian = $transaksiBulan
            ->groupBy(fn ($item) => $item->tanggal->format('Y-m-d'))
            ->map(function ($group, $tgl) {
                return [
                    'tanggal'        => $tgl,
                    'jumlah_pesanan' => $group->count(),
                    'total_omzet'    => $group->sum('total_harga'),
                ];
            })
            ->sortKeysDesc()
            ->values();

        // Rekap penjualan per bulan pada tahun terpilih
        $transaksiTahun = (clone $transaksiAktif)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal')
            ->get(['id_transaksi', 'tanggal', 'total_harga']);

        $rekapBulanan = $transaksiTahun
            ->groupBy(fn ($item) => $item->tanggal->format('Y-m'))
            ->map(function ($group, $ym) {
                return [
                    'bulan'          => $ym,
                    'label'          => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y'),
                    'jumlah_pesanan' => $group->count(),
                    'total_omzet'    => $group->sum('total_harga'),
                ];
            })
            ->sortKeys()
            ->values();

        // Daftar menu terlaris
        $menuTerlaris = DetailTransaksi::query()
            ->select(
                'detail_transaksi.id_menu',
                DB::raw('SUM(detail_transaksi.jumlah) as total_terjual'),
                DB::raw('SUM(detail_transaksi.subtotal) as total_pendapatan')
            )
            ->join('transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.status_transaksi', '!=', 'Dibatalkan')
            ->groupBy('detail_transaksi.id_menu')
            ->orderByDesc('total_terjual')
            ->with('menu.kategori')
            ->limit(5)
            ->get();

        // Daftar pelanggan yang paling sering memesan
        $pelangganSetia = Transaksi::query()
            ->select(
                'user_id',
                DB::raw('COUNT(*) as jumlah_order'),
                DB::raw('SUM(total_harga) as total_belanja')
            )
            ->where('status_transaksi', '!=', 'Dibatalkan')
            ->groupBy('user_id')
            ->orderByDesc('jumlah_order')
            ->with('user')
            ->limit(5)
            ->get();

        $pesananTerbaru = Transaksi::with(['user', 'detail.menu'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'tanggalFilter',
            'bulanFilter',
            'tahun',
            'pendapatanHariIni',
            'pesananHariIni',
            'pendapatanBulanIni',
            'pesananBulanIni',
            'pesananPerluDiproses',
            'totalMenu',
            'stokMenipis',
            'rekapHarian',
            'rekapBulanan',
            'menuTerlaris',
            'pelangganSetia',
            'pesananTerbaru'
        ));
    }
}
