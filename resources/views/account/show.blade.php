@extends('layouts.shell')

@section('title', 'Akun - PayMe')
@section('page_title', 'Akun')

@section('content')
<div class="stagger max-w-xl lg:max-w-4xl mx-auto">

    <div class="mb-4 lg:mb-6"><x-verify-email-alert /></div>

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

    <!-- Profile -->
    <section class="space-y-2">
        <h2 class="px-1 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Profil</h2>
        <button type="button" data-sheet-open="editNameSheet" class="shell-row w-full text-left">
            <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-user"></i></span>
            <span class="flex-1 min-w-0">
                <span class="block text-xs text-zinc-500">Nama</span>
                <span class="block text-sm font-bold text-zinc-900 truncate">{{ auth()->user()->name }}</span>
            </span>
            <i class="fa-light fa-pen text-xs text-zinc-300"></i>
        </button>
        <button type="button" data-sheet-open="editEmailSheet" class="shell-row w-full text-left">
            <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-envelope"></i></span>
            <span class="flex-1 min-w-0">
                <span class="flex items-center gap-1.5 text-xs text-zinc-500">
                    <span>Email</span>
                    @if(auth()->user()->hasVerifiedEmail())
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700"><i class="fa-light fa-circle-check"></i>Terverifikasi</span>
                    @else
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700"><i class="fa-light fa-circle-exclamation"></i>Belum diverifikasi</span>
                    @endif
                </span>
                <span class="block text-sm font-bold text-zinc-900 truncate">{{ auth()->user()->email }}</span>
            </span>
            <i class="fa-light fa-pen text-xs text-zinc-300"></i>
        </button>
    </section>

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

{{-- Edit name --}}
<x-shell.sheet id="editNameSheet" title="Ubah Nama">
    <form action="{{ route('account.name.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="space-y-1.5">
            <label for="profile_name" class="block text-xs font-bold text-zinc-700">Nama <span class="text-rose-500">*</span></label>
            <input type="text" id="profile_name" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" autocomplete="name" class="touch-target w-full px-3.5 py-2.5 text-base lg:text-sm bg-white border border-zinc-300 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10 rounded-xl focus:outline-none text-zinc-900 placeholder:text-zinc-400 transition-colors">
            @error('name', 'name')
                <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
            @enderror
            <p class="text-[11px] text-zinc-400">Nama ini tampil di tagihan dan kumpul dana yang kamu buat.</p>
        </div>
        <button type="submit" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all">
            <span>Simpan Nama</span>
            <i class="fa-light fa-check text-xs"></i>
        </button>
    </form>
</x-shell.sheet>

{{-- Edit email (needs current password) --}}
<x-shell.sheet id="editEmailSheet" title="Ubah Email">
    <form action="{{ route('account.email.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="space-y-1.5">
            <label for="profile_email" class="block text-xs font-bold text-zinc-700">Email Baru <span class="text-rose-500">*</span></label>
            <input type="email" id="profile_email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" inputmode="email" placeholder="nama@contoh.com" class="touch-target w-full px-3.5 py-2.5 text-base lg:text-sm bg-white border border-zinc-300 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10 rounded-xl focus:outline-none text-zinc-900 placeholder:text-zinc-400 transition-colors">
            @error('email', 'email')
                <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
            @enderror
        </div>
        <div class="space-y-1.5">
            <label for="profile_email_password" class="block text-xs font-bold text-zinc-700">Kata Sandi Saat Ini <span class="text-rose-500">*</span></label>
            <input type="password" id="profile_email_password" name="current_password" required autocomplete="current-password" placeholder="••••••••" class="touch-target w-full px-3.5 py-2.5 text-base lg:text-sm bg-white border border-zinc-300 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10 rounded-xl focus:outline-none text-zinc-900 placeholder:text-zinc-400 transition-colors">
            @error('current_password', 'email')
                <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
            @enderror
            <p class="text-[11px] text-zinc-400">Demi keamanan, kami minta kata sandi. Pemberitahuan dikirim ke email lama.</p>
        </div>
        <button type="submit" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all">
            <span>Simpan Email</span>
            <i class="fa-light fa-check text-xs"></i>
        </button>
    </form>
</x-shell.sheet>
@endsection

@push('scripts')
<script>
    // Re-open the sheet that has validation errors.
    document.addEventListener('DOMContentLoaded', function () {
        const target = @json($errors->email->any() ? 'editEmailSheet' : ($errors->name->any() ? 'editNameSheet' : null));
        if (!target) return;
        const opener = document.createElement('button');
        opener.type = 'button';
        opener.dataset.sheetOpen = target;
        document.body.appendChild(opener);
        opener.click();
        opener.remove();
    });
</script>
@endpush
