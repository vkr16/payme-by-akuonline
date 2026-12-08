@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - PayMe')
@section('meta_description', 'Atur ulang kata sandi akun PayMe Anda melalui email.')

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-6 sm:py-10">
    <div class="w-full max-w-md">
        <div class="card-solid rounded-2xl p-6 sm:p-8 bg-white border border-zinc-200/90 shadow-sm relative">

            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200/60 mb-3 shadow-2xs">
                    <i class="fa-light fa-key text-xl"></i>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-zinc-900 tracking-tight">Lupa Kata Sandi?</h1>
                <p class="text-xs sm:text-sm text-zinc-500 mt-1">
                    Masukkan email akun Anda, kami kirimkan tautan untuk mengatur ulang kata sandi.
                </p>
            </div>

            @if(session('status'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200/70 text-xs text-emerald-900 flex items-start gap-2" role="status">
                    <i class="fa-light fa-circle-check mt-0.5"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-zinc-700">
                        Alamat Email <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3.5 text-zinc-400 pointer-events-none text-xs">
                            <i class="fa-light fa-envelope"></i>
                        </span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email" placeholder="nama@email.com" class="touch-target w-full pl-9 pr-3.5 py-2.5 text-xs sm:text-sm bg-white border @error('email') border-rose-400 focus:border-rose-500 focus:ring-rose-500/20 @else border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10 @enderror rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-400 transition-colors">
                    </div>
                    @error('email')
                        <p class="text-[11px] text-rose-600 font-medium flex items-center gap-1 mt-1">
                            <i class="fa-light fa-circle-exclamation"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <button type="submit" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-semibold text-xs sm:text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all mt-2">
                    <span>Kirim Tautan Reset</span>
                    <i class="fa-light fa-paper-plane text-xs"></i>
                </button>
            </form>

            <div class="pt-6 mt-6 border-t border-zinc-100 text-center text-xs text-zinc-600">
                Ingat kata sandi Anda?
                <a href="{{ route('login') }}" class="font-bold text-emerald-800 hover:text-emerald-950 transition-colors ml-1">Kembali masuk</a>
            </div>
        </div>
    </div>
</div>
@endsection
