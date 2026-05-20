@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-white font-inter">
        <x-navbar />

        <main class="container mx-auto px-4 sm:px-6 lg:px-8 pt-4">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-12">
                
                {{-- Main Carousel Slider --}}
                <div class="lg:col-span-8 relative h-[320px] md:h-[400px] overflow-hidden rounded-[1rem] shadow-2xl shadow-red-900/10" id="main-carousel">
                    
                    <div id="slides-container" class="flex transition-transform duration-700 ease-in-out h-full">

                        <!-- Slide 1 -->
                        <div class="w-full flex-shrink-0 relative group">
                            <img src="{{ asset('images/tabura-logo.jpg') }}" alt="Bumbu Banner" class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-1000 object-center">
                            <div class="absolute inset-0 bg-gradient-to-r from-red-900/90 via-red-900/50 to-transparent"></div>
                            
                            <div class="absolute inset-0 p-8 md:p-12 flex flex-col justify-center max-w-xl">
                                <span class="inline-flex py-1.5 px-4 rounded-full bg-red-600/30 text-white text-xs font-bold tracking-wider uppercase mb-5 w-max border border-white/20 backdrop-blur-md shadow-sm">
                                    <span class="mr-2">🔥</span> Spesial Hari Ini
                                </span>
                                <h1 class="text-3xl md:text-5xl font-black text-white leading-[1.15] mb-5 drop-shadow-lg">
                                    Bumbu Bubuk & Rempah <br/> Berkualitas Pilihan
                                </h1>
                                <p class="text-red-50 text-sm md:text-base font-medium mb-8 max-w-sm leading-relaxed drop-shadow-md">
                                    Lengkapi kebutuhan dapur dan bisnis kuliner Anda dengan produk terbaik, dijamin asli dan segar!
                                </p>
                                <a href="/product" class="w-max px-8 py-3.5 bg-white text-red-700 font-extrabold rounded-full hover:bg-gray-100 transition-all shadow-[0_8px_30px_rgb(0,0,0,0.12)] hover:shadow-[0_8px_30px_rgba(220,38,38,0.3)] hover:-translate-y-1 flex items-center gap-2">
                                    Belanja Sekarang 
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </a>
                            </div>
                        </div>

                        <!-- Slide 2 -->
                        <div class="w-full flex-shrink-0 relative group">
                            <img src="{{ asset('images/tim.png') }}" alt="Tim Distribusi" class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-1000 object-top">
                            <div class="absolute inset-0 bg-gradient-to-r from-indigo-950/90 via-indigo-900/60 to-transparent"></div>
                            
                            <div class="absolute inset-0 p-8 md:p-12 flex flex-col justify-center max-w-xl">
                                <span class="inline-flex py-1.5 px-4 rounded-full bg-yellow-500/30 text-yellow-200 text-xs font-bold tracking-wider uppercase mb-5 w-max border border-yellow-300/20 backdrop-blur-md shadow-sm">
                                    <span class="mr-2">🚚</span> Distribusi Cepat
                                </span>
                                <h1 class="text-3xl md:text-5xl font-black text-white leading-[1.15] mb-5 drop-shadow-lg">
                                    Cepat, Tepat, <br/> & Terpercaya
                                </h1>
                                <p class="text-indigo-50 text-sm md:text-base font-medium mb-8 max-w-sm leading-relaxed drop-shadow-md">
                                    Didukung oleh tim logistik berpengalaman demi memastikan pesanan Anda tiba tepat waktu.
                                </p>
                                <a href="/product" class="w-max px-8 py-3.5 bg-yellow-400 text-indigo-950 font-extrabold rounded-full hover:bg-yellow-300 transition-all shadow-[0_8px_30px_rgb(0,0,0,0.12)] hover:-translate-y-1 flex items-center gap-2">
                                    Lihat Produk Kami 
                                </a>
                            </div>
                        </div>

                        <!-- Slide 3 -->
                        <div class="w-full flex-shrink-0 relative group">
                            <img src="{{ asset('images/cs.png') }}" alt="Customer Service" class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-1000 object-[right_center]">
                            <div class="absolute inset-0 bg-gradient-to-l from-emerald-950/90 via-emerald-900/60 to-emerald-900/10"></div>
                            
                            <div class="absolute inset-0 p-8 md:p-12 flex flex-col justify-center items-end text-right">
                                <span class="inline-flex py-1.5 px-4 rounded-full bg-emerald-500/30 text-emerald-100 text-xs font-bold tracking-wider uppercase mb-5 w-max border border-emerald-300/20 backdrop-blur-md shadow-sm">
                                    <span class="mr-2">🎧</span> Siap Melayani
                                </span>
                                <h1 class="text-3xl md:text-5xl font-black text-white leading-[1.15] mb-5 drop-shadow-lg">
                                    Responsif & <br/> Ramah Melayani
                                </h1>
                                <p class="text-emerald-50 text-sm md:text-base font-medium mb-8 max-w-sm leading-relaxed ml-auto drop-shadow-md">
                                    Bingung memilih produk? Tim Customer Service kami siap melayani dan memberikan panduan menyeluruh.
                                </p>
                                <a href="{{ route('chat.index') }}" class="w-max px-8 py-3.5 bg-emerald-500 text-white font-extrabold rounded-full hover:bg-emerald-400 transition-all shadow-[0_8px_30px_rgb(0,0,0,0.12)] hover:-translate-y-1 flex items-center gap-2">
                                    Hubungi Kami 
                                </a>
                            </div>
                        </div>

                    </div>

                    <!-- Slide Controls -->
                    <div class="absolute bottom-6 left-1/2 transform -translate-x-1/2 z-20 flex items-center space-x-3 bg-black/40 backdrop-blur-md px-5 py-2.5 rounded-full" id="carousel-indicators"></div>
                </div>

                {{-- Side Mini Banners --}}
                <div class="lg:col-span-4 flex flex-col gap-5">
                    <!-- Mini Banner 1 -->
                    <a href="{{ route('product', ['kategori' => [crc32('Makanan')]]) }}" class="group relative flex-1 bg-gradient-to-br from-amber-50 to-orange-50 rounded-[2rem] overflow-hidden shadow border border-orange-100 shrink-0 transition-all hover:shadow-xl hover:-translate-y-1 flex items-center p-6 h-[190px]">
                        <div class="absolute -right-6 -bottom-6 w-40 h-40 bg-orange-200 rounded-full opacity-30 group-hover:scale-[1.6] transition-transform duration-700 ease-out z-0"></div>
                        <div class="relative z-10 w-2/3 pr-2">
                            <span class="text-[10px] font-black text-orange-600 tracking-widest uppercase mb-1.5 block drop-shadow-sm">Hemat Banyak</span>
                            <h3 class="text-[22px] font-black text-gray-900 mb-2 leading-tight">Mie Instan Termurah</h3>
                            <p class="text-xs text-gray-600 font-semibold mb-4 leading-normal">Beli perdus jauh lebih hemat untuk stok warung!</p>
                            <span class="text-sm font-bold text-orange-600 flex items-center gap-1 group-hover:gap-2 transition-all">Beli <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg></span>
                        </div>
                        <div class="relative z-10 w-1/3 flex justify-end h-full items-center">
                            <img src="{{ asset('images/Mie-Instan.png') }}" onerror="this.onerror=null;this.src='https://placehold.co/120x120/FFF/333?text=Mie';"  class="w-full max-w-[100px] h-auto object-contain drop-shadow-2xl group-hover:rotate-6 group-hover:scale-110 transition-transform duration-500">
                        </div>
                    </a>

                    <!-- Mini Banner 2 -->
                    <a href="{{ route('product', ['kategori' => [crc32('Bumbu')]]) }}" class="group relative flex-1 bg-gradient-to-br from-sky-50 to-blue-50 rounded-[2rem] overflow-hidden shadow border border-blue-100 shrink-0 transition-all hover:shadow-xl hover:-translate-y-1 flex items-center p-6 h-[190px]">
                        <div class="absolute -left-6 -top-6 w-40 h-40 bg-blue-200 rounded-full opacity-30 group-hover:scale-[1.6] transition-transform duration-700 ease-out z-0"></div>
                        <div class="relative z-10 w-2/3 pr-2 order-last ml-auto text-right">
                            <span class="text-[10px] font-black text-blue-600 tracking-widest uppercase mb-1.5 block drop-shadow-sm">Penawaran Spesial</span>
                            <h3 class="text-[22px] font-black text-gray-900 mb-2 leading-tight">Promo Tepung Terigu</h3>
                            <p class="text-xs text-gray-600 font-semibold mb-4 ml-auto leading-normal">Diskon khusus untuk pesanan partai besar.</p>
                            <span class="text-sm font-bold text-blue-600 flex items-center justify-end gap-1 group-hover:gap-2 transition-all">Lihat Promo <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg></span>
                        </div>
                        <div class="relative z-10 w-1/3 flex justify-start h-full items-center">
                            <img src="{{ asset('images/Teoung.png') }}" onerror="this.onerror=null;this.src='https://placehold.co/120x120/FFF/333?text=Tepung';"  class="w-full max-w-[100px] h-auto object-contain drop-shadow-2xl group-hover:-rotate-6 group-hover:scale-110 transition-transform duration-500">
                        </div>
                    </a>
                </div>
            </div>

            <section class="mb-10">
                <div class="flex justify-between items-center mb-5">
                    <div>
                        <h2 class="text-lg md:text-xl font-semibold text-gray-800">
                            Kategori Produk
                        </h2>
                        <div class="w-12 h-1 bg-red-600 rounded mt-1"></div>
                    </div>

                    <a href="/product" class="text-sm text-green-600 hover:text-green-700 font-medium">
                        Lihat Semua →
                    </a>
                </div>

                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-4">

                    @foreach ($kategoris as $kategori)
                        <a href="{{ route('product', ['kategori' => [$kategori->id]]) }}"
                            class="flex flex-col items-center p-3 bg-white rounded-lg border border-gray-100 hover:shadow-md hover:-translate-y-1 transition duration-200">
                            <!-- ICON -->
                            <div class="w-12 h-12 flex items-center justify-center rounded-full mb-2 bg-red-50 p-2 overflow-hidden">
                                <img src="{{ asset('images/static/Logo_fanjaya_1.png') }}" alt="Logo Fanjaya" class="w-full h-full object-contain">
                            </div>

                            <!-- TEXT -->
                            <span class="text-xs text-center font-medium text-gray-700 leading-tight">
                                {{ $kategori->nama_kategori_barang }}
                            </span>

                        </a>
                    @endforeach

                </div>
            </section>

            <hr class="border-gray-200 my-6">

            {{-- REKOMENDASI UNTUK ANDA --}}
            @if($recommendations->isNotEmpty())
                <section class="mb-12">

                    <!-- HEADER -->
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h2 class="text-xl md:text-2xl font-bold text-gray-900 flex items-center gap-2">
                                @auth('pelanggan')
                                    <span class="flex items-center gap-2 text-red-600">
                                        <i class="fa-solid fa-sparkles text-sm"></i>
                                        Rekomendasi Untuk Anda
                                    </span>
                                @else
                                    <span class="flex items-center gap-2 text-red-600">
                                        <i class="fa-solid fa-star text-sm"></i>
                                        Pilihan Terbaik Kami
                                    </span>
                                @endauth
                            </h2>
                            <div class="w-12 h-[3px] bg-gradient-to-r from-red-600 to-red-400 rounded-full mt-2"></div>
                        </div>

                        <!-- OPTIONAL BUTTON -->
                        <a href="/product"
                            class="text-sm font-medium text-gray-500 hover:text-red-600 transition flex items-center gap-1">
                            Lihat Semua
                            <span class="transition group-hover:translate-x-1">→</span>
                        </a>
                    </div>

                    <!-- PRODUCT GRID -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">

                        @foreach ($recommendations as $product)
                            <div
                                class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 overflow-hidden">

                                <!-- PRODUCT CARD COMPONENT -->
                                <x-product-card :kodeBarang="$product->kode_barang" :name="$product->nama_barang"
                                    :price="number_format($product->harga_jual, 0, ',', '.')" :oldPrice="$product->harga_beli
                            ? number_format($product->harga_beli, 0, ',', '.')
                            : null" :discount="$product->diskon
                            ? 'Diskon ' . $product->diskon . '%'
                            : null" :image="$product->foto_produk"
                                    :productLink="route('product.detail', $product->kode_barang)" :totalTerjual="null" 
                                    :stock="(strtolower($product->satuan_jual ?? 'pcs') === 'karton' || strtolower($product->satuan_jual ?? 'pcs') === 'dus') ? $product->total_karton : ($product->total_stok_pcs ?? 0)"
                                    :stokStatus="$product->stok_status"
                                    :satuanJual="$product->satuan_jual ?? 'Karton'" />

                            </div>
                        @endforeach

                    </div>
                </section>

                <hr class="border-gray-200 my-10">
            @endif
            <!-- 
                                                                                                    <section class="mb-12">
                                                                                                        <div class="flex justify-between items-center mb-4">
                                                                                                            <div>
                                                                                                                <h2 class="text-xl md:text-2xl font-semibold text-gray-800">Produk Terlaris Minggu Ini</h2>
                                                                                                                <span class="block mt-2 h-1 w-16 bg-red-700 rounded"></span>
                                                                                                            </div>
                                                                                                            <a href="/product" class="text-green-500 hover:text-green-600 font-medium flex items-center">
                                                                                                                Lihat Semua →
                                                                                                            </a>
                                                                                                        </div>
                                                                                                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-5 gap-4">
                                                                                                            <div class="group transform transition hover:-translate-y-2">
                                                                                                                <x-product-card name="Garam Premium" price="5.000" oldPrice="8.000" discount="Diskon 30%" image="garam.jpg" />
                                                                                                            </div>
                                                                                                            <div class="group transform transition hover:-translate-y-2">
                                                                                                                <x-product-card name="Gula Pasir Kristal 1kg" price="17.000" image="gula-pasir.jpg" />
                                                                                                            </div>
                                                                                                            <div class="group transform transition hover:-translate-y-2">
                                                                                                                <x-product-card name="Minyak Goreng 2L" price="34.900" image="minyak-goreng.png" />
                                                                                                            </div>
                                                                                                            <div class="group transform transition hover:-translate-y-2">
                                                                                                                <x-product-card name="Kecap Manis Botol 600ml" price="23.500" image="kecap-manis.png" />
                                                                                                            </div>
                                                                                                            <div class="group transform transition hover:-translate-y-2">
                                                                                                                <x-product-card name="Tepung Terigu Serbaguna" price="12.500" image="tepung-terigu.jpg" />
                                                                                                            </div>
                                                                                                        </div>
                                                                                                    </section> -->
            <section class="mb-12">

                <!-- HEADER -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-xl md:text-2xl font-bold text-gray-900">
                            Produk Terlaris Minggu Ini
                        </h2>
                        <div class="w-12 h-[3px] bg-gradient-to-r from-red-600 to-red-400 rounded-full mt-2"></div>
                    </div>

                    <a href="{{ route('product', ['sort' => 'terlaris']) }}"
                        class="text-sm text-gray-500 hover:text-red-600 font-medium transition">
                        Lihat Semua →
                    </a>
                </div>

                <!-- GRID PRODUK (MAX 2 BARIS) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-5">

                    @forelse ($products->take(10) as $product)
                            <div
                                class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 overflow-hidden">

                                <!-- BADGE TERLARIS -->
                                <div class="absolute z-10 m-2">
                                    <span class="bg-red-600 text-white text-[10px] px-2 py-1 rounded-full shadow">
                                        Terlaris
                                    </span>
                                </div>

                                <!-- PRODUCT CARD -->
                                <x-product-card :kodeBarang="$product->kode_barang" :name="$product->nama_barang"
                                    :price="number_format($product->harga_jual, 0, ',', '.')" :oldPrice="$product->harga_beli
                        ? number_format($product->harga_beli, 0, ',', '.')
                        : null" :discount="$product->diskon
                        ? 'Diskon ' . $product->diskon . '%'
                        : null" :image="$product->foto_produk"
                                    :productLink="route('product.detail', $product->kode_barang)"
                                    :totalTerjual="$product->total_terjual" 
                                    :stock="(strtolower($product->satuan_jual ?? 'pcs') === 'karton' || strtolower($product->satuan_jual ?? 'pcs') === 'dus') ? $product->total_karton : ($product->total_stok_pcs ?? 0)"
                                    :stokStatus="$product->stok_status"
                                    :satuanJual="$product->satuan_jual ?? 'Karton'" />

                            </div>
                    @empty
                        <p class="text-gray-500 col-span-full text-center py-10">
                            Produk terlaris belum tersedia.
                        </p>
                    @endforelse

                </div>

            </section>

            {{-- BANNER PENAWARAN KHUSUS (Thematic) - RE-STYLED --}}
            {{-- SECTION: KATEGORI STRATEGIS (Terlaris, Terbaru, Stok Hampir Habis) --}}
            <section class="mb-12">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- 1. TERLARIS -->
                    <div
                        class="group bg-gradient-to-br from-red-50 to-white border border-red-100 rounded-2xl p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">

                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="w-12 h-12 flex items-center justify-center rounded-xl bg-red-100 text-red-600 text-xl shadow-sm">
                                🔥
                            </div>
                            <span class="text-xs font-semibold text-red-600 bg-red-100 px-2 py-1 rounded-full">
                                Trending
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Produk Terlaris
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Produk paling diminati dan banyak dibeli pelanggan.
                            </p>
                        </div>

                        <a href="/product?sort=terlaris"
                            class="mt-5 inline-flex items-center justify-between text-sm font-semibold text-red-600 hover:text-red-700 transition">
                            Lihat Produk
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </a>
                    </div>


                    <!-- 2. TERBARU -->
                    <div
                        class="group bg-gradient-to-br from-red-50 via-white to-red-50 border border-red-100 rounded-2xl p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">

                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="w-12 h-12 flex items-center justify-center rounded-xl bg-red-100 text-red-600 text-xl shadow-sm">
                                ✨
                            </div>
                            <span class="text-xs font-semibold text-red-600 bg-red-100 px-2 py-1 rounded-full">
                                Baru
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Produk Terbaru
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Stok terbaru dengan kualitas terbaik langsung dari gudang.
                            </p>
                        </div>

                        <a href="/product?sort=terbaru"
                            class="mt-5 inline-flex items-center justify-between text-sm font-semibold text-red-600 hover:text-red-700 transition">
                            Cek Sekarang
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </a>
                    </div>


                    <!-- 3. STOK MENIPIS -->
                    <div
                        class="group bg-gradient-to-br from-rose-50 to-red-50 border border-rose-100 rounded-2xl p-6 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between">

                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="w-12 h-12 flex items-center justify-center rounded-xl bg-rose-100 text-red-600 text-xl shadow-sm">
                                ⏳
                            </div>
                            <span
                                class="text-xs font-semibold text-red-600 bg-rose-100 px-2 py-1 rounded-full animate-pulse">
                                Hampir Habis
                            </span>
                        </div>

                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Stok Menipis
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Segera pesan sebelum kehabisan stok.
                            </p>
                        </div>

                        <a href="/product?filter=low_stock"
                            class="mt-5 inline-flex items-center justify-between text-sm font-semibold text-red-600 hover:text-red-700 transition">
                            Borong Sekarang
                            <span class="group-hover:translate-x-1 transition">→</span>
                        </a>
                    </div>

                </div>
            </section>

        </main>

        <x-footer />
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const slidesContainer = document.getElementById('slides-container');
            const indicatorsContainer = document.getElementById('carousel-indicators');
            const slides = slidesContainer.children;
            const totalSlides = slides.length;
            let currentSlide = 0;
            let slideInterval;

            for (let i = 0; i < totalSlides; i++) {
                const indicator = document.createElement('button');
                // Indikator default
                indicator.classList.add('w-2.5', 'h-2.5', 'rounded-full', 'bg-white', 'bg-opacity-50', 'hover:bg-opacity-100', 'transition', 'duration-300');
                if (i === 0) {
                    // Indikator aktif (pill shape)
                    indicator.classList.add('!bg-opacity-100', 'w-6');
                }
                indicator.dataset.index = i;
                indicator.addEventListener('click', () => {
                    goToSlide(i);
                    resetInterval();
                });
                indicatorsContainer.appendChild(indicator);
            }

            const indicators = indicatorsContainer.children;

            function goToSlide(index) {
                currentSlide = index;
                const offset = -index * 100;
                slidesContainer.style.transform = `translateX(${offset}%)`;
                updateIndicators();
            }

            function updateIndicators() {
                Array.from(indicators).forEach((indicator, i) => {
                    // Reset
                    indicator.classList.remove('!bg-opacity-100', 'w-6');
                    indicator.classList.add('bg-opacity-50', 'w-2.5');

                    // Activate
                    if (i === currentSlide) {
                        indicator.classList.add('!bg-opacity-100', 'w-6');
                    }
                });
            }

            function startInterval() {
                slideInterval = setInterval(() => {
                    currentSlide = (currentSlide + 1) % totalSlides;
                    goToSlide(currentSlide);
                }, 5000);
            }

            function resetInterval() {
                clearInterval(slideInterval);
                startInterval();
            }

            startInterval();
        });
    </script>
@endsection

@push('styles')
    <style>
        .custom-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .custom-scrollbar::-webkit-scrollbar {
            display: none;
        }

        #slides-container>div {
            height: 100%;
        }

        #slides-container {
            transition-property: transform;
        }
    </style>
@endpush