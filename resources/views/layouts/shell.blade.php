<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
@include('partials.head')
    <script>try{if(localStorage.getItem('payme_sidebar')==='collapsed')document.documentElement.dataset.sidebar='collapsed'}catch(e){}</script>

    {{-- Cross-document page transitions: navigation chrome persists, content cross-fades --}}
    <style>
        @media (prefers-reduced-motion: no-preference) {
            @view-transition { navigation: auto; }
            .shell-sidebar { view-transition-name: shell-sidebar; }
            .shell-bottom-nav { view-transition-name: shell-bottom-nav; }
            .shell-topbar { view-transition-name: shell-topbar; }
            ::view-transition-old(root) { animation: 120ms ease-out both shellFadeOut; }
            ::view-transition-new(root) { animation: 220ms var(--ease-out-soft) both shellFadeIn; }
            @keyframes shellFadeOut { to { opacity: 0; } }
            @keyframes shellFadeIn { from { opacity: 0; transform: translateY(4px); } }
        }
    </style>

    @yield('styles')
    @stack('styles')
</head>
@php
    $user = auth()->user();
    $nav = [
        ['key' => 'home', 'label' => 'Beranda', 'icon' => 'grid-2', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard', 'bills.create', 'pools.create')],
        ['key' => 'methods', 'label' => 'Rekening', 'icon' => 'building-columns', 'href' => route('payment_methods.index'), 'active' => request()->routeIs('payment_methods.*')],
        ['key' => 'qr', 'label' => 'QR Instant', 'icon' => 'bolt', 'href' => route('instant_qr.index'), 'active' => request()->routeIs('instant_qr.*')],
        ['key' => 'account', 'label' => 'Akun', 'icon' => 'user', 'href' => route('account.show'), 'active' => request()->routeIs('account.*')],
    ];
    $createActive = false;
@endphp
<body data-shell class="bg-canvas text-zinc-900 font-sans min-h-dvh antialiased selection:bg-emerald-700 selection:text-white">

    <div id="shellProgress" class="shell-progress" aria-hidden="true"></div>

    {{-- ===== Desktop sidebar ===== --}}
    <aside class="shell-sidebar hidden lg:flex fixed inset-y-0 left-0 w-[var(--sidebar-w)] flex-col bg-white/90 backdrop-blur border-r border-zinc-200/80 z-40">
        <div class="h-16 px-4 flex items-center gap-2 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0" title="PayMe">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-emerald-800 text-white flex items-center justify-center ring-1 ring-inset ring-white/15">
                    <i class="fa-light fa-qrcode text-base"></i>
                </span>
                <span class="shell-label flex flex-col leading-none min-w-0">
                    <span class="font-bold text-zinc-900 text-base tracking-tight">PayMe</span>
                    <span class="text-xs text-zinc-500 font-medium mt-0.5">by AkuOnline</span>
                </span>
            </a>
            @unless (app()->isProduction())
                <span class="shell-label ml-auto inline-flex items-center px-1.5 py-0.5 rounded-lg text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-300/80" title="Environment: {{ app()->environment() }}">{{ app()->environment() }}</span>
            @endunless
        </div>

        <div class="px-3 pb-3 pt-1">
            <button type="button" data-sheet-open="createSheet" title="Buat Baru" class="shell-create touch-target w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl btn-primary font-semibold text-sm">
                <i class="fa-solid fa-plus text-xs"></i>
                <span class="shell-label">Buat Baru</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-1 space-y-5" aria-label="Navigasi utama">
            <div class="space-y-1">
                <p class="shell-label px-3 pb-1 text-xs font-bold text-zinc-500">Menu</p>
                @foreach ($nav as $item)
                    @continue($item['key'] === 'account')
                    <a href="{{ $item['href'] }}" title="{{ $item['label'] }}" @if($item['active']) aria-current="page" @endif
                       class="shell-nav-link {{ $item['active'] ? 'is-active' : '' }}">
                        <i class="fa-{{ $item['active'] ? 'solid' : 'light' }} fa-{{ $item['icon'] }} w-5 text-center"></i>
                        <span class="shell-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
            <div class="space-y-1">
                <p class="shell-label px-3 pb-1 text-xs font-bold text-zinc-500">Akun</p>
                <a href="{{ route('account.show') }}" title="Akun" class="shell-nav-link {{ request()->routeIs('account.*') ? 'is-active' : '' }}">
                    <i class="fa-{{ request()->routeIs('account.*') ? 'solid' : 'light' }} fa-user w-5 text-center"></i>
                    <span class="shell-label">Akun</span>
                </a>
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" title="Admin Control Center" class="shell-nav-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}">
                        <i class="fa-{{ request()->routeIs('admin.*') ? 'solid' : 'light' }} fa-shield-halved w-5 text-center text-amber-600"></i>
                        <span class="shell-label">Admin</span>
                    </a>
                @endif
            </div>
        </nav>

        <div class="p-3 border-t border-zinc-200/80 shrink-0 space-y-1">
            <button type="button" data-open-buy-coffee title="Traktir Kopi Mas Dev" class="shell-nav-link hover:!text-amber-800 hover:!bg-amber-50">
                <i class="fa-light fa-mug-hot w-5 text-center text-amber-600"></i>
                <span class="shell-label">Traktir Kopi Mas Dev</span>
            </button>
            <a href="{{ route('account.show') }}" title="{{ $user->name }}" class="shell-usercard flex items-center gap-3 px-2 py-2 rounded-xl hover:bg-zinc-100 transition-colors">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center font-bold text-sm">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <span class="shell-label min-w-0 flex-1">
                    <span class="block text-sm font-bold text-zinc-900 truncate">{{ $user->name }}</span>
                    <span class="block text-xs text-zinc-500 truncate">{{ $user->email }}</span>
                </span>
            </a>
            <div class="flex items-center gap-1">
                <form action="{{ route('logout') }}" method="POST" class="flex-1 min-w-0" data-manual-loading>
                    @csrf
                    <button type="submit" title="Keluar" class="shell-nav-link w-full hover:!text-rose-700 hover:!bg-rose-50">
                        <i class="fa-light fa-arrow-right-from-bracket w-5 text-center"></i>
                        <span class="shell-label">Keluar</span>
                    </button>
                </form>
                <button type="button" data-sidebar-toggle title="Ciutkan / lebarkan menu" aria-label="Ciutkan atau lebarkan menu" class="shell-collapse w-10 h-10 shrink-0 rounded-xl inline-flex items-center justify-center text-zinc-500 hover:text-zinc-800 hover:bg-zinc-100 transition-colors">
                    <i class="fa-light fa-angles-left transition-transform"></i>
                </button>
            </div>
        </div>
    </aside>

    {{-- ===== Mobile top bar ===== --}}
    <header class="shell-topbar lg:hidden sticky top-0 z-40 glass-header pt-[env(safe-area-inset-top)]">
        <div class="h-14 px-2 flex items-center gap-1">
            @hasSection('back')
                <a href="@yield('back')" data-back class="touch-target w-11 h-11 -ml-0 inline-flex items-center justify-center rounded-full text-zinc-700 active:bg-zinc-200/70" aria-label="Kembali">
                    <i class="fa-light fa-chevron-left text-lg"></i>
                </a>
            @else
                <a href="{{ route('dashboard') }}" class="w-11 h-11 inline-flex items-center justify-center" aria-label="PayMe">
                    <span class="w-8 h-8 rounded-lg bg-emerald-800 text-white flex items-center justify-center">
                        <i class="fa-light fa-qrcode text-sm"></i>
                    </span>
                </a>
            @endif
            @php $barTag = View::hasSection('has_mobile_heading') ? 'p' : 'h1'; @endphp
            <{{ $barTag }} class="flex-1 min-w-0 truncate text-base font-extrabold tracking-tight text-zinc-900">@yield('page_title', 'PayMe')</{{ $barTag }}>
            @unless (app()->isProduction())
                <span class="inline-flex items-center px-1.5 py-0.5 rounded-lg text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-300/80">{{ app()->environment() }}</span>
            @endunless
            @yield('page_actions')
        </div>
    </header>

    {{-- ===== Content ===== --}}
    <div class="shell-content lg:pl-[var(--sidebar-w)] min-h-dvh flex flex-col">
        <main class="shell-main flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 lg:pt-8 @hasSection('hide_tabbar') pb-[calc(7rem+env(safe-area-inset-bottom))] @else pb-[calc(6rem+env(safe-area-inset-bottom))] @endif lg:pb-12">
            @yield('content')
        </main>
    </div>

    {{-- ===== Mobile bottom tab bar ===== --}}
    @if(! View::hasSection('hide_tabbar'))
    <nav class="shell-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/92 backdrop-blur-xl border-t border-zinc-200/80 pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
        <div class="grid grid-cols-5 items-end h-16 max-w-xl mx-auto">
            @foreach (array_slice($nav, 0, 2) as $item)
                <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif class="shell-tab {{ $item['active'] ? 'is-active' : '' }}">
                    <i class="fa-{{ $item['active'] ? 'solid' : 'light' }} fa-{{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach

            <div class="flex justify-center">
                <button type="button" data-sheet-open="createSheet" class="shell-fab" aria-label="Buat baru">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>

            @foreach (array_slice($nav, 2) as $item)
                <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif class="shell-tab {{ $item['active'] ? 'is-active' : '' }}">
                    <i class="fa-{{ $item['active'] ? 'solid' : 'light' }} fa-{{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    @endif

    {{-- ===== Create sheet ===== --}}
    <x-shell.sheet id="createSheet" title="Buat baru">
        <div class="space-y-2">
            <a href="{{ route('bills.create') }}" class="shell-row">
                <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-receipt"></i></span>
                <span class="flex-1 min-w-0">
                    <span class="block text-sm font-bold text-zinc-900">Patungan</span>
                    <span class="block text-xs text-zinc-500">Bagi tagihan dari foto struk atau input manual</span>
                </span>
                <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
            </a>
            <a href="{{ route('pools.create') }}" class="shell-row">
                <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-piggy-bank"></i></span>
                <span class="flex-1 min-w-0">
                    <span class="block text-sm font-bold text-zinc-900">Kumpul Dana</span>
                    <span class="block text-xs text-zinc-500">Kado, iuran, arisan, atau sewa bersama</span>
                </span>
                <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
            </a>
            <a href="{{ route('instant_qr.index') }}" class="shell-row">
                <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-bolt"></i></span>
                <span class="flex-1 min-w-0">
                    <span class="block text-sm font-bold text-zinc-900">QR Instant</span>
                    <span class="block text-xs text-zinc-500">QRIS dinamis ber-nominal tanpa tagihan</span>
                </span>
                <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
            </a>
        </div>
    </x-shell.sheet>

    @include('partials.ui-feedback')

    <script>
        @if(session('success')) window.Notiflix && Notiflix.Notify.success(@json(session('success'))); @endif
        @if(session('error')) window.Notiflix && Notiflix.Notify.failure(@json(session('error'))); @endif
    </script>

    @include('partials.buy-coffee-modal')

    @yield('scripts')
    @stack('scripts')
</body>
</html>
