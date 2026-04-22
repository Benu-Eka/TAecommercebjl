<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\GudangApiService;

class ProductController extends Controller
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

        // Kategori dinamis dari data API
        $categoriesNames = $allProducts->pluck('kategori')->unique()->values();
        $categories = $categoriesNames->map(function($name) use ($allProducts) {
            return (object) [
                'nama_kategori_barang' => $name,
                // ID ditarik dari crc32 sebagai placeholder identifier kategori (karena di view mungkin dipanggil)
                'kategori_barang_id'   => crc32($name),
                'barangs_count'        => $allProducts->where('kategori', $name)->count(),
            ];
        });

        $searchTerm = $request->input('q');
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

        $selectedKategori = $request->input('kategori');
        if (!empty($selectedKategori)) {
            // Memastikan selalu bentuk array
            if (!is_array($selectedKategori)) {
                $selectedKategori = [$selectedKategori];
            }
            
            $allProducts = $allProducts->filter(function($p) use ($selectedKategori) {
                return in_array($p->kategori_barang_id, $selectedKategori);
            });
        }

        if ($request->filled('harga_min')) {
            $allProducts = $allProducts->where('harga_jual', '>=', $request->input('harga_min'));
        }
        if ($request->filled('harga_max')) {
            $allProducts = $allProducts->where('harga_jual', '<=', $request->input('harga_max'));
        }

        $sort = $request->input('sort', 'terbaru');
        if ($sort === 'termurah') {
            $allProducts = $allProducts->sortBy('harga_jual');
        } elseif ($sort === 'termahal') {
            $allProducts = $allProducts->sortByDesc('harga_jual');
        } else {
            $allProducts = $allProducts->sortByDesc('berlaku_mulai');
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

        return view('product', [
            'products' => $products,
            'searchTerm' => $searchTerm,
            'categories' => $categories,
            'selectedKategori' => $selectedKategori,
        ]);
    }

    public function show($kode_barang)
    {
        $allProducts = app(GudangApiService::class)->getProducts();
        $stokData = app(GudangApiService::class)->getStock();

        // Map stock data to all products first, so related products are also covered
        $allProducts = $allProducts->map(function($p) use ($stokData) {
            $stokItem = $stokData->get($p->kode_barang);
            $p->total_karton    = (float) ($stokItem['total_karton'] ?? 0);
            $p->total_stok_pcs  = (int) ($p->total_karton * ($p->jml_barang_per_karton ?? 1));
            $p->stok_status     = $stokItem['status'] ?? ($p->total_karton <= 0 ? 'habis' : 'normal');
            $p->stok            = (object) ['jumlah' => $p->total_stok_pcs];
            return $p;
        });

        $product = $allProducts->firstWhere('kode_barang', $kode_barang);

        if (!$product) {
            abort(404);
        }

        $related = $allProducts->where('kategori', $product->kategori)
                               ->where('kode_barang', '!=', $kode_barang)
                               ->take(4)
                               ->values();

        return view('products.detail', compact('product', 'related'));
    }
}