<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * AdminMenuController: mengelola CRUD data menu, upload/ganti/hapus foto menu, dan tambah stok cepat.
 */
class AdminMenuController extends Controller
{
    /**
     * Menampilkan daftar menu dengan filter kategori dan pencarian nama.
     */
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

    /**
     * Menyimpan menu baru beserta file foto opsional ke storage/app/public/menu.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_menu' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:500'],
            'stok' => ['required', 'integer', 'min:0'],
            'ukuran_ml' => ['nullable', 'integer', 'min:1'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'harga.required' => 'Harga menu wajib diisi.',
            'stok.required' => 'Stok awal wajib diisi.',
            'id_kategori.required' => 'Kategori wajib dipilih.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // Simpan foto ke disk public (storage/app/public/menu) jika diunggah
        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('menu', 'public');
        }

        Menu::create($validated);

        return redirect()->route('admin.menu.index')->with('success', 'Menu baru berhasil ditambahkan.');
    }

    /**
     * Menampilkan halaman edit menu beserta pratinjau foto saat ini.
     */
    public function edit(Menu $menu)
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.menu.edit', compact('menu', 'kategoris'));
    }

    /**
     * Memperbarui data menu, termasuk opsi mengganti foto atau menghapus foto (tanpa media).
     */
    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'nama_menu' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:500'],
            'stok' => ['required', 'integer', 'min:0'],
            'ukuran_ml' => ['nullable', 'integer', 'min:1'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ], [
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // Hapus key helper sebelum update model
        $hapusGambar = $request->boolean('hapus_gambar');
        unset($validated['hapus_gambar'], $validated['gambar']);

        if ($hapusGambar) {
            // Opsi hapus foto: hapus file lama dari storage dan kosongkan kolom gambar
            if ($menu->gambar && Storage::disk('public')->exists($menu->gambar)) {
                Storage::disk('public')->delete($menu->gambar);
            }
            $validated['gambar'] = null;
        } elseif ($request->hasFile('gambar')) {
            // Opsi ganti foto: hapus file lama lalu simpan foto baru ke storage/app/public/menu
            if ($menu->gambar && Storage::disk('public')->exists($menu->gambar)) {
                Storage::disk('public')->delete($menu->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('menu', 'public');
        }

        $menu->update($validated);

        return redirect()->route('admin.menu.index')->with('success', 'Data menu berhasil diperbarui.');
    }

    /**
     * Menghapus menu (beserta file fotonya) jika belum pernah masuk ke riwayat transaksi.
     */
    public function destroy(Menu $menu)
    {
        if ($menu->detail()->exists()) {
            return back()->with('error', 'Menu tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi.');
        }

        if ($menu->gambar && Storage::disk('public')->exists($menu->gambar)) {
            Storage::disk('public')->delete($menu->gambar);
        }

        $menu->delete();

        return redirect()->route('admin.menu.index')->with('success', 'Menu berhasil dihapus.');
    }

    /**
     * Menambah stok menu dengan cepat dari tabel admin.
     */
    public function tambahStok(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'tambah_stok' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'tambah_stok.required' => 'Jumlah penambahan stok wajib diisi.',
            'tambah_stok.min' => 'Jumlah penambahan stok minimal 1.',
        ]);

        $menu->tambahStok((int) $validated['tambah_stok']);

        return back()->with('success', "Stok {$menu->nama_menu} bertambah {$validated['tambah_stok']} (total sekarang: {$menu->fresh()->stok}).");
    }
}
