@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - PayMe')
@section('meta_description', 'Buat kata sandi baru untuk akun PayMe Anda.')

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-6 sm:py-10">
    <div class="w-full max-w-md">
        <div class="card-solid rounded-2xl p-6 sm:p-8 bg-white border border-zinc-200/90 shadow-sm relative">

            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200/60 mb-3 shadow-2xs">
                    <i class="fa-light fa-lock-keyhole text-xl"></i>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-zinc-900 tracking-tight">Buat Kata Sandi Baru</h1>
                <p class="text-xs sm:text-sm text-zinc-500 mt-1">Minimal 8 karakter.</p>
            </div>

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-zinc-700">
                        Alamat Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" inputmode="email" class="touch-target w-full px-3.5 py-2.5 text-xs sm:text-sm bg-white border @error('email') border-rose-400 @else border-zinc-300 @enderror rounded-xl focus:outline-none focus:ring-2 focus:border-emerald-700 focus:ring-emerald-700/10 text-zinc-900 transition-colors">
                    @error('email')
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
                    <span>Simpan Kata Sandi Baru</span>
                    <i class="fa-light fa-check text-xs"></i>
                </button>
            </form>

            <div class="pt-6 mt-6 border-t border-zinc-100 text-center text-xs text-zinc-600">
                Tautan kedaluwarsa?
                <a href="{{ route('password.request') }}" class="font-bold text-emerald-800 hover:text-emerald-950 transition-colors ml-1">Minta tautan baru</a>
            </div>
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
