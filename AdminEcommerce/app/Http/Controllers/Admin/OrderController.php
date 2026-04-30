<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $apiUrl = config('gudang.api_url');
        $apiKey = config('gudang.api_key');

        $suratJalan = [];
        $meta = null;

        try {
            $response = Http::withOptions([
                'verify' => false,
                'curl'   => [CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2]
            ])->withHeaders([
                'X-Api-Key' => $apiKey
            ])->get($apiUrl . '/surat-jalan', [
                'page' => $page
            ]);

            if ($response->successful()) {
                $suratJalan = $response->json('data', []);
                $meta = $response->json('meta', null);
            }
        } catch (\Exception $e) {
            // Fallback kosong 
        }

        return view('admin.orders.index', compact('suratJalan', 'meta'));
    }

    public function show($orderId)
    {
        $apiUrl = config('gudang.api_url');
        $apiKey = config('gudang.api_key');

        try {
            $response = Http::withOptions([
                'verify' => false,
                'curl'   => [CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2]
            ])->withHeaders([
                'X-Api-Key' => $apiKey
            ])->get($apiUrl . '/surat-jalan/' . $orderId);

            if ($response->successful()) {
                $sj = $response->json('data');
                if (!$sj) {
                    abort(404, 'Data Detail Surat Jalan tidak ditemukan.');
                }
                return view('admin.orders.show', compact('sj'));
            }
        } catch (\Exception $e) {
            // Error handling
        }

        abort(404, 'Gagal mengambil detail dari Gudang API.');
    }
}
