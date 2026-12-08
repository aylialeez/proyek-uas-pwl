<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

/**
 * KeranjangController: mengelola keranjang belanja sementara pelanggan menggunakan session Laravel.
 */
class KeranjangController extends Controller
{
    /**
     * Menampilkan isi keranjang belanja pelanggan.
     */
    public function index()
    {
        $keranjang = session('keranjang', []);
        $items = [];
        $subtotal = 0;

        if (! empty($keranjang)) {
            $menus = Menu::with('kategori')->whereIn('id_menu', array_keys($keranjang))->get()->keyBy('id_menu');

            foreach ($keranjang as $idMenu => $qty) {
                if (! isset($menus[$idMenu])) {
                    continue;
                }
                $menu = $menus[$idMenu];
                $qtyValid = min((int) $qty, $menu->stok);
                if ($qtyValid <= 0) {
                    continue;
                }
                $lineTotal = $menu->harga * $qtyValid;
                $subtotal += $lineTotal;
                $items[] = [
                    'menu'     => $menu,
                    'jumlah'   => $qtyValid,
                    'subtotal' => $lineTotal,
                ];
            }
        }

        return view('keranjang.index', compact('items', 'subtotal'));
    }

    /**
     * Menambahkan menu ke keranjang belanja.
     */
    public function tambah(Request $request, int $id_menu)
    {
        $menu = Menu::findOrFail($id_menu);
        $jumlah = max(1, (int) $request->input('jumlah', 1));

        if (! $menu->isTersedia()) {
            return back()->with('error', "Maaf, stok {$menu->nama_menu} sedang habis dan tidak bisa dipesan.");
        }

        $keranjang = session('keranjang', []);
        $qtyBaru = ($keranjang[$id_menu] ?? 0) + $jumlah;

        if ($qtyBaru > $menu->stok) {
            return back()->with('error', "Jumlah melebihi stok tersedia ({$menu->stok} porsi/botol) untuk {$menu->nama_menu}.");
        }

        $keranjang[$id_menu] = $qtyBaru;
        session(['keranjang' => $keranjang]);

        return back()->with('success', "{$menu->nama_menu} ditambahkan ke keranjang.");
    }

    /**
     * Memperbarui jumlah item di keranjang.
     */
    public function update(Request $request, int $id_menu)
    {
        $menu = Menu::findOrFail($id_menu);
        $jumlah = (int) $request->input('jumlah', 1);

        $keranjang = session('keranjang', []);

        if ($jumlah <= 0) {
            unset($keranjang[$id_menu]);
            session(['keranjang' => $keranjang]);

            return redirect()->route('keranjang.index')->with('success', "{$menu->nama_menu} dihapus dari keranjang.");
        }

        if ($jumlah > $menu->stok) {
            return back()->with('error', "Stok {$menu->nama_menu} hanya tersisa {$menu->stok}.");
        }

        $keranjang[$id_menu] = $jumlah;
        session(['keranjang' => $keranjang]);

        return redirect()->route('keranjang.index')->with('success', 'Jumlah item keranjang diperbarui.');
    }

    /**
     * Menghapus item dari keranjang.
     */
    public function hapus(int $id_menu)
    {
        $keranjang = session('keranjang', []);
        unset($keranjang[$id_menu]);
        session(['keranjang' => $keranjang]);

        return redirect()->route('keranjang.index')->with('success', 'Item dihapus dari keranjang.');
    }
}
