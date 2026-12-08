@extends('layouts.shell')

@section('title', 'Akun - PayMe')
@section('page_title', 'Akun')

@section('content')
<div class="stagger max-w-xl lg:max-w-4xl mx-auto">

    <div class="hidden lg:block mb-6">
        <h1 class="text-2xl font-extrabold text-zinc-900 tracking-tight">Akun</h1>
        <p class="text-sm text-zinc-500 mt-1">Kelola profil dan keamanan akunmu.</p>
    </div>

    <div class="space-y-6 lg:space-y-0 lg:grid lg:grid-cols-[17rem_minmax(0,1fr)] lg:gap-6 lg:items-start">

    <!-- Profile card -->
    <div class="card-solid rounded-2xl p-5 flex items-center gap-4 lg:flex-col lg:text-center lg:py-8 lg:sticky lg:top-8">
        <div class="w-16 h-16 lg:w-20 lg:h-20 lg:text-3xl rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center font-extrabold text-2xl shrink-0">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>
        <div class="min-w-0 lg:w-full">
            <div class="font-extrabold text-lg text-zinc-900 truncate">{{ auth()->user()->name }}</div>
            <div class="text-sm text-zinc-500 truncate">{{ auth()->user()->email }}</div>
        </div>
    </div>

    <div class="space-y-6 min-w-0">

    <!-- Security -->
    <section class="space-y-2">
        <h2 class="px-1 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Keamanan</h2>
        <a href="{{ route('account.password.edit') }}" class="shell-row">
            <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-key"></i></span>
            <span class="flex-1 min-w-0">
                <span class="block text-sm font-bold text-zinc-900">Ubah Kata Sandi</span>
                <span class="block text-xs text-zinc-500">Perangkat lain akan otomatis dikeluarkan</span>
            </span>
            <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
        </a>
    </section>

    <!-- More -->
    <section class="space-y-2">
        <h2 class="px-1 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Lainnya</h2>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="shell-row">
                <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-shield-halved"></i></span>
                <span class="flex-1 min-w-0">
                    <span class="block text-sm font-bold text-zinc-900">Admin Control Center</span>
                    <span class="block text-xs text-zinc-500">Pantau pengguna dan aktivitas</span>
                </span>
                <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
            </a>
        @endif
        <button type="button" data-open-buy-coffee class="shell-row">
            <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-mug-hot"></i></span>
            <span class="flex-1 min-w-0">
                <span class="block text-sm font-bold text-zinc-900">Traktir Kopi Mas Dev</span>
                <span class="block text-xs text-zinc-500">Dukung pengembangan PayMe</span>
            </span>
            <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
        </button>
    </section>

    <form action="{{ route('logout') }}" method="POST" data-manual-loading>
        @csrf
        <button type="submit" class="touch-target w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-white border border-rose-200 text-rose-700 font-bold text-sm hover:bg-rose-50 active:scale-[0.99] transition">
            <i class="fa-light fa-arrow-right-from-bracket"></i>
            <span>Keluar</span>
        </button>
    </form>

    <p class="text-center text-[11px] text-zinc-400 pt-2">PayMe by AkuOnline &bull; &copy; {{ date('Y') }}</p>
    </div>
    </div>
</div>
@endsection
