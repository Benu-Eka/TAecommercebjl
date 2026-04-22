<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\GudangApiService;

class KategoriBarangController extends Controller
{
    public function index(Request $request)
    {
        $allProducts = app(GudangApiService::class)->getProducts();

        // Merge real stock data from /stok API
        $stokData = app(GudangApiService::class)->getStock();
        $allProducts = $allProducts->map(function($p) use ($stokData) {
            $stok = $stokData->get($p->kode_barang);
            $p->total_karton    = (float) ($stok['total_karton'] ?? 0);
            $p->total_stok_pcs  = (int) ($p->total_karton * $p->jml_barang_per_karton);
            $p->stok_status     = $stok['status'] ?? ($p->total_karton <= 0 ? 'habis' : 'normal');
            $p->stok            = (object) ['jumlah' => $p->total_stok_pcs];
            return $p;
        });
        
        // Filter out hidden products
        $hiddenCodes = DB::table('hidden_products')->pluck('kode_barang')->toArray();
        $allProducts = $allProducts->filter(function($p) use ($hiddenCodes) {
            return !in_array($p->kode_barang, $hiddenCodes);
        });

        $searchTerm = $request->input('q');

        // 🔍 PENCARIAN
        if ($searchTerm) {
            $keywords = array_filter(explode(' ', strtolower($searchTerm)));
            $allProducts = $allProducts->filter(function($p) use ($keywords, $searchTerm) {
                if (str_contains(strtolower($p->kode_barang), strtolower($searchTerm))) return true;
                
                $matchAll = true;
                foreach ($keywords as $word) {
                    if (!str_contains(strtolower($p->nama_barang), $word)) {
                        $matchAll = false;
                        break;
                    }
                }
                return $matchAll;
            });
        }

        // 🔃 SORTING
        $sort = $request->input('sort', 'terbaru');

        if ($sort === 'terlaris') {
            // Ambil order history offline
            $terjual = DB::table('order_items')
                ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
                ->where('orders.status', 'selesai')
                ->select('order_items.kode_barang', DB::raw('SUM(order_items.quantity) as total_terjual'))
                ->groupBy('order_items.kode_barang')
                ->pluck('total_terjual', 'kode_barang');

            $allProducts = $allProducts->map(function($p) use ($terjual) {
                $p->total_terjual = $terjual->get($p->kode_barang, 0);
                return $p;
            })->sortByDesc('total_terjual')->values();
        } elseif ($sort === 'termurah') {
            $allProducts = $allProducts->sortBy('harga_jual')->values();
        } elseif ($sort === 'termahal') {
            $allProducts = $allProducts->sortByDesc('harga_jual')->values();
        } else {
            $allProducts = $allProducts->sortByDesc('berlaku_mulai')->values();
        }

        // Prioritaskan ketersediaan stok (produk yang memiliki stok ditaruh di paling atas)
        $allProducts = $allProducts->sortByDesc(function($p) {
            return $p->total_karton > 0 ? 1 : 0;
        })->values();

        // Pagination Collection manually
        $perPage = 12;
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $perPage;
        
        $products = new LengthAwarePaginator(
            $allProducts->slice($offset, $perPage)->values(), // Items for the current page
            $allProducts->count(), // Total items
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    
        // Kategoris placeholder
        $kategorisNames = $allProducts->pluck('kategori')->unique()->values();
        $kategoris = $kategorisNames->map(function($name) {
            return (object) [
                'id' => crc32($name),
                'nama_kategori_barang' => $name,
            ];
        });

        // REKOMENDASI PRODUK (RIWAYAT PEMBELIAN)
        $recommendations = collect();
        if (Auth::guard('pelanggan')->check()) {
            $userId = Auth::guard('pelanggan')->id();
            
            // Produk yang dibeli user
            $userItems = DB::table('order_items')
                ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
                ->where('orders.status', 'selesai')
                ->where('orders.pelanggan_id', $userId)
                ->pluck('kode_barang')
                ->unique();
                
            // Cari kategori di memori list gudang
            $userKategoris = $allProducts->whereIn('kode_barang', $userItems)->pluck('kategori')->unique()->values();

            if ($userKategoris->isNotEmpty()) {
                $recommendations = $allProducts->whereIn('kategori', $userKategoris)->random(min(5, $allProducts->whereIn('kategori', $userKategoris)->count()));
            }
        }

        // Fallback jika belum login atau belum menyelesaikan pesanan
        if ($recommendations->isEmpty()) {
            $recommendations = $allProducts->take(5);
        }

        return view('index', compact('kategoris', 'products', 'searchTerm', 'recommendations')); // kirim ke view
    }
}
