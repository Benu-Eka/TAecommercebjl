@extends('layouts.app')

@section('title', 'Server Sedang Sibuk')

@section('content')
<div class="min-h-screen bg-gray-50 flex flex-col justify-center items-center py-12 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white rounded-[2rem] shadow-2xl p-10 text-center relative overflow-hidden border border-gray-100">
        
        {{-- Dekorasi Latar --}}
        <div class="absolute top-0 right-0 -mr-8 -mt-8 w-32 h-32 rounded-full bg-red-50 opacity-50"></div>
        <div class="absolute bottom-0 left-0 -ml-8 -mb-8 w-24 h-24 rounded-full bg-blue-50 opacity-50"></div>

        {{-- Ikon --}}
        <div class="relative z-10 mx-auto w-24 h-24 bg-red-50 rounded-full flex items-center justify-center mb-6">
            <svg class="w-12 h-12 text-red-500 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>

        {{-- Teks Info --}}
        <h2 class="relative z-10 text-3xl font-black text-gray-900 mb-3 tracking-tight">Koneksi Terputus</h2>
        <p class="relative z-10 text-gray-500 text-sm mb-8 leading-relaxed">
            Maaf, Sistem Sinkronisasi Gudang (API) saat ini sedang sibuk atau sedang dalam perbaikan rutin. <br><br>
            Harap bersabar dan tunggu <strong>1-2 menit</strong> sebelum memuat ulang halaman ini.
        </p>

        {{-- Aksi --}}
        <div class="relative z-10 space-y-4">
            <a href="{{ url()->current() }}" onclick="this.innerHTML='Menghubungkan...'; this.classList.add('opacity-70');" 
               class="block w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-red-200 transition-all active:scale-95 text-sm uppercase tracking-widest">
               <i class="fa-solid fa-rotate-right mr-2"></i> Muat Ulang Halaman
            </a>
            
            <a href="/" class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold py-3.5 px-4 rounded-xl transition-all active:scale-95 text-sm">
                Kembali ke Beranda Pokok
            </a>
        </div>
    </div>

    {{-- Footer Info --}}
    <div class="mt-8 text-center text-xs text-gray-400 font-medium">
        Terjadi Masalah Jaringan Lokal API Zrok/Ngrok.<br>
        Tim Teknisi Berkah Jaya Lumintu.
    </div>
</div>
@endsection
