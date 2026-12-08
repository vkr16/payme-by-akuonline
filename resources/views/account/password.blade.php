@extends('layouts.shell')

@section('title', 'Ubah Kata Sandi - PayMe')
@section('page_title', 'Ubah Kata Sandi')
@section('back', route('account.show'))
@section('hide_tabbar', true)

@section('content')
<div class="lg:py-4 flex justify-center">
    <div class="w-full max-w-md">
        <div class="hidden lg:block mb-4">
            <a href="{{ route('account.show') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-emerald-800 transition-colors">
                <i class="fa-light fa-arrow-left text-xs"></i>
                <span>Kembali ke Akun</span>
            </a>
        </div>
        <div class="card-solid rounded-2xl p-6 sm:p-8 relative">

            <div class="mb-6">
                <h1 class="hidden lg:block text-2xl font-extrabold text-zinc-900 tracking-tight">Ubah Kata Sandi</h1>
                <p class="text-xs sm:text-sm text-zinc-500 lg:mt-1">
                    Setelah diubah, semua perangkat lain akan dikeluarkan dari akun Anda.
                </p>
            </div>

            <form action="{{ route('account.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1.5">
                    <label for="current_password" class="block text-xs font-bold text-zinc-700">
                        Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-zinc-400 pointer-events-none text-xs">
                            <i class="fa-light fa-lock-keyhole"></i>
                        </span>
                        <input type="password" id="current_password" name="current_password" required minlength="8" autocomplete="current-password" placeholder="••••••••" class="pw-input touch-target w-full pl-9 pr-10 py-2.5 text-xs sm:text-sm bg-white border @error('current_password') border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 @else border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10 @enderror rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-400 transition-colors">
                        <button type="button" class="pw-toggle touch-target absolute right-2.5 w-7 h-7 flex items-center justify-center text-zinc-400 hover:text-zinc-700 transition-colors" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="fa-light fa-eye text-xs"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <i class="fa-light fa-circle-exclamation"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-bold text-zinc-700">
                        Kata Sandi Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-zinc-400 pointer-events-none text-xs">
                            <i class="fa-light fa-lock-keyhole"></i>
                        </span>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••" class="pw-input touch-target w-full pl-9 pr-10 py-2.5 text-xs sm:text-sm bg-white border @error('password') border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 @else border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10 @enderror rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-400 transition-colors">
                        <button type="button" class="pw-toggle touch-target absolute right-2.5 w-7 h-7 flex items-center justify-center text-zinc-400 hover:text-zinc-700 transition-colors" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="fa-light fa-eye text-xs"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <i class="fa-light fa-circle-exclamation"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-xs font-bold text-zinc-700">
                        Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-zinc-400 pointer-events-none text-xs">
                            <i class="fa-light fa-lock-keyhole"></i>
                        </span>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="••••••••" class="pw-input touch-target w-full pl-9 pr-10 py-2.5 text-xs sm:text-sm bg-white border @error('password_confirmation') border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 @else border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10 @enderror rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-400 transition-colors">
                        <button type="button" class="pw-toggle touch-target absolute right-2.5 w-7 h-7 flex items-center justify-center text-zinc-400 hover:text-zinc-700 transition-colors" title="Lihat/Sembunyikan Kata Sandi">
                            <i class="fa-light fa-eye text-xs"></i>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <i class="fa-light fa-circle-exclamation"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <button type="submit" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-semibold text-xs sm:text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all mt-2">
                    <span>Simpan Kata Sandi</span>
                    <i class="fa-light fa-check text-xs"></i>
                </button>
            </form>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.pw-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = btn.parentElement.querySelector('.pw-input');
                const icon = btn.querySelector('i');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.className = show ? 'fa-light fa-eye-slash text-xs' : 'fa-light fa-eye text-xs';
            });
        });
    });
</script>
@endpush
