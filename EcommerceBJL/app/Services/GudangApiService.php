<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Exceptions\GudangApiException;
use Illuminate\Support\Collection;

class GudangApiService
{
    /**
     * Mengambil daftar produk (beserta atribut dasar) dari API Gudang.
     * Menerapkan caching selama 5 menit untuk mempercepat load.
     * Jika terjadi kegagalan (server API down), akan melemparkan GudangApiException.
     *
     * @return Collection
     * @throws GudangApiException
     */
    public function getProducts(): Collection
    {
        return Cache::remember('gudang_katalog', 300, function () {
            $apiUrl = env('GUDANG_API_URL', 'https://gt01rwrdd1dy.shares.zrok.io/api/v1') . '/barang';
            $apiKey = env('GUDANG_API_KEY', '123456789_berkahjayalumintu');

            try {
                $response = Http::withHeaders([
                    'Accept'                    => 'application/json',
                    'X-API-KEY'                 => $apiKey,
                    'ngrok-skip-browser-warning'=> 'true',
                ])->withOptions([
                    'verify'  => false,
                    'timeout' => 5, // Kurangi timeout agar jika offline, aplikasi langsung merender Maintenance Error, bukan stuck.
                ])->get($apiUrl);

                if ($response->successful()) {
                    $json = $response->json();
                    if (isset($json['success']) && $json['success'] && isset($json['data'])) {
                        return collect($json['data'])->map(function($item) {
                            return (object) [
                                'kode_barang'           => $item['kode_barang'] ?? ($item['id'] ?? 'unknown'),
                                'nama_barang'           => $item['nama_barang'] ?? 'Produk Tanpa Nama',
                                'kategori'              => $item['kategori'] ?? 'Tanpa Kategori',
                                'kategori_barang_id'    => crc32($item['kategori'] ?? 'Tanpa Kategori'),
                                'satuan_jual'           => $item['satuan_jual'] ?? 'pcs',
                                'jml_barang_per_karton' => (int) ($item['jml_barang_per_karton'] ?? 1),
                                'harga_jual'            => $item['harga_jual'] ?? 0,
                                'harga_beli'            => $item['harga_beli'] ?? 0,
                                'diskon'                => $item['diskon'] ?? 0,
                                'foto_produk'           => $item['foto_produk'] ?? null,
                                'updated_at'            => $item['updated_at'] ?? now(),
                                'berlaku_mulai'         => $item['updated_at'] ?? now(),
                                'is_visible'            => true,
                                'total_terjual'         => $item['total_terjual'] ?? 0,
                                'keterangan'            => $item['keterangan'] ?? '-',
                            ];
                        });
                    }
                }
                
                \Log::error("API Gudang tidak merespons sukses saat Fetch Barang.");
                throw new GudangApiException();
            } catch (\Exception $e) {
                \Log::error("API Gudang Error (Barang): " . $e->getMessage());
                throw new GudangApiException();
            }
        });
    }

    /**
     * Menerima payload stock khusus. Tidak di cache lama karena stock butuh info realtime.
     * Cache di set 60 detik (1 menit) atau bisa dihapus sama sekali, namun 60s menghindari lag.
     *
     * @return Collection Mengembalikan data berbentuk Collection (Key: kode_barang)
     */
    public function getStock(): Collection
    {
        return Cache::remember('gudang_stok', 60, function () {
            $apiUrl = env('GUDANG_API_URL', 'https://gt01rwrdd1dy.shares.zrok.io/api/v1') . '/stok';
            $apiKey = env('GUDANG_API_KEY', '123456789_berkahjayalumintu');

            try {
                $response = Http::withHeaders([
                    'Accept'                    => 'application/json',
                    'X-API-KEY'                 => $apiKey,
                    'ngrok-skip-browser-warning'=> 'true',
                ])->withOptions([
                    'verify'  => false,
                    'timeout' => 5,
                    'curl'    => [
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false,
                        CURLOPT_SSLVERSION     => CURL_SSLVERSION_TLSv1_2,
                    ],
                ])->get($apiUrl);

                if ($response->successful()) {
                    $json = $response->json();
                    $data = $json['data'] ?? (is_array($json) && isset($json[0]) ? $json : []);
                    return collect($data)->keyBy('kode_barang');
                }
                
                \Log::error("API Gudang tidak merespons sukses saat Fetch Stok.");
                throw new GudangApiException();
            } catch (\Exception $e) {
                \Log::error("API Gudang Error (Stok): " . $e->getMessage());
                throw new GudangApiException();
            }
        });
    }

    /**
     * Menghapus cache produk & stok sehingga pada panggilan berikutnya akan sinkronisasi segar.
     */
    public function bustCache()
    {
        Cache::forget('gudang_katalog');
        Cache::forget('gudang_stok');
    }
}
