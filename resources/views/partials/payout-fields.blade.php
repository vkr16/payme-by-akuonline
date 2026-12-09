{{-- Payout destination (QRIS + bank) form sections shared by the create flows. Expects: $savedQris, $savedBanks, $qrisStep, $bankStep. --}}
@php
    $qrisChoice = old('qris_choice', $savedQris->count() > 0 ? 'saved' : 'new');
    $bankEnabled = $savedBanks->count() > 0 || old('enable_bank');
    $hasDefaultBank = $savedBanks->contains('is_default', true);
@endphp

<x-form.section :step="$qrisStep" title="QRIS Penerima Pembayaran" subtitle="Untuk konversi QRIS dinamis ber-nominal otomatis">
    <div class="space-y-2.5">
        @if($savedQris->count() > 0)
            <div class="space-y-2">
                <label class="option-card">
                    <input type="radio" name="qris_choice" value="saved" {{ $qrisChoice === 'saved' ? 'checked' : '' }}>
                    <span class="flex-1 min-w-0 text-sm font-bold text-zinc-900">Gunakan QRIS tersimpan di akun</span>
                </label>
                <div id="savedQrisContainer" class="{{ $qrisChoice === 'saved' ? '' : 'hidden' }}">
                    <label for="savedQrisSelect" class="sr-only">Pilih QRIS tersimpan</label>
                    <select name="saved_qris_id" id="savedQrisSelect" class="form-input">
                        @foreach($savedQris as $qris)
                            <option value="{{ $qris->id }}" {{ (int) old('saved_qris_id', $qris->is_default ? $qris->id : 0) === $qris->id ? 'selected' : '' }}>
                                {{ $qris->merchant_name ?: 'Merchant QRIS' }} ({{ $qris->merchant_city ?: 'Indonesia' }}){{ $qris->is_default ? ' · Utama' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif

        <div class="space-y-2">
            <label class="option-card">
                <input type="radio" name="qris_choice" value="new" {{ $qrisChoice === 'new' ? 'checked' : '' }}>
                <span class="flex-1 min-w-0 text-sm font-bold text-zinc-900">Upload gambar QRIS statis baru</span>
            </label>
            <div id="newQrisContainer" class="space-y-2.5 {{ $qrisChoice === 'new' ? '' : 'hidden' }}">
                <label for="qrisFileInput" class="touch-target w-full flex items-center justify-center gap-2 p-3 border border-dashed border-zinc-300 hover:border-emerald-600 rounded-xl bg-zinc-50 hover:bg-emerald-50/30 cursor-pointer text-sm font-semibold text-zinc-700 transition-colors">
                    <i class="fa-light fa-qrcode text-emerald-700"></i>
                    <span>Pilih file QRIS statis</span>
                    <input type="file" id="qrisFileInput" name="new_qris_image" accept="image/*" class="hidden">
                </label>
                <input type="hidden" id="newQrisPayload" name="new_qris_payload" value="{{ old('new_qris_payload') }}">
                <div id="qrisDetectStatus" class="hidden p-2.5 rounded-xl text-xs flex items-center gap-2"></div>
                <label class="flex items-center gap-2.5 cursor-pointer select-none min-h-11">
                    <input type="checkbox" name="save_new_qris" value="1" checked class="w-4 h-4 rounded-lg border-zinc-300 cursor-pointer">
                    <span class="text-xs text-zinc-600">Simpan QRIS ini ke akun untuk dipakai lagi</span>
                </label>
            </div>
        </div>

        <label class="option-card items-center">
            <input type="radio" name="qris_choice" value="none" {{ $qrisChoice === 'none' ? 'checked' : '' }}>
            <span class="flex-1 min-w-0 text-sm font-semibold text-zinc-600">Tanpa QRIS (hanya transfer bank / e-wallet)</span>
        </label>
    </div>
</x-form.section>

<x-form.section :step="$bankStep" title="Transfer Bank & E-Wallet" subtitle="Alternatif transfer selain QRIS">
    <x-slot:action>
        <label class="inline-flex items-center gap-2 cursor-pointer select-none min-h-11">
            <input type="checkbox" id="toggleEnableBank" name="enable_bank" value="1" {{ $bankEnabled ? 'checked' : '' }} class="w-4 h-4 rounded-lg border-zinc-300 cursor-pointer">
            <span class="text-xs font-bold text-zinc-700">Aktifkan</span>
        </label>
    </x-slot:action>

    <div id="bankSectionContainer" class="space-y-4 {{ $bankEnabled ? '' : 'hidden' }}">
        @if($savedBanks->count() > 0)
            <div class="space-y-2">
                <span class="block text-[11px] font-bold text-zinc-500 uppercase tracking-wider">Rekening tersimpan di akun</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($savedBanks as $bank)
                        @php
                            $shouldCheck = old('selected_bank_ids')
                                ? in_array($bank->id, old('selected_bank_ids', []))
                                : ($hasDefaultBank ? $bank->is_default : true);
                        @endphp
                        <label class="option-card">
                            <input type="checkbox" name="selected_bank_ids[]" value="{{ $bank->id }}" {{ $shouldCheck ? 'checked' : '' }}>
                            <span class="flex-1 min-w-0 text-xs leading-tight">
                                <span class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-bold text-zinc-900">{{ $bank->bank_name }}</span>
                                    @if($bank->is_default)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><i class="fa-light fa-star text-[11px]"></i>Utama</span>
                                    @endif
                                </span>
                                <span class="block text-zinc-700 tabular-nums font-mono font-medium mt-1">{{ $bank->account_number }}</span>
                                <span class="block text-[11px] text-zinc-500 mt-0.5 truncate">a.n {{ $bank->account_holder }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider">Tambah rekening baru</span>
                <button type="button" id="btnAddBankRow" class="touch-target inline-flex items-center justify-center gap-1.5 px-3 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200/60 transition-colors">
                    <i class="fa-light fa-plus text-[11px]"></i>
                    <span>Tambah baris</span>
                </button>
            </div>
            <div id="newBanksList" class="space-y-2.5"></div>
        </div>
    </div>
</x-form.section>
