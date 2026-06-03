<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use App\Services\GudangApiService;

class CartController extends Controller
{
    public function index()
    {
        $pelangganId = Auth::guard('pelanggan')->id();

        // ambil data cart (tidak perlu with 'barang' karena menggunakan snapshot)
        $cartItems = Cart::where('pelanggan_id', $pelangganId)->get();

        // Ambil diskon berdasarkan kategori pelanggan
        $pelanggan = Auth::guard('pelanggan')->user();
        if ($pelanggan) {
            $pelanggan->load('kategoriPelanggan');
            $kategoriNama = $pelanggan->kategoriPelanggan->kategori_pelanggan ?? '-';
            $diskonPersen = (float) ($pelanggan->kategoriPelanggan->jumlah_diskon ?? 0);
        } else {
            $kategoriNama = '-';
            $diskonPersen = 0;
        }

        $allProducts = app(GudangApiService::class)->getProducts();
        $stokData = app(GudangApiService::class)->getStock();

        $subtotal = 0;
        $diskonTotal = 0;

        foreach ($cartItems as $item) {
            $apiProduct = $allProducts->firstWhere('kode_barang', $item->kode_barang);
            $stokItem = $stokData->get($item->kode_barang);
            $stokKarton = (float) ($stokItem['total_karton'] ?? 0);
            
            $item->satuan_jual = $apiProduct->satuan_jual ?? 'pcs';
            $item->isi_per_karton = $apiProduct->jml_barang_per_karton ?? 1;
            
            // Hitung stok tersedia dalam satuan jual
            $item->stok_tersedia = (strtolower($item->satuan_jual) === 'karton' || strtolower($item->satuan_jual) === 'dus') 
                ? floor($stokKarton)
                : floor($stokKarton * $item->isi_per_karton);
                
            // Jika jumlah di keranjang melebihi stok, sesuaikan
            if ($item->jumlah > $item->stok_tersedia && $item->stok_tersedia > 0) {
                $item->jumlah = max(1, $item->stok_tersedia);
                $item->save();
            }

            // Tentukan apakah item eligible diskon (jumlah >= 1 karton)
            $satuanJualItem = strtolower($item->satuan_jual ?? 'pcs');
            $isiKarton      = max(1, (int) ($item->isi_per_karton ?? 1));

            if ($satuanJualItem === 'karton' || $satuanJualItem === 'dus') {
                // Satuan jual sudah karton, cukup beli 1
                $item->diskon_eligible = ($item->jumlah >= 1);
            } else {
                // Satuan jual pcs/buah: harus beli >= isi_per_karton
                $item->diskon_eligible = ($item->jumlah >= $isiKarton);
            }

            // Harga efektif dengan/tanpa diskon
            $harga = $item->harga_snapshot ?? 0;
            $hargaEfektif = $harga;
            if ($item->diskon_eligible) {
                $hargaEfektif = $harga * (1 - $diskonPersen / 100);
                $diskonTotal += ($harga - $hargaEfektif) * $item->jumlah;
            }
            $item->harga_efektif = $hargaEfektif;
            $subtotal += $harga * $item->jumlah;
        }

        return view('chart.index', compact('cartItems', 'subtotal', 'diskonPersen', 'kategoriNama', 'diskonTotal'));
    }

    public function countCart(Request $request)
    {
        $pelangganId = auth('pelanggan')->id();

        if (!$pelangganId) {
            $cartTotal = 0;
        } else {
            $cartItems = Cart::where('pelanggan_id', $pelangganId)->get();
            $cartTotal = $cartItems->count();
        }

        return view('components.navbar', compact('cartTotal'));
    }

    public function add(Request $request)
    {
        $request->validate([
            'kode_barang' => 'required|string',
        ]);

        $pelangganId = Auth::guard('pelanggan')->id();

        // Cari info barang dari API
        $allProducts = app(GudangApiService::class)->getProducts();
        $apiProduct = $allProducts->firstWhere('kode_barang', $request->kode_barang);

        if (!$apiProduct) {
            return back()->with('error', 'Produk tidak ditemukan di Gudang.');
        }

        // Cek ketersediaan stok dari /stok API
        $stokData     = app(GudangApiService::class)->getStock();
        $stokItem     = $stokData->get($request->kode_barang);
        $stokKarton   = (float) ($stokItem['total_karton'] ?? 0);

        $cart = Cart::where('pelanggan_id', $pelangganId)
                    ->where('kode_barang', $request->kode_barang)
                    ->first();

        $jumlahDiKeranjang = $cart ? (int) $cart->jumlah : 0;
        
        $isiPerKarton = (int) ($apiProduct->jml_barang_per_karton ?? 1);
        $satuanJual = strtolower($apiProduct->satuan_jual ?? 'pcs');
        
        $stokTersedia = ($satuanJual === 'karton' || $satuanJual === 'dus')
            ? floor($stokKarton)
            : floor($stokKarton * $isiPerKarton);

        if ($stokTersedia <= 0) {
            return back()->with('error', 'Stok barang "' . ($apiProduct->nama_barang ?? '-') . '" sedang habis di gudang.');
        }
        
        if ($jumlahDiKeranjang + 1 > $stokTersedia) {
            return back()->with('error', 'Tidak dapat menambahkan lebih banyak. Sisa stok ' . $stokTersedia . ' ' . $apiProduct->satuan_jual);
        }

        if ($cart) {
            $cart->jumlah += 1;
            $cart->harga_snapshot = $apiProduct->harga_jual ?? 0;
            $cart->foto_snapshot = $apiProduct->foto_produk ?? null;
            $cart->nama_barang_snapshot = $apiProduct->nama_barang ?? 'Produk Gudang';
            $cart->satuan_snapshot = $apiProduct->satuan_jual ?? 'pcs';
            $cart->save();
        } else {
            Cart::create([
                'pelanggan_id' => $pelangganId,
                'kode_barang' => $request->kode_barang,
                'jumlah' => 1,
                'nama_barang_snapshot' => $apiProduct->nama_barang ?? 'Produk Gudang',
                'harga_snapshot' => $apiProduct->harga_jual ?? 0,
                'foto_snapshot' => $apiProduct->foto_produk ?? null,
                'satuan_snapshot' => $apiProduct->satuan_jual ?? 'pcs',
            ]);
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function destroy($id)
    {
        $cartItem = Cart::find($id);

        if (!$cartItem) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan di keranjang.');
        }

        $cartItem->delete();

        return redirect()->back()->with('success', 'Produk berhasil dihapus dari keranjang.');
    }

    public function updateAll(Request $request)
    {
        $items = $request->input('items', []);

        foreach ($items as $id => $jumlah) {
            $cartItem = Cart::find($id);
            if ($cartItem) {
                // Idealnya kita cek juga stock maksimal dari API sini
                $cartItem->jumlah = $jumlah;
                $cartItem->save();
            }
        }

        return redirect()->back()->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function update(Request $request, $id)
    {
        $cart = Cart::findOrFail($id);

        $allProducts = app(GudangApiService::class)->getProducts();
        $apiProduct = $allProducts->firstWhere('kode_barang', $cart->kode_barang);
        
        $stokData = app(GudangApiService::class)->getStock();
        $stokItem = $stokData->get($cart->kode_barang);
        
        $stokKarton = (float) ($stokItem['total_karton'] ?? 0);
        $isiPerKarton = (int) ($apiProduct->jml_barang_per_karton ?? 1);
        $satuanJual = strtolower($apiProduct->satuan_jual ?? 'pcs');
        
        $stokTersedia = ($satuanJual === 'karton' || $satuanJual === 'dus')
            ? floor($stokKarton)
            : floor($stokKarton * $isiPerKarton);

        $newJumlah = $cart->jumlah;

        if ($request->input('action') === 'increase') {
            $newJumlah += 1;
        } elseif ($request->input('action') === 'decrease') {
            $newJumlah = max(1, $cart->jumlah - 1);
        } elseif ($request->filled('jumlah')) {
            $newJumlah = max(1, (int) $request->input('jumlah'));
        }

        if ($newJumlah > $stokTersedia) {
            return back()->with('error', 'Gagal memperbarui. Sisa stok hanya ' . $stokTersedia . ' ' . ($apiProduct->satuan_jual ?? 'pcs'));
        }
        
        $cart->jumlah = $newJumlah;
        $cart->save();

        return back()->with('success', 'Jumlah produk diperbarui');
    }
}
