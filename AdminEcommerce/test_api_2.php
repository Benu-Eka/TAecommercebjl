<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$apiUrl = env('GUDANG_API_URL');
$apiKey = env('GUDANG_API_KEY');

$resBarang = Illuminate\Support\Facades\Http::withHeaders(['X-API-KEY' => $apiKey])->withOptions(['verify' => false])->get($apiUrl . '/barang');
print_r($resBarang->json('data.0'));
