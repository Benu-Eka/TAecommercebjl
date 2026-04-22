<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$baseUrl = config('gudang.api_url', env('GUDANG_API_URL', 'http://localhost:8001/api/v1'));
$apiKey = config('gudang.api_key', env('GUDANG_API_KEY', '123456789_berkahjayalumintu'));

$responseSjList = \Illuminate\Support\Facades\Http::withHeaders([
    'Accept' => 'application/json',
    'X-API-KEY' => $apiKey,
    'ngrok-skip-browser-warning' => 'true',
])->withOptions(['verify' => false, 'timeout' => 5])->get("{$baseUrl}/surat-jalan?per_page=100");

$sjList = $responseSjList->json('data') ?? [];
$sjMap = [];
foreach ($sjList as $item) {
    $sjMap[$item['sj_id']] = strtolower($item['status'] ?? '');
}

$responsePengirimanList = \Illuminate\Support\Facades\Http::withHeaders([
    'Accept' => 'application/json',
    'X-API-KEY' => $apiKey,
    'ngrok-skip-browser-warning' => 'true',
])->withOptions(['verify' => false, 'timeout' => 5])->get("{$baseUrl}/pengiriman?per_page=100");

$pList = $responsePengirimanList->json('data') ?? [];
$pMap = [];
foreach ($pList as $item) {
    $pMap[$item['sj_id']] = strtolower($item['status_pengiriman'] ?? '');
}

print_r($sjMap);
print_r($pMap);
