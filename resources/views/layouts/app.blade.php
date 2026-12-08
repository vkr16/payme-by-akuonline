<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
@include('partials.head')

    @yield('styles')
    @stack('styles')
</head>
<body class="bg-canvas text-zinc-900 font-sans min-h-screen flex flex-col antialiased selection:bg-emerald-700 selection:text-white">

    <!-- Selective Glass Header (Modern iOS/macOS feel with clean border) -->
    <header class="glass-header sticky top-0 z-40 transition-colors">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand Logo & Name -->
                <div class="flex items-center gap-3">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 group">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-600 to-emerald-900 text-white flex items-center justify-center shadow-sm ring-1 ring-inset ring-white/15 transition-transform duration-200 group-hover:scale-105 group-hover:-rotate-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 12v4a1 1 0 0 1-1 1h-4"/>
                                <path d="M17 3h2a2 2 0 0 1 2 2v2"/>
                                <path d="M17 8V7"/>
                                <path d="M21 17v2a2 2 0 0 1-2 2h-2"/>
                                <path d="M3 7V5a2 2 0 0 1 2-2h2"/>
                                <path d="M7 17h.01"/>
                                <path d="M7 21H5a2 2 0 0 1-2-2v-2"/>
                                <rect x="7" y="7" width="5" height="5" rx="1"/>
                            </svg>
                        </div>
                        <div class="flex flex-col leading-none">
                            <span class="font-bold text-zinc-900 text-base tracking-tight">PayMe</span>
                            <span class="text-[10px] text-zinc-400 font-medium mt-0.5">by AkuOnline</span>
                        </div>
                    </a>

                    @unless (app()->isProduction())
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-300/80 shadow-2xs select-none" title="Environment: {{ app()->environment() }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>{{ app()->environment() }}</span>
                        </span>
                    @endunless
                </div>

                <!-- Navigation Actions (Dynamic Auth / Guest) -->
                <nav class="flex items-center gap-1 sm:gap-2">
                    @auth
                        {{-- <a href="{{ route('instant_qr.index') }}" class="touch-target inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold {{ request()->routeIs('instant_qr.*') ? 'text-emerald-800 bg-emerald-50' : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100/70' }} rounded-lg transition-colors" title="QR Instant">
                            <i class="fa-light fa-bolt text-xs text-amber-500"></i>
                            <span>QR Instant</span>
                        </a> --}}

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="touch-target inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold {{ request()->routeIs('admin.*') ? 'text-amber-800 bg-amber-50 border border-amber-200/80' : 'text-amber-700 hover:text-amber-900 hover:bg-amber-50/70' }} rounded-lg transition-colors" title="Admin Control Center">
                                <i class="fa-solid fa-shield-halved text-xs text-amber-600"></i>
                                <span>Admin</span>
                            </a>
                        @endif

                        <a href="{{ route('dashboard') }}" class="touch-target inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold {{ request()->routeIs('dashboard') ? 'text-emerald-800 bg-emerald-50' : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100/70' }} rounded-lg transition-colors" title="Dashboard">
                            <i class="fa-light fa-grid-2 text-xs"></i>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('account.password.edit') }}" class="touch-target inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold {{ request()->routeIs('account.password.*') ? 'text-emerald-800 bg-emerald-50' : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100/70' }} rounded-lg transition-colors" title="Ubah Kata Sandi">
                            <i class="fa-light fa-key text-xs"></i>
                            <span class="hidden sm:inline">Kata Sandi</span>
                        </a>

                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="touch-target inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold text-zinc-500 hover:text-rose-700 hover:bg-rose-50/70 rounded-lg transition-colors cursor-pointer" title="Keluar dari akun">
                                <i class="fa-light fa-arrow-right-from-bracket text-xs"></i>
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="touch-target inline-flex items-center px-3 py-1.5 sm:px-3.5 sm:py-2 text-xs sm:text-sm font-semibold {{ request()->routeIs('login') ? 'text-emerald-800 bg-emerald-50' : 'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100/70' }} rounded-lg transition-colors">
                            Masuk
                        </a>

                        <a href="{{ route('register') }}" class="touch-target inline-flex items-center gap-1 px-3 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-semibold rounded-lg btn-primary transition-all">
                            <span>Daftar</span>
                        </a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-grow w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <!-- Flash Alert Messages -->
        @if(session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200/80 text-emerald-900 flex items-start gap-3 shadow-xs">
                <i class="fa-light fa-circle-check text-emerald-600 text-base mt-0.5 flex-shrink-0"></i>
                <div class="text-sm font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-rose-50/80 border border-rose-200/80 text-rose-900 flex items-start gap-3 shadow-xs">
                <i class="fa-light fa-circle-exclamation text-rose-600 text-base mt-0.5 flex-shrink-0"></i>
                <div class="text-sm font-medium">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Minimalist, Grounded Footer -->
    <footer class="mt-auto border-t border-zinc-200/70 bg-white/80 backdrop-blur py-8 text-xs text-zinc-500">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <span class="font-bold text-zinc-800">PayMe</span>
                <span>&bull;</span>
                <span>Split Bill Lebih Adil, Bayar Pakai QRIS Lebih Praktis</span>
            </div>
            <div class="flex items-center gap-3 text-zinc-400">
                <a href="#traktir-kopi" data-open-buy-coffee class="inline-flex items-center gap-1.5 text-zinc-600 hover:text-amber-700 transition-colors font-medium cursor-pointer">
                    <i class="fa-light fa-mug-hot text-amber-600 text-xs"></i>
                    <span>Traktir Kopi Mas Dev</span>
                </a>
                <span>&bull;</span>
                <span>&copy; {{ date('Y') }} AkuOnline. All rights reserved.</span>
            </div>
        </div>
    </footer>

@include('partials.notiflix')

    @include('partials.buy-coffee-modal')

    @yield('scripts')
    @stack('scripts')
</body>
</html>
