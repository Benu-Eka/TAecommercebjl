@extends('admin.layout.app')

@section('title', 'Inbox Chat')

@section('content')
<div class="max-w-5xl mx-auto py-6">

    <div class="mb-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Kotak Masuk Pelanggan</h1>
            <p class="text-gray-500 text-sm mt-1">Kelola dan balas semua pesan dari pelanggan Anda di sini.</p>
        </div>
        <div class="bg-red-50 text-red-700 px-4 py-2 rounded-xl border border-red-100 flex items-center shadow-sm">
            <i class="fa-solid fa-envelope-open-text mr-2 text-current opacity-80"></i>
            <span class="font-bold font-mono">{{ $users->count() }}</span> &nbsp;Percakapan Aktif
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden relative">
        <!-- Dekorasi Header Kotak -->
        <div class="h-1 w-full bg-gradient-to-r from-red-500 to-red-800"></div>
        
        @if($users->isEmpty())
            <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
                <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mb-5">
                    <i class="fa-regular fa-comments text-4xl text-gray-300"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">Belum Ada Pesan</h3>
                <p class="text-gray-500 max-w-md">Saat ini Anda belum menerima pesan apapun dari pelanggan. Semua percakapan yang masuk akan muncul di sini.</p>
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($users as $idx => $u)
                    @php
                        $pel = $u->pelanggan;
                        $displayName = $pel->username ?? $pel->nama_pelanggan ?? $pel->nama ?? $pel->email ?? ('Pelanggan #' . $u->sender_id);
                        $initial = strtoupper(substr($displayName, 0, 1));
                        
                        // Menambahkan warna berbeda untuk estetika
                        $colors = ['from-red-500 to-red-700', 'from-blue-500 to-blue-700', 'from-emerald-500 to-emerald-700', 'from-amber-500 to-amber-700', 'from-purple-500 to-purple-700'];
                        $colorClass = $colors[$idx % count($colors)];
                    @endphp
                    
                    <a href="{{ route('admin.chat.view', $u->sender_id) }}" 
                       class="group block p-5 hover:bg-gray-50/80 transition-all duration-300 relative overflow-hidden">
                        
                        <!-- Hover indicator border -->
                        <div class="absolute left-0 top-0 bottom-0 w-1 bg-red-600 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        
                        <div class="flex items-center gap-5">
                            <!-- Avatar -->
                            <div class="relative flex-shrink-0">
                                <div class="w-14 h-14 bg-gradient-to-br {{ $colorClass }} rounded-full flex items-center justify-center text-white text-xl font-extrabold shadow-md border-2 border-white ring-2 ring-gray-100 group-hover:scale-105 transition-transform">
                                    {{ $initial }}
                                </div>
                                <span class="absolute bottom-0.5 right-0.5 w-4 h-4 bg-green-500 border-2 border-white rounded-full shadow-sm"></span>
                            </div>

                            <!-- Detail -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h3 class="text-base font-bold text-gray-900 group-hover:text-red-700 transition-colors truncate pr-4">
                                        {{ $displayName }}
                                    </h3>
                                    <span class="flex-shrink-0 text-[11px] font-semibold text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">
                                        Riwayat Tersedia
                                    </span>
                                </div>
                                <div class="flex items-center text-sm text-gray-500">
                                    <i class="fa-solid fa-reply text-gray-300 mr-2 text-[10px]"></i>
                                    <p class="truncate font-medium group-hover:text-gray-700 transition-colors">
                                        Ketuk untuk membalas atau melihat riwayat obrolan secara detail...
                                    </p>
                                </div>
                            </div>

                            <!-- Aksi Hover -->
                            <div class="flex-shrink-0 transform translate-x-4 opacity-0 group-hover:translate-x-0 group-hover:opacity-100 transition-all duration-300">
                                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shadow-sm">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
