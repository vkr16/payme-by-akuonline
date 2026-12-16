@extends(auth()->check() ? 'layouts.shell' : 'layouts.app')

@section('page_title', 'Kumpul Dana')
@section('back', route('dashboard'))
@section('title', $pool->title.' - Kumpul Dana PayMe')
@section('meta_description', 'Ikut kumpul dana "'.$pool->title.'" dari '.$pool->user->name.'. Bayar lewat QRIS atau transfer bank.')

@section('content')
@php
    $fmt = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    // Exact claim time in WIB so the host knows roughly when to check the mutation.
    $claimTime = fn ($d) => $d->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M, H:i').' WIB';
    $confirmed = $pool->contributions->where('status', 'confirmed')->sortByDesc('confirmed_at');
    $pending = $pool->contributions->where('status', 'pending')->sortBy('created_at');
    $progress = $pool->progress_percentage;
    $isOpen = $pool->isOpen() && ! $pool->hasReachedTarget();
    if ($isOpen) {
        $state = 'open';
    } elseif ($pool->hasReachedTarget()) {
        $state = 'target';
    } elseif ($pool->isExpired()) {
        $state = 'expired';
    } else {
        $state = 'closed';
    }
    $closedReason = [
        'target' => 'Target tercapai',
        'expired' => 'Batas waktu berakhir',
        'closed' => 'Ditutup oleh host',
    ][$state] ?? null;
    $field = 'touch-target w-full px-3.5 py-2.5 text-sm bg-white border border-zinc-300 focus:border-emerald-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-700/10 text-zinc-900 placeholder:text-zinc-400 transition-colors font-medium';
@endphp
<div class="max-w-6xl mx-auto space-y-5 pb-16 xl:space-y-0 xl:grid xl:grid-cols-[minmax(0,1fr)_24rem] xl:gap-6 xl:pb-12">

    @if($isHost)
        <div data-region="host-banner" class="p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200/70 flex flex-wrap items-center gap-x-3 gap-y-3 min-w-0 xl:col-start-1">
            <div class="order-1 w-10 h-10 rounded-xl bg-emerald-800 text-white flex items-center justify-center flex-shrink-0">
                <i class="fa-light fa-crown text-base"></i>
            </div>
            <div class="order-2 flex-1 min-w-0">
                <p class="text-sm font-bold text-emerald-950 leading-tight">Mode Host</p>
                <p class="text-xs text-emerald-900/70 leading-snug mt-0.5">Kamu pembuat kumpul dana ini. Konfirmasi pembayaran teman di sini.</p>
            </div>
            <button type="button" id="btnPoolDelete" class="order-3 sm:order-4 w-10 h-10 rounded-xl text-emerald-900/60 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center flex-shrink-0 transition-colors cursor-pointer" title="Hapus Kumpul Dana" aria-label="Hapus kumpul dana ini">
                <i class="fa-light fa-trash-can text-base"></i>
            </button>
            <button type="button" id="btnPoolBannerBatch" class="{{ $pending->count() > 0 ? 'flex' : 'hidden' }} order-4 sm:order-3 w-full sm:w-auto min-h-11 px-4 rounded-xl btn-primary font-bold text-sm transition-all items-center justify-center gap-2 shadow-xs cursor-pointer">
                <i class="fa-light fa-check-double text-sm"></i>
                <span>Konfirmasi {{ $pending->count() }} pembayaran menunggu</span>
            </button>
        </div>
    @endif

    @if($isHost && ($state === 'target' || ($state === 'closed' && $confirmed->count() > 0)))
        <div class="min-w-0 xl:col-start-1">
            <x-coffee-nudge key="pool-{{ $pool->id }}" message="Kalau PayMe membantu, yuk traktir kopi Mas Dev ☕" />
        </div>
    @endif

    <!-- Header -->
    <div class="card-solid rounded-2xl overflow-hidden min-w-0 xl:col-start-1">
        @if($isOpen)
            <div data-region="status-strip" class="px-5 sm:px-6 py-2.5 bg-emerald-800 text-white flex items-center justify-between gap-2 text-xs font-bold" role="status">
                <span class="inline-flex items-center gap-2">
                    <span class="relative flex w-2 h-2"><span class="absolute inline-flex w-full h-full rounded-full bg-white opacity-75 animate-ping"></span><span class="relative inline-flex w-2 h-2 rounded-full bg-white"></span></span>
                    <span class="uppercase tracking-wider">Sedang Dibuka</span>
                </span>
                @if($pool->deadline_at)
                    <span class="font-semibold opacity-90">Berakhir {{ $pool->deadline_at->locale('id')->diffForHumans() }}</span>
                @else
                    <span class="font-semibold opacity-90">Silakan ikut bayar</span>
                @endif
            </div>
        @else
            <div data-region="status-strip" class="px-5 sm:px-6 py-2.5 bg-zinc-700 text-white flex items-center justify-between gap-2 text-xs font-bold" role="status">
                <span class="inline-flex items-center gap-2">
                    <i class="fa-solid fa-lock text-[11px]"></i>
                    <span class="uppercase tracking-wider">Sudah Ditutup</span>
                </span>
                <span class="font-semibold opacity-90">{{ $closedReason }}</span>
            </div>
        @endif
        <div class="p-5 sm:p-6 space-y-4 {{ $isOpen ? '' : 'bg-zinc-50/60' }}">
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-zinc-500">
                    <i class="fa-light fa-user-circle text-emerald-700"></i>
                    Dari <strong class="text-zinc-800">{{ $pool->user->name }}</strong>
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-zinc-900 tracking-tight">{{ $pool->title }}</h1>
            </div>
        </div>

        @if($pool->description)
            <p class="text-sm text-zinc-600 leading-relaxed whitespace-pre-line">{{ $pool->description }}</p>
        @endif

        <div data-region="progress" class="space-y-2">
            <div class="flex items-baseline justify-between gap-2">
                <div class="text-2xl font-extrabold {{ $isOpen ? 'text-emerald-900' : 'text-zinc-700' }} tabular-nums" id="confirmedTotal">{{ $fmt($pool->confirmed_total) }}</div>
                @if($pool->target_amount)
                    <div class="text-xs text-zinc-500">dari target <strong class="text-zinc-800">{{ $fmt($pool->target_amount) }}</strong></div>
                @endif
            </div>
            @if($progress !== null)
                <div class="h-2.5 rounded-full bg-zinc-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full {{ $isOpen ? 'bg-emerald-700' : 'bg-zinc-400' }} rounded-full transition-all" style="width: {{ $progress }}%"></div>
                </div>
            @endif
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-zinc-500">
                <span><i class="fa-light fa-users mr-1"></i>{{ $confirmed->count() }} teman sudah bayar</span>
                @if($pool->pending_total > 0)
                    <span class="text-amber-700"><i class="fa-light fa-clock mr-1"></i>{{ $fmt($pool->pending_total) }} menunggu konfirmasi</span>
                @endif
                @if($pool->deadline_at)
                    <span><i class="fa-light fa-calendar mr-1"></i>Sampai {{ $pool->deadline_at->translatedFormat('d M Y, H:i') }}</span>
                @endif
            </div>
        </div>

        <!-- Share Actions -->
        @php
            $shareUrl = route('pools.show', $pool->slug);
            $waText = urlencode("Halo! Yuk ikut kumpul dana \"{$pool->title}\"".($pool->target_amount ? " (target {$fmt($pool->target_amount)})" : '').".\nBayar lewat QRIS/transfer di link ini ya:\n{$shareUrl}");
        @endphp
        <div class="pt-1 flex flex-col sm:flex-row items-center gap-2.5 border-t border-zinc-100 pt-4">
            <button type="button" id="btnCopyLink" data-url="{{ $shareUrl }}" class="touch-target w-full sm:w-auto px-4 py-2 rounded-xl bg-white hover:bg-zinc-50 text-zinc-800 border border-zinc-300 font-semibold text-xs shadow-2xs inline-flex items-center justify-center gap-2 transition-all cursor-pointer">
                <i class="fa-light fa-copy text-xs text-emerald-800" id="copyIcon"></i>
                <span id="copyText">Salin Tautan</span>
            </button>
            <a href="https://api.whatsapp.com/send?text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="touch-target w-full sm:w-auto px-4 py-2 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white font-semibold text-xs shadow-2xs inline-flex items-center justify-center gap-2 transition-all">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span>Bagikan WhatsApp</span>
            </a>
        </div>
        </div>
    </div>

    <!-- Contribute (side panel on wide screens) -->
    <div id="poolSidePanel" data-state="{{ $state }}" class="min-w-0 xl:col-start-2 xl:row-start-1 xl:row-span-3 xl:self-start xl:sticky xl:top-24">
    @if($isOpen)
        <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-4" id="contributeCard">
            <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
                <i class="fa-light fa-hand-holding-dollar text-emerald-700"></i>
                <span>Ikut Bayar</span>
            </h2>

            <div id="stepForm" class="space-y-3">
                <div>
                    <label for="realName" class="block text-xs font-bold text-zinc-700 mb-1.5">Nama pembayar <span class="text-rose-500">*</span></label>
                    <input type="text" id="realName" maxlength="100" autocomplete="name" placeholder="Nama aslimu" class="{{ $field }}">
                    <p class="mt-1 text-[11px] text-zinc-500">Hanya host yang bisa melihat nama ini, supaya transfermu mudah dikenali.</p>
                    <p id="realNameWarn" class="hidden mt-1.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-medium text-amber-900"><i class="fa-light fa-triangle-exclamation text-amber-600 mr-1"></i><span>Pastikan nama aslimu dapat dikenali oleh host agar konfirmasi transaksi lebih mudah. Kalau sudah benar, kirim lagi untuk melanjutkan.</span></p>
                </div>

                <div id="aliasWrap">
                    <label for="payerName" class="block text-xs font-bold text-zinc-700 mb-1.5">Alias <span class="text-zinc-400 font-medium">(tampil di publik)</span></label>
                    <input type="text" id="payerName" maxlength="100" placeholder="Boleh diganti sesukamu" class="{{ $field }}">
                </div>

                @if($pool->isFixed())
                    <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/70 flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-900">Nominal yang harus dibayar</span>
                        <span class="text-base font-extrabold text-emerald-900 tabular-nums">{{ $fmt($pool->fixed_amount) }}</span>
                    </div>
                @else
                    <div>
                        <label for="payAmount" class="block text-xs font-bold text-zinc-700 mb-1.5">
                            Nominal <span class="text-zinc-400 font-medium">(min. {{ $fmt($pool->effectiveMinimum()) }})</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-zinc-400 font-semibold pointer-events-none">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" data-rupiah id="payAmount" placeholder="{{ number_format($pool->effectiveMinimum(), 0, ',', '.') }}" class="{{ $field }} pl-9">
                        </div>
                    </div>
                @endif

                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" id="isAnonymous" class="w-4 h-4 rounded-lg border-zinc-300 cursor-pointer accent-emerald-800">
                    <span class="text-xs text-zinc-600">Sembunyikan namaku dari peserta lain (tampil sebagai Anonim)</span>
                </label>

                <p id="formError" class="hidden text-xs font-medium text-rose-600"></p>

                <button type="button" id="btnProceed" class="touch-target w-full py-2.5 px-4 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 cursor-pointer">
                    <span>Lanjut ke Pembayaran</span>
                    <i class="fa-light fa-arrow-right text-xs"></i>
                </button>
            </div>

            <!-- Step 2: payment instructions -->
            <div id="stepPay" class="hidden space-y-4">
                <div class="text-center">
                    <div class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">Total Pembayaran</div>
                    <div id="payTotal" class="text-3xl font-extrabold text-emerald-900 tabular-nums"></div>
                </div>

                <div id="qrisBlock" class="hidden text-center space-y-2">
                    @if($pool->qris_merchant_name)
                        <div class="text-xs leading-tight">
                            <div class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">Penerima QRIS</div>
                            <div class="text-sm font-bold text-zinc-900 mt-0.5" id="qrisMerchantName">{{ $pool->qris_merchant_name }}</div>
                            @if($pool->qris_merchant_city)
                                <div class="text-[11px] text-zinc-500">{{ $pool->qris_merchant_city }}</div>
                            @endif
                        </div>
                    @endif
                    <div id="qrContainer" class="inline-block p-3 bg-white border border-zinc-200 rounded-xl"></div>
                    <p class="text-[11px] text-zinc-500">Scan dengan aplikasi bank atau e-wallet apa pun. Nominal sudah terisi otomatis.</p>
                </div>

                @if($pool->banks->count() > 0)
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider block">Atau transfer manual</span>
                        @foreach($pool->banks as $bank)
                            <div class="p-3 rounded-xl border border-zinc-200 bg-zinc-50/60 flex items-center justify-between gap-3">
                                <div class="text-xs leading-tight">
                                    <div class="font-bold text-zinc-900">{{ $bank->bank_name }}</div>
                                    <div class="font-mono font-medium text-zinc-700 mt-0.5 tabular-nums">{{ $bank->account_number }}</div>
                                    <div class="text-[11px] text-zinc-400 mt-0.5">a.n {{ $bank->account_holder }}</div>
                                </div>
                                <button type="button" data-copy="{{ $bank->account_number }}" class="btn-copy shrink-0 px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-white border border-zinc-200 hover:border-emerald-600 text-zinc-700 cursor-pointer">Salin</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                    <button type="button" id="btnBack" class="touch-target sm:w-32 py-2.5 rounded-xl bg-white border border-zinc-300 text-zinc-700 font-bold text-sm cursor-pointer">Kembali</button>
                    <button type="button" id="btnPaid" class="touch-target flex-1 py-2.5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-light fa-circle-check text-xs"></i>
                        <span>Saya Sudah Bayar</span>
                    </button>
                </div>
            </div>

            <div id="stepDone" class="hidden text-center py-4 space-y-2">
                <i class="fa-light fa-circle-check text-4xl text-emerald-700"></i>
                <p class="text-sm font-bold text-zinc-900">Terima kasih!</p>
                <p class="text-xs text-zinc-500">Pembayaranmu menunggu konfirmasi dari host.</p>
                <button type="button" id="btnAgain" class="touch-target mt-2 px-4 py-2 rounded-xl bg-white border border-zinc-300 text-zinc-700 font-bold text-xs cursor-pointer">Ikut bayar lagi</button>
            </div>
        </div>
    @elseif($pool->hasReachedTarget())
        <div class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200/80 text-emerald-900 text-sm font-medium">Target kumpul dana sudah tercapai. Terima kasih semuanya!</div>
    @else
        <div class="p-4 rounded-2xl bg-zinc-100 border border-zinc-200 text-zinc-700 text-sm font-medium">Kumpul dana ini sudah ditutup.</div>
    @endif
    </div>

    <!-- Host panel -->
    @if($isHost)
        <div data-region="host-panel" class="card-solid rounded-2xl p-5 sm:p-6 space-y-4 min-w-0 xl:col-start-1">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
                    <i class="fa-light fa-shield-check text-emerald-700"></i>
                    <span>Menunggu Konfirmasimu ({{ $pending->count() }})</span>
                </h2>
                <div class="flex items-center gap-2">
                    @if($pending->count() > 1)
                        <button type="button" id="btnBatchConfirm" class="touch-target px-3 py-1.5 rounded-lg btn-primary text-xs font-bold cursor-pointer">Konfirmasi Sekaligus</button>
                    @endif
                    <form action="{{ route('pools.close', $pool->slug) }}" method="POST" id="poolCloseForm" data-closed="{{ $pool->status === 'closed' ? '1' : '0' }}">
                        @csrf
                        <button type="submit" class="touch-target px-3 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 border border-zinc-200 text-xs font-bold text-zinc-700 cursor-pointer">
                            {{ $pool->status === 'closed' ? 'Buka Kembali' : 'Tutup Kumpul Dana' }}
                        </button>
                    </form>
                </div>
            </div>

            @forelse($pending as $c)
                <div data-row data-name="{{ $c->host_name }}" data-amount-label="{{ $fmt($c->amount) }}" class="flex items-center justify-between gap-3 py-2.5 border-t border-zinc-100 first:border-t-0">
                    <div class="text-xs">
                        <div class="font-bold text-zinc-900">{{ $c->host_name }}@if($c->real_name && $c->real_name !== $c->payer_name) <span class="font-medium text-zinc-500">&middot; alias {{ $c->payer_name }}</span>@endif @if($c->is_anonymous)<span class="inline-flex items-center gap-1 px-1.5 rounded-md text-[11px] font-semibold bg-zinc-100 text-zinc-500 border border-zinc-200 align-middle" title="Namamu disembunyikan dari peserta lain"><i class="fa-light fa-user-secret text-[11px]"></i>Anonim</span>@endif</div>
                        <div class="text-zinc-500 tabular-nums">{{ $fmt($c->amount) }} &bull; <span class="font-semibold text-zinc-700">{{ $claimTime($c->created_at) }}</span> <span class="text-zinc-400">({{ $c->created_at->locale('id')->diffForHumans() }})</span></div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" data-confirm="{{ $c->id }}" class="touch-target px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-bold cursor-pointer">Konfirmasi</button>
                        <button type="button" data-reject="{{ $c->id }}" class="touch-target w-8 h-8 rounded-lg bg-zinc-100 hover:bg-rose-50 text-zinc-400 hover:text-rose-600 border border-zinc-200 cursor-pointer" title="Tolak"><i class="fa-light fa-xmark text-xs"></i></button>
                    </div>
                </div>
            @empty
                <p class="text-xs text-zinc-500">Tidak ada pembayaran yang perlu dikonfirmasi.</p>
            @endforelse
        </div>
    @endif

    <!-- Contributors -->
    <div data-region="contributors" class="card-solid rounded-2xl p-5 sm:p-6 space-y-3 min-w-0 xl:col-start-1">
        <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
            <i class="fa-light fa-users text-emerald-700"></i>
            <span>Yang Sudah Bayar ({{ $confirmed->count() }})</span>
        </h2>
        @forelse($confirmed as $c)
            <div @if($isHost) data-row data-name="{{ $c->host_name }}" data-amount-label="{{ $fmt($c->amount) }}" @endif class="flex items-center justify-between gap-2 py-2 border-t border-zinc-100 first:border-t-0 text-xs">
                <div class="min-w-0">
                    <span class="font-semibold text-zinc-800">@if($isHost){{ $c->host_name }}@if($c->real_name && $c->real_name !== $c->payer_name) <span class="font-medium text-zinc-500">&middot; alias {{ $c->payer_name }}</span>@endif @else{{ $c->public_name }}@endif @if($isHost && $c->is_anonymous)<span class="inline-flex items-center gap-1 px-1.5 rounded-md text-[11px] font-semibold bg-zinc-100 text-zinc-500 border border-zinc-200 align-middle" title="Namamu disembunyikan dari peserta lain"><i class="fa-light fa-user-secret text-[11px]"></i>Anonim</span>@endif</span>
                    @if($isHost)<div class="text-[11px] text-zinc-500 tabular-nums">Klaim <span class="font-semibold text-zinc-700">{{ $claimTime($c->created_at) }}</span>@if($c->confirmed_at) &bull; dikonfirmasi {{ $claimTime($c->confirmed_at) }}@endif</div>@endif
                </div>
                <span class="flex items-center gap-2">
                    <span class="font-bold text-emerald-900 tabular-nums">{{ $fmt($c->amount) }}</span>
                    @if($isHost)
                        <button type="button" data-unconfirm="{{ $c->id }}" class="touch-target w-8 h-8 rounded-lg bg-zinc-100 hover:bg-amber-50 text-zinc-400 hover:text-amber-700 border border-zinc-200 cursor-pointer" title="Batalkan konfirmasi"><i class="fa-light fa-rotate-left text-xs"></i></button>
                    @endif
                </span>
            </div>
        @empty
            <p class="text-xs text-zinc-500">Belum ada pembayaran yang dikonfirmasi.</p>
        @endforelse
    </div>
</div>

@if($isHost)
<!-- ==========================================
     MODAL: KONFIRMASI SEKALIGUS (Host)
     ========================================== -->
<div id="poolBatchModal" class="modal-backdrop fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="poolBatchTitle">
        <div class="modal-handle" aria-hidden="true"><span></span></div>
        <div class="modal-head">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-sm">
                    <i class="fa-light fa-check-double"></i>
                </div>
                <h3 class="modal-title" id="poolBatchTitle">Konfirmasi Sekaligus</h3>
            </div>
            <button type="button" id="btnClosePoolBatch" class="modal-close" aria-label="Tutup">
                <i class="fa-light fa-xmark text-sm"></i>
            </button>
        </div>
        <div class="modal-body">
            <p class="text-xs text-zinc-500 leading-relaxed">Centang teman yang dananya sudah masuk ke mutasi rekeningmu. Yang belum transfer bisa kamu hilangkan centangnya.</p>
            <div class="p-2.5 rounded-xl bg-zinc-50 border border-zinc-200/80 flex items-center justify-between">
                <label class="flex items-center gap-2.5 text-xs font-bold text-zinc-800 cursor-pointer select-none">
                    <input type="checkbox" id="poolBatchAll" class="rounded-lg h-4 w-4 border-zinc-300 cursor-pointer accent-emerald-800" checked>
                    <span>Pilih Semua (<span id="poolBatchRatio">0/0</span>)</span>
                </label>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 overflow-hidden">
                <div data-region="batch-list" class="divide-y divide-zinc-100 max-h-56 overflow-y-auto" id="poolBatchList">
                    @foreach($pending as $c)
                        <label class="flex items-center gap-3 px-3.5 py-3 cursor-pointer hover:bg-zinc-50">
                            <input type="checkbox" class="pool-batch-item rounded-lg h-4 w-4 border-zinc-300 cursor-pointer accent-emerald-800" value="{{ $c->id }}" data-amount="{{ (float) $c->amount }}" checked>
                            <span class="flex-1 min-w-0 text-xs">
                                <span class="font-bold text-zinc-900 block truncate">{{ $c->host_name }} @if($c->is_anonymous)<span class="inline-flex items-center gap-1 px-1.5 rounded-md text-[11px] font-semibold bg-zinc-100 text-zinc-500 border border-zinc-200 align-middle" title="Namamu disembunyikan dari peserta lain"><i class="fa-light fa-user-secret text-[11px]"></i>Anonim</span>@endif</span>
                                <span class="text-[11px] text-zinc-500"><span class="font-semibold text-zinc-700">{{ $claimTime($c->created_at) }}</span> ({{ $c->created_at->locale('id')->diffForHumans() }})</span>
                            </span>
                            <span class="text-xs font-bold text-zinc-900 tabular-nums">{{ $fmt($c->amount) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200/80 flex items-center justify-between text-xs">
                <div>
                    <span class="text-zinc-500 block text-[11px]">Total Akan Dikonfirmasi:</span>
                    <span class="font-bold text-zinc-800" id="poolBatchCount">0 orang terpilih</span>
                </div>
                <span class="text-lg font-extrabold text-emerald-900 tabular-nums" id="poolBatchAmount">Rp 0</span>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" id="btnCancelPoolBatch" class="modal-btn-secondary">Batal</button>
            <button type="button" id="btnSubmitPoolBatch" class="px-5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center gap-2 cursor-pointer transition-all disabled:opacity-50">
                <i class="fa-light fa-check-double text-xs"></i>
                <span>Konfirmasi Terpilih</span>
            </button>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@include('pools.partials.rupiah-input')
<script src="{{ asset('vendor/qrcodejs/qrcode.min.js') }}"></script>
<script>
(function () {
    const slug = @json($pool->slug);
    const isFixed = @json($pool->isFixed());
    // Alias mirrors "Nama pembayar" until the user customises it; anonymous hides the alias field.
    (() => {
        const realEl = document.getElementById('realName');
        const aliasEl = document.getElementById('payerName');
        const aliasWrap = document.getElementById('aliasWrap');
        const anonEl = document.getElementById('isAnonymous');
        if (!realEl || !aliasEl || !anonEl) return;
        let aliasEdited = false;
        realEl.addEventListener('input', () => { if (!aliasEdited) aliasEl.value = realEl.value; });
        aliasEl.addEventListener('input', () => { aliasEdited = aliasEl.value.trim() !== '' && aliasEl.value !== realEl.value; });
        anonEl.addEventListener('change', () => { aliasWrap.classList.toggle('hidden', anonEl.checked); });
    })();

    // Awareness only: on submit, warn once when the name looks like a nickname; a second tap proceeds.
    let warnedName = null;
    async function nameNeedsWarning(name) {
        const warn = document.getElementById('realNameWarn');
        if (warnedName === name) return false;
        try {
            // Never keep the payer waiting: give up after 8s and let the submit continue.
            const ctrl = new AbortController();
            const abortTimer = setTimeout(() => ctrl.abort(), 8000);
            const res = await fetch('/name-check', {
                signal: ctrl.signal,
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' },
                body: JSON.stringify({ name }),
            });
            clearTimeout(abortTimer);
            const data = await res.json();
            if (data.plausible === false) {
                warnedName = name;
                warn.classList.remove('hidden');
                return true;
            }
        } catch (e) { /* awareness only; ignore failures */ }
        warn.classList.add('hidden');
        return false;
    }
    document.getElementById('realName').addEventListener('input', () => document.getElementById('realNameWarn').classList.add('hidden'));

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const $ = (id) => document.getElementById(id);
    const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    const ui = window.PayUI;
    const ask = (opts) => new Promise((resolve) => ui.confirm(Object.assign({ onOk: () => resolve(true), onCancel: () => resolve(false) }, opts)));

    async function request(url, body, method = 'POST') {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok && data.success, data };
    }
    const post = request;

    // ---------- In-place refresh: swap server-rendered regions, no reload ----------
    async function refresh() {
        try {
            const res = await fetch(window.location.href, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (!res.ok) return;
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            doc.querySelectorAll('[data-region]').forEach(function (fresh) {
                const cur = document.querySelector(`[data-region="${fresh.dataset.region}"]`);
                if (cur) cur.replaceWith(fresh);
            });
            // Open <-> closed changes what the side panel offers; swap it only then, so a form being filled is kept.
            const curSide = $('poolSidePanel'), newSide = doc.getElementById('poolSidePanel');
            if (curSide && newSide && curSide.dataset.state !== newSide.dataset.state) curSide.replaceWith(newSide);
            syncBatch();
        } catch (e) { /* keep the current view if the refresh fails */ }
    }

    async function run(label, fn, fallback) {
        ui.loading.show(label);
        try {
            const { ok, data } = await fn();
            if (ok) {
                await refresh();
                ui.loading.hide();
                ui.toast.success(data.message || 'Berhasil.');
            } else {
                ui.loading.hide();
                ui.toast.error(data.message || (data.errors ? Object.values(data.errors).flat()[0] : fallback));
            }
        } catch (e) {
            ui.loading.hide();
            ui.toast.error('Terjadi kesalahan jaringan.');
        }
    }

    // ---------- Batch confirm modal ----------
    const batchModal = $('poolBatchModal');
    const batchItems = () => batchModal ? Array.from(batchModal.querySelectorAll('.pool-batch-item')) : [];
    function syncBatch() {
        if (!batchModal) return;
        const items = batchItems();
        const checked = items.filter(i => i.checked);
        const sum = checked.reduce((t, i) => t + Number(i.dataset.amount), 0);
        $('poolBatchRatio').textContent = `${checked.length}/${items.length}`;
        $('poolBatchCount').textContent = `${checked.length} orang terpilih`;
        $('poolBatchAmount').textContent = rupiah(sum);
        $('poolBatchAll').checked = items.length > 0 && checked.length === items.length;
        $('btnSubmitPoolBatch').disabled = checked.length === 0;
        if (items.length === 0) closeBatch();
    }
    function openBatch() {
        batchItems().forEach(i => i.checked = true);
        batchModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        syncBatch();
    }
    function closeBatch() {
        if (!batchModal || batchModal.classList.contains('hidden')) return;
        batchModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    // ---------- Delegated events ----------
    document.addEventListener('click', async function (e) {
        const t = e.target.closest('button, a, [data-confirm], [data-reject], [data-unconfirm]');
        if (!t) {
            if (e.target === batchModal) closeBatch();
            return;
        }

        // Participant flow
        if (t.id === 'btnProceed') {
            showError('');
            if ($('realName').value.trim().length < 2) { showError('Nama pembayar wajib diisi.'); return; }
            const proceedHtml = t.innerHTML;
            t.disabled = true;
            t.innerHTML = '<div class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></div><span>Memeriksa nama...</span>';
            const needsWarning = await nameNeedsWarning($('realName').value.trim());
            t.disabled = false;
            t.innerHTML = proceedHtml;
            if (needsWarning) { $('realName').focus(); return; }
            const { ok, data } = await post(`/p/${slug}/calculate`, { amount: currentAmount() });
            if (!ok) { showError(data.message || 'Nominal tidak valid.'); return; }
            $('payTotal').textContent = rupiah(data.total_payable);
            const qr = $('qrContainer');
            qr.innerHTML = '';
            $('qrisBlock').classList.toggle('hidden', !data.dynamic_qris_payload);
            if (data.dynamic_qris_payload) {
                new QRCode(qr, { text: data.dynamic_qris_payload, width: 200, height: 200, colorDark: '#064E3B', colorLight: '#FFFFFF', correctLevel: QRCode.CorrectLevel.M });
            }
            $('stepForm').classList.add('hidden');
            $('stepPay').classList.remove('hidden');
            return;
        }
        if (t.id === 'btnBack') {
            $('stepPay').classList.add('hidden');
            $('stepForm').classList.remove('hidden');
            return;
        }
        if (t.id === 'btnPaid') {
            t.disabled = true;
            const { ok, data } = await post(`/p/${slug}/contribute`, {
                real_name: $('realName').value.trim(),
                payer_name: $('isAnonymous').checked ? '' : $('payerName').value.trim(),
                amount: currentAmount(),
                is_anonymous: $('isAnonymous').checked,
            });
            t.disabled = false;
            if (ok) {
                $('stepPay').classList.add('hidden');
                $('stepDone').classList.remove('hidden');
                refresh();
            } else {
                $('stepPay').classList.add('hidden');
                $('stepForm').classList.remove('hidden');
                showError(data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal mengirim pembayaran.'));
            }
            return;
        }
        if (t.id === 'btnAgain') {
            // Start a fresh contribution: clear every field (events reset the alias autofill and anonymous toggle).
            ['realName', 'payerName', 'payAmount'].forEach(id => {
                const el = $(id);
                if (el) { el.value = ''; el.dispatchEvent(new Event('input', { bubbles: true })); }
            });
            const anon = $('isAnonymous');
            if (anon.checked) { anon.checked = false; anon.dispatchEvent(new Event('change', { bubbles: true })); }
            showError('');
            $('stepDone').classList.add('hidden');
            $('stepForm').classList.remove('hidden');
            return;
        }

        // Copy helpers
        if (t.id === 'btnCopyLink') {
            try {
                await navigator.clipboard.writeText(t.dataset.url);
                $('copyText').textContent = 'Tautan Disalin!';
                $('copyIcon').className = 'fa-light fa-check text-xs text-emerald-600';
                ui.toast.success('Tautan kumpul dana berhasil disalin!');
            } catch (err) {
                window.prompt('Salin tautan ini:', t.dataset.url);
            }
            setTimeout(function () {
                if ($('copyText')) $('copyText').textContent = 'Salin Tautan';
                if ($('copyIcon')) $('copyIcon').className = 'fa-light fa-copy text-xs text-emerald-800';
            }, 2500);
            return;
        }
        if (t.classList.contains('btn-copy')) {
            navigator.clipboard?.writeText(t.dataset.copy);
            t.textContent = 'Tersalin';
            setTimeout(() => t.textContent = 'Salin', 1500);
            return;
        }

        // Host: approve / reject
        if (t.dataset.confirm) {
            const row = t.closest('[data-row]');
            const yes = await ask({
                title: 'Konfirmasi Dana Masuk',
                message: `Konfirmasi bahwa dana dari ${row.dataset.name} sejumlah ${row.dataset.amountLabel} sudah masuk ke rekening/QRIS kamu?`,
                okText: 'Ya, Konfirmasi', cancelText: 'Batal',
            });
            if (yes) run('Mengonfirmasi pembayaran...', () => post(`/p/${slug}/contributions/${t.dataset.confirm}/confirm`), 'Gagal mengonfirmasi.');
            return;
        }
        if (t.dataset.unconfirm) {
            const row = t.closest('[data-row]');
            const yes = await ask({
                title: 'Batalkan Konfirmasi?',
                message: `Pembayaran dari ${row.dataset.name} (${row.dataset.amountLabel}) akan dikembalikan ke status menunggu konfirmasi dan tidak dihitung ke total.`,
                okText: 'Ya, Batalkan', cancelText: 'Kembali', danger: true,
            });
            if (yes) run('Membatalkan konfirmasi...', () => post(`/p/${slug}/contributions/${t.dataset.unconfirm}/unconfirm`), 'Gagal membatalkan konfirmasi.');
            return;
        }
        if (t.dataset.reject) {
            const row = t.closest('[data-row]');
            const yes = await ask({
                title: 'Tolak Klaim Pembayaran?',
                message: `Klaim dari ${row.dataset.name} (${row.dataset.amountLabel}) akan dihapus dan tidak dihitung ke total.`,
                okText: 'Ya, Tolak', cancelText: 'Batal', danger: true,
            });
            if (yes) run('Menolak klaim...', () => post(`/p/${slug}/contributions/${t.dataset.reject}/reject`, null, 'DELETE'), 'Gagal menolak.');
            return;
        }

        // Host: batch modal
        if (t.id === 'btnBatchConfirm' || t.id === 'btnPoolBannerBatch') { openBatch(); return; }
        if (t.id === 'btnClosePoolBatch' || t.id === 'btnCancelPoolBatch') { closeBatch(); return; }
        if (t.id === 'btnSubmitPoolBatch') {
            const ids = batchItems().filter(i => i.checked).map(i => Number(i.value));
            closeBatch();
            run('Mengonfirmasi pembayaran...', () => post(`/p/${slug}/contributions/batch-confirm`, { contribution_ids: ids }), 'Gagal mengonfirmasi.');
            return;
        }

        // Host: delete pool (leaves the page, so this one navigates to the dashboard)
        if (t.id === 'btnPoolDelete') {
            const yes = await ask({
                title: 'Hapus Kumpul Dana?',
                message: `Apakah Anda yakin ingin menghapus ${@json($pool->title)}? Seluruh riwayat pembayaran akan dihapus permanen.`,
                okText: 'Ya, Hapus', cancelText: 'Batal', danger: true,
            });
            if (!yes) return;
            ui.loading.show('Menghapus...');
            try {
                const { ok, data } = await request(`/pools/{{ $pool->id }}`, null, 'DELETE');
                if (ok) { window.location.href = @json(route('dashboard')); return; }
                ui.loading.hide();
                ui.toast.error(data.message || 'Gagal menghapus.');
            } catch (err) { ui.loading.hide(); ui.toast.error('Terjadi kesalahan jaringan.'); }
        }
    });

    document.addEventListener('change', function (e) {
        if (!batchModal || !batchModal.contains(e.target)) return;
        if (e.target.id === 'poolBatchAll') batchItems().forEach(i => i.checked = e.target.checked);
        syncBatch();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && batchModal && !batchModal.classList.contains('hidden') && !document.querySelector('.ui-dlg-backdrop')) closeBatch();
    });

    // Host: close / reopen (no page reload)
    document.addEventListener('submit', async function (e) {
        if (e.target.id !== 'poolCloseForm') return;
        e.preventDefault();
        const reopen = e.target.dataset.closed === '1';
        const yes = await ask(reopen
            ? { title: 'Buka Kembali Kumpul Dana?', message: 'Teman bisa kembali ikut bayar lewat link ini.', okText: 'Ya, Buka', cancelText: 'Batal' }
            : { title: 'Tutup Kumpul Dana?', message: 'Teman tidak bisa lagi ikut bayar. Kamu tetap bisa membukanya kembali nanti.', okText: 'Ya, Tutup', cancelText: 'Batal', danger: true });
        if (yes) run(reopen ? 'Membuka kembali...' : 'Menutup...', () => request(`/p/${slug}/close`), 'Gagal mengubah status.');
    }, true);

    function showError(msg) {
        const el = $('formError');
        if (!el) return;
        el.textContent = msg;
        el.classList.toggle('hidden', !msg);
    }
    function currentAmount() {
        return isFixed ? null : window.rupiahDigits($('payAmount').value);
    }
})();
</script>
@endpush
