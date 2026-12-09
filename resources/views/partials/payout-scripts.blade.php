{{-- Client-side behaviour for partials.payout-fields. Requires #qrCanvas on the page. --}}
<script src="{{ asset('vendor/jsqr/jsQR.min.js') }}"></script>
<script>
(function () {
    let bankCounter = 0;
    const qrisChoiceRadios = document.querySelectorAll('input[name="qris_choice"]');
    const savedQrisContainer = document.getElementById('savedQrisContainer');
    const newQrisContainer = document.getElementById('newQrisContainer');
    const qrisFileInput = document.getElementById('qrisFileInput');
    const newQrisPayload = document.getElementById('newQrisPayload');
    const qrisDetectStatus = document.getElementById('qrisDetectStatus');
    const toggleEnableBank = document.getElementById('toggleEnableBank');
    const bankSectionContainer = document.getElementById('bankSectionContainer');
    const btnAddBankRow = document.getElementById('btnAddBankRow');
    const newBanksList = document.getElementById('newBanksList');

    const STATUS_BASE = 'p-2.5 rounded-xl text-xs flex items-center gap-2 ';

    function setStatus(tone, iconClass, text) {
        const tones = {
            wait: 'bg-zinc-100 text-zinc-700',
            ok: 'bg-emerald-50 text-emerald-800 border border-emerald-200',
            warn: 'bg-amber-50 text-amber-900 border border-amber-200',
            bad: 'bg-rose-50 text-rose-800 border border-rose-200',
        };
        qrisDetectStatus.className = STATUS_BASE + tones[tone];
        qrisDetectStatus.replaceChildren();
        const i = document.createElement('i');
        i.className = iconClass;
        const span = document.createElement('span');
        span.textContent = text;
        qrisDetectStatus.append(i, span);
    }

    qrisChoiceRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (savedQrisContainer) {
                savedQrisContainer.classList.toggle('hidden', this.value !== 'saved');
            }
            newQrisContainer.classList.toggle('hidden', this.value !== 'new');
        });
    });

    // Client-side QR Code Decoder via jsQR
    if (qrisFileInput) {
        qrisFileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            setStatus('wait', 'fa-light fa-spinner-third fa-spin', 'Membaca QRIS statis...');

            const reader = new FileReader();
            reader.onload = function (event) {
                const img = new Image();
                img.onload = function () {
                    const canvas = document.getElementById('qrCanvas');
                    const ctx = canvas.getContext('2d');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    ctx.drawImage(img, 0, 0, img.width, img.height);

                    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height);

                    if (code && code.data) {
                        const payload = code.data.trim();
                        // Validate EMVCo tags (000201 and 5802ID or 5303360)
                        if (payload.startsWith('000201') && (payload.includes('5802ID') || payload.includes('5303360'))) {
                            newQrisPayload.value = payload;
                            setStatus('ok', 'fa-light fa-circle-check text-emerald-600 text-sm', 'QRIS statis valid terdeteksi!');
                        } else {
                            newQrisPayload.value = '';
                            setStatus('warn', 'fa-light fa-circle-exclamation text-amber-600 text-sm', 'QR Code terdeteksi namun bukan standar QRIS EMVCo.');
                        }
                    } else {
                        newQrisPayload.value = '';
                        setStatus('bad', 'fa-light fa-circle-xmark text-rose-600 text-sm', 'Gagal membaca QR Code dari gambar ini. Pastikan gambar jelas dan tidak buram.');
                    }
                };
                img.src = event.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    if (toggleEnableBank) {
        toggleEnableBank.addEventListener('change', function () {
            bankSectionContainer.classList.toggle('hidden', !this.checked);
        });
    }

    function addBankRow() {
        const id = bankCounter++;
        const row = document.createElement('div');
        row.className = 'p-3 rounded-xl bg-zinc-50 border border-zinc-200 space-y-2.5';
        row.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-700">Rekening baru #${id + 1}</span>
                <button type="button" class="btn-remove-bank touch-target w-9 h-9 -mr-1 inline-flex items-center justify-center rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" aria-label="Hapus rekening baru">
                    <i class="fa-light fa-trash-can text-xs"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <input type="text" name="new_banks[${id}][bank_name]" placeholder="Bank / e-wallet (BCA, GoPay)" aria-label="Bank atau e-wallet" class="form-input">
                <input type="text" name="new_banks[${id}][account_number]" inputmode="numeric" placeholder="Nomor rekening / HP" aria-label="Nomor rekening atau HP" class="form-input tabular-nums">
                <input type="text" name="new_banks[${id}][account_holder]" placeholder="Atas nama" aria-label="Atas nama" class="form-input">
            </div>
            <label class="flex items-center gap-2.5 cursor-pointer select-none min-h-11">
                <input type="checkbox" name="new_banks[${id}][save_to_profile]" value="1" checked class="w-4 h-4 rounded-lg border-zinc-300 cursor-pointer">
                <span class="text-xs text-zinc-600">Simpan ke akun saya</span>
            </label>
        `;

        newBanksList.appendChild(row);
        row.querySelector('.btn-remove-bank').addEventListener('click', function () {
            row.remove();
        });
    }

    if (btnAddBankRow) {
        btnAddBankRow.addEventListener('click', addBankRow);
    }
})();
</script>
