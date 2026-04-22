<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HiddenProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function index()
    {
        $apiUrl = config('gudang.api_url') . '/barang';
        $apiKey = config('gudang.api_key');

        $products = [];
        try {
            $response = Http::withHeaders([
                'Accept'                    => 'application/json',
                'X-API-KEY'                 => $apiKey,
                'ngrok-skip-browser-warning'=> 'true',
            ])->withOptions([
                'verify'  => false,
                'timeout' => 30,
                'curl'    => [
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_SSLVERSION     => CURL_SSLVERSION_TLSv1_2,
                ],
            ])->get($apiUrl);

            if ($response->successful()) {
                $json = $response->json();
                if (isset($json['success']) && $json['success'] && isset($json['data'])) {
                    $hiddenCodes = HiddenProduct::pluck('kode_barang')->toArray();
                    
                    $products = collect($json['data'])->map(function($item) use ($hiddenCodes) {
                        return (object) [
                            'kode_barang'       => $item['kode_barang'],
                            'nama_barang'       => $item['nama_barang'],
                            'satuan_jual'       => $item['satuan_jual'] ?? 'pcs',
                            'tipe_harga_barang' => $item['kategori'] ?? '', // Menggunakan kategori atau tipe yang ada
                            'foto_produk'       => $item['foto_produk'] ?? null,
                            'harga_jual'        => $item['harga_jual'] ?? 0,
                            'stok'              => $item['total_stok_pcs'] ?? 0,
                            // Jika ada di table hidden_products, is_visible = false
                            'is_visible'        => !in_array($item['kode_barang'], $hiddenCodes),
                        ];
                    });
                }
            } else {
                Log::error('API Gudang failed: HTTP ' . $response->status());
            }
        } catch (\Exception $e) {
            Log::error('API Gudang exception: ' . $e->getMessage());
        }

        return view('admin.manajemenProduk.index', compact('products'));
    }

    public function toggleVisibility($kode_barang)
    {
        $hidden = HiddenProduct::where('kode_barang', $kode_barang)->first();

        if ($hidden) {
            // Jika sudah ditaruh di list hidden, hapus => berarti jadi visible
            $hidden->delete();
        } else {
            // Jika belum ada, masukkan ke list hidden => berarti jadi hidden
            HiddenProduct::create(['kode_barang' => $kode_barang]);
        }

        return back()->with('success', 'Status visibilitas produk berhasil diperbarui!');
    }
}