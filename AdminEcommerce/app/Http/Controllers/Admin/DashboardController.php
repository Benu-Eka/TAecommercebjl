<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ========== API CONFIG ==========
        $apiUrl = env('GUDANG_API_URL');
        $apiKey = env('GUDANG_API_KEY');

        // ========== PRODUK (Fetch from API) ==========
        $totalProduk = 0;
        try {
            $response = \Illuminate\Support\Facades\Http::withOptions([
                'verify' => false,
                'curl'   => [CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2]
            ])->withHeaders(['X-Api-Key' => $apiKey])->get($apiUrl . '/barang');
            
            if ($response->successful()) {
                $totalProduk = $response->json('meta.total', 0);
            }
        } catch (\Exception $e) {
            // Fallback if API down
        }

        $newThisMonth = 0; // Live API usually doesn't give us "new" locally unless we track it

        // ========== PESANAN (Fetch dari Gudang API) ==========
        $totalPesanan = 0;
        $pesananHariIni = 0; // Karena API kita mungkin tak mengembalikan data hari ini secara mudah kecuali di filter, default 0 atau hitung manual
        
        try {
            $responseSj = \Illuminate\Support\Facades\Http::withOptions([
                'verify' => false,
                'curl'   => [CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2]
            ])->withHeaders(['X-Api-Key' => $apiKey])->get($apiUrl . '/surat-jalan');
            
            if ($responseSj->successful()) {
                $totalPesanan = $responseSj->json('meta.total', 0);
                
                // Coba ambil jumlah item hari ini dengan loop jika diperlukan (sebagai gambaran saja, tidak akurat jika &gt; 1 page)
                $data = $responseSj->json('data', []);
                foreach ($data as $sj) {
                    if (str_starts_with($sj['tanggal_surat'], date('Y-m-d'))) {
                        $pesananHariIni++;
                    }
                }
            }
        } catch (\Exception $e) {
            // Fallback
        }

        // ========== PENDAPATAN ==========
        $totalPendapatan = DB::table('orders')
            ->where('status', 'dibayar')
            ->sum('total');

        // Pendapatan bulan ini vs bulan lalu (untuk persentase)
        $pendapatanBulanIni = DB::table('orders')
            ->where('status', 'dibayar')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('total');

        $pendapatanBulanLalu = DB::table('orders')
            ->where('status', 'dibayar')
            ->whereYear('created_at', now()->subMonth()->year)
            ->whereMonth('created_at', now()->subMonth()->month)
            ->sum('total');

        // ========== GRAFIK PENDAPATAN BULANAN ==========
        $selectedYear = $request->get('year', now()->year);

        $monthlyRevenueRaw = DB::table('orders')
            ->select(
                DB::raw('MONTH(created_at) as bulan'),
                DB::raw('SUM(total) as pendapatan')
            )
            ->where('status', 'dibayar')
            ->whereYear('created_at', $selectedYear)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('pendapatan', 'bulan');

        // Isi 12 bulan (bulan tanpa data = 0)
        $monthlyRevenue = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyRevenue[] = (int) ($monthlyRevenueRaw[$i] ?? 0);
        }

        // ========== TOP SELLING (Using Snapshots) ==========
        $topProducts = DB::table('order_items')
            ->select(
                'order_items.kode_barang',
                'order_items.nama_barang_snapshot as nama_barang',
                'order_items.harga_snapshot as harga_jual',
                'order_items.foto_snapshot as foto_produk',
                DB::raw('SUM(order_items.quantity) as total_sold')
            )
            ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
            ->where('orders.status', 'dibayar')
            ->groupBy('order_items.kode_barang', 'order_items.nama_barang_snapshot', 'order_items.harga_snapshot', 'order_items.foto_snapshot')
            ->orderByDesc('total_sold')
            ->limit(4)
            ->get();

        return view('admin.dashboard', compact(
            'totalProduk',
            'newThisMonth',
            'totalPesanan',
            'pesananHariIni',
            'totalPendapatan',
            'pendapatanBulanIni',
            'pendapatanBulanLalu',
            'monthlyRevenue',
            'selectedYear',
            'topProducts'
        ));
    }
}