<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PromoController extends Controller
{
    public function index()
    {
        $apiUrl = config('gudang.api_url');
        $apiKey = config('gudang.api_key');

        $flashsales = collect();

        try {
            $response = \Illuminate\Support\Facades\Http::withOptions([
                'verify' => false,
                'curl'   => [CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2]
            ])->withHeaders(['X-Api-Key' => $apiKey])->get($apiUrl . '/barang');

            if ($response->successful()) {
                $allProducts = collect($response->json());
                // Simulasi: Cari produk yang punya diskon > 0 sebagai flash sale
                // Atau sesuaikan dengan flag yang ada di API Gudang jika ada
                $flashsales = $allProducts->filter(function ($p) {
                    return (isset($p['diskon']) && $p['diskon'] > 0) || (isset($p['is_promo']) && $p['is_promo']);
                });
            }
        } catch (\Exception $e) {
            // Log error or ignore
        }

        return view('promo.index', compact('flashsales'));
    }

}
