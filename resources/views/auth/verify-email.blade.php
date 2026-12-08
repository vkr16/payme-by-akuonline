@extends('layouts.app')

@section('title', 'Verifikasi Email - PayMe')

@section('content')
<div class="min-h-[calc(100vh-16rem)] flex items-center justify-center py-6 sm:py-10">
    <div class="w-full max-w-md">
        <div class="card-solid rounded-2xl p-6 sm:p-8 text-center space-y-5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200/60">
                <i class="fa-light fa-envelope-circle-check text-2xl"></i>
            </div>
            <div class="space-y-2">
                <h1 class="text-xl sm:text-2xl font-black text-zinc-900 tracking-tight">Verifikasi Email Kamu</h1>
                <p class="text-sm text-zinc-500 leading-relaxed">
                    Kami mengirim tautan verifikasi ke
                    <strong class="text-zinc-800 break-all">{{ auth()->user()->email }}</strong>.
                    Buka emailnya dan ketuk tautan di dalamnya untuk mulai memakai PayMe.
                </p>
            </div>

            <form action="{{ route('verification.send') }}" method="POST">
                @csrf
                <button type="submit" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-light fa-paper-plane text-xs"></i>
                    <span>Kirim Ulang Email</span>
                </button>
            </form>

            <p class="text-xs text-zinc-400">Tidak ketemu? Cek folder spam, atau salah alamat? <a href="{{ route('account.show') }}" class="font-semibold text-emerald-800 hover:underline">Ubah email</a>.</p>

            <form action="{{ route('logout') }}" method="POST" data-manual-loading>
                @csrf
                <button type="submit" class="text-xs font-semibold text-zinc-500 hover:text-rose-700 cursor-pointer">Keluar</button>
            </form>
        </div>
    </div>
</div>
@endsection
