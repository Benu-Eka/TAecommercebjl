@extends('admin.layout.app')

@section('title', 'Pesanan')

@section('content')
<div class="max-w-7xl mx-auto py-6">

    <div class="mb-6 flex justify-between items-end">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Pesanan (Sinkronisasi Gudang)</h1>
            <p class="text-gray-500 text-sm mt-1">Daftar transaksi pesanan yang telah terekam dan disetujui di sistem Gudang.</p>
        </div>
        <div class="text-sm text-gray-500 font-medium">
            Total Transaksi: {{ $meta['total'] ?? 0 }}
        </div>
    </div>

    @if(empty($suratJalan))
        <div class="bg-white rounded-2xl border border-dashed border-gray-200 py-16 text-center shadow-sm">
            <i class="fa-solid fa-box-open text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-400 font-medium">Belum ada data pesanan (Surat Jalan) yang ditemukan dari Gudang.</p>
        </div>
    @else
        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 text-gray-500 text-xs uppercase font-bold border-b">
                            <th class="py-4 px-6">ID / No. Referensi</th>
                            <th class="py-4 px-6">Penerima & Alamat</th>
                            <th class="py-4 px-6 text-center">Jumlah Item</th>
                            <th class="py-4 px-6 text-right">Total Tagihan</th>
                            <th class="py-4 px-6 text-center">Tanggal</th>
                            <th class="py-4 px-6 text-center">Status Gudang</th>
                            <th class="py-4 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($suratJalan as $sj)
                        <tr class="hover:bg-red-50/30 transition-colors">
                            <td class="py-4 px-6">
                                <span class="font-bold text-sm text-gray-800">{{ $sj['sj_id'] ?? '-' }}</span><br>
                                <span class="text-xs text-gray-400">{{ $sj['pelanggan'] ?? '-' }}</span>
                            </td>
                            <td class="py-4 px-6 max-w-xs truncate">
                                <p class="font-semibold text-sm text-gray-800">{{ $sj['nama_penerima'] ?? '-' }}</p>
                                <p class="text-xs text-gray-400 truncate w-64" title="{{ $sj['alamat_penerima'] ?? '-' }}">{{ $sj['alamat_penerima'] ?? '-' }}</p>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-flex items-center justify-center bg-gray-100 text-gray-600 text-xs font-bold h-6 w-6 rounded-full">
                                    {{ $sj['jumlah_item'] ?? 0 }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <p class="font-bold text-sm text-gray-800">Rp {{ number_format($sj['total_bayar'] ?? 0, 0, ',', '.') }}</p>
                                <p class="text-xs text-gray-400">Ongkir: Rp {{ number_format($sj['biaya_pengiriman'] ?? 0, 0, ',', '.') }}</p>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="text-xs font-medium text-gray-600">
                                    {{ !empty($sj['tanggal_surat']) ? date('d M Y', strtotime($sj['tanggal_surat'])) : '-' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                @php
                                    $status = strtolower($sj['status'] ?? '');
                                    $badgeClass = 'bg-gray-100 text-gray-600';
                                    
                                    if(in_array($status, ['disetujui', 'selesai', 'terkirim'])) {
                                        $badgeClass = 'bg-green-100 text-green-700 border border-green-200';
                                    } elseif(in_array($status, ['pending', 'menunggu'])) {
                                        $badgeClass = 'bg-orange-100 text-orange-700 border border-orange-200';
                                    } elseif(in_array($status, ['ditolak', 'batal', 'gagal'])) {
                                        $badgeClass = 'bg-red-100 text-red-700 border border-red-200';
                                    } elseif(str_contains($status, 'jalan') || str_contains($status, 'kirim')) {
                                        $badgeClass = 'bg-blue-100 text-blue-700 border border-blue-200';
                                    }
                                @endphp
                                <span class="text-xs font-bold px-3 py-1 rounded-full shadow-sm {{ $badgeClass }}">
                                    {{ ucfirst($sj['status'] ?? 'Unknown') }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <a href="{{ route('admin.orders.show', $sj['sj_id']) }}" class="inline-flex items-center text-xs bg-red-800 text-white px-3 py-1.5 rounded-lg hover:bg-red-700 transition font-semibold shadow-sm">
                                    <i class="fa-solid fa-eye mr-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            {{-- Custom Pagination for API Data --}}
            @if(isset($meta) && $meta['last_page'] > 1)
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <div class="text-sm text-gray-500">
                        Menampilkan <span class="font-bold">{{ ($meta['current_page'] - 1) * $meta['per_page'] + 1 }}</span> 
                        hingga <span class="font-bold">{{ min($meta['current_page'] * $meta['per_page'], $meta['total']) }}</span> 
                        dari <span class="font-bold">{{ $meta['total'] }}</span> pesanan
                    </div>
                    
                    <div class="flex space-x-1">
                        @if($meta['current_page'] > 1)
                            <a href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}" 
                               class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-white hover:bg-gray-50 text-gray-600 transition">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        @endif
                        
                        <span class="px-4 py-1.5 border border-red-500 rounded-lg text-sm bg-red-50 text-red-700 font-bold">
                            {{ $meta['current_page'] }} / {{ $meta['last_page'] }}
                        </span>

                        @if($meta['current_page'] < $meta['last_page'])
                            <a href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}" 
                               class="px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-white hover:bg-gray-50 text-gray-600 transition">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection

