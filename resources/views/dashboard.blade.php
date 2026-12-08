@extends('layouts.shell')

@section('title', 'Dashboard Penagih - PayMe')
@section('page_title', 'Beranda')
@section('meta_description', 'Kelola rekening, QRIS, dan riwayat tagihan patungan PayMe Anda.')

@section('content')
<div class="stagger space-y-6 pb-16">

    <x-verify-email-alert />

    <!-- Mobile greeting -->
    <div class="lg:hidden flex items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-zinc-500">Selamat datang kembali</p>
            <h1 class="text-xl font-extrabold text-zinc-900 tracking-tight truncate">Halo, {{ $user->name }}!</h1>
        </div>
        <a href="{{ route('account.show') }}" class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center font-bold text-lg shrink-0" aria-label="Akun">
            {{ strtoupper(substr($user->name, 0, 1)) }}
        </a>
    </div>

    <!-- Desktop hero: greeting + headline numbers -->
    <section class="hidden lg:block rounded-2xl bg-emerald-900 text-white p-8">
        <div class="relative flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between xl:gap-10">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-emerald-200/90">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight truncate">Halo, {{ $user->name }}!</h1>
                <p class="mt-2 text-sm text-emerald-100/80">Ringkasan tagihan dan pembayaran dari teman-temanmu.</p>
            </div>
            <dl class="grid grid-cols-3 divide-x divide-white/15 xl:shrink-0">
                <div class="px-6 first:pl-0">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-emerald-200/80">Total Tagihan</dt>
                    <dd class="mt-1 text-2xl font-extrabold tabular-nums">{{ $totalBills }}</dd>
                    <p class="text-[11px] text-emerald-200/70">{{ $settledBillsCount }} selesai</p>
                </div>
                <div class="px-6">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-emerald-200/80">Nominal Dibuat</dt>
                    <dd class="mt-1 text-2xl font-extrabold tabular-nums">Rp {{ number_format($totalTransactionAmount, 0, ',', '.') }}</dd>
                    <p class="text-[11px] text-emerald-200/70">seluruh tagihan</p>
                </div>
                <div class="px-6 last:pr-0">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-emerald-200/80">Tip Diperoleh</dt>
                    <dd class="mt-1 text-2xl font-extrabold tabular-nums">Rp {{ number_format($totalTips, 0, ',', '.') }}</dd>
                    <p class="text-[11px] text-emerald-200/70">dari teman</p>
                </div>
            </dl>
        </div>
    </section>

    <!-- Quick actions (mobile / tablet; desktop uses the side rail) -->
    <div class="xl:hidden grid grid-cols-3 gap-3">
        <a href="{{ route('bills.create') }}" class="shell-quick bg-emerald-800 text-white border-emerald-900">
            <span class="shell-quick-icon bg-white/15"><i class="fa-light fa-receipt"></i></span>
            <span>Patungan</span>
        </a>
        <a href="{{ route('pools.create') }}" class="shell-quick">
            <span class="shell-quick-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-piggy-bank"></i></span>
            <span>Kumpul Dana</span>
        </a>
        <a href="{{ route('instant_qr.index') }}" class="shell-quick">
            <span class="shell-quick-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-bolt"></i></span>
            <span>QR Instant</span>
        </a>
    </div>

    <!-- Announcement: fitur baru Kumpul Dana (dismissible) -->
    <div id="poolAnnouncement" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5">
        <div class="flex items-start gap-3 sm:gap-4">
            <div class="w-11 h-11 shrink-0 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-lg shadow-xs">
                <i class="fa-light fa-piggy-bank"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-0.5">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-700 text-white uppercase tracking-wider">
                        Baru
                    </span>
                    <h2 class="text-sm sm:text-base font-extrabold text-zinc-900">Kumpul Dana sudah hadir!</h2>
                </div>
                <p class="text-xs sm:text-sm text-zinc-600 leading-relaxed">Buat link untuk kado, sewa villa, iuran, atau arisan. Nominal bebas atau tetap, ada target dan batas waktu, teman bayar lewat QRIS.</p>
                <a href="{{ route('pools.create') }}" class="mt-3 touch-target inline-flex items-center gap-2 px-4 py-2 rounded-lg btn-primary text-xs font-semibold shadow-xs">
                    <span>Coba Sekarang</span>
                    <i class="fa-light fa-arrow-right text-[11px]"></i>
                </a>
            </div>
            <button type="button" id="btnDismissPoolAnnouncement" class="shrink-0 w-8 h-8 rounded-lg text-zinc-400 hover:text-zinc-700 hover:bg-white/70 inline-flex items-center justify-center cursor-pointer" aria-label="Tutup pengumuman">
                <i class="fa-light fa-xmark"></i>
            </button>
        </div>
    </div>

    <!-- Quick stats (mobile only; desktop shows them in the hero) -->
    <div class="lg:hidden grid grid-cols-2 gap-3">
        <div class="card-solid col-span-2 order-first p-4 rounded-2xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Total Tagihan Dibuat</span>
                <i class="fa-light fa-hand-holding-dollar text-lg text-emerald-800"></i>
            </div>
            <div class="text-2xl font-extrabold text-zinc-900 tabular-nums">Rp {{ number_format($totalTransactionAmount, 0, ',', '.') }}</div>
            <div class="text-[11px] mt-2 flex items-center gap-1.5 flex-wrap">
                <span class="text-zinc-500">Tip diperoleh:</span>
                <span class="font-bold text-emerald-800 bg-emerald-50 px-1.5 py-0.5 rounded-lg border border-emerald-200/60 tabular-nums inline-flex items-center gap-1">
                    <i class="fa-light fa-gift text-[11px]"></i>
                    Rp {{ number_format($totalTips, 0, ',', '.') }}
                </span>
            </div>
        </div>
        <div class="card-solid p-4 rounded-2xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Total Tagihan</span>
                <i class="fa-light fa-receipt text-lg text-emerald-800"></i>
            </div>
            <div class="text-2xl font-extrabold text-zinc-900 tabular-nums">{{ $totalBills }}</div>
            <span class="text-[11px] text-zinc-400 mt-2 block">{{ $totalBills > 0 ? $totalBills . ' tagihan tersimpan' : 'Belum ada bill yang dibuat' }}</span>
        </div>
        <a href="{{ route('payment_methods.index') }}" class="card-solid group p-4 rounded-2xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">QRIS & Rekening</span>
                <i class="fa-light fa-qrcode text-lg text-emerald-800"></i>
            </div>
            <div class="flex items-baseline justify-between">
                <div class="text-2xl font-extrabold text-zinc-900 tabular-nums">{{ $qrisCount + $bankCount }}</div>
                <span class="text-xs font-bold text-emerald-700 flex items-center gap-1">Kelola <i class="fa-light fa-arrow-right text-[11px]"></i></span>
            </div>
            <span class="text-[11px] text-zinc-400 mt-2 block">{{ $qrisCount }} QRIS &bull; {{ $bankCount }} Rekening</span>
        </a>
    </div>

    <!-- Main column + desktop side rail -->
    <div class="space-y-6 xl:space-y-0 xl:grid xl:grid-cols-[minmax(0,1fr)_19rem] xl:gap-6 xl:items-start">
        <div class="space-y-6 min-w-0">

            <!-- Kumpul Dana -->
            @if($pools->count() > 0)
                <div class="card-solid rounded-2xl p-4 sm:p-6 space-y-4">
                    <h2 class="text-base font-bold text-zinc-900 flex items-center gap-2">
                        <i class="fa-light fa-piggy-bank text-emerald-700"></i>
                        <span>Kumpul Dana Kamu</span>
                    </h2>
                    <div class="divide-y divide-zinc-100">
                        @foreach($pools as $pool)
                            @php
                                $pendingCount = $pool->contributions->where('status', 'pending')->count();
                                $poolProgress = $pool->progress_percentage !== null ? min(100, max(0, (float) $pool->progress_percentage)) : null;
                            @endphp
                            <div class="dash-row group">
                                <div class="min-w-0 flex-1 grid gap-y-1 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-x-3">
                                    <div class="flex items-center gap-2 min-w-0 sm:contents">
                                        <a href="{{ route('pools.show', $pool->slug) }}" title="{{ $pool->title }}" class="dash-row-link min-w-0 flex-1 truncate sm:col-start-1 sm:row-start-1 font-bold text-zinc-900 text-sm">{{ $pool->title }}</a>
                                        <div class="shrink-0 flex items-center gap-1.5 whitespace-nowrap sm:col-start-2 sm:row-start-1 sm:row-span-3 sm:self-center">
                                            @if($pendingCount > 0)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-amber-200/70">Menunggu<span class="hidden sm:inline">&nbsp;Konfirmasi</span>&nbsp;({{ $pendingCount }})</span>
                                            @endif
                                            @if($pool->isOpen())
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-700 text-white"><span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>Dibuka</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-zinc-700 text-white"><i class="fa-solid fa-lock text-[11px]"></i>Ditutup</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-xs text-zinc-500 truncate sm:col-start-1 sm:row-start-2">
                                        <span>{{ $pool->created_at->translatedFormat('d M Y') }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $pool->contributions->where('status', 'confirmed')->count() }} peserta</span>
                                        @if($poolProgress !== null)
                                            <span>&bull;</span>
                                            <span>{{ $pool->progress_percentage }}% dari target</span>
                                        @endif
                                    </div>
                                    <div class="dash-progress sm:col-start-1 sm:row-start-3 {{ $poolProgress === null ? 'invisible' : '' }}"><span style="width: {{ $poolProgress ?? 0 }}%"></span></div>
                                </div>
                                <div class="flex items-center justify-between sm:justify-end gap-3 sm:shrink-0">
                                    <div class="sm:w-36 sm:text-right text-sm font-extrabold text-emerald-900 tabular-nums">Rp {{ number_format($pool->confirmed_total, 0, ',', '.') }}</div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="lg:hidden touch-target px-3 py-1.5 rounded-lg bg-zinc-100 text-zinc-700 font-semibold text-xs border border-zinc-200 inline-flex items-center gap-1.5">
                                            <span>Detail</span>
                                            <i class="fa-light fa-arrow-right text-[11px]"></i>
                                        </span>
                                        <button type="button" onclick="deletePool({{ $pool->id }}, @js($pool->title))" class="dash-row-delete" title="Hapus Kumpul Dana" aria-label="Hapus Kumpul Dana">
                                            <i class="fa-light fa-trash-can text-xs"></i>
                                        </button>
                                        <i class="hidden lg:block fa-light fa-chevron-right text-xs text-zinc-300 transition group-hover:text-emerald-700 group-hover:translate-x-0.5"></i>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Riwayat Tagihan -->
            @if($bills->count() > 0)
                <div class="card-solid rounded-2xl p-4 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-zinc-900 flex items-center gap-2">
                            <i class="fa-light fa-clock-rotate-left text-emerald-700"></i>
                            <span>Tagihan Patungan Kamu</span>
                        </h2>
                        <div class="text-xs font-semibold text-zinc-500 hidden md:block">
                            <span class="text-emerald-800 font-bold">{{ $settledBillsCount }} Selesai</span>
                            <span class="text-zinc-300 mx-1">&bull;</span>
                            <span>{{ $totalBills - $settledBillsCount }} Berlangsung</span>
                        </div>
                    </div>

                    <div class="divide-y divide-zinc-100">
                        @foreach($bills as $bill)
                            @php
                                $isSettled = $bill->isFullySettled();
                                $pendingClaimsCount = $bill->claims->where('status', 'pending')->count();
                                $billProgress = $isSettled ? 100 : min(100, max(0, (float) $bill->progress_percentage));
                            @endphp
                            <div class="dash-row group">
                                <div class="min-w-0 flex-1 grid gap-y-1 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-x-3">
                                    <div class="flex items-center gap-2 min-w-0 sm:contents">
                                        <a href="{{ route('bills.show', ['slug' => $bill->slug]) }}" title="{{ $bill->title }}" class="dash-row-link min-w-0 flex-1 truncate sm:col-start-1 sm:row-start-1 font-bold text-zinc-900 text-sm">{{ $bill->title }}</a>
                                        <div class="shrink-0 flex items-center gap-1.5 whitespace-nowrap sm:col-start-2 sm:row-start-1 sm:row-span-3 sm:self-center">
                                            @if($isSettled)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/70">
                                                    <i class="fa-light fa-circle-check text-[11px]"></i>
                                                    <span>Selesai (Lunas)</span>
                                                </span>
                                            @elseif($pendingClaimsCount > 0)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-amber-200/70">
                                                    <i class="fa-light fa-clock text-[11px]"></i>
                                                    <span>Menunggu<span class="hidden sm:inline">&nbsp;Konfirmasi</span>&nbsp;({{ $pendingClaimsCount }})</span>
                                                </span>
                                            @elseif($bill->total_confirmed_paid > 0)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-sky-200/70">
                                                    <i class="fa-light fa-chart-pie text-[11px]"></i>
                                                    <span>Sebagian ({{ $bill->progress_percentage }}%)</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                                    <i class="fa-light fa-bolt text-[11px]"></i>
                                                    <span>Aktif</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-xs text-zinc-500 flex items-center gap-3 truncate sm:col-start-1 sm:row-start-2">
                                        <span><i class="fa-light fa-calendar text-[11px] mr-1"></i>{{ $bill->created_at->translatedFormat('d M Y') }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $bill->items->count() }} menu pesanan</span>
                                    </div>
                                    <div class="dash-progress sm:col-start-1 sm:row-start-3 {{ $isSettled ? 'is-done' : '' }}"><span style="width: {{ $billProgress }}%"></span></div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 sm:shrink-0">
                                    <div class="text-right sm:w-36">
                                        <div class="text-sm font-extrabold text-emerald-900 tabular-nums">Rp {{ number_format($bill->grand_total, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="lg:hidden touch-target px-3 py-1.5 rounded-lg bg-zinc-100 text-zinc-700 font-semibold text-xs border border-zinc-200 inline-flex items-center gap-1.5">
                                            <span>Detail</span>
                                            <i class="fa-light fa-arrow-right text-[11px]"></i>
                                        </span>
                                        <button type="button" onclick="deleteBill({{ $bill->id }}, '{{ addslashes($bill->title) }}')" class="btn-delete-bill dash-row-delete" title="Hapus Tagihan" aria-label="Hapus Tagihan">
                                            <i class="fa-light fa-trash-can text-xs"></i>
                                        </button>
                                        <i class="hidden lg:block fa-light fa-chevron-right text-xs text-zinc-300 transition group-hover:text-emerald-700 group-hover:translate-x-0.5"></i>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
        <!-- Onboarding Guide Card for Host -->
        <div class="card-solid rounded-2xl p-6 sm:p-8 space-y-4">
            <h2 class="text-base sm:text-lg font-bold text-zinc-900 flex items-center gap-2">
                <i class="fa-light fa-list-check text-emerald-700"></i>
                <span>Langkah Pertama Sebagai Host</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200 space-y-2">
                    <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-zinc-800">
                        <span class="w-5 h-5 rounded-full bg-emerald-800 text-white flex items-center justify-center text-[11px]">1</span>
                        <span>Scan Struk atau Input Item</span>
                    </div>
                    <p class="text-xs text-zinc-600 leading-relaxed">
                        Foto struk belanja/transaksi atau ketik rincian secara cepat. Sistem otomatis menghitung pembagian proporsional yang adil untuk seluruh teman.
                    </p>
                </div>

                <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200 space-y-2">
                    <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-zinc-800">
                        <span class="w-5 h-5 rounded-full bg-emerald-800 text-white flex items-center justify-center text-[11px]">2</span>
                        <span>Simpan QRIS & Rekening Sekali Saja</span>
                    </div>
                    <p class="text-xs text-zinc-600 leading-relaxed">
                        Saat membuat tagihan, centang opsi <em>Simpan ke Akun</em> agar nomor rekening & QRIS Anda otomatis tersimpan di database untuk tagihan selanjutnya.
                    </p>
                </div>
            </div>
        </div>
            @endif
        </div>

        <!-- Desktop side rail -->
        <aside class="hidden xl:block space-y-4 sticky top-8">
            <div class="card-solid rounded-2xl p-4 space-y-2">
                <h2 class="px-1 pb-1 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi cepat</h2>
                <a href="{{ route('bills.create') }}" class="shell-row">
                    <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-receipt"></i></span>
                    <span class="flex-1 min-w-0 text-sm font-bold text-zinc-900">Buat Patungan</span>
                    <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
                </a>
                <a href="{{ route('pools.create') }}" class="shell-row">
                    <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-piggy-bank"></i></span>
                    <span class="flex-1 min-w-0 text-sm font-bold text-zinc-900">Kumpul Dana</span>
                    <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
                </a>
                <a href="{{ route('instant_qr.index') }}" class="shell-row">
                    <span class="shell-row-icon bg-emerald-50 text-emerald-800"><i class="fa-light fa-bolt"></i></span>
                    <span class="flex-1 min-w-0 text-sm font-bold text-zinc-900">QR Instant</span>
                    <i class="fa-light fa-chevron-right text-xs text-zinc-300"></i>
                </a>
            </div>

            <a href="{{ route('payment_methods.index') }}" class="card-interactive rounded-2xl p-4 block space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="px-1 text-[11px] font-bold uppercase tracking-wider text-zinc-400">Metode pembayaran</h2>
                    <span class="text-xs font-bold text-emerald-700 flex items-center gap-1">Kelola <i class="fa-light fa-arrow-right text-[11px]"></i></span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="card-nested rounded-xl p-3">
                        <i class="fa-light fa-qrcode text-emerald-800"></i>
                        <div class="mt-1 text-xl font-extrabold text-zinc-900 tabular-nums">{{ $qrisCount }}</div>
                        <div class="text-[11px] text-zinc-500">QRIS</div>
                    </div>
                    <div class="card-nested rounded-xl p-3">
                        <i class="fa-light fa-building-columns text-emerald-800"></i>
                        <div class="mt-1 text-xl font-extrabold text-zinc-900 tabular-nums">{{ $bankCount }}</div>
                        <div class="text-[11px] text-zinc-500">Rekening / E-Wallet</div>
                    </div>
                </div>
            </a>
        </aside>
    </div>

</div>
@endsection

@push('scripts')
<script>
    (function () {
        const KEY = 'payme_pool_announcement_dismissed';
        const box = document.getElementById('poolAnnouncement');
        if (!box) return;
        let dismissed = false;
        try { dismissed = localStorage.getItem(KEY) === '1'; } catch (e) {}
        if (!dismissed) box.classList.remove('hidden');
        document.getElementById('btnDismissPoolAnnouncement').addEventListener('click', function () {
            box.classList.add('hidden');
            try { localStorage.setItem(KEY, '1'); } catch (e) {}
        });
    })();

    window.deletePool = async function (id, title) {
        if (!confirm(`Hapus kumpul dana "${title}"? Seluruh riwayat pembayaran di dalamnya ikut terhapus permanen.`)) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const res = await fetch(`/pools/${id}`, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success) { window.location.reload(); } else { alert(data.message || 'Gagal menghapus kumpul dana.'); }
    };

    window.deleteBill = function (id, title) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (!csrfToken) return;

        const executeDelete = async function () {
            if (window.Notiflix) {
                Notiflix.Loading.pulse('Menghapus tagihan...');
            }
            try {
                const res = await fetch(`/bills/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await res.json();
                if (window.Notiflix) {
                    Notiflix.Loading.remove();
                }

                if (res.ok && data.success) {
                    if (window.Notiflix) {
                        Notiflix.Notify.success(data.message);
                    }
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    if (window.Notiflix) {
                        Notiflix.Notify.failure(data.message || 'Gagal menghapus tagihan.');
                    } else {
                        alert(data.message || 'Gagal menghapus tagihan.');
                    }
                }
            } catch (err) {
                if (window.Notiflix) {
                    Notiflix.Loading.remove();
                    Notiflix.Notify.failure('Terjadi kesalahan jaringan.');
                } else {
                    alert('Terjadi kesalahan jaringan.');
                }
            }
        };

        if (window.Notiflix) {
            Notiflix.Confirm.show(
                'Hapus Tagihan Patungan?',
                `Apakah Anda yakin ingin menghapus tagihan "${title}"? Seluruh data menu dan riwayat klaim pembayaran pada tagihan ini akan dihapus permanen.`,
                'Ya, Hapus Tagihan',
                'Batal',
                executeDelete,
                function () {},
                {
                    okButtonBackground: '#E11D48',
                    titleColor: '#9F1239',
                    messageMaxLength: 800
                }
            );
        } else {
            if (confirm(`Apakah Anda yakin ingin menghapus tagihan "${title}"? Seluruh data menu dan riwayat klaim pembayaran pada tagihan ini akan dihapus permanen.`)) {
                executeDelete();
            }
        }
    };
</script>
@endpush
