@extends('layouts.shell')

@section('title', 'Buat Kumpul Dana - PayMe')
@section('page_title', 'Kumpul Dana')
@section('back', route('dashboard'))
@section('hide_tabbar', true)
@section('meta_description', 'Buat link kumpul dana: teman bayar sendiri-sendiri dengan nominal bebas atau tetap, lengkap dengan target dan batas waktu.')

@section('content')
@php
    $field = 'touch-target w-full px-3.5 py-2.5 text-xs sm:text-sm bg-white border border-zinc-300 focus:border-emerald-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-700/10 text-zinc-900 placeholder:text-zinc-400 transition-colors font-medium';
    $mode = old('mode', 'free');
@endphp
<div class="max-w-3xl mx-auto pb-28">

    <div class="mb-4 hidden lg:block">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-emerald-800 transition-colors">
            <i class="fa-light fa-arrow-left text-xs"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    @if($errors->any())
        <div class="mb-4 p-4 rounded-2xl bg-rose-50/80 border border-rose-200/80 text-rose-900 text-xs font-medium space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('pools.store') }}" method="POST" enctype="multipart/form-data" id="createPoolForm" class="space-y-5">
        @csrf

        <!-- 1. Informasi -->
        <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold shadow-2xs">1</span>
                <h2 class="text-sm sm:text-base font-bold text-zinc-900">Informasi Kumpul Dana</h2>
            </div>
            <div>
                <label for="title" class="block text-xs font-bold text-zinc-700 mb-1.5">Judul <span class="text-rose-500">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Kado Ulang Tahun Rina, Sewa Villa Bromo" class="{{ $field }}">
            </div>
            <div>
                <label for="description" class="block text-xs font-bold text-zinc-700 mb-1.5">Keterangan <span class="text-zinc-400 font-medium">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Ceritakan tujuan dan rincian singkat agar teman percaya." class="{{ $field }}">{{ old('description') }}</textarea>
            </div>
        </div>

        <!-- 2. Nominal -->
        <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold shadow-2xs">2</span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-zinc-900">Nominal per Orang</h2>
                    <p class="text-[11px] text-zinc-400">Tentukan berapa yang harus dibayar tiap teman</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-zinc-200 hover:border-emerald-600 bg-white cursor-pointer transition-all has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/30">
                    <input type="radio" name="mode" value="free" {{ $mode === 'free' ? 'checked' : '' }} class="mt-0.5 cursor-pointer accent-emerald-800">
                    <div>
                        <span class="text-xs font-bold text-zinc-900 block">Nominal Bebas</span>
                        <span class="text-[11px] text-zinc-500">Teman isi sendiri, boleh ada minimum.</span>
                    </div>
                </label>
                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-zinc-200 hover:border-emerald-600 bg-white cursor-pointer transition-all has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/30">
                    <input type="radio" name="mode" value="fixed" {{ $mode === 'fixed' ? 'checked' : '' }} class="mt-0.5 cursor-pointer accent-emerald-800">
                    <div>
                        <span class="text-xs font-bold text-zinc-900 block">Nominal Tetap</span>
                        <span class="text-[11px] text-zinc-500">Semua teman bayar jumlah yang sama.</span>
                    </div>
                </label>
            </div>

            <div id="freeFields" class="{{ $mode === 'free' ? '' : 'hidden' }}">
                <label for="min_amount" class="block text-xs font-bold text-zinc-700 mb-1.5">Nominal Minimum <span class="text-zinc-400 font-medium">(opsional, min. Rp 1.000)</span></label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-zinc-400 font-semibold pointer-events-none">Rp</span>
                    <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="min_amount" name="min_amount" value="{{ old('min_amount') }}" placeholder="20.000" class="{{ $field }} pl-9">
                </div>
            </div>

            <div id="fixedFields" class="{{ $mode === 'fixed' ? '' : 'hidden' }}">
                <label for="fixed_amount" class="block text-xs font-bold text-zinc-700 mb-1.5">Nominal per Orang <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-zinc-400 font-semibold pointer-events-none">Rp</span>
                    <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="fixed_amount" name="fixed_amount" value="{{ old('fixed_amount') }}" placeholder="300.000" class="{{ $field }} pl-9">
                </div>
            </div>
        </div>

        <!-- 3. Target & batas waktu -->
        <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold shadow-2xs">3</span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-zinc-900">Target & Batas Waktu</h2>
                    <p class="text-[11px] text-zinc-400">Opsional, kosongkan jika tidak perlu</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="target_amount" class="block text-xs font-bold text-zinc-700 mb-1.5">Target Total</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-zinc-400 font-semibold pointer-events-none">Rp</span>
                        <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="target_amount" name="target_amount" value="{{ old('target_amount') }}" placeholder="3.000.000" class="{{ $field }} pl-9">
                    </div>
                </div>
                <div>
                    <label for="deadline_at" class="block text-xs font-bold text-zinc-700 mb-1.5">Batas Waktu</label>
                    <input type="datetime-local" id="deadline_at" name="deadline_at" value="{{ old('deadline_at') }}" class="{{ $field }}">
                </div>
            </div>
            <label class="flex items-start gap-2 cursor-pointer select-none">
                <input type="hidden" name="auto_close" value="0">
                <input type="checkbox" name="auto_close" value="1" {{ old('auto_close', '1') ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded-lg border-zinc-300 cursor-pointer accent-emerald-800">
                <span class="text-xs text-zinc-600">Tutup otomatis saat target tercapai <span class="text-zinc-400">(dihitung dari pembayaran yang sudah kamu konfirmasi)</span></span>
            </label>
        </div>

        @include('pools.partials.payout-fields', ['qrisStep' => 4, 'bankStep' => 5])

        <!-- Sticky bottom bar -->
        <div class="fixed bottom-0 inset-x-0 lg:left-[var(--sidebar-w)] z-40 bg-white/95 backdrop-blur-md border-t border-zinc-200 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] px-4 sm:px-6 shadow-xl">
            <div class="max-w-3xl mx-auto flex items-center justify-end">
                <button type="submit" class="touch-target px-5 sm:px-6 py-2.5 rounded-xl btn-primary font-bold text-xs sm:text-sm shadow-xs inline-flex items-center gap-2 transition-all cursor-pointer">
                    <span>Buat Link Kumpul Dana</span>
                    <i class="fa-light fa-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </form>
</div>

<canvas id="qrCanvas" class="hidden"></canvas>
@endsection

@push('scripts')
@include('pools.partials.payout-scripts')
@include('pools.partials.rupiah-input')
<script>
    document.querySelectorAll('input[name="mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.getElementById('freeFields').classList.toggle('hidden', this.value !== 'free');
            document.getElementById('fixedFields').classList.toggle('hidden', this.value !== 'fixed');
        });
    });
</script>
@endpush
