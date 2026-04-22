<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$url = env('GUDANG_API_URL') . '/surat-jalan';
$key = env('GUDANG_API_KEY');

$res = Illuminate\Support\Facades\Http::withHeaders(['X-API-KEY' => $key])->withOptions(['verify' => false])->get($url);
print_r($res->json());
