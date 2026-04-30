<header id="main-navbar" class="py-3 px-6 lg:px-10 bg-gradient-to-r from-red-900 via-red-800 to-red-950 shadow-2xl sticky top-0 z-50 rounded-b-[2rem]">
    <div class="flex justify-between items-center w-full max-w-7xl mx-auto">

        {{-- Page Title & Hamburger Menu --}}
        <div class="flex items-center space-x-3">
            {{-- Hamburger Button (Mobile Only) --}}
            <button @click="sidebarOpen = !sidebarOpen" class="md:hidden text-white hover:text-red-200 focus:outline-none p-1">
                <i class="fa-solid fa-bars text-2xl"></i>
            </button>
            <div class="h-8 w-1 bg-red-400 rounded-full hidden md:block"></div>
            <h1 class="text-xl md:text-2xl font-extrabold text-white tracking-tight uppercase">
                @yield('page-title', 'Dashboard')
            </h1>
        </div>

        <div class="flex items-center space-x-3 md:space-x-6">
            {{-- User Profile Card / Dropdown Menu --}}
            <div class="relative" x-data="{ profileOpen: false }">
                <button @click="profileOpen = !profileOpen" 
                        class="flex items-center p-1.5 pr-5 bg-white/10 backdrop-blur-md rounded-2xl border border-white/20 shadow-lg transition-all hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/50">
                    <div class="w-9 h-9 bg-gradient-to-tr from-white to-red-100 text-red-800 flex items-center justify-center rounded-xl text-lg font-bold shadow-md mr-3">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>

                    <div class="flex flex-col text-left hidden sm:flex">
                        @php
                            $adminUser = Auth::guard('web')->user();
                            $adminName = $adminUser->nama_lengkap ?? $adminUser->name ?? $adminUser->username ?? 'Admin E-Commerce';
                        @endphp
                        <span class="font-bold text-white text-xs leading-none uppercase tracking-wide">{{ $adminName }}</span>
                        <span class="text-red-300 text-[10px] font-medium mt-1 flex items-center">
                            <span class="w-1.5 h-1.5 bg-green-400 rounded-full animate-pulse mr-1.5"></span>
                            Super Admin
                        </span>
                    </div>
                </button>

                <!-- Dropdown -->
                <div x-show="profileOpen" 
                     @click.away="profileOpen = false"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 transform scale-95 -translate-y-2"
                     x-transition:enter-end="opacity-100 transform scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 transform scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 transform scale-95 -translate-y-2"
                     class="absolute right-0 mt-3 w-56 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50"
                     style="display: none;">
                     
                    <!-- Menu Ganti Password -->
                    <a href="{{ route('admin.change-password') }}" class="flex items-center px-5 py-3 text-sm text-gray-700 hover:bg-red-50 hover:text-red-800 transition-colors">
                        <i class="fa-solid fa-key w-5 text-center mr-3 text-red-800/60"></i>
                        <span class="font-semibold text-gray-800">Ganti Password</span>
                    </a>
                    
                    <hr class="my-1 border-gray-100">

                    <!-- Logout dengan SweetAlert -->
                    <form action="{{ route('admin.logout') }}" method="POST" id="logout-form">
                        @csrf 
                        <button type="button" onclick="confirmLogout(event)"
                            class="w-full flex items-center px-5 py-3 text-sm text-gray-700 hover:bg-red-50 hover:text-red-800 transition-colors text-left">
                            <i class="fa-solid fa-right-from-bracket w-5 text-center mr-3 text-red-800/60"></i>
                            <span class="font-semibold text-gray-800">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
function confirmLogout(event) {
    event.preventDefault();
    if(typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Keluar dari Sistem?',
            text: "Anda akan diminta login ulang jika ingin masuk kembali.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#991b1b', // red-800
            cancelButtonColor: '#6b7280', // gray-500
            confirmButtonText: 'Ya, Logout!',
            cancelButtonText: 'Batal',
            backdrop: `rgba(0,0,0,0.4)`
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('logout-form').submit();
            }
        });
    } else {
        if(confirm('Apakah Anda yakin ingin logout?')){
            document.getElementById('logout-form').submit();
        }
    }
}
</script>