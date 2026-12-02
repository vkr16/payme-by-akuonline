{{-- Payout destination (QRIS + bank) form fields. Expects: $savedQris, $savedBanks, $qrisStep, $bankStep. --}}
        <!-- ==========================================
             3. QRIS PENERIMA PEMBAYARAN (Database-Backed)
             ========================================== -->
        <div class="card-solid rounded-2xl p-5 sm:p-6 bg-white border border-zinc-200/90 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold shadow-2xs">
                        {{ $qrisStep }}
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-zinc-900">QRIS Penerima Pembayaran</h2>
                        <p class="text-[11px] text-zinc-400">Untuk konversi QRIS dinamis ber-nominal otomatis</p>
                    </div>
                </div>
            </div>

            <!-- Choice Options: Saved / New / None -->
            <div class="space-y-3">
                @if($savedQris->count() > 0)
                    <!-- Option A: Use Saved QRIS from Database -->
                    <label class="flex items-start gap-3 p-3.5 rounded-xl border border-zinc-200 hover:border-emerald-600 bg-white cursor-pointer transition-all has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/30">
                        <input type="radio" name="qris_choice" value="saved" checked class="mt-0.5 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                        <div class="flex-1 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-zinc-900">Gunakan QRIS Tersimpan di Akun</span>
                                <span class="text-[10px] font-semibold text-emerald-800 bg-emerald-100/80 px-2 py-0.5 rounded-md">Database</span>
                            </div>

                            <!-- Selector dropdown if multiple saved QRIS -->
                            <select name="saved_qris_id" id="savedQrisSelect" class="w-full text-xs bg-white border border-zinc-300 rounded-lg px-3 py-2 text-zinc-800 focus:outline-none focus:border-emerald-700 font-medium">
                                @foreach($savedQris as $qris)
                                    <option value="{{ $qris->id }}" {{ $qris->is_default ? 'selected' : '' }}>
                                        {{ $qris->merchant_name ?: 'Merchant QRIS' }} ({{ $qris->merchant_city ?: 'Indonesia' }}) {{ $qris->is_default ? '— [Default]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </label>
                @endif

                <!-- Option B: Upload New QRIS -->
                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-zinc-200 hover:border-emerald-600 bg-white cursor-pointer transition-all has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/30">
                    <input type="radio" name="qris_choice" value="new" {{ $savedQris->count() === 0 ? 'checked' : '' }} class="mt-0.5 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                    <div class="flex-1 space-y-2">
                        <span class="text-xs font-bold text-zinc-900 block">Upload Gambar QRIS Statis Baru</span>

                        <!-- Container for new QRIS upload -->
                        <div id="newQrisContainer" class="space-y-2.5 pt-1 {{ $savedQris->count() > 0 ? 'hidden' : '' }}">
                            <div class="flex flex-col sm:flex-row items-center gap-3">
                                <label for="qrisFileInput" class="w-full flex items-center justify-center gap-2 p-3 border border-dashed border-zinc-300 hover:border-emerald-600 rounded-xl bg-zinc-50 hover:bg-emerald-50/20 cursor-pointer text-xs font-semibold text-zinc-700 transition-colors">
                                    <i class="fa-light fa-qrcode text-emerald-700 text-sm"></i>
                                    <span>Pilih File QRIS Statis</span>
                                    <input type="file" id="qrisFileInput" name="new_qris_image" accept="image/*" class="hidden">
                                </label>
                            </div>

                            <input type="hidden" id="newQrisPayload" name="new_qris_payload" value="{{ old('new_qris_payload') }}">

                            <!-- Live QR status feedback -->
                            <div id="qrisDetectStatus" class="hidden p-2.5 rounded-lg text-xs flex items-center gap-2"></div>

                            <!-- Checkbox save to user profile -->
                            <label class="flex items-center gap-2 cursor-pointer select-none pt-1">
                                <input type="checkbox" name="save_new_qris" value="1" checked class="w-4 h-4 rounded border-zinc-300 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                                <span class="text-xs text-zinc-600">Simpan QRIS ini ke profil akun saya untuk tagihan berikutnya</span>
                            </label>
                        </div>
                    </div>
                </label>

                <!-- Option C: None -->
                <label class="flex items-center gap-3 p-3 rounded-xl border border-zinc-200 hover:border-zinc-300 bg-white cursor-pointer transition-all has-[:checked]:border-zinc-400">
                    <input type="radio" name="qris_choice" value="none" class="text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                    <span class="text-xs font-semibold text-zinc-600">Tanpa QRIS (Hanya Transfer Bank / E-Wallet)</span>
                </label>
            </div>
        </div>

        <!-- ==========================================
             4. REKENING BANK & E-WALLET ALTERNATIF
             ========================================== -->
        <div class="card-solid rounded-2xl p-5 sm:p-6 bg-white border border-zinc-200/90 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold shadow-2xs">
                        {{ $bankStep }}
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-zinc-900">Transfer Bank & E-Wallet</h2>
                        <p class="text-[11px] text-zinc-400">Alternatif transfer selain QRIS</p>
                    </div>
                </div>

                <!-- Enable Bank Switch -->
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" id="toggleEnableBank" name="enable_bank" value="1" {{ ($savedBanks->count() > 0 || old('enable_bank')) ? 'checked' : '' }} class="w-4 h-4 rounded border-zinc-300 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                    <span class="text-xs font-bold text-zinc-700">Aktifkan</span>
                </label>
            </div>

            <div id="bankSectionContainer" class="space-y-3 {{ ($savedBanks->count() > 0 || old('enable_bank')) ? '' : 'hidden' }}">
                <!-- Saved Banks Checklist from DB -->
                @if($savedBanks->count() > 0)
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider block">Rekening Tersimpan di Akun</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @php
                                $hasDefault = $savedBanks->contains('is_default', true);
                            @endphp
                            @foreach($savedBanks as $bank)
                                @php
                                    $shouldCheck = old('selected_bank_ids')
                                        ? in_array($bank->id, old('selected_bank_ids', []))
                                        : ($hasDefault ? $bank->is_default : true);
                                @endphp
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-zinc-200 hover:border-emerald-600 bg-zinc-50/50 cursor-pointer transition-all has-[:checked]:border-emerald-800 has-[:checked]:bg-emerald-50/30">
                                    <input type="checkbox" name="selected_bank_ids[]" value="{{ $bank->id }}" {{ $shouldCheck ? 'checked' : '' }} class="mt-0.5 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                                    <div class="text-xs leading-tight flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-zinc-900">{{ $bank->bank_name }}</span>
                                            @if($bank->is_default)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    <i class="fa-light fa-star text-[8px]"></i>
                                                    <span>Utama</span>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-zinc-600 tabular-nums font-mono font-medium mt-0.5">{{ $bank->account_number }}</div>
                                        <div class="text-[10px] text-zinc-400 mt-0.5">a.n {{ $bank->account_holder }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Dynamic New Bank Inputs -->
                <div class="space-y-2 pt-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider">Tambah Rekening Baru</span>
                        <button type="button" id="btnAddBankRow" class="text-xs font-bold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1">
                            <i class="fa-light fa-plus text-xs"></i>
                            <span>Tambah Baris</span>
                        </button>
                    </div>

                    <div id="newBanksList" class="space-y-2.5">
                        <!-- Dynamic new bank rows will be injected here -->
                    </div>
                </div>
            </div>
        </div>
