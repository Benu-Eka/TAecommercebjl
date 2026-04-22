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

        // hitung subtotal melalui harga_snapshot
        $subtotal = $cartItems->sum(function($item) {
            $harga = $item->harga_snapshot ?? 0;
            return $harga * ($item->jumlah ?? 0);
        });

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

        return view('chart.index', compact('cartItems', 'subtotal', 'diskonPersen', 'kategoriNama'));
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

        if ($stokKarton <= 0) {
            return back()->with('error', 'Stok barang "' . ($apiProduct['nama_barang'] ?? '-') . '" sedang habis di gudang.');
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

        if ($request->input('action') === 'increase') {
            $cart->jumlah += 1;
        } elseif ($request->input('action') === 'decrease') {
            $cart->jumlah = max(1, $cart->jumlah - 1);
        } elseif ($request->filled('jumlah')) {
            $cart->jumlah = max(1, (int) $request->input('jumlah'));
        }

        $cart->save();

        return back()->with('success', 'Jumlah produk diperbarui');
    }
}
