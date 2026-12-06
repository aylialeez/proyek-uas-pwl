<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;

class AdminMenuController extends Controller
{
    public function index(Request $request)
    {
        $kategoriId = $request->query('kategori');
        $cari = trim((string) $request->query('q', ''));

        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $menus = Menu::with('kategori')
            ->when($kategoriId, fn ($q) => $q->where('id_kategori', $kategoriId))
            ->when($cari !== '', fn ($q) => $q->where('nama_menu', 'like', "%{$cari}%"))
            ->orderBy('id_kategori')
            ->orderBy('nama_menu')
            ->get();

        return view('admin.menu.index', compact('menus', 'kategoris', 'kategoriId', 'cari'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_menu'   => ['required', 'string', 'max:100'],
            'harga'       => ['required', 'numeric', 'min:500'],
            'stok'        => ['required', 'integer', 'min:0'],
            'ukuran_ml'   => ['nullable', 'integer', 'min:1'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'deskripsi'   => ['nullable', 'string', 'max:500'],
        ], [
            'nama_menu.required'   => 'Nama menu wajib diisi.',
            'harga.required'       => 'Harga menu wajib diisi.',
            'stok.required'        => 'Stok awal wajib diisi.',
            'id_kategori.required' => 'Kategori wajib dipilih.',
        ]);

        Menu::create($validated);

        return redirect()->route('admin.menu.index')->with('success', 'Menu baru berhasil ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.menu.edit', compact('menu', 'kategoris'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'nama_menu'   => ['required', 'string', 'max:100'],
            'harga'       => ['required', 'numeric', 'min:500'],
            'stok'        => ['required', 'integer', 'min:0'],
            'ukuran_ml'   => ['nullable', 'integer', 'min:1'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'deskripsi'   => ['nullable', 'string', 'max:500'],
        ]);

        $menu->update($validated);

        return redirect()->route('admin.menu.index')->with('success', 'Data menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->detail()->exists()) {
            return back()->with('error', 'Menu tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi.');
        }

        $menu->delete();

        return redirect()->route('admin.menu.index')->with('success', 'Menu berhasil dihapus.');
    }

    /**
     * Fitur khusus menambah stok menu dengan cepat.
     */
    public function tambahStok(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'tambah_stok' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'tambah_stok.required' => 'Jumlah penambahan stok wajib diisi.',
            'tambah_stok.min'      => 'Jumlah penambahan stok minimal 1.',
        ]);

        $menu->tambahStok((int) $validated['tambah_stok']);

        return back()->with('success', "Stok {$menu->nama_menu} bertambah {$validated['tambah_stok']} (total sekarang: {$menu->fresh()->stok}).");
    }
}
