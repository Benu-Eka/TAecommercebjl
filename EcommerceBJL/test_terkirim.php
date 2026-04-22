<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$baseUrl = config('gudang.api_url', env('GUDANG_API_URL', 'http://localhost:8001/api/v1'));
$apiKey = config('gudang.api_key', env('GUDANG_API_KEY', '123456789_berkahjayalumintu'));

$response = \Illuminate\Support\Facades\Http::withHeaders([
    'Accept' => 'application/json',
    'X-API-KEY' => $apiKey,
    'ngrok-skip-browser-warning' => 'true',
])->withOptions(['verify' => false, 'timeout' => 5])
  ->post("{$baseUrl}/pengiriman/SJ-ECOM-20260422-O8NPM/terkirim");

echo "Status: " . $response->status() . "\n";
echo "Response: \n";
echo json_encode($response->json(), JSON_PRETTY_PRINT);
