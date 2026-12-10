<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CheckoutController: menangani alur pemesanan pelanggan hingga penyimpanan ke database uas_pwl & nota.
 */
class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman Check Out dari daftar menu di session keranjang.
     */
    public function keranjang(Request $request)
    {
        $keranjang = session('keranjang', []);
        if (empty($keranjang)) {
            return redirect()->route('menu.index')->with('error', 'Keranjang Anda masih kosong. Silakan pilih menu terlebih dahulu.');
        }

        $menus = Menu::with('kategori')->whereIn('id_menu', array_keys($keranjang))->get()->keyBy('id_menu');
        $items = [];
        $subtotal = 0;

        foreach ($keranjang as $idMenu => $qty) {
            if (! isset($menus[$idMenu]) || $menus[$idMenu]->stok < 1) {
                continue;
            }
            $menu = $menus[$idMenu];
            $jumlah = min((int) $qty, $menu->stok);
            $lineSubtotal = $menu->harga * $jumlah;
            $subtotal += $lineSubtotal;
            $items[] = [
                'menu' => $menu,
                'jumlah' => $jumlah,
                'subtotal' => $lineSubtotal,
            ];
        }

        if (empty($items)) {
            return redirect()->route('menu.index')->with('error', 'Menu di keranjang sedang habis.');
        }

        $user = $request->user();
        $mode = 'keranjang';

        return view('checkout.form', compact('items', 'subtotal', 'user', 'mode'));
    }

    /**
     * Menampilkan halaman Check Out langsung untuk 1 menu terpilih dari katalog.
     */
    public function pilih(Request $request, int $id_menu)
    {
        $menu = Menu::with('kategori')->findOrFail($id_menu);

        if (! $menu->isTersedia()) {
            return redirect()->route('menu.index')->with('error', "Maaf, {$menu->nama_menu} sedang habis dan tidak dapat dipesan.");
        }

        $items = [
            [
                'menu' => $menu,
                'jumlah' => 1,
                'subtotal' => $menu->harga,
            ],
        ];
        $subtotal = $menu->harga;
        $user = $request->user();
        $mode = 'langsung';

        return view('checkout.form', compact('items', 'subtotal', 'user', 'mode', 'menu'));
    }

    /**
     * Memproses Check Out: validasi input, kurangi stok, simpan transaksi & detail_transaksi dalam DB::transaction.
     */
    public function simpan(Request $request)
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menu,id_menu'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_pengambilan' => ['required', Rule::in(Transaksi::METODE_PENGAMBILAN)],
            'metode_pembayaran' => ['required', Rule::in(Transaksi::METODE_PEMBAYARAN)],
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
            // No. HP wajib berupa angka saja (0-9) dengan panjang maksimal 15 digit
            'no_hp' => ['required', 'digits_between:1,15'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'mode' => ['nullable', 'string'],
        ], [
            'items.required' => 'Pilih minimal satu menu untuk dipesan.',
            'metode_pengambilan.required' => 'Pilih metode pengambilan pesanan.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'wilayah.required' => 'Pilih wilayah pengiriman untuk Pesan Antar.',
            'alamat.required' => 'Isi alamat lengkap pengiriman untuk Pesan Antar.',
            'no_hp.required' => 'Nomor HP wajib diisi agar pesanan dapat dikonfirmasi.',
            'no_hp.digits_between' => 'Nomor HP hanya boleh berisi angka (0-9) dengan panjang maksimal 15 digit.',
        ]);

        $user = $request->user();
        $metodePengambilan = $validated['metode_pengambilan'];
        $wilayah = $metodePengambilan === 'Pesan Antar' ? ($validated['wilayah'] ?? null) : null;
        $alamat = $metodePengambilan === 'Pesan Antar' ? ($validated['alamat'] ?? null) : ($user->alamat ?: 'Ambil di Tempat (Outlet Bendo)');
        $ongkir = Transaksi::hitungOngkir($metodePengambilan, $wilayah);

        try {
            // DB::transaction menjamin penyimpanan transaksi, detail item, dan pengurangan stok berjalan atomik
            $transaksi = DB::transaction(function () use ($validated, $user, $metodePengambilan, $wilayah, $alamat, $ongkir) {
                $subtotalMenu = 0;
                $detailSiap = [];

                // Gabungkan jumlah jika terdapat id_menu yang sama
                $gabungItems = [];
                foreach ($validated['items'] as $row) {
                    $idMenu = (int) $row['id_menu'];
                    $gabungItems[$idMenu] = ($gabungItems[$idMenu] ?? 0) + (int) $row['jumlah'];
                }

                // Kunci baris menu (lockForUpdate) untuk mencegah stok minus saat transaksi bersamaan
                $menus = Menu::whereIn('id_menu', array_keys($gabungItems))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_menu');

                foreach ($gabungItems as $idMenu => $jumlah) {
                    $menu = $menus->get($idMenu);
                    if (! $menu || ! $menu->isTersedia($jumlah)) {
                        $nama = $menu?->nama_menu ?? "Menu #{$idMenu}";
                        $sisa = $menu?->stok ?? 0;
                        throw new \RuntimeException("Stok {$nama} tidak mencukupi (tersisa {$sisa}).");
                    }

                    // Kurangi stok menu otomatis sesuai jumlah pesanan
                    $menu->kurangiStok($jumlah);

                    $subtotal = $menu->harga * $jumlah;
                    $subtotalMenu += $subtotal;

                    $detailSiap[] = [
                        'id_menu' => $menu->id_menu,
                        'jumlah' => $jumlah,
                        'harga' => $menu->harga,
                        'subtotal' => $subtotal,
                    ];
                }

                // Simpan data header transaksi dengan status awal 'Diproses'.
                // Relasi user_id diisi ID pelanggan yang sedang login (auto-increment id_transaksi >= 9
                // setelah 8 nota dummy), sehingga tidak pernah bentrok dengan transaksi dummy (user_id NULL).
                $transaksi = Transaksi::create([
                    'user_id' => $user->id,
                    'nama_pelanggan' => $user->name,
                    'tanggal' => now(),
                    'metode_pengambilan' => $metodePengambilan,
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'alamat' => $alamat,
                    'wilayah' => $wilayah,
                    'ongkir' => $ongkir,
                    'total_harga' => $subtotalMenu + $ongkir,
                    'sumber_pesanan' => 'Website',
                    'catatan' => $validated['catatan'] ?? null,
                    'status_transaksi' => Transaksi::STATUS_DIPROSES,
                ]);

                // Simpan seluruh rincian menu yang dipesan ke tabel detail_transaksi
                foreach ($detailSiap as $detail) {
                    $detail['id_transaksi'] = $transaksi->id_transaksi;
                    DetailTransaksi::create($detail);
                }

                // Perbarui data kontak/alamat terbaru milik pelanggan
                $user->update([
                    'no_hp' => $validated['no_hp'],
                    'alamat' => $metodePengambilan === 'Pesan Antar' ? $alamat : $user->alamat,
                    'wilayah' => $wilayah ?? $user->wilayah,
                ]);

                return $transaksi;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Kosongkan session keranjang jika checkout berasal dari keranjang
        if (($validated['mode'] ?? '') === 'keranjang') {
            session()->forget('keranjang');
        }

        return redirect()
            ->route('nota', $transaksi->id_transaksi)
            ->with('success', 'Pesanan berhasil dibuat dan sedang Diproses! Stok menu otomatis diperbarui.');
    }

    /**
     * Menampilkan halaman Nota Pesan resmi untuk pelanggan pemilik transaksi atau admin.
     */
    public function nota(Request $request, int $id_transaksi)
    {
        $transaksi = Transaksi::with(['user', 'detail.menu.kategori'])->findOrFail($id_transaksi);

        $user = $request->user();
        if ($user->role !== 'admin' && $transaksi->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke nota pesanan ini.');
        }

        return view('checkout.nota', compact('transaksi'));
    }

    /**
     * Menampilkan riwayat pesanan milik pelanggan yang sedang login.
     */
    public function riwayat(Request $request)
    {
        $transaksis = Transaksi::with(['detail.menu'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(10);

        return view('checkout.riwayat', compact('transaksis'));
    }
}
