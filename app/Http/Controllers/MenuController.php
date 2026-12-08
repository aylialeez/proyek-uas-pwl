<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;

/**
 * MenuController: menampilkan katalog menu online (dengan foto & placeholder) serta info stok publik.
 */
class MenuController extends Controller
{
    /**
     * Menampilkan katalog menu online dengan filter kategori dan pencarian.
     */
    public function index(Request $request)
    {
        $kategoriId = $request->query('kategori');
        $cari = trim((string) $request->query('q', ''));

        $kategoris = Kategori::withCount('menu')->orderBy('nama_kategori')->get();

        $menus = Menu::with('kategori')
            ->when($kategoriId, fn ($q) => $q->where('id_kategori', $kategoriId))
            ->when($cari !== '', fn ($q) => $q->where('nama_menu', 'like', "%{$cari}%"))
            ->orderByDesc('stok')
            ->orderBy('nama_menu')
            ->get();

        $keranjang = session('keranjang', []);
        $jumlahKeranjang = array_sum($keranjang);

        return view('menu.index', compact('kategoris', 'menus', 'kategoriId', 'cari', 'jumlahKeranjang'));
    }

    /**
     * Menampilkan daftar menu dan ketersediaan stok terkini.
     */
    public function stok(Request $request)
    {
        $menus = Menu::with('kategori')->orderBy('id_kategori')->orderBy('nama_menu')->get();

        if ($request->wantsJson()) {
            return response()->json($menus);
        }

        return view('menu.stok', compact('menus'));
    }
}
