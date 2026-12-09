@extends('layouts.shell')

@section('title', 'Buat Patungan Baru - PayMe')
@section('page_title', 'Buat Patungan')
@section('back', route('dashboard'))
@section('meta_description', 'Buat tagihan patungan baru, scan struk dengan AI Vision atau input pesanan manual dengan pembagian proporsional yang adil.')

@section('styles')
<style>
    /* Tactile stepper button styles */
    .stepper-btn {
        touch-action: manipulation;
        user-select: none;
    }
    .stepper-btn:active {
        transform: scale(0.92);
    }
</style>
@endsection

@section('content')
<div class="stagger max-w-6xl mx-auto space-y-5 pb-28 xl:pb-12">

    <div class="hidden lg:block">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-emerald-800 transition-colors">
            <i class="fa-light fa-arrow-left text-xs"></i>
            <span>Kembali ke Dashboard</span>
        </a>
        <h1 class="mt-2 text-2xl font-extrabold text-zinc-900 tracking-tight">Buat Patungan</h1>
        <p class="mt-1 text-sm text-zinc-500">Scan struk dengan AI atau input manual, lalu bagikan link ke teman.</p>
    </div>

    <x-form.errors />

    <form action="{{ route('bills.store') }}" method="POST" enctype="multipart/form-data" id="createBillForm" data-manual-loading="true" class="space-y-5 xl:space-y-0 xl:grid xl:grid-cols-[minmax(0,1fr)_21rem] xl:gap-6 xl:items-start">
        @csrf

        <div class="space-y-5 min-w-0">

            <x-form.section step="1" title="Informasi Patungan">
                <x-slot:action>
                    <span class="inline-flex items-center gap-1.5 max-w-[10rem] px-2.5 py-1 rounded-full text-[11px] font-medium bg-zinc-100 text-zinc-700 border border-zinc-200/60">
                        <i class="fa-light fa-user-circle text-emerald-700"></i>
                        <span class="truncate">Host: <strong class="text-zinc-900">{{ $user->name }}</strong></span>
                    </span>
                </x-slot:action>
                <div>
                    <label for="title" class="form-label">Nama Acara / Pesanan <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="form-prefix"><i class="fa-light fa-utensils"></i></span>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Contoh: Makan Siang Bebek Sinjay, Kopi Sore Tim" class="form-input has-prefix @error('title') has-error @enderror">
                    </div>
                    @error('title')
                        <p class="form-error"><i class="fa-light fa-circle-exclamation"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </x-form.section>

            <x-form.section step="2" title="Daftar Pesanan & Biaya">
            <!-- AI OCR Dropzone Area -->
            <div id="aiSection" class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-200/70 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="text-xs font-bold text-emerald-950 flex items-center gap-1.5">
                        <i class="fa-light fa-wand-magic-sparkles text-emerald-700"></i>
                        <span>Scan Struk (AI)</span>
                    </span>

                    <!-- Price format selector & guide button -->
                    <div class="flex items-center gap-2 text-[11px] text-zinc-600 flex-wrap">
                        <div class="flex items-center gap-1">
                            <label for="receiptPriceType" class="text-zinc-500 font-medium">Format Struk:</label>
                            <select id="receiptPriceType" name="receipt_price_type" class="bg-white border border-zinc-300 rounded-lg px-2.5 py-1 text-xs text-zinc-800 focus:outline-none focus:border-emerald-700 font-medium shadow-2xs cursor-pointer">
                                <option value="unit_price" selected>Harga Satuan</option>
                                <option value="total_price">Harga Total</option>
                            </select>
                        </div>
                        <button type="button" id="btnToggleFormatInfo" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-800 hover:text-emerald-900 bg-white hover:bg-emerald-50 border border-emerald-300/80 px-2 py-1 rounded-lg shadow-2xs cursor-pointer transition-colors" title="Lihat panduan memilih format">
                            <i class="fa-light fa-circle-question text-emerald-700"></i>
                            <span>Panduan Format</span>
                        </button>
                    </div>
                </div>

                <!-- Dynamic One-Liner Format Hint -->
                <div id="activeFormatHint" class="text-[11px] text-emerald-900 bg-emerald-100/60 border border-emerald-200/70 px-3 py-1.5 rounded-lg flex items-center gap-2">
                    <i class="fa-light fa-circle-info text-emerald-700 shrink-0 text-xs"></i>
                    <span id="activeFormatHintText"><strong>Format Harga Satuan:</strong> Pilih jika nominal di struk adalah harga 1 item (misal <code>2x Nasi Goreng @ 25.000</code>, tertulis 25.000). AI langsung mencatat Rp 25.000.</span>
                </div>

                <!-- Detailed Format Comparison Guide (Collapsible) -->
                <div id="formatDetailBox" class="hidden p-3.5 rounded-xl bg-white border border-emerald-200 shadow-xs space-y-3 text-xs">
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs">
                                <i class="fa-light fa-book-open"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-zinc-900 text-xs">Kapan Harus Memilih Format?</h4>
                                <p class="text-[11px] text-zinc-400">Panduan agar pembagian harga patungan per orang akurat</p>
                            </div>
                        </div>
                        <button type="button" id="btnCloseFormatDetail" class="text-zinc-400 hover:text-zinc-600 p-1 text-xs cursor-pointer" title="Tutup panduan">
                            <i class="fa-light fa-xmark text-sm"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <!-- Card 1: Harga Satuan -->
                        <div class="p-3 rounded-xl border border-emerald-200/80 bg-emerald-50/30 space-y-2 flex flex-col justify-between">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-emerald-950 text-xs flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        1. Harga Satuan (Default)
                                    </span>
                                    <span class="text-[11px] font-bold text-emerald-800 bg-emerald-100 px-1.5 py-0.5 rounded-lg uppercase">Umum</span>
                                </div>
                                <p class="text-[11px] text-zinc-600 leading-relaxed">
                                    <strong class="text-emerald-950">Kapan harus memilih:</strong><br>
                                    Pilih opsi ini jika kolom nominal harga di struk menampilkan <strong>harga per 1 unit / item</strong> barang, bukan jumlah total dari pesanan tersebut.
                                </p>
                            </div>

                            <div class="space-y-1 pt-1">
                                <div class="bg-white p-2 rounded-lg border border-zinc-200 text-[11px] space-y-1 font-mono text-zinc-700">
                                    <div class="text-[11px] font-sans text-zinc-400 font-semibold uppercase">Contoh Baris di Struk:</div>
                                    <div class="flex justify-between font-bold text-zinc-900">
                                        <span>2x Nasi Goreng @ 25.000</span>
                                        <span>25.000</span>
                                    </div>
                                </div>
                                <div class="text-[11px] text-emerald-800 flex items-center gap-1 pt-0.5 font-medium">
                                    <i class="fa-light fa-check text-emerald-600"></i>
                                    <span>AI mencatat harga satuan: <strong>Rp 25.000 / item</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Harga Total -->
                        <div class="p-3 rounded-xl border border-blue-200/80 bg-blue-50/30 space-y-2 flex flex-col justify-between">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-blue-950 text-xs flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                        2. Harga Total
                                    </span>
                                    <span class="text-[11px] font-bold text-blue-800 bg-blue-100 px-1.5 py-0.5 rounded-lg uppercase">Subtotal Baris</span>
                                </div>
                                <p class="text-[11px] text-zinc-600 leading-relaxed">
                                    <strong class="text-blue-950">Kapan harus memilih:</strong><br>
                                    Pilih opsi ini jika kolom nominal harga di struk menampilkan <strong>total harga dari kuantitas tersebut</strong> (misal 2 item langsung tertulis totalnya).
                                </p>
                            </div>

                            <div class="space-y-1 pt-1">
                                <div class="bg-white p-2 rounded-lg border border-zinc-200 text-[11px] space-y-1 font-mono text-zinc-700">
                                    <div class="text-[11px] font-sans text-zinc-400 font-semibold uppercase">Contoh Baris di Struk:</div>
                                    <div class="flex justify-between font-bold text-zinc-900">
                                        <span>2x Nasi Goreng</span>
                                        <span>50.000</span>
                                    </div>
                                </div>
                                <div class="text-[11px] text-blue-800 flex items-center gap-1 pt-0.5 font-medium">
                                    <i class="fa-light fa-calculator text-blue-600"></i>
                                    <span>AI membagi: Rp 50.000 ÷ 2 = <strong>Rp 25.000 / item</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-2 rounded-lg bg-zinc-50 border border-zinc-200/80 text-[11px] text-zinc-500 flex items-start gap-1.5">
                        <i class="fa-light fa-lightbulb text-amber-500 text-xs mt-0.5 shrink-0"></i>
                        <span><strong>Tips Cepat:</strong> Cek baris item yang kuantitasnya lebih dari 1 (misal 2x atau 3x). Jika angka di ujung kolom adalah harga satuan per barang/item, pilih <em>Harga Satuan</em>. Jika angka di ujung kolom adalah total belanja untuk item tersebut, pilih <em>Harga Total</em>.</span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <label for="receiptFileInput" class="w-full flex flex-col items-center justify-center p-4 border-2 border-dashed border-emerald-300 hover:border-emerald-500 rounded-xl bg-white hover:bg-emerald-50/30 cursor-pointer transition-colors text-center group">
                        <i class="fa-light fa-cloud-arrow-up text-2xl text-emerald-700 mb-1 transition-transform group-hover:-translate-y-0.5"></i>
                        <span class="text-xs font-bold text-zinc-800">Pilih / Foto Struk Belanja</span>
                        <span class="text-[11px] text-zinc-400 mt-0.5">JPG, PNG, atau Screenshot GoFood/Grab/Shopee</span>
                        <input type="file" id="receiptFileInput" name="receipt_images[]" multiple accept="image/*" class="hidden">
                    </label>
                </div>

                <!-- AI Processing Progress State -->
                <div id="aiLoadingIndicator" class="hidden p-3 rounded-xl bg-emerald-800 text-white flex items-center justify-center gap-3 shadow-xs">
                    <div class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                    <span class="text-xs font-semibold" id="aiLoadingText">Menganalisis gambar struk via AI Vision...</span>
                </div>

                <!-- AI Alert Message -->
                <div id="aiAlert" class="hidden p-3 rounded-xl text-xs font-medium"></div>
            </div>

                <!-- Items List Container -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-zinc-700 uppercase tracking-wider">Item Tagihan</span>
                        <button type="button" id="btnAddItem" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200/60 transition-colors">
                            <i class="fa-light fa-plus text-[11px]"></i>
                            <span>Tambah Item</span>
                        </button>
                    </div>

                    <div id="itemsContainer" class="space-y-2"></div>

                    <div id="emptyItemsState" class="hidden text-center py-6 border border-dashed border-zinc-300 rounded-xl text-zinc-500 text-xs">
                        <i class="fa-light fa-cart-shopping text-xl mb-1 block text-zinc-400"></i>
                        <span>Belum ada item tagihan. Klik <strong>Tambah Item</strong> atau <strong>Pindai Struk</strong>.</span>
                    </div>
                </div>

                <!-- Biaya Tambahan & Diskon -->
                <div class="pt-4 border-t border-zinc-100 space-y-3">
                    <span class="text-xs font-bold text-zinc-700 uppercase tracking-wider block">Biaya Tambahan & Diskon</span>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="inputDiscount" class="form-label !text-emerald-800">Diskon / Voucher Promo</label>
                            <div class="relative">
                                <span class="form-prefix !text-emerald-700 font-bold">-Rp</span>
                                <input type="number" inputmode="decimal" id="inputDiscount" name="discount" min="0" step="any" value="{{ old('discount', 0) }}" placeholder="0" class="form-input has-prefix pl-11 tabular-nums font-bold bg-emerald-50/40 border-emerald-300 text-emerald-950">
                            </div>
                        </div>
                        <div>
                            <label for="inputDeliveryFee" class="form-label">Ongkos Kirim</label>
                            <div class="relative">
                                <span class="form-prefix">Rp</span>
                                <input type="number" inputmode="decimal" id="inputDeliveryFee" name="delivery_fee" min="0" step="any" value="{{ old('delivery_fee', 0) }}" placeholder="0" class="form-input has-prefix tabular-nums">
                            </div>
                        </div>
                        <div>
                            <label for="inputServiceFee" class="form-label">Biaya Layanan / Lainnya</label>
                            <div class="relative">
                                <span class="form-prefix">Rp</span>
                                <input type="number" inputmode="decimal" id="inputServiceFee" name="service_fee" min="0" step="any" value="{{ old('service_fee', 0) }}" placeholder="0" class="form-input has-prefix tabular-nums">
                            </div>
                        </div>
                    </div>

                    <div class="xl:hidden">
                        @include('bills.partials.create-summary')
                    </div>
                </div>
            </x-form.section>

            @include('partials.payout-fields', ['qrisStep' => 3, 'bankStep' => 4])
        </div>

        <!-- Summary rail (xl and up) -->
        <aside id="createSummaryPanel" class="hidden xl:block card-solid rounded-2xl p-5 space-y-4 xl:self-start xl:sticky xl:top-24" aria-label="Ringkasan patungan">
            <h2 class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                <i class="fa-light fa-receipt text-emerald-700"></i>
                <span>Ringkasan</span>
            </h2>
            <div class="space-y-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Acara</p>
                <p data-sum="title" class="text-sm font-bold text-zinc-900 break-words">-</p>
                <p class="text-xs text-zinc-500"><span data-sum="count">(0 item)</span> &bull; <span data-sum="payment">-</span></p>
            </div>
            @include('bills.partials.create-summary')
            <button type="button" data-submit-bill class="touch-target w-full px-5 py-2.5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all">
                <span>Buat Link Patungan</span>
                <i class="fa-light fa-arrow-right text-xs"></i>
            </button>
        </aside>
    </form>
</div>

<!-- Action bar (below xl) -->
<div class="create-bar">
    <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
        <div class="min-w-0">
            <span class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider block">Target Patungan</span>
            <div class="flex items-baseline gap-1.5">
                <span data-sum="grand" class="text-lg sm:text-xl font-extrabold text-emerald-900 tabular-nums">Rp 0</span>
                <span data-sum="count" class="text-[11px] text-zinc-500 font-medium">(0 item)</span>
            </div>
        </div>
        <button type="button" data-submit-bill class="touch-target shrink-0 px-5 sm:px-6 py-2.5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center gap-2 transition-all">
            <span>Buat Link Patungan</span>
            <i class="fa-light fa-arrow-right text-xs"></i>
        </button>
    </div>
</div>

<!-- ==========================================
     MODAL: KONFIRMASI & PERIKSA ULANG TAGIHAN
     ========================================== -->
<div id="confirmSubmitModal" class="modal-backdrop fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="confirmSubmitModalTitle">
    <div class="modal-panel my-auto">
        <div class="modal-handle" aria-hidden="true"><span></span></div>
        <div class="modal-head items-start">
            <div class="min-w-0">

            {{-- <div class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200/80 shadow-2xs mb-0.5">
                <i class="fa-light fa-clipboard-check text-xl"></i>
            </div> --}}
            <h3 id="confirmSubmitModalTitle" class="modal-title">
                Konfirmasi & Cek Ulang Tagihan
            </h3>
            <p class="modal-subtitle">
                Tinjau rincian patungan sebelum link dibagikan ke teman-temanmu.
            </p>
            </div>
            <button type="button" id="btnCloseConfirmModal" class="modal-close" aria-label="Tutup konfirmasi">
                <i class="fa-light fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Modal Body (Scrollable with touch-action) -->
        <div class="modal-body">
            <!-- AI Disclaimer & Warning Box -->
            <div class="p-3.5 rounded-2xl bg-amber-50/80 border border-amber-200/90 space-y-2.5 text-left">
                <div class="flex items-start gap-2.5">
                    <div class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-light fa-triangle-exclamation text-xs"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-amber-950">Peringatan: Periksa Hasil Pindai AI</h4>
                        <p class="text-[11px] text-amber-900/90 leading-relaxed">
                            Jika kamu menggunakan fitur Scan Struk, perlu diingat bahwa <strong>AI sangat mungkin melakukan kesalahan</strong> dalam mengenali nominal harga, kuantitas, atau teks nama pesanan.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Bill Snapshot Box -->
            <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2 border-b border-zinc-200 pb-2">
                    <span class="text-zinc-500 font-medium break-words">Nama Acara:</span>
                    <span id="confirmModalEventTitle" class="font-bold text-zinc-900 break-words max-w-[210px] text-right">-</span>
                </div>

                <div class="flex items-center justify-between gap-2 text-zinc-600">
                    <span class="break-words">Daftar Pesanan:</span>
                    <span id="confirmModalItemCount" class="font-semibold text-zinc-800 tabular-nums flex-shrink-0 whitespace-nowrap text-right">0 pesanan</span>
                </div>

                <div class="flex items-center justify-between gap-2 text-zinc-600">
                    <span class="break-words">Subtotal Item:</span>
                    <span id="confirmModalSubtotal" class="font-semibold text-zinc-800 tabular-nums flex-shrink-0 whitespace-nowrap text-right">Rp 0</span>
                </div>

                <div id="confirmModalDeliveryRow" class="flex items-center justify-between gap-2 text-zinc-600 hidden">
                    <span class="break-words">Ongkos Kirim:</span>
                    <span id="confirmModalDelivery" class="font-medium text-zinc-900 tabular-nums flex-shrink-0 whitespace-nowrap text-right">Rp 0</span>
                </div>

                <div id="confirmModalServiceRow" class="flex items-center justify-between gap-2 text-zinc-600 hidden">
                    <span class="break-words">Biaya Layanan:</span>
                    <span id="confirmModalService" class="font-medium text-zinc-900 tabular-nums flex-shrink-0 whitespace-nowrap text-right">Rp 0</span>
                </div>

                <div id="confirmModalDiscountRow" class="flex items-center justify-between gap-2 text-emerald-700 hidden">
                    <span class="break-words">Potongan Diskon:</span>
                    <span id="confirmModalDiscount" class="font-bold tabular-nums flex-shrink-0 whitespace-nowrap text-right">-Rp 0</span>
                </div>

                <div class="pt-2 border-t border-zinc-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="font-bold text-zinc-900 block leading-tight break-words">Total Tagihan:</span>
                        <span id="confirmModalPaymentInfo" class="text-[11px] text-zinc-400 font-normal break-words block">QRIS • Bank</span>
                    </div>
                    <span id="confirmModalGrandTotal" class="text-base font-extrabold text-emerald-800 tabular-nums flex-shrink-0 whitespace-nowrap text-right">Rp 0</span>
                </div>
            </div>
        </div>

        <!-- Fixed Footer Actions -->
        <div class="modal-foot">
                <button type="button" id="btnCancelConfirmModal" class="modal-btn-secondary">
                    <i class="fa-light fa-pen-to-square text-zinc-400 text-xs"></i>
                    <span>Cek Kembali</span>
                </button>
                <button type="button" id="btnConfirmSubmitBill" class="px-5 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span>Ya, Buat Link</span>
                    <i class="fa-light fa-arrow-right text-xs"></i>
                </button>
        </div>
    </div>
</div>

<!-- Hidden Canvas for jsQR decoding -->
<canvas id="qrCanvas" class="hidden"></canvas>
@endsection

@push('scripts')
@include('partials.payout-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let itemCounter = 0;

    const createBillForm = document.getElementById('createBillForm');
    const itemsContainer = document.getElementById('itemsContainer');
    const emptyItemsState = document.getElementById('emptyItemsState');
    const btnAddItem = document.getElementById('btnAddItem');
    const titleInput = document.getElementById('title');

    const inputDiscount = document.getElementById('inputDiscount');
    const inputDeliveryFee = document.getElementById('inputDeliveryFee');
    const inputServiceFee = document.getElementById('inputServiceFee');

    const toggleEnableBank = document.getElementById('toggleEnableBank');
    const submitButtons = document.querySelectorAll('[data-submit-bill]');

    // AI Elements
    const receiptFileInput = document.getElementById('receiptFileInput');
    const receiptPriceType = document.getElementById('receiptPriceType');
    const aiLoadingIndicator = document.getElementById('aiLoadingIndicator');
    const aiLoadingText = document.getElementById('aiLoadingText');
    const aiAlert = document.getElementById('aiAlert');
    const btnToggleFormatInfo = document.getElementById('btnToggleFormatInfo');
    const btnCloseFormatDetail = document.getElementById('btnCloseFormatDetail');
    const formatDetailBox = document.getElementById('formatDetailBox');
    const activeFormatHintText = document.getElementById('activeFormatHintText');

    function formatRupiah(number) {
        return 'Rp ' + (new Intl.NumberFormat('id-ID').format(Math.round(number || 0)));
    }

    // Every [data-sum="key"] (in-flow box, side rail, action bar) shows the same live value.
    function setSum(key, text) {
        document.querySelectorAll('[data-sum="' + key + '"]').forEach(function (node) {
            node.textContent = text;
        });
    }

    function readTotals() {
        let subtotal = 0;
        let totalQty = 0;
        const rows = itemsContainer.querySelectorAll('.item-card');

        rows.forEach(function (row) {
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const qty = parseInt(row.querySelector('.item-qty').value) || 1;
            subtotal += price * qty;
            totalQty += qty;
        });

        const discount = parseFloat(inputDiscount.value) || 0;
        const delivery = parseFloat(inputDeliveryFee.value) || 0;
        const service = parseFloat(inputServiceFee.value) || 0;

        return {
            subtotal, totalQty, discount, delivery, service,
            itemCount: rows.length,
            grandTotal: Math.max(0, subtotal + delivery + service - discount),
        };
    }

    function paymentLabel() {
        const qris = createBillForm.querySelector('input[name="qris_choice"]:checked');
        const qrisType = qris ? qris.value : 'none';
        const parts = [qrisType === 'saved' ? 'QRIS Akun' : qrisType === 'new' ? 'QRIS Baru' : 'Tanpa QRIS'];
        parts.push(toggleEnableBank && toggleEnableBank.checked ? 'Transfer Bank Aktif' : 'Bank Nonaktif');
        return parts.join(' • ');
    }

    function calculateTotals() {
        const t = readTotals();
        setSum('subtotal', formatRupiah(t.subtotal));
        setSum('delivery', formatRupiah(t.delivery));
        setSum('service', formatRupiah(t.service));
        setSum('discount', '-' + formatRupiah(t.discount));
        setSum('grand', formatRupiah(t.grandTotal));
        setSum('count', '(' + t.totalQty + ' item)');
        setSum('title', titleInput.value.trim() || '-');
        setSum('payment', paymentLabel());
    }

    // Any field change (typing, QRIS choice, bank toggle) refreshes the summary.
    createBillForm.addEventListener('input', calculateTotals);
    createBillForm.addEventListener('change', calculateTotals);

    function checkEmptyState() {
        emptyItemsState.classList.toggle('hidden', itemsContainer.querySelectorAll('.item-card').length > 0);
    }

    function addItemRow(name = '', qty = 1, price = 0) {
        const id = itemCounter++;
        const row = document.createElement('div');
        row.id = `item-row-${id}`;
        row.className = 'item-card p-3 rounded-xl bg-white border border-zinc-200 shadow-2xs space-y-2.5 sm:space-y-0 sm:flex sm:items-center sm:gap-2.5 transition-all';
        row.innerHTML = `
            <div class="sm:flex-1 min-w-0">
                <input type="text" name="items[${id}][name]" required placeholder="Nama pesanan / item" aria-label="Nama pesanan" class="item-name form-input">
            </div>
            <div class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-32 sm:flex-none">
                    <span class="form-prefix">Rp</span>
                    <input type="number" inputmode="decimal" name="items[${id}][price]" min="0" step="any" required placeholder="0" aria-label="Harga" class="item-price form-input has-prefix text-right font-bold tabular-nums">
                </div>

                <div class="inline-flex items-center rounded-xl border border-zinc-200 bg-zinc-50 p-0.5">
                    <button type="button" class="stepper-btn btn-qty-minus w-10 h-10 sm:w-9 sm:h-9 flex items-center justify-center text-zinc-600 hover:text-zinc-900 hover:bg-white rounded-lg text-xs font-bold transition-colors" aria-label="Kurangi jumlah">
                        <i class="fa-light fa-minus text-[11px]"></i>
                    </button>
                    <input type="number" name="items[${id}][qty]" min="1" aria-label="Jumlah" class="item-qty w-9 text-center bg-transparent text-sm font-bold text-zinc-900 tabular-nums focus:outline-none" readonly>
                    <button type="button" class="stepper-btn btn-qty-plus w-10 h-10 sm:w-9 sm:h-9 flex items-center justify-center text-zinc-600 hover:text-zinc-900 hover:bg-white rounded-lg text-xs font-bold transition-colors" aria-label="Tambah jumlah">
                        <i class="fa-light fa-plus text-[11px]"></i>
                    </button>
                </div>

                <button type="button" class="btn-delete-item touch-target shrink-0 flex items-center justify-center text-zinc-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors" title="Hapus Item" aria-label="Hapus item">
                    <i class="fa-light fa-trash-can text-xs"></i>
                </button>
            </div>
        `;

        // Values go through properties, never markup: receipt text from the AI may contain quotes or tags.
        row.querySelector('.item-name').value = name;
        row.querySelector('.item-price').value = price;
        const qtyInput = row.querySelector('.item-qty');
        qtyInput.value = qty;

        itemsContainer.appendChild(row);
        checkEmptyState();
        calculateTotals();

        row.querySelector('.btn-qty-minus').addEventListener('click', function () {
            const current = parseInt(qtyInput.value) || 1;
            if (current > 1) {
                qtyInput.value = current - 1;
                calculateTotals();
            }
        });

        row.querySelector('.btn-qty-plus').addEventListener('click', function () {
            qtyInput.value = (parseInt(qtyInput.value) || 1) + 1;
            calculateTotals();
        });

        row.querySelector('.btn-delete-item').addEventListener('click', function () {
            row.remove();
            checkEmptyState();
            calculateTotals();
        });
    }

    btnAddItem.addEventListener('click', function () {
        addItemRow('', 1, 0);
    });

    // Format Explanation & Dynamic Hint Handler
    function updateFormatHint() {
        if (!activeFormatHintText || !receiptPriceType) return;
        if (receiptPriceType.value === 'total_price') {
            activeFormatHintText.innerHTML = '<strong>Format Harga Total:</strong> Nominal di baris struk adalah total pesanan (misal <code>2x Nasi Goreng Rp 50.000</code>). AI otomatis membagi: <strong>Rp 50.000 ÷ 2 = Rp 25.000 / item</strong>.';
        } else {
            activeFormatHintText.innerHTML = '<strong>Format Harga Satuan:</strong> Nominal di baris struk adalah harga 1 item (misal <code>2x Nasi Goreng @ 25.000</code>, tertulis 25.000). AI langsung mencatat Rp 25.000.';
        }
    }

    if (receiptPriceType) {
        receiptPriceType.addEventListener('change', updateFormatHint);
    }

    if (btnToggleFormatInfo && formatDetailBox) {
        btnToggleFormatInfo.addEventListener('click', function () {
            formatDetailBox.classList.toggle('hidden');
        });
    }

    if (btnCloseFormatDetail && formatDetailBox) {
        btnCloseFormatDetail.addEventListener('click', function () {
            formatDetailBox.classList.add('hidden');
        });
    }

    // AI OCR Vision Handler
    if (receiptFileInput) {
        receiptFileInput.addEventListener('change', async function () {
            const files = Array.from(receiptFileInput.files);
            if (files.length === 0) return;

            aiLoadingIndicator.classList.remove('hidden');
            aiAlert.classList.add('hidden');
            aiLoadingText.textContent = `Menganalisis ${files.length} gambar struk via AI Vision...`;

            const formData = new FormData();
            files.forEach(function (file) {
                formData.append('receipt_images[]', file);
            });
            formData.append('receipt_price_type', receiptPriceType.value);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

            try {
                const response = await fetch('{{ route("bills.parse_receipt") }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                    }
                });

                const data = await response.json();
                aiLoadingIndicator.classList.add('hidden');

                if (data.success) {
                    itemsContainer.innerHTML = '';
                    if (data.items && data.items.length > 0) {
                        data.items.forEach(function (item) {
                            addItemRow(item.name, item.qty, item.price);
                        });
                    } else {
                        addItemRow('', 1, 0);
                    }

                    if (data.discount > 0) inputDiscount.value = data.discount;
                    if (data.delivery_fee > 0) inputDeliveryFee.value = data.delivery_fee;
                    if (data.service_fee > 0) inputServiceFee.value = data.service_fee;

                    if (!titleInput.value && data.merchant_name && data.merchant_name !== 'Toko / Restoran') {
                        titleInput.value = 'Makan di ' + data.merchant_name;
                    }

                    calculateTotals();

                    aiAlert.className = 'p-3 rounded-xl text-xs font-medium bg-emerald-50 text-emerald-900 border border-emerald-200 block';
                    aiAlert.innerHTML = `<i class="fa-light fa-circle-check text-emerald-600 mr-1"></i> Struk berhasil dianalisis! Ditemukan <strong>${data.items.length} item</strong> pesanan.`;
                } else {
                    aiAlert.className = 'p-3 rounded-xl text-xs font-medium bg-rose-50 text-rose-900 border border-rose-200 block';
                    aiAlert.textContent = data.error || 'Gagal memproses gambar struk.';
                }
            } catch (err) {
                aiLoadingIndicator.classList.add('hidden');
                aiAlert.className = 'p-3 rounded-xl text-xs font-medium bg-rose-50 text-rose-900 border border-rose-200 block';
                aiAlert.textContent = 'Terjadi kesalahan jaringan saat memproses struk.';
            }
        });
    }

    // ==========================================
    // Confirmation & AI Warning Modal Handler
    // ==========================================
    const confirmSubmitModal = document.getElementById('confirmSubmitModal');
    const btnCloseConfirmModal = document.getElementById('btnCloseConfirmModal');
    const btnCancelConfirmModal = document.getElementById('btnCancelConfirmModal');
    const btnConfirmSubmitBill = document.getElementById('btnConfirmSubmitBill');

    function setText(id, text) {
        const node = document.getElementById(id);
        if (node) node.textContent = text;
    }

    function setRow(rowId, valueId, amount, prefix = '') {
        const row = document.getElementById(rowId);
        if (!row) return;
        row.classList.toggle('hidden', !(amount > 0));
        if (amount > 0) setText(valueId, prefix + formatRupiah(amount));
    }

    function populateConfirmModal() {
        const t = readTotals();

        setText('confirmModalEventTitle', titleInput.value.trim() || 'Tanpa Judul Acara');
        setText('confirmModalItemCount', `${t.itemCount} jenis (${t.totalQty} item)`);
        setText('confirmModalSubtotal', formatRupiah(t.subtotal));
        setText('confirmModalGrandTotal', formatRupiah(t.grandTotal));
        setRow('confirmModalDeliveryRow', 'confirmModalDelivery', t.delivery);
        setRow('confirmModalServiceRow', 'confirmModalService', t.service);
        setRow('confirmModalDiscountRow', 'confirmModalDiscount', t.discount, '-');
        setText('confirmModalPaymentInfo', paymentLabel());
    }

    function openConfirmModal() {
        populateConfirmModal();
        if (btnConfirmSubmitBill) {
            btnConfirmSubmitBill.disabled = false;
            btnConfirmSubmitBill.classList.remove('opacity-50', 'pointer-events-none');
        }
        confirmSubmitModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeConfirmModal() {
        confirmSubmitModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    btnCloseConfirmModal.addEventListener('click', closeConfirmModal);
    btnCancelConfirmModal.addEventListener('click', closeConfirmModal);
    confirmSubmitModal.addEventListener('click', function (e) {
        if (e.target === confirmSubmitModal) closeConfirmModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !confirmSubmitModal.classList.contains('hidden')) {
            closeConfirmModal();
        }
    });

    function handleValidateAndOpenConfirm() {
        if (!createBillForm.checkValidity()) {
            createBillForm.reportValidity();
            return;
        }

        if (itemsContainer.querySelectorAll('.item-card').length === 0) {
            window.PayUI.toast.error('Tambahkan minimal 1 item menu pesanan.');
            return;
        }

        openConfirmModal();
    }

    // Spinner in the CTA + top progress bar (no blocking overlay), matching the rest of the shell.
    function setSubmitting(busy) {
        submitButtons.forEach(function (btn) {
            btn.disabled = busy;
            btn.classList.toggle('opacity-70', busy);
            if (busy) {
                btn.dataset.busy = '1';
            } else {
                delete btn.dataset.busy;
            }
            const icon = btn.querySelector('i');
            if (icon) icon.className = busy ? 'fa-light fa-spinner-third fa-spin text-xs' : 'fa-light fa-arrow-right text-xs';
        });
        if (busy && window.PayMeShell) window.PayMeShell.startProgress();
    }

    submitButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            handleValidateAndOpenConfirm();
        });
    });

    // Enter key / native submit goes through the same confirmation first.
    let isConfirmed = false;
    createBillForm.addEventListener('submit', function (e) {
        if (!isConfirmed) {
            e.preventDefault();
            e.stopImmediatePropagation();
            handleValidateAndOpenConfirm();
        }
    });

    btnConfirmSubmitBill.addEventListener('click', function () {
        isConfirmed = true;
        btnConfirmSubmitBill.disabled = true;
        btnConfirmSubmitBill.classList.add('opacity-50', 'pointer-events-none');
        closeConfirmModal();
        setSubmitting(true);
        createBillForm.submit();
    });

    // Back/forward cache restores the page as it was: make the form usable again.
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        isConfirmed = false;
        setSubmitting(false);
    });

    // Initialize with 1 empty item row by default
    addItemRow('', 1, 0);
});
</script>
@endpush
