@extends('layouts.shell')

@section('title', 'Buat Kumpul Dana - PayMe')
@section('page_title', 'Kumpul Dana')
@section('back', route('dashboard'))
@section('meta_description', 'Buat link kumpul dana: teman bayar sendiri-sendiri dengan nominal bebas atau tetap, lengkap dengan target dan batas waktu.')

@section('content')
@php
    $mode = old('mode', 'free');
@endphp
<div class="stagger max-w-6xl mx-auto space-y-5 pb-28 xl:pb-12">

    <div class="hidden lg:block">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-emerald-800 transition-colors">
            <i class="fa-light fa-arrow-left text-xs"></i>
            <span>Kembali ke Dashboard</span>
        </a>
        <h1 class="mt-2 text-2xl font-extrabold text-zinc-900 tracking-tight">Buat Kumpul Dana</h1>
        <p class="mt-1 text-sm text-zinc-500">Kado, iuran, arisan, atau sewa bersama. Teman bayar sendiri lewat link.</p>
    </div>

    <x-form.errors />

    <form action="{{ route('pools.store') }}" method="POST" enctype="multipart/form-data" id="createPoolForm" class="space-y-5 xl:space-y-0 xl:grid xl:grid-cols-[minmax(0,1fr)_21rem] xl:gap-6 xl:items-start">
        @csrf

        <div class="space-y-5 min-w-0">

            <x-form.section step="1" title="Informasi Kumpul Dana">
                <div>
                    <label for="title" class="form-label">Judul <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Kado Ulang Tahun Rina, Sewa Villa Bromo" class="form-input @error('title') has-error @enderror">
                    @error('title')
                        <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>
                <div>
                    <label for="description" class="form-label">Keterangan <span class="text-zinc-500 font-medium">(opsional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Ceritakan tujuan dan rincian singkat agar teman percaya." class="form-input @error('description') has-error @enderror">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </x-form.section>

            <x-form.section step="2" title="Nominal per Orang" subtitle="Tentukan berapa yang harus dibayar tiap teman">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <label class="option-card">
                        <input type="radio" name="mode" value="free" {{ $mode === 'free' ? 'checked' : '' }}>
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-zinc-900">Nominal Bebas</span>
                            <span class="block text-xs text-zinc-500 mt-0.5">Teman isi sendiri, boleh ada minimum.</span>
                        </span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="mode" value="fixed" {{ $mode === 'fixed' ? 'checked' : '' }}>
                        <span class="min-w-0">
                            <span class="block text-sm font-bold text-zinc-900">Nominal Tetap</span>
                            <span class="block text-xs text-zinc-500 mt-0.5">Semua teman bayar jumlah yang sama.</span>
                        </span>
                    </label>
                </div>

                <div id="freeFields" class="{{ $mode === 'free' ? '' : 'hidden' }}">
                    <label for="min_amount" class="form-label">Nominal Minimum <span class="text-zinc-500 font-medium">(opsional, min. Rp 1.000)</span></label>
                    <div class="relative">
                        <span class="form-prefix">Rp</span>
                        <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="min_amount" name="min_amount" value="{{ old('min_amount') }}" placeholder="20.000" class="form-input has-prefix tabular-nums @error('min_amount') has-error @enderror">
                    </div>
                    @error('min_amount')
                        <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <div id="fixedFields" class="{{ $mode === 'fixed' ? '' : 'hidden' }}">
                    <label for="fixed_amount" class="form-label">Nominal per Orang <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="form-prefix">Rp</span>
                        <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="fixed_amount" name="fixed_amount" value="{{ old('fixed_amount') }}" placeholder="300.000" class="form-input has-prefix tabular-nums @error('fixed_amount') has-error @enderror">
                    </div>
                    @error('fixed_amount')
                        <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </x-form.section>

            <x-form.section step="3" title="Target & Batas Waktu" subtitle="Opsional, kosongkan jika tidak perlu">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="target_amount" class="form-label">Target Total</label>
                        <div class="relative">
                            <span class="form-prefix">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="target_amount" name="target_amount" value="{{ old('target_amount') }}" placeholder="3.000.000" class="form-input has-prefix tabular-nums @error('target_amount') has-error @enderror">
                        </div>
                        @error('target_amount')
                            <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                    <div>
                        <label for="deadline_at" class="form-label">Batas Waktu</label>
                        <input type="datetime-local" id="deadline_at" name="deadline_at" value="{{ old('deadline_at') }}" class="form-input @error('deadline_at') has-error @enderror">
                        @error('deadline_at')
                            <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                </div>
                <label class="option-card">
                    <input type="hidden" name="auto_close" value="0">
                    <input type="checkbox" name="auto_close" value="1" {{ old('auto_close', '1') ? 'checked' : '' }}>
                    <span class="min-w-0 text-xs text-zinc-600">Tutup otomatis saat target tercapai <span class="text-zinc-500">(dihitung dari pembayaran yang sudah kamu konfirmasi)</span></span>
                </label>
            </x-form.section>

            @include('partials.payout-fields', ['qrisStep' => 4, 'bankStep' => 5])
        </div>

        <!-- Summary rail (xl and up) -->
        <aside id="createSummaryPanel" class="hidden xl:block card-solid rounded-2xl p-5 space-y-4 xl:self-start xl:sticky xl:top-24" aria-label="Ringkasan kumpul dana">
            <h2 class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                <i class="fa-light fa-piggy-bank text-emerald-700"></i>
                <span>Ringkasan</span>
            </h2>
            <dl class="space-y-3 text-xs">
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Judul</dt>
                    <dd data-sum="title" class="mt-0.5 text-sm font-bold text-zinc-900 break-words">-</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-zinc-500" data-sum="amountLabel">Nominal</dt>
                    <dd data-sum="amount" class="font-bold text-zinc-900 text-right tabular-nums">-</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-zinc-500">Target</dt>
                    <dd data-sum="target" class="font-bold text-zinc-900 text-right tabular-nums">-</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-zinc-500">Batas waktu</dt>
                    <dd data-sum="deadline" class="font-bold text-zinc-900 text-right">-</dd>
                </div>
                <div class="flex items-start justify-between gap-3 pt-3 border-t border-zinc-100">
                    <dt class="text-zinc-500">Pembayaran</dt>
                    <dd data-sum="payment" class="font-semibold text-zinc-800 text-right">-</dd>
                </div>
            </dl>
            <button type="submit" class="touch-target w-full px-5 py-2.5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all">
                <span>Buat Link Kumpul Dana</span>
                <i class="fa-light fa-arrow-right text-xs"></i>
            </button>
        </aside>
    </form>
</div>

<!-- Action bar (below xl) -->
<div class="create-bar">
    <div class="max-w-6xl mx-auto">
        <button type="submit" form="createPoolForm" class="touch-target w-full sm:w-auto sm:ml-auto px-6 py-2.5 rounded-xl btn-primary font-bold text-sm shadow-xs flex items-center justify-center gap-2 transition-all">
            <span>Buat Link Kumpul Dana</span>
            <i class="fa-light fa-arrow-right text-xs"></i>
        </button>
    </div>
</div>

<canvas id="qrCanvas" class="hidden"></canvas>
@endsection

@push('scripts')
@include('partials.payout-scripts')
@include('pools.partials.rupiah-input')
<script>
(function () {
    const form = document.getElementById('createPoolForm');
    const f = form.elements;
    const freeFields = document.getElementById('freeFields');
    const fixedFields = document.getElementById('fixedFields');
    const sum = (key) => document.querySelector('[data-sum="' + key + '"]');
    const rupiah = (value) => {
        const digits = window.rupiahDigits(value);
        return digits === '' ? '' : 'Rp ' + Number(digits).toLocaleString('id-ID');
    };

    function updateSummary() {
        const mode = form.querySelector('input[name="mode"]:checked')?.value;
        freeFields.classList.toggle('hidden', mode !== 'free');
        fixedFields.classList.toggle('hidden', mode !== 'fixed');

        sum('title').textContent = f.title.value.trim() || '-';

        if (mode === 'fixed') {
            sum('amountLabel').textContent = 'Nominal tetap';
            sum('amount').textContent = rupiah(f.fixed_amount.value) || '-';
        } else {
            sum('amountLabel').textContent = 'Nominal bebas, min.';
            sum('amount').textContent = rupiah(f.min_amount.value) || 'Rp 1.000';
        }

        sum('target').textContent = rupiah(f.target_amount.value) || 'Tanpa target';

        const deadline = f.deadline_at.value ? new Date(f.deadline_at.value) : null;
        sum('deadline').textContent = deadline && !isNaN(deadline)
            ? deadline.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
            : 'Tanpa batas';

        const qris = form.querySelector('input[name="qris_choice"]:checked')?.value;
        const parts = [qris === 'saved' ? 'QRIS akun' : qris === 'new' ? 'QRIS baru' : 'Tanpa QRIS'];
        parts.push(f.enable_bank?.checked ? 'Transfer bank' : 'Bank nonaktif');
        sum('payment').textContent = parts.join(' · ');
    }

    form.addEventListener('input', updateSummary);
    form.addEventListener('change', updateSummary);
    updateSummary();
})();
</script>
@endpush
