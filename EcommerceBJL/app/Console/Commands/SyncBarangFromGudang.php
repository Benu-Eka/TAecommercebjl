<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncBarangFromGudang extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'gudang:sync-barang';

    /**
     * The console command description.
     */
    protected $description = 'Sinkronisasi data barang dari API Sistem Gudang ke database Ecommerce';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $apiUrl = config('gudang.api_url') . '/barang';
        $apiKey = config('gudang.api_key');

        $this->info("Memulai sinkronisasi dari: {$apiUrl}");

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'X-API-KEY' => $apiKey,
                'ngrok-skip-browser-warning' => 'true',
            ])->withOptions(['verify' => false])->get($apiUrl);

            if (!$response->successful()) {
                $this->error("Gagal mengambil data. HTTP Status: {$response->status()}");
                Log::error('Gudang Sync gagal', ['status' => $response->status(), 'body' => $response->body()]);
                return Command::FAILURE;
            }

            $json = $response->json();

            if (!isset($json['success']) || !$json['success'] || !isset($json['data'])) {
                $this->error("Format respons API tidak valid.");
                Log::error('Gudang Sync: format respons tidak valid', ['body' => $json]);
                return Command::FAILURE;
            }

            $items = $json['data'];
            $totalSynced = 0;

            DB::beginTransaction();

            foreach ($items as $item) {
                // =============================
                // 1. Sync Kategori Barang
                // =============================
                $kategoriId = null;
                if (!empty($item['kategori'])) {
                    $kategori = DB::table('kategori_barangs')
                        ->where('nama_kategori_barang', $item['kategori'])
                        ->first();

                    if ($kategori) {
                        $kategoriId = $kategori->kategori_barang_id;
                    } else {
                        $kategoriId = DB::table('kategori_barangs')->insertGetId([
                            'nama_kategori_barang' => $item['kategori'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $this->line("  + Kategori baru: {$item['kategori']}");
                    }
                }

                // =============================
                // 2. Sync Supplier
                // =============================
                $supplierId = null;
                if (!empty($item['supplier'])) {
                    $supplier = DB::table('suppliers')
                        ->where('nama_supplier', $item['supplier'])
                        ->first();

                    if ($supplier) {
                        $supplierId = $supplier->id_supplier;
                    } else {
                        $supplierId = DB::table('suppliers')->insertGetId([
                            'nama_supplier' => $item['supplier'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $this->line("  + Supplier baru: {$item['supplier']}");
                    }
                }

                // =============================
                // 3. Sync / Upsert Barang
                // =============================
                $existingBarang = DB::table('barangs')
                    ->where('kode_barang', $item['kode_barang'])
                    ->first();

                $barangData = [
                    'nama_barang'           => $item['nama_barang'],
                    'satuan_terkecil'       => $item['satuan_jual'] ?? 'pcs',
                    'kategori_barang_id'    => $kategoriId,
                    'id_supplier'           => $supplierId,
                    'jml_barang_per_karton' => $item['jml_barang_per_karton'] ?? null,
                    'harga_jual'            => $item['harga_jual'] ?? 0,
                    'harga_beli'            => $item['harga_beli'] ?? 0,
                    'foto_produk'           => $item['foto_produk'] ?? null,
                ];

                if ($existingBarang) {
                    // Update barang yang sudah ada
                    DB::table('barangs')
                        ->where('kode_barang', $item['kode_barang'])
                        ->update($barangData);
                } else {
                    // Insert barang baru
                    $barangData['kode_barang'] = $item['kode_barang'];
                    DB::table('barangs')->insert($barangData);
                    $this->line("  + Barang baru: [{$item['kode_barang']}] {$item['nama_barang']}");
                }

                // =============================
                // 4. Sync Stok Barang
                // =============================
                $existingStok = DB::table('stok_barangs')
                    ->where('kode_barang', $item['kode_barang'])
                    ->first();

                $stokData = [
                    'jumlah'       => $item['total_stok_pcs'] ?? 0,
                    'tanggal_masuk' => now(),
                ];

                if ($existingStok) {
                    DB::table('stok_barangs')
                        ->where('kode_barang', $item['kode_barang'])
                        ->update($stokData);
                } else {
                    $stokData['kode_barang'] = $item['kode_barang'];
                    DB::table('stok_barangs')->insert($stokData);
                }

                $totalSynced++;
            }

            DB::commit();

            $this->info("Sinkronisasi selesai! Total {$totalSynced} barang berhasil disinkronkan.");
            Log::info("Gudang Sync berhasil: {$totalSynced} barang disinkronkan.");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error: " . $e->getMessage());
            Log::error('Gudang Sync Exception', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return Command::FAILURE;
        }
    }
}
