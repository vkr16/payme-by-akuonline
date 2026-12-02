{{-- Client-side behaviour for payout-fields. Requires jsQR and #qrCanvas on the page. --}}
<script src="{{ asset('vendor/jsqr/jsQR.min.js') }}"></script>
<script>
(function () {
    let bankCounter = 0;
    const qrisChoiceRadios = document.querySelectorAll('input[name="qris_choice"]');
    const newQrisContainer = document.getElementById('newQrisContainer');
    const qrisFileInput = document.getElementById('qrisFileInput');
    const newQrisPayload = document.getElementById('newQrisPayload');
    const qrisDetectStatus = document.getElementById('qrisDetectStatus');
    const toggleEnableBank = document.getElementById('toggleEnableBank');
    const bankSectionContainer = document.getElementById('bankSectionContainer');
    const btnAddBankRow = document.getElementById('btnAddBankRow');
    const newBanksList = document.getElementById('newBanksList');

    qrisChoiceRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.value === 'new') {
                newQrisContainer.classList.remove('hidden');
            } else {
                newQrisContainer.classList.add('hidden');
            }
        });
    });
    
    // Client-side QR Code Decoder via jsQR
    if (qrisFileInput) {
        qrisFileInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;
    
            qrisDetectStatus.className = 'p-2.5 rounded-lg text-xs flex items-center gap-2 bg-zinc-100 text-zinc-700';
            qrisDetectStatus.innerHTML = '<div class="w-3 h-3 border-2 border-zinc-400 border-t-zinc-800 rounded-full animate-spin"></div><span>Membaca QRIS statis...</span>';
            qrisDetectStatus.classList.remove('hidden');
    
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
                            qrisDetectStatus.className = 'p-2.5 rounded-lg text-xs flex items-center gap-2 bg-emerald-50 text-emerald-800 border border-emerald-200';
                            qrisDetectStatus.innerHTML = '<i class="fa-light fa-circle-check text-emerald-600 text-sm"></i><span>QRIS Statis Valid terdeteksi!</span>';
                        } else {
                            newQrisPayload.value = '';
                            qrisDetectStatus.className = 'p-2.5 rounded-lg text-xs flex items-center gap-2 bg-amber-50 text-amber-900 border border-amber-200';
                            qrisDetectStatus.innerHTML = '<i class="fa-light fa-circle-exclamation text-amber-600 text-sm"></i><span>QR Code terdeteksi namun bukan standar QRIS EMVCo.</span>';
                        }
                    } else {
                        newQrisPayload.value = '';
                        qrisDetectStatus.className = 'p-2.5 rounded-lg text-xs flex items-center gap-2 bg-rose-50 text-rose-800 border border-rose-200';
                        qrisDetectStatus.innerHTML = '<i class="fa-light fa-circle-xmark text-rose-600 text-sm"></i><span>Gagal membaca QR Code dari gambar ini. Pastikan gambar jelas dan tidak buram.</span>';
                    }
                };
                img.src = event.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
    
    // Toggle Bank Options
    if (toggleEnableBank) {
        toggleEnableBank.addEventListener('change', function () {
            if (this.checked) {
                bankSectionContainer.classList.remove('hidden');
            } else {
                bankSectionContainer.classList.add('hidden');
            }
        });
    }
    
    // Add Dynamic Bank Row
    function addBankRow() {
        const id = bankCounter++;
        const row = document.createElement('div');
        row.className = 'p-3 rounded-xl bg-zinc-50 border border-zinc-200/90 space-y-2 relative';
        row.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-zinc-700">Rekening Baru #${id + 1}</span>
                <button type="button" class="btn-remove-bank text-zinc-400 hover:text-rose-600 text-xs">
                    <i class="fa-light fa-trash-can"></i>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <input type="text" name="new_banks[${id}][bank_name]" placeholder="Bank / E-Wallet (BCA, GoPay)" class="px-2.5 py-1.5 text-xs bg-white border border-zinc-300 rounded-lg focus:outline-none focus:border-emerald-700 text-zinc-900">
                <input type="text" name="new_banks[${id}][account_number]" placeholder="Nomor Rekening / HP" class="px-2.5 py-1.5 text-xs bg-white border border-zinc-300 rounded-lg focus:outline-none focus:border-emerald-700 text-zinc-900 font-medium tabular-nums">
                <input type="text" name="new_banks[${id}][account_holder]" placeholder="Atas Nama" class="px-2.5 py-1.5 text-xs bg-white border border-zinc-300 rounded-lg focus:outline-none focus:border-emerald-700 text-zinc-900">
            </div>
            <label class="flex items-center gap-2 cursor-pointer select-none pt-0.5">
                <input type="checkbox" name="new_banks[${id}][save_to_profile]" value="1" checked class="w-3.5 h-3.5 rounded border-zinc-300 text-emerald-800 focus:ring-emerald-700 cursor-pointer accent-emerald-800">
                <span class="text-[11px] text-zinc-500">Simpan ke profil akun saya</span>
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
