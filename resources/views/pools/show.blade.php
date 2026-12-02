@extends('layouts.app')

@section('title', $pool->title.' - Kumpul Dana PayMe')
@section('meta_description', 'Ikut kumpul dana "'.$pool->title.'" dari '.$pool->user->name.'. Bayar lewat QRIS atau transfer bank.')

@section('content')
@php
    $fmt = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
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
<div class="max-w-2xl mx-auto space-y-5 pb-16">

    <!-- Header -->
    <div class="card-solid rounded-2xl overflow-hidden bg-white border-2 {{ $isOpen ? 'border-emerald-600/70' : 'border-zinc-300' }} shadow-sm">
        @if($isOpen)
            <div class="px-5 sm:px-6 py-2.5 bg-emerald-700 text-white flex items-center justify-between gap-2 text-xs font-bold" role="status">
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
            <div class="px-5 sm:px-6 py-2.5 bg-zinc-700 text-white flex items-center justify-between gap-2 text-xs font-bold" role="status">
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
                <h1 class="text-xl sm:text-2xl font-black text-zinc-900 tracking-tight">{{ $pool->title }}</h1>
            </div>
        </div>

        @if($pool->description)
            <p class="text-sm text-zinc-600 leading-relaxed whitespace-pre-line">{{ $pool->description }}</p>
        @endif

        <div class="space-y-2">
            <div class="flex items-baseline justify-between gap-2">
                <div class="text-2xl font-black {{ $isOpen ? 'text-emerald-900' : 'text-zinc-700' }} tabular-nums" id="confirmedTotal">{{ $fmt($pool->confirmed_total) }}</div>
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

    <!-- Contribute -->
    @if($isOpen)
        <div class="card-solid rounded-2xl p-5 sm:p-6 bg-white border border-zinc-200/90 shadow-sm space-y-4" id="contributeCard">
            <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
                <i class="fa-light fa-hand-holding-dollar text-emerald-700"></i>
                <span>Ikut Bayar</span>
            </h2>

            <div id="stepForm" class="space-y-3">
                <div>
                    <label for="payerName" class="block text-xs font-bold text-zinc-700 mb-1.5">Nama kamu <span class="text-rose-500">*</span></label>
                    <input type="text" id="payerName" maxlength="100" placeholder="Agar host mengenali transfermu" class="{{ $field }}">
                </div>

                @if($pool->isFixed())
                    <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/70 flex items-center justify-between">
                        <span class="text-xs font-semibold text-emerald-900">Nominal yang harus dibayar</span>
                        <span class="text-base font-black text-emerald-900 tabular-nums">{{ $fmt($pool->fixed_amount) }}</span>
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
                    <input type="checkbox" id="isAnonymous" class="w-4 h-4 rounded border-zinc-300 cursor-pointer accent-emerald-800">
                    <span class="text-xs text-zinc-600">Sembunyikan nama saya dari peserta lain</span>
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
                    <div id="payTotal" class="text-3xl font-black text-emerald-900 tabular-nums"></div>
                </div>

                <div id="qrisBlock" class="hidden text-center space-y-2">
                    @if($pool->qris_merchant_name)
                        <div class="text-xs leading-tight">
                            <div class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Penerima QRIS</div>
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
                                    <div class="text-[10px] text-zinc-400 mt-0.5">a.n {{ $bank->account_holder }}</div>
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
            </div>
        </div>
    @elseif($pool->hasReachedTarget())
        <div class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200/80 text-emerald-900 text-sm font-medium">Target kumpul dana sudah tercapai. Terima kasih semuanya!</div>
    @else
        <div class="p-4 rounded-2xl bg-zinc-100 border border-zinc-200 text-zinc-700 text-sm font-medium">Kumpul dana ini sudah ditutup.</div>
    @endif

    <!-- Host panel -->
    @if($isHost)
        <div class="card-solid rounded-2xl p-5 sm:p-6 bg-white border border-zinc-200/90 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
                    <i class="fa-light fa-shield-check text-emerald-700"></i>
                    <span>Menunggu Konfirmasimu ({{ $pending->count() }})</span>
                </h2>
                <div class="flex items-center gap-2">
                    @if($pending->count() > 1)
                        <button type="button" id="btnBatchConfirm" class="touch-target px-3 py-1.5 rounded-lg btn-primary text-xs font-bold cursor-pointer">Konfirmasi Semua</button>
                    @endif
                    <form action="{{ route('pools.close', $pool->slug) }}" method="POST">
                        @csrf
                        <button type="submit" class="touch-target px-3 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 border border-zinc-200 text-xs font-bold text-zinc-700 cursor-pointer">
                            {{ $pool->status === 'closed' ? 'Buka Kembali' : 'Tutup Kumpul Dana' }}
                        </button>
                    </form>
                </div>
            </div>

            @forelse($pending as $c)
                <div class="flex items-center justify-between gap-3 py-2.5 border-t border-zinc-100 first:border-t-0">
                    <div class="text-xs">
                        <div class="font-bold text-zinc-900">{{ $c->payer_name }} @if($c->is_anonymous)<span class="text-[10px] font-semibold text-zinc-400">(anonim)</span>@endif</div>
                        <div class="text-zinc-500 tabular-nums">{{ $fmt($c->amount) }} &bull; {{ $c->created_at->locale('id')->diffForHumans() }}</div>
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
    <div class="card-solid rounded-2xl p-5 sm:p-6 bg-white border border-zinc-200/90 shadow-sm space-y-3">
        <h2 class="text-sm sm:text-base font-bold text-zinc-900 flex items-center gap-2">
            <i class="fa-light fa-users text-emerald-700"></i>
            <span>Yang Sudah Bayar ({{ $confirmed->count() }})</span>
        </h2>
        @forelse($confirmed as $c)
            <div class="flex items-center justify-between py-2 border-t border-zinc-100 first:border-t-0 text-xs">
                <span class="font-semibold text-zinc-800">{{ $c->public_name }}</span>
                <span class="font-bold text-emerald-900 tabular-nums">{{ $fmt($c->amount) }}</span>
            </div>
        @empty
            <p class="text-xs text-zinc-500">Belum ada pembayaran yang dikonfirmasi.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
@include('pools.partials.rupiah-input')
<script src="{{ asset('vendor/qrcodejs/qrcode.min.js') }}"></script>
<script>
(function () {
    const slug = @json($pool->slug);
    const isFixed = @json($pool->isFixed());
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const $ = (id) => document.getElementById(id);
    const rupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    async function post(url, body, method = 'POST') {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok && data.success, data };
    }

    function showError(msg) {
        const el = $('formError');
        el.textContent = msg;
        el.classList.toggle('hidden', !msg);
    }

    function currentAmount() {
        return isFixed ? null : window.rupiahDigits($('payAmount').value);
    }

    // Participant flow
    if ($('btnProceed')) {
        $('btnProceed').addEventListener('click', async function () {
            showError('');
            if (!$('payerName').value.trim()) { showError('Nama kamu wajib diisi.'); return; }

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
        });

        $('btnBack').addEventListener('click', function () {
            $('stepPay').classList.add('hidden');
            $('stepForm').classList.remove('hidden');
        });

        $('btnPaid').addEventListener('click', async function () {
            this.disabled = true;
            const { ok, data } = await post(`/p/${slug}/contribute`, {
                payer_name: $('payerName').value.trim(),
                amount: currentAmount(),
                is_anonymous: $('isAnonymous').checked,
            });
            if (ok) {
                $('stepPay').classList.add('hidden');
                $('stepDone').classList.remove('hidden');
                setTimeout(() => window.location.reload(), 1800);
            } else {
                this.disabled = false;
                $('stepPay').classList.add('hidden');
                $('stepForm').classList.remove('hidden');
                showError(data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal mengirim pembayaran.'));
            }
        });
    }

    const btnCopyLink = $('btnCopyLink');
    if (btnCopyLink) {
        btnCopyLink.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(btnCopyLink.dataset.url);
                $('copyText').textContent = 'Tautan Disalin!';
                $('copyIcon').className = 'fa-light fa-check text-xs text-emerald-600';
                if (window.Notiflix) Notiflix.Notify.success('Tautan kumpul dana berhasil disalin!');
            } catch (e) {
                window.prompt('Salin tautan ini:', btnCopyLink.dataset.url);
            }
            setTimeout(function () {
                $('copyText').textContent = 'Salin Tautan';
                $('copyIcon').className = 'fa-light fa-copy text-xs text-emerald-800';
            }, 2500);
        });
    }

    document.querySelectorAll('.btn-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            navigator.clipboard?.writeText(btn.dataset.copy);
            btn.textContent = 'Tersalin';
            setTimeout(() => btn.textContent = 'Salin', 1500);
        });
    });

    // Host actions
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const { ok, data } = await post(`/p/${slug}/contributions/${btn.dataset.confirm}/confirm`);
            ok ? window.location.reload() : alert(data.message || 'Gagal mengonfirmasi.');
        });
    });
    document.querySelectorAll('[data-reject]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (!confirm('Tolak klaim pembayaran ini?')) return;
            const { ok, data } = await post(`/p/${slug}/contributions/${btn.dataset.reject}/reject`, null, 'DELETE');
            ok ? window.location.reload() : alert(data.message || 'Gagal menolak.');
        });
    });
    if ($('btnBatchConfirm')) {
        const ids = Array.from(document.querySelectorAll('[data-confirm]')).map(b => Number(b.dataset.confirm));
        $('btnBatchConfirm').addEventListener('click', async function () {
            const { ok, data } = await post(`/p/${slug}/contributions/batch-confirm`, { contribution_ids: ids });
            ok ? window.location.reload() : alert(data.message || 'Gagal mengonfirmasi.');
        });
    }
})();
</script>
@endpush
