<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    /**
     * Halaman Check Out dari keranjang belanja.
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
                'menu'     => $menu,
                'jumlah'   => $jumlah,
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
     * Halaman Check Out langsung untuk 1 menu terpilih.
     */
    public function pilih(Request $request, int $id_menu)
    {
        $menu = Menu::with('kategori')->findOrFail($id_menu);

        if (! $menu->isTersedia()) {
            return redirect()->route('menu.index')->with('error', "Maaf, {$menu->nama_menu} sedang habis dan tidak dapat dipesan.");
        }

        $items = [
            [
                'menu'     => $menu,
                'jumlah'   => 1,
                'subtotal' => $menu->harga,
            ],
        ];
        $subtotal = $menu->harga;
        $user = $request->user();
        $mode = 'langsung';

        return view('checkout.form', compact('items', 'subtotal', 'user', 'mode', 'menu'));
    }

    /**
     * Proses Check Out: validasi data pesanan, kurangi stok otomatis, simpan transaksi & detail, tampilkan nota.
     */
    public function simpan(Request $request)
    {
        $validated = $request->validate([
            'items'              => ['required', 'array', 'min:1'],
            'items.*.id_menu'    => ['required', 'integer', 'exists:menu,id_menu'],
            'items.*.jumlah'     => ['required', 'integer', 'min:1'],
            'metode_pengambilan' => ['required', Rule::in(Transaksi::METODE_PENGAMBILAN)],
            'metode_pembayaran'  => ['required', Rule::in(Transaksi::METODE_PEMBAYARAN)],
            'wilayah'            => [
                Rule::requiredIf(fn () => $request->input('metode_pengambilan') === 'Pesan Antar'),
                'nullable',
                Rule::in(array_keys(Transaksi::ONGKIR)),
            ],
            'alamat'             => [
                Rule::requiredIf(fn () => $request->input('metode_pengambilan') === 'Pesan Antar'),
                'nullable',
                'string',
                'max:500',
            ],
            'no_hp'              => ['required', 'string', 'max:20'],
            'catatan'            => ['nullable', 'string', 'max:500'],
            'mode'               => ['nullable', 'string'],
        ], [
            'items.required'              => 'Pilih minimal satu menu untuk dipesan.',
            'metode_pengambilan.required' => 'Pilih metode pengambilan pesanan.',
            'metode_pembayaran.required'  => 'Pilih metode pembayaran.',
            'wilayah.required'            => 'Pilih wilayah pengiriman untuk Pesan Antar.',
            'alamat.required'             => 'Isi alamat lengkap pengiriman untuk Pesan Antar.',
            'no_hp.required'              => 'Nomor HP wajib diisi agar pesanan dapat dikonfirmasi.',
        ]);

        $user = $request->user();
        $metodePengambilan = $validated['metode_pengambilan'];
        $wilayah = $metodePengambilan === 'Pesan Antar' ? ($validated['wilayah'] ?? null) : null;
        $alamat = $metodePengambilan === 'Pesan Antar' ? ($validated['alamat'] ?? null) : ($user->alamat ?? 'Ambil di Tempat (Outlet Bendo)');
        $ongkir = Transaksi::hitungOngkir($metodePengambilan, $wilayah);

        try {
            $transaksi = DB::transaction(function () use ($validated, $user, $metodePengambilan, $wilayah, $alamat, $ongkir) {
                $subtotalMenu = 0;
                $detailSiap = [];

                // Agregasi jumlah per id_menu agar aman jika ada duplikat baris
                $gabungItems = [];
                foreach ($validated['items'] as $row) {
                    $idMenu = (int) $row['id_menu'];
                    $gabungItems[$idMenu] = ($gabungItems[$idMenu] ?? 0) + (int) $row['jumlah'];
                }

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

                    // Kurangi stok secara otomatis
                    $menu->kurangiStok($jumlah);

                    $subtotal = $menu->harga * $jumlah;
                    $subtotalMenu += $subtotal;

                    $detailSiap[] = [
                        'id_menu'  => $menu->id_menu,
                        'jumlah'   => $jumlah,
                        'harga'    => $menu->harga,
                        'subtotal' => $subtotal,
                    ];
                }

                $transaksi = Transaksi::create([
                    'user_id'            => $user->id,
                    'tanggal'            => now(),
                    'metode_pengambilan' => $metodePengambilan,
                    'metode_pembayaran'  => $validated['metode_pembayaran'],
                    'alamat'             => $alamat,
                    'wilayah'            => $wilayah,
                    'ongkir'             => $ongkir,
                    'total_harga'        => $subtotalMenu + $ongkir,
                    'sumber_pesanan'     => 'Website',
                    'catatan'            => $validated['catatan'] ?? null,
                    'status_transaksi'   => 'Baru',
                ]);

                foreach ($detailSiap as $detail) {
                    $detail['id_transaksi'] = $transaksi->id_transaksi;
                    DetailTransaksi::create($detail);
                }

                // Simpan kontak & alamat terbaru ke data pelanggan milik UMKM
                $user->update([
                    'no_hp'   => $validated['no_hp'],
                    'alamat'  => $metodePengambilan === 'Pesan Antar' ? $alamat : $user->alamat,
                    'wilayah' => $wilayah ?? $user->wilayah,
                ]);

                return $transaksi;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($validated['mode'] ?? '') === 'keranjang') {
            session()->forget('keranjang');
        }

        return redirect()
            ->route('nota', $transaksi->id_transaksi)
            ->with('success', 'Pesanan berhasil dibuat! Stok menu otomatis diperbarui.');
    }

    /**
     * Menampilkan Nota Pesan untuk pelanggan (atau admin).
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

    /**
     * Pelanggan membatalkan pesanan yang masih berstatus 'Baru' dan mengembalikan stok.
     */
    public function batal(Request $request, int $id_transaksi)
    {
        $transaksi = Transaksi::with('detail')->findOrFail($id_transaksi);

        if ($transaksi->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($transaksi->status_transaksi !== 'Baru') {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($transaksi) {
            foreach ($transaksi->detail as $detail) {
                $menu = Menu::lockForUpdate()->find($detail->id_menu);
                if ($menu) {
                    $menu->tambahStok($detail->jumlah);
                }
            }

            $transaksi->update(['status_transaksi' => 'Dibatalkan']);
        });

        return back()->with('success', 'Pesanan dibatalkan dan stok menu telah dikembalikan.');
    }
}
