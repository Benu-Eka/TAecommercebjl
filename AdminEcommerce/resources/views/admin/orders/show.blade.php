@extends('admin.layout.app')

@section('title', 'Detail Pesanan')

@section('content')
<div class="max-w-5xl mx-auto py-6">

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Detail Surat Jalan</h1>
            <p class="text-gray-500 text-sm mt-1">ID: <span class="font-bold text-gray-800">{{ $sj['sj_id'] ?? '-' }}</span></p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 border border-gray-300 rounded-xl text-sm font-semibold text-gray-600 bg-white hover:bg-gray-50 transition shadow-sm">
            <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
        </a>
    </div>

    <!-- Informasi Pelanggan -->
    <div class="bg-white rounded-2xl shadow-sm border p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-800 border-b pb-3 border-gray-100 mb-4"><i class="fa-solid fa-address-card text-red-800 mr-2"></i> Informasi Penerima</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-gray-500 mb-1">Nama Pelanggan / Akun</p>
                <p class="font-bold text-gray-800">{{ $sj['pelanggan'] ?? '-' }}</p>
            </div>
            <div>
                <p class="text-gray-500 mb-1">Nama Penerima Paket</p>
                <p class="font-bold text-gray-800">{{ $sj['nama_penerima'] ?? '-' }}</p>
            </div>
            <div class="md:col-span-2">
                <p class="text-gray-500 mb-1">Alamat Penerima</p>
                <p class="font-medium text-gray-800">{{ $sj['alamat_penerima'] ?? '-' }}</p>
            </div>
        </div>
    </div>

    <!-- Informasi Transaksi -->
    <div class="bg-white rounded-2xl shadow-sm border p-6 mb-6">
        <div class="flex items-center justify-between border-b pb-3 border-gray-100 mb-4">
            <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-file-invoice-dollar text-red-800 mr-2"></i> Rincian Tagihan</h2>
            @php
                $status = strtolower($sj['status'] ?? '');
                $badgeClass = 'bg-gray-100 text-gray-600';
                if(in_array($status, ['disetujui', 'selesai', 'terkirim'])) $badgeClass = 'bg-green-100 text-green-700';
                elseif(in_array($status, ['pending', 'menunggu'])) $badgeClass = 'bg-orange-100 text-orange-700';
                elseif(in_array($status, ['ditolak', 'batal', 'gagal'])) $badgeClass = 'bg-red-100 text-red-700';
            @endphp
            <span class="text-xs font-bold px-3 py-1 rounded-full {{ $badgeClass }}">Status: {{ ucfirst($sj['status'] ?? 'Unknown') }}</span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm mb-6">
            <div>
                <p class="text-gray-500 mb-1">Tanggal Pesanan</p>
                <p class="font-bold text-gray-800">{{ !empty($sj['tanggal_surat']) ? date('d M Y', strtotime($sj['tanggal_surat'])) : '-' }}</p>
            </div>
            <div>
                <p class="text-gray-500 mb-1">Biaya Pengiriman</p>
                <p class="font-bold text-gray-800">Rp {{ number_format($sj['biaya_pengiriman'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-gray-500 mb-1">Diskon Kategori</p>
                <p class="font-bold text-gray-800">{{ $sj['diskon_pelanggan'] ?? 0 }}%</p>
            </div>
            <div>
                <p class="text-gray-500 mb-1">Total Tagihan (Nett)</p>
                <p class="font-bold text-red-800 text-base">Rp {{ number_format($sj['total_bayar'] ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- Tabel Produk -->
        <div class="overflow-x-auto border rounded-xl">
            <table class="w-full text-left whitespace-nowrap">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-bold">
                    <tr>
                        <th class="py-3 px-5">Kode Barang</th>
                        <th class="py-3 px-5">Nama Barang</th>
                        <th class="py-3 px-5 text-center">Harga Satuan</th>
                        <th class="py-3 px-5 text-center">Qty</th>
                        <th class="py-3 px-5 text-right">Subtotal Item</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($sj['items'] ?? [] as $item)
                        <tr class="hover:bg-red-50/20">
                            <td class="py-3 px-5 font-semibold text-gray-600">{{ $item['kode_barang'] ?? '-' }}</td>
                            <td class="py-3 px-5 text-gray-800">{{ $item['nama_barang'] ?? '-' }}</td>
                            <td class="py-3 px-5 text-center text-gray-600">Rp {{ number_format($item['harga_satuan'] ?? 0, 0, ',', '.') }} <span class="text-xs text-gray-400">/ {{ $item['satuan'] ?? 'pcs' }}</span></td>
                            <td class="py-3 px-5 text-center">
                                <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded font-bold">{{ $item['quantity'] ?? 0 }}</span>
                            </td>
                            <td class="py-3 px-5 text-right font-semibold text-gray-800">Rp {{ number_format($item['subtotal_item'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400 italic">Data item barang tidak rincikan atau kosong.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
