<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SaldoTransaction;
use App\Models\StokBarang;
use Illuminate\Http\Request;
use App\Models\SuratJalan;
use App\Models\SuratJalanDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class OrderController extends Controller
{
    public function index()
    {
        return view('orders.checkout');
    }

    public function pay(Request $request)
    {
        $request->validate([
            'nama_penerima' => 'required',
            'alamat' => 'required',
            'telepon' => 'required',
        ]);

        $pelanggan = Auth::guard('pelanggan')->user();
        $pelanggan->load('kategoriPelanggan');
        
        // CartItems sekarang mengandung snapshot data dari API Gudang
        $cartItems = $pelanggan->cartItems;

        if ($cartItems->isEmpty()) {
            return response()->json([
                'error' => 'Keranjang kosong'
            ], 400);
        }

        // Diskon dinamis berdasarkan kategori pelanggan
        $diskonPersen = (float) ($pelanggan->kategoriPelanggan->jumlah_diskon ?? 0);

        $allProducts = app(\App\Services\GudangApiService::class)->getProducts();

        $subtotal = 0;
        $diskon   = 0;

        foreach ($cartItems as $item) {
            $apiProduct = $allProducts->firstWhere('kode_barang', $item->kode_barang);
            $isiKarton  = max(1, (int) ($apiProduct->jml_barang_per_karton ?? 1));
            $satuanJual = strtolower($apiProduct->satuan_jual ?? 'pcs');

            $harga = $item->harga_snapshot ?? 0;
            $subtotal += $harga * $item->jumlah;

            $isKarton = ($satuanJual === 'karton' || $satuanJual === 'dus');
            $eligible = $isKarton ? ($item->jumlah >= 1) : ($item->jumlah >= $isiKarton);

            if ($eligible) {
                $diskon += ($harga * ($diskonPersen / 100)) * $item->jumlah;
            }
        }

        $biayaPengiriman = 5000;
        $totalBeforeTax = $subtotal + $biayaPengiriman - $diskon;
        $ppn = $totalBeforeTax * 0.12;
        $totalBayar = (int) ($totalBeforeTax + $ppn);

        $order_id = "SJ-ECOM-" . now()->format('Ymd') . "-" . strtoupper(Str::random(5));

        $midtransOrderId = $order_id . '-' . time();

    $order = Order::create([
        'order_id' => $order_id,
        'pelanggan_id' => $pelanggan->pelanggan_id,
        'nama_penerima' => $request->nama_penerima,
        'alamat' => $request->alamat,
        'telepon' => $request->telepon,
        'total' => $totalBayar,
        'status' => 'pending',
        'midtrans_order_id' => $midtransOrderId,
    ]);

        foreach ($cartItems as $item) {
            OrderItem::create([
                'order_id'             => $order->order_id,
                'kode_barang'          => $item->kode_barang,
                'nama_barang_snapshot' => $item->nama_barang_snapshot,
                'harga_snapshot'       => $item->harga_snapshot,
                'foto_snapshot'        => $item->foto_snapshot,
                'satuan_snapshot'      => $item->satuan_snapshot,
                // Fallback untuk kode lama yang masih membaca kolom ini
                'nama_barang'          => $item->nama_barang_snapshot,
                'harga_satuan'         => $item->harga_snapshot,
                'quantity'             => $item->jumlah,
            ]);
        }

    // KOSONGKAN KERANJANG SETELAH CHECKOUT BERHASIL
    $pelanggan->cartItems()->delete();

    // PROSES PEMBAYARAN SALDO
    if ($request->pembayaran === 'saldo') {
        if ($pelanggan->saldo < $totalBayar) {
            return response()->json(['error' => 'Saldo tidak mencukupi'], 400);
        }

            DB::transaction(function () use ($order, $pelanggan, $totalBayar, $biayaPengiriman, $diskon) {
                $saldoSebelum = (float) $pelanggan->saldo;
                $saldoSesudah = $saldoSebelum - $totalBayar;

                $pelanggan->saldo = $saldoSesudah;
                $pelanggan->save();

                SaldoTransaction::create([
                    'pelanggan_id' => $pelanggan->pelanggan_id,
                    'order_id' => $order->order_id,
                    'tipe' => 'penggunaan',
                    'jumlah' => $totalBayar,
                    'saldo_sebelum' => $saldoSebelum,
                    'saldo_sesudah' => $saldoSesudah,
                    'keterangan' => 'Pembayaran pesanan ' . $order->order_id,
                ]);

                $order->status = 'dibayar';
                $order->save();

                // Catatan: Pengurangan stok lokal dihilangkan karena beralih ke Live API
                
                $sj_id = $order->order_id;

                // Push data Surat Jalan ke Live API Gudang
                try {
                    $apiUrl = config('gudang.api_url') . '/surat-jalan';
                    $apiKey = config('gudang.api_key');

                    $apiItems = [];
                    foreach ($order->items as $item) {
                        $apiItems[] = [
                            'kode_barang'  => $item->kode_barang,
                            'quantity'     => $item->quantity,
                            'harga_satuan' => $item->harga_snapshot ?? $item->harga_satuan,
                            'satuan'       => $item->satuan_snapshot ?? 'pcs',
                        ];
                    }

                    $payload = [
                        'sj_id'            => $sj_id,
                        'user_id'          => 'USR-M364PC',
                        'pelanggan_id'     => $order->pelanggan_id,
                        'nama_penerima'    => $order->nama_penerima,
                        'alamat_penerima'  => $order->alamat ?? ($pelanggan->alamat ?? 'Tidak tersedia'),
                        'telepon'          => $order->telepon ?? '0000',
                        'tanggal_surat'    => now()->format('Y-m-d'),
                        'biaya_pengiriman' => $biayaPengiriman,
                        'diskon_pelanggan' => $diskonPersen,    // ← persen (bukan nominal)
                        'subtotal'         => $order->total,
                        'items'            => $apiItems,
                    ];

                    $apiResponse = \Illuminate\Support\Facades\Http::withHeaders([
                        'X-API-KEY'    => $apiKey,
                        'Accept'       => 'application/json',
                        'Content-Type' => 'application/json',
                    ])->withOptions([
                        'verify'  => false,
                        'timeout' => 10,
                    ])->post($apiUrl, $payload);

                    if ($apiResponse->successful()) {
                        \Illuminate\Support\Facades\Log::info('Surat Jalan (Saldo) berhasil dikirim ke API Gudang', [
                            'order_id' => $order->order_id,
                            'response' => $apiResponse->json(),
                        ]);
                    } else {
                        \Illuminate\Support\Facades\Log::warning('API Gudang menolak Surat Jalan (Saldo)', [
                            'status'   => $apiResponse->status(),
                            'response' => $apiResponse->json(),
                        ]);
                    }
                    
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Sinkronisasi Surat Jalan ke API Gudang Gagal (Saldo): ' . $e->getMessage());
                }

            });

        return response()->json([
            'success' => true,
            'type' => 'saldo',
            'order_id' => $order->order_id
        ]);
    }

    // PROSES PEMBAYARAN MIDTRANS
    Config::$serverKey = config('midtrans.server_key');
    Config::$isProduction = config('midtrans.is_production');
    Config::$isSanitized = true;
    Config::$is3ds = true;

    try {
        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $totalBayar, // HARUS INT & > 0
            ],
            'customer_details' => [
                'first_name' => $pelanggan->nama,
                'phone' => $pelanggan->telepon,
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        return response()->json([
            'success' => true,
            'snap_token' => $snapToken,
            'order_id' => $order_id
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage()
        ], 500);
    }
}



public function callback(Request $request)
{
    Log::info("MIDTRANS CALLBACK", $request->all());

    $order = Order::where('midtrans_order_id', $request->order_id)
        ->orWhere('order_id', $request->order_id)
        ->with('items')
        ->first();

    if (!$order) {
        return response()->json(['message' => 'Order not found'], 404);
    }

    $order->midtrans_response = json_encode($request->all());

    if ($request->transaction_status === 'settlement') {

        $order->status = 'dibayar';
        $order->save();

        // Panggil pembuatan SJ dan Sinkronisasi
        $this->createSuratJalanAndSync($order);

        return response()->json(['message' => 'Pembayaran sukses & surat jalan dibuat']);
    }

    if ($request->transaction_status === 'pending') {
        $order->status = 'pending';
        $order->save();
    }

    if (in_array($request->transaction_status, ['expire', 'cancel', 'deny'])) {
        $order->status = 'failed';
        $order->save();
    }

    return response()->json(['message' => 'Callback processed']);
}

public function success($order_id)
{
    $order = Order::where('order_id', $order_id)->firstOrFail();

    // Hanya update jika status masih pending
    if ($order->status === 'pending') {
        $order->status = 'dibayar';
        $order->updated_at = now();
        $order->save();
        
        // Panggil pembuatan SJ karena di local testing seringkali webhook tidak masuk
        $this->createSuratJalanAndSync($order);
    }

    return redirect()->route('orders.pesanan', ['tab' => 'dibayar'])
                     ->with('success', 'Pembayaran berhasil! Surat jalan sedang diproses.');
}

private function createSuratJalanAndSync($order)
{


    // Hitung ulang diskon & ongkir untuk surat jalan
    $pelangganOrder = $order->pelanggan;
    $pelangganOrder->load('kategoriPelanggan');
    $diskonPersen = (float) ($pelangganOrder->kategoriPelanggan->jumlah_diskon ?? 0);
    
    // Menggunakan harga_snapshot dari items
    $subtotalBarang = $order->items->sum(fn ($i) => ($i->harga_snapshot ?? $i->harga_satuan) * $i->quantity);
    $diskonNominal = $subtotalBarang * ($diskonPersen / 100);
    $biayaPengiriman = 5000;

    $adminUser = \App\Models\User::first();
    $sj_id = $order->order_id;



    $apiItems = [];
    foreach ($order->items as $item) {
        $qty = $item->quantity;
        $harga = $item->harga_snapshot ?? $item->harga_satuan;
        $satuan = $item->satuan_snapshot ?? 'pcs';



        $apiItems[] = [
            'kode_barang'  => $item->kode_barang,
            'nama_barang'  => $item->nama_barang_snapshot,
            'quantity'     => $qty,
            'harga_satuan' => $harga,
            'satuan'       => $satuan
        ];
    }

    // Push data Surat Jalan ke Live API Gudang
    try {
        $apiUrl = config('gudang.api_url') . '/surat-jalan';
        $apiKey = config('gudang.api_key');

        // Ambil alamat pelanggan dari relasi order
        $alamatPenerima = $order->alamat ?? ($pelangganOrder->alamat ?? 'Tidak tersedia');

        $payload = [
            'sj_id'            => $sj_id,
            'user_id'          => 'USR-M364PC',
            'pelanggan_id'     => $order->pelanggan_id,
            'nama_penerima'    => $order->nama_penerima,
            'alamat_penerima'  => $alamatPenerima,
            'telepon'          => $order->telepon ?? '0000',
            'tanggal_surat'    => now()->format('Y-m-d'),    // ← format Y-m-d (bukan datetime)
            'biaya_pengiriman' => $biayaPengiriman,
            'diskon_pelanggan' => $diskonPersen,             // ← persen (bukan nominal)
            'subtotal'         => $order->total,
            'items'            => $apiItems,
        ];

        $apiResponse = \Illuminate\Support\Facades\Http::withHeaders([
            'X-API-KEY'                  => $apiKey,
            'Accept'                     => 'application/json',
            'Content-Type'               => 'application/json',
        ])->withOptions([
            'verify'  => false,
            'timeout' => 10,
        ])->post($apiUrl, $payload);

        if ($apiResponse->successful()) {
            \Illuminate\Support\Facades\Log::info('Surat Jalan berhasil dikirim ke API Gudang', [
                'sj_id'    => $sj_id,
                'order_id' => $order->order_id,
                'response' => $apiResponse->json(),
            ]);
        } else {
            \Illuminate\Support\Facades\Log::warning('API Gudang menolak Surat Jalan', [
                'sj_id'    => $sj_id,
                'status'   => $apiResponse->status(),
                'response' => $apiResponse->json(),
            ]);
        }

    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('Sinkronisasi Surat Jalan ke API Gudang Gagal: ' . $e->getMessage());
    }
}

public function pending()
{
    return view('orders.pending')->with('message', 'Pembayaran sedang diproses, mohon tunggu.');
}

public function failed()
{
    return view('orders.failed')->with('message', 'Pembayaran gagal atau dibatalkan.');
}

public function pesanan(Request $request)
{
    $userId = Auth::guard('pelanggan')->id();

    // Sync status semua pesanan aktif milik user ini secara real-time
    $this->syncUserActiveOrders($userId);

    $orders = [
        'dikemas' => Order::where('pelanggan_id', $userId)
            ->where('status', 'dikemas')
            ->with('items')
            ->latest()
            ->get(),

        'dibayar' => Order::where('pelanggan_id', $userId)
            ->where('status', 'dibayar')
            ->with('items')
            ->latest()
            ->get(),

        'dikirim' => Order::where('pelanggan_id', $userId)
            ->where('status', 'dikirim')
            ->with('items')
            ->latest()
            ->get(),

        'selesai' => Order::where('pelanggan_id', $userId)
            ->where('status', 'selesai')
            ->with('items')
            ->latest()
            ->get(),

        'dibatalkan' => Order::where('pelanggan_id', $userId)
            ->where('status', 'batal')
            ->with('items')
            ->latest()
            ->get(),
    ];

    $pesananBelumBayar = Order::where('pelanggan_id', $userId)
        ->where('status', 'pending')
        ->with('items.barang')
        ->latest()
        ->get();

    // Tab aktif dari query parameter (untuk navigasi dari submenu navbar)
    $activeTab = $request->query('tab', 'belum-bayar');

    return view('orders.pesanan', compact(
        'orders',
        'pesananBelumBayar',
        'activeTab'
    ));
}

protected function generateMidtransSnapToken($order)
    {
        // Konfigurasi Midtrans
        Config::$serverKey = config('midtrans.server_key');
        Config::$isSanitized = true;
        Config::$isProduction = false; // set true jika production

        // Karena ini pembayaran ulang, perbarui token referensi ke midtrans agar terhindar dari Error 'sudah digunakan'
        $midtransOrderId = $order->order_id . '-' . time();
        $order->midtrans_order_id = $midtransOrderId;
        $order->save();

        // Detail transaksi
        $transaction_details = [
            'order_id' => $midtransOrderId,
            'gross_amount' => $order->total,
        ];

        // Detail pelanggan
        $customer_details = [
            'first_name' => $order->nama_penerima,
            'phone'      => $order->telepon,
            'address'    => $order->alamat
        ];

        // Params untuk Snap
        $params = [
            'transaction_details' => $transaction_details,
            'customer_details' => $customer_details,
        ];

        // Generate Snap Token
        return Snap::getSnapToken($params);
    }

    public function payPending(Request $request, $orderId)
    {
        try {
            $order = Order::where('order_id', $orderId)->firstOrFail();

            if($order->status !== 'pending'){
                return response()->json(['error' => 'Pesanan tidak bisa diproses, status bukan pending.'], 400);
            }

            $snapToken = $this->generateMidtransSnapToken($order);

            return response()->json([
                'snap_token' => $snapToken,
                'order_id' => $order->order_id
            ]);

        } catch (\Exception $e) {
            \Log::error('PayPending Error: ' . $e->getMessage());
            return response()->json(['error' => 'Terjadi kesalahan server.'], 500);
        }
    }

public function show($order_id)
{
    $userId = Auth::guard('pelanggan')->id();

    // Sync status khusus untuk pesanan ini secara real-time
    $this->syncUserActiveOrders($userId, $order_id);

    $order = Order::where('order_id', $order_id)
        ->where('pelanggan_id', $userId)
        ->with('items')
        ->firstOrFail();

    return view('orders.detail', compact('order'));
}


    public function riwayat()
    {
        $userId = Auth::guard('pelanggan')->id();

        // Hanya tampilkan pesanan yang sudah selesai
        $orders = Order::where('pelanggan_id', $userId)
            ->where('status', 'selesai')
            ->with(['items'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Bangun rekomendasi repeat order dari riwayat pembelian
        $rekomendasiProduk = collect();
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $key = $item->kode_barang;
                if ($rekomendasiProduk->has($key)) {
                    $existing = $rekomendasiProduk->get($key);
                    $existing['total_qty'] += $item->quantity;
                    $existing['total_order'] += 1;
                    $rekomendasiProduk->put($key, $existing);
                } else {
                    $rekomendasiProduk->put($key, [
                        'kode_barang'  => $item->kode_barang,
                        'nama_barang'  => $item->nama_barang_snapshot ?? $item->nama_barang,
                        'harga_jual'   => $item->harga_snapshot ?? $item->harga_satuan,
                        'foto_produk'  => $item->foto_snapshot,
                        'total_qty'    => $item->quantity,
                        'total_order'  => 1,
                        'last_ordered' => $order->created_at,
                    ]);
                }
            }
        }

        // Urutkan berdasarkan frekuensi pembelian (terbanyak dulu)
        $rekomendasiProduk = $rekomendasiProduk->sortByDesc('total_order')->values();

        return view('orders.riwayat', compact('orders', 'rekomendasiProduk'));
    }

public function confirmReceived($orderId)
{
    $userId = Auth::guard('pelanggan')->id();

    $order = Order::where('order_id', $orderId)
        ->where('pelanggan_id', $userId)
        ->where('status', 'dikirim')
        ->firstOrFail();

    $order->status = 'selesai';
    $order->save();

    // Update status pengiriman di Gudang API secara live
    try {
        $baseUrl = config('gudang.api_url');
        $apiKey = config('gudang.api_key');
        
        \Illuminate\Support\Facades\Http::withHeaders([
            'Accept' => 'application/json',
            'X-API-KEY' => $apiKey,
        ])->withOptions(['verify' => false, 'timeout' => 5])
          ->post("{$baseUrl}/pengiriman/{$order->order_id}/terkirim");
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('Gagal update status pengiriman ke selesai: ' . $e->getMessage());
    }

    return redirect()->route('orders.pesanan', ['tab' => 'selesai'])
        ->with('success', 'Pesanan berhasil dikonfirmasi sebagai diterima!');
}

public function cancelOrder($orderId)
{
    $pelanggan = Auth::guard('pelanggan')->user();

    $order = Order::where('order_id', $orderId)
        ->where('pelanggan_id', $pelanggan->pelanggan_id)
        ->whereIn('status', ['pending', 'dibayar'])
        ->firstOrFail();

    // Jika pending, langsung batalkan saja tanpa perlu persetujuan admin karena belum ada dana masuk
    if ($order->status === 'pending') {
        $order->status = 'batal';
        $order->save();
        return redirect()->back()->with('success', 'Pesanan belum dibayar berhasil dibatalkan.');
    }

    // Jika sudah dibayar, ajukan pembatalan ke admin (via API Gudang)
    $order->cancel_requested = 1;
    $order->save();

    // Kirim notifikasi pengajuan refund/batal ke Aplikasi Gudang
    try {
        $baseUrl = config('gudang.api_url');
        $apiKey = config('gudang.api_key');
        
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Accept' => 'application/json',
            'X-API-KEY' => $apiKey,
        ])->withOptions(['verify' => false, 'timeout' => 5])
          ->post("{$baseUrl}/surat-jalan/{$order->order_id}/cancel-request");

        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notif pembatalan ke Gudang: ', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
        }
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error('API Gudang Error (Pembatalan): ' . $e->getMessage());
    }

    return redirect()->back()->with('success', 'Pengajuan pembatalan telah dikirim. Menunggu konfirmasi admin untuk memproses refund.');
}

public function saldoPage()
{
    $pelanggan = Auth::guard('pelanggan')->user();
    $transactions = SaldoTransaction::where('pelanggan_id', $pelanggan->pelanggan_id)
        ->orderBy('created_at', 'desc')
        ->get();

    return view('orders.saldo', compact('pelanggan', 'transactions'));
}

    private function syncUserActiveOrders($userId, $orderId = null)
    {
        $query = Order::where('pelanggan_id', $userId)
            ->whereIn('status', ['dibayar', 'dikemas', 'dikirim']);

        if ($orderId) {
            $query->where('order_id', $orderId);
        }

        $orders = $query->get();
        if ($orders->isEmpty()) return;

        $baseUrl = config('gudang.api_url');
        $apiUrl = $baseUrl . '/surat-jalan';
        $apiKey = config('gudang.api_key');

        foreach ($orders as $order) {
            $sj_id_to_check = $order->order_id;
 
            try {
                // Ambil status Surat Jalan
                $responseSj = \Illuminate\Support\Facades\Http::withHeaders([
                    'Accept' => 'application/json',
                    'X-API-KEY' => $apiKey,
                ])->withOptions(['verify' => false, 'timeout' => 2])->get("{$baseUrl}/surat-jalan/{$sj_id_to_check}");

                // Ambil status Pengiriman
                $responsePengiriman = \Illuminate\Support\Facades\Http::withHeaders([
                    'Accept' => 'application/json',
                    'X-API-KEY' => $apiKey,
                ])->withOptions(['verify' => false, 'timeout' => 2])->get("{$baseUrl}/pengiriman/{$sj_id_to_check}");

                $sjData = $responseSj->json('data') ?? [];
                $pengirimanData = $responsePengiriman->json('data') ?? [];

                $sjStatus = strtolower($sjData['status'] ?? '');
                $pengirimanStatus = strtolower($pengirimanData['status_pengiriman'] ?? '');

                $newOrderStatus = $order->status;

                if ($pengirimanStatus === 'dalam perjalanan') {
                    $newOrderStatus = 'dikirim';
                } elseif ($sjStatus === 'disetujui') {
                    if ($order->status === 'dibayar') {
                        $newOrderStatus = 'dikemas';
                    }
                } elseif (in_array($sjStatus, ['ditolak', 'batal', 'dibatalkan', 'gagal'])) {
                    $newOrderStatus = 'batal';

                    // Lakukan refund otomatis jika pesanan sudah dibayar sebelumnya
                    if (in_array($order->status, ['dibayar', 'dikemas', 'dikirim', 'selesai'])) {
                        $pelanggan = \App\Models\Pelanggan::find($order->pelanggan_id);
                        if ($pelanggan) {
                            $saldoSebelum = $pelanggan->saldo;
                            $pelanggan->saldo += $order->total;
                            $pelanggan->save();

                            // Buat riwayat transaksi refund
                            \App\Models\SaldoTransaction::create([
                                'pelanggan_id' => $pelanggan->pelanggan_id,
                                'tipe' => 'pengisian',
                                'jumlah' => $order->total,
                                'saldo_sebelum' => $saldoSebelum,
                                'saldo_sesudah' => $pelanggan->saldo,
                                'order_id' => $order->order_id,
                                'keterangan' => 'Refund otomatis pembatalan pesanan',
                            ]);
                        }
                    }
                }

                if ($newOrderStatus !== $order->status) {
                    $order->status = $newOrderStatus;
                    $order->save();
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Realtime Sync Order Status Error', [
                    'order_id' => $order->order_id, 
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
    public function handleGudangWebhook(Request $request)
    {
        $payload = $request->all();
        \Illuminate\Support\Facades\Log::info('Webhook dari Gudang diterima:', $payload);

        $sj_id = $payload['sj_id'] ?? null;
        $status = strtolower($payload['status'] ?? '');

        if (!$sj_id || !$status) {
            return response()->json(['success' => false, 'message' => 'Invalid payload'], 400);
        }

        $order = Order::where('order_id', $sj_id)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $newOrderStatus = $order->status;

        if (in_array($status, ['ditolak', 'batal', 'dibatalkan', 'gagal'])) {
            $newOrderStatus = 'batal';

            // Lakukan refund otomatis jika pesanan sudah dibayar sebelumnya
            if (in_array($order->status, ['dibayar', 'dikemas', 'dikirim', 'selesai'])) {
                $pelanggan = \App\Models\Pelanggan::find($order->pelanggan_id);
                if ($pelanggan) {
                    $saldoSebelum = $pelanggan->saldo;
                    $pelanggan->saldo += $order->total;
                    $pelanggan->save();

                    // Buat riwayat transaksi refund
                    \App\Models\SaldoTransaction::create([
                        'pelanggan_id' => $pelanggan->pelanggan_id,
                        'tipe' => 'pengisian',
                        'jumlah' => $order->total,
                        'saldo_sebelum' => $saldoSebelum,
                        'saldo_sesudah' => $pelanggan->saldo,
                        'order_id' => $order->order_id,
                        'keterangan' => 'Refund otomatis pembatalan pesanan (Via Webhook)',
                    ]);
                }
            }
        } elseif ($status === 'disetujui') {
            if ($order->status === 'dibayar') {
                $newOrderStatus = 'dikemas';
            }
        } elseif ($status === 'dalam perjalanan' || $status === 'dikirim') {
            $newOrderStatus = 'dikirim';
        }

        if ($newOrderStatus !== $order->status) {
            $order->status = $newOrderStatus;
            $order->save();
        }

        return response()->json(['success' => true, 'message' => 'Status updated successfully']);
    }

    public function pollingStatus(Request $request)
    {
        $userId = Auth::guard('pelanggan')->id();
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Ambil status terbaru dari semua pesanan aktif
        $orders = Order::where('pelanggan_id', $userId)
            ->select('order_id', 'status')
            ->get();

        return response()->json(['success' => true, 'data' => $orders]);
    }
}
