# PRD 02: Kumpul Dana, Metode Pembayaran, QR Instant, dan Engine QRIS

Disusun dari pembacaan kode (2027-01-02). Aplikasi tidak dijalankan: `vendor/`, `node_modules/`, dan `public/build/` belum ada, dan test tidak dieksekusi. Semua contoh data adalah data dummy. Bug yang harus diperbaiki ada di bagian [Temuan](#10-temuan).

> **Status 2027-01-02: sudah disinkronkan dengan keputusan versi baru.** Bertanda **[Baru]** atau **[Diubah]** = perilaku versi baru. Selebihnya perilaku sistem lama yang dipertahankan, kecuali yang disebut bug di bagian Temuan (semuanya diperbaiki). Rute, endpoint, dan kolom bertanda *(usulan)* belum disetujui. Nomor layar mengacu ke [04-daftar-layar.md](04-daftar-layar.md).

Split bill dibahas di dokumen lain.

## 0. Daftar Isi

1. Konteks dan konvensi bersama
2. Engine QRIS
3. Decode dan render QR di client
4. Metode Pembayaran
5. Tujuan pembayaran di form pembuatan (PayoutSnapshotService)
6. Kumpul Dana
7. QR Instant
8. Data model
9. Cakupan test yang ada
10. Temuan

---

## 1. Konteks dan Konvensi Bersama

PayMe ("by AkuOnline") mengubah QRIS statis milik host menjadi QRIS dinamis ber-nominal. Uang mengalir langsung dari pembayar ke rekening atau merchant host. Aplikasi **tidak memproses pembayaran** dan tidak menerima notifikasi dari bank. Status "sudah bayar" adalah klaim peserta yang dikonfirmasi manual oleh host.

### 1.1 Peran

| Peran | Kemampuan |
|---|---|
| Tamu / peserta (tanpa login) | Membuka `/p/{slug}`, menghitung nominal, mengirim klaim bayar |
| Host (login) | Membuat dan mengelola kumpul dana, metode pembayaran, QR Instant |
| Admin | Hanya melihat jumlah pool, bank, dan QRIS per user di halaman admin (di luar cakupan) |

### 1.2 Middleware yang berlaku

- Route host: `auth` + `verified.new`. Akun yang dibuat pada/sesudah `auth.verification.enforce_from` (default `2026-12-09 00:00:00`) dan belum verifikasi email diarahkan ke halaman verifikasi. Untuk request JSON: `403 {"success":false,"message":"Verifikasi email Anda terlebih dahulu."}`. Akun lama tidak diblokir.
- Semua route web: akun nonaktif (`is_active=false`) di-logout. JSON: `403 "Akun Anda dinonaktifkan."`; HTML: redirect ke login.
- CSRF: semua request tulis mengirim header `X-CSRF-TOKEN` (dari `<meta name="csrf-token">`) atau field `_token`.
- Request JSON tanpa login: `401`. Request HTML tanpa login: redirect ke `/login`.
- Error validasi JSON (format standar Laravel): `422 {"message":"...","errors":{"field":["..."]}}`.
- Resource milik user lain: `404` (bukan 403).

### 1.3 UI bersama

- **[Diubah]** Navigasi mengikuti 03 bagian 16. Halaman host memakai sidebar di desktop; halaman peserta dan QR layar penuh tidak.
- `window.PayUI`: `toast.success/error/warning/info`, `loading.show/hide`, `confirm({title,message,okText,cancelText,danger,onOk,onCancel})`. Tersedia juga facade kompatibel `window.Notiflix` (bukan library asli).
- Bahasa UI: Indonesia. Format uang: `Rp 25.000` (titik pemisah ribuan, tanpa desimal).
- **[Diubah]** Warna, font, dan bentuk mengikuti 03 bagian 15.
- `APP_LOCALE` di `.env.example` adalah `en` dan tidak ada folder `lang/`, sehingga pesan validasi yang tidak dikustomisasi tampil dalam bahasa Inggris (nilai di produksi tidak diketahui).
- Timezone aplikasi: `UTC` (`config/app.php`).
- Library client (file lokal di `public/vendor/`): `jsQR` (decode), `qrcodejs` (render).

---

## 2. Engine QRIS (`QrisService`)

### 2.1 Format payload

Payload EMVCo Merchant-Presented Mode berupa deretan elemen TLV:

```
TT LL VVVV...
TT = tag, 2 karakter
LL = panjang value, 2 digit desimal (00-99)
V  = value sepanjang LL
```

Tag yang relevan:

| Tag | Arti | Catatan |
|---|---|---|
| 00 | Payload Format Indicator | selalu `01` |
| 01 | Point of Initiation | `11` statis, `12` dinamis |
| 26-51 | Merchant Account Information | template berisi sub-TLV |
| 52 | Merchant Category Code | |
| 53 | Mata uang | `360` = IDR |
| 54 | Nominal transaksi | ditambahkan saat konversi |
| 58 | Kode negara | `ID` |
| 59 | Nama merchant | |
| 60 | Kota merchant | |
| 61 | Kode pos | |
| 62 | Data tambahan | template |
| 63 | CRC | panjang `04`, selalu paling akhir |

### 2.2 Parser TLV (`parseEmvcoTlv`)

Menghasilkan map `tag => value` untuk level teratas saja (template tidak diurai).

```
offset = 0
selama offset + 4 <= panjang:
    tag = substr(offset, 2)
    lenStr = substr(offset+2, 2)
    jika lenStr bukan digit semua: berhenti
    n = int(lenStr); offset += 4
    jika offset + n > panjang: map[tag] = sisa string; berhenti
    map[tag] = substr(offset, n); offset += n
```

Tag berulang: nilai terakhir menang. Panjang dihitung per **byte** di PHP.

### 2.3 Validasi (`isValidQris`)

Input di-trim. Valid jika semua terpenuhi:

1. Panjang >= 30.
2. Diawali `000201`.
3. Tag `00` hasil parse bernilai `01`.
4. Minimal salah satu: tag `58 = ID`, tag `53 = 360`, string mengandung `5802ID`, atau string mengandung `5303360`.

Yang **tidak** diperiksa: CRC, tag 01 (statis atau dinamis), keberadaan merchant account, nama merchant.

### 2.4 Ekstraksi nama dan kota merchant (`extractMerchantInfo`)

Default: `merchant_name = "Merchant QRIS"`, `merchant_city = "Indonesia"`.

1. Cari kemunculan pertama `5802ID`. Parse TLV berurutan **sesudahnya**: ambil tag 59 dan 60, berhenti di tag 63 atau saat panjang bukan digit. Cara ini menghindari salah cocok dengan angka di dalam data merchant account.
2. Jika salah satu masih default, parse TLV penuh dari awal dan isi yang kurang dari tag 59/60.
3. Trim hasil.

### 2.5 Konversi statis ke dinamis (`convertToDynamic(payload, amount)`)

```
1. n = string(int(round(amount)))               // tanpa desimal
2. s = payload tanpa 4 karakter terakhir        // buang nilai CRC; "6304" tetap ada
3. s = ganti SEMUA "010211" menjadi "010212"
4. pecah s pada "5802ID" PERTAMA menjadi [prefix, suffix]
   jika tidak ditemukan: kembalikan payload ASLI tanpa perubahan
5. len = panjang(n) dipad nol menjadi 2 digit
6. hasil = prefix + "54" + len + n + "5802ID" + suffix
7. kembalikan hasil + CRC16(hasil)
```

Asumsi implisit: input adalah QRIS statis, belum punya tag 54, CRC 4 karakter berada di ujung, dan tidak ada spasi di ujung.

### 2.6 CRC16

Varian CRC-16/CCITT-FALSE: polinom `0x1021`, init `0xFFFF`, tanpa refleksi, tanpa XOR akhir. Dihitung atas seluruh string **termasuk** `6304`.

```
crc = 0xFFFF
untuk setiap byte b:
    crc ^= b << 8
    ulangi 8 kali:
        jika crc & 0x8000: crc = ((crc << 1) ^ 0x1021) & 0xFFFF
        else:              crc = (crc << 1) & 0xFFFF
hasil = hex huruf besar, dipad nol menjadi 4 karakter
```

Nilai uji standar: `CRC16("123456789") = "29B1"`.

### 2.7 Contoh (dummy, bukan QRIS nyata)

Statis:

```
00020101021126660013ID.CONTOH.WWW0119000000000000000000002150000000000000000303UMI5204000053033605802ID5911TOKO CONTOH6010KOTA DUMMY61050000063047D41
```

Uraian:

```
00 02 01
01 02 11
26 66 [00 13 ID.CONTOH.WWW][01 19 0000000000000000000][02 15 000000000000000][03 03 UMI]
52 04 0000
53 03 360
58 02 ID
59 11 TOKO CONTOH
60 10 KOTA DUMMY
61 05 00000
63 04 7D41
```

Dinamis dengan nominal 25000 (`010212`, sisipan `540525000` sebelum `5802ID`, CRC baru):

```
00020101021226660013ID.CONTOH.WWW0119000000000000000000002150000000000000000303UMI5204000053033605405250005802ID5911TOKO CONTOH6010KOTA DUMMY61050000063044370
```

CRC kedua contoh dihitung dengan implementasi terpisah dari algoritma 2.6.

### 2.8 Implementasi kedua di browser

Halaman QR Instant menduplikasi konversi dan CRC di JavaScript (`convertToDynamicClient`, `calculateCrc16`) agar QR berubah tanpa request. Perbedaan dengan PHP:

- `replace('010211','010212')` hanya mengganti kemunculan pertama.
- `split('5802ID')` mengambil bagian ke-0 dan ke-1; jika penanda muncul lebih dari sekali, sisanya hilang.
- CRC memakai `charCodeAt` (unit UTF-16), PHP memakai byte. Hasil berbeda untuk karakter non-ASCII.

Saat dibangun ulang, sebaiknya ada satu implementasi (atau vektor uji yang sama untuk keduanya).

### 2.9 Fungsi lain

`getDeveloperQrisPayload()` mengembalikan QRIS donasi developer yang di-hardcode, dipakai modal bersama "Traktir Kopi". Nilainya tidak disalin ke dokumen ini; **[Diubah]** ambil dari konfigurasi.

### 2.10 Acceptance criteria engine

- [ ] `CRC16("123456789") = "29B1"`.
- [ ] Contoh statis di 2.7 + nominal 25000 menghasilkan string dinamis yang sama persis.
- [ ] Nominal 25000.6 dibulatkan menjadi 25001.
- [ ] Payload < 30 karakter atau tidak diawali `000201` ditolak.
- [ ] Nama/kota diambil benar walau data merchant account mengandung digit `59`/`60`.

---

## 3. Decode dan Render QR di Client

### 3.1 Decode gambar (3 tempat: modal Tambah QRIS, onboarding QR Instant, form buat kumpul dana/patungan)

1. User memilih file (`accept="image/*"`).
2. `FileReader.readAsDataURL`, lalu `Image`, digambar ke `<canvas id="qrCanvas">` tersembunyi pada ukuran asli (tanpa pengecilan).
3. `jsQR(imageData.data, width, height)`.
4. Hasil di-trim. Lolos jika diawali `000201` **dan** mengandung `5802ID` atau `5303360`.
5. Lolos: isi field payload, tampilkan status sukses. Gagal: **kosongkan** field payload, tampilkan status.

Gambar tidak diunggah untuk di-decode. Server hanya menerima string payload (dan opsional gambar untuk disimpan).

| Keadaan | Modal Tambah QRIS | Onboarding QR Instant | Form buat |
|---|---|---|---|
| Memproses | "Membaca QRIS statis dari gambar..." | "Membaca QRIS dari gambar..." | "Membaca QRIS statis..." |
| Sukses | "QRIS Statis Valid terdeteksi!" | "QRIS Statis Valid terdeteksi!" | "QRIS statis valid terdeteksi!" |
| QR bukan QRIS | "QR Code terdeteksi bukan standar QRIS EMVCo." | sama | "QR Code terdeteksi namun bukan standar QRIS EMVCo." |
| QR tak terbaca | "Gagal membaca QR Code dari file ini. Pastikan gambar jelas." | "...dari file. Pastikan gambar tajam." | "Gagal membaca QR Code dari gambar ini. Pastikan gambar jelas dan tidak buram." |

Area unggah bertuliskan "Pilih atau Seret Foto QRIS", tetapi tidak ada handler drag-and-drop khusus.

### 3.2 Render QR

`new QRCode(container, {text, width, height, colorDark, colorLight:'#ffffff', correctLevel: M})`

| Lokasi | Ukuran (px) | Warna gelap |
|---|---|---|
| Halaman kumpul dana (dinamis) | 200 | `#064E3B` |
| Preview QRIS tersimpan (statis) | 220 | `#000000` |
| QR Instant, kartu | 188 | `#000000` |
| QR Instant, layar penuh | 216 | `#000000` |

---

## 4. Metode Pembayaran

### 4.1 Tujuan

Host menyimpan QRIS statis dan rekening bank/e-wallet sekali, lalu memakainya ulang. Satu item per jenis ditandai "Utama".

### 4.2 User flow

- **[Diubah] Tambah QRIS:** buka modal, unggah gambar (payload, nama, kota terbaca otomatis), simpan. Tidak ada tempel kode manual. Gambar tidak terbaca: unggah gambar lain (06.4).
- **Lihat QR:** modal berisi nama, kota, QR statis. **[Diubah]** Tombol salin payload dihapus (tidak terpakai).
- **[Diubah] Data QRIS tidak bisa diubah.** Hanya lihat, jadikan utama, dan hapus.
- **Tambah/edit rekening:** modal, simpan, reload.
- **Jadikan Utama:** satu klik, tanpa konfirmasi.
- **Hapus:** dialog konfirmasi, lalu reload.

### 4.3 Spesifikasi layar `/payment-methods`

Judul "Rekening & QRIS Tersimpan". Tombol **Tambah QRIS**, **Tambah Rekening**. Grid 2 kolom (desktop). Layar 06.1 sampai 06.10; lebih dari satu QRIS lihat 06.9.

**Kolom "QRIS Statis Saya"** (subjudul "N QRIS terdaftar", tombol "+ Tambah")

- Kartu: nama (fallback `Merchant QRIS`), kota (fallback `Indonesia`), badge "QRIS Utama", tombol "Lihat QR".
- **[Diubah]** Aksi: "Lihat QR", "Jadikan utama" (bila bukan utama), hapus.
- Empty state: "Belum Ada QRIS Tersimpan", tombol "Unggah QRIS Pertama".

**Kolom "Rekening Bank & E-Wallet"** (subjudul "N rekening terdaftar")

- Kartu: badge nama bank, badge "Rekening Utama", nomor (monospace) + tombol salin, "a.n. {pemilik}".
- Footer sama seperti QRIS.
- Empty state: "Belum Ada Rekening Tersimpan", tombol "Tambah Rekening Pertama".

Urutan kedua daftar: Utama dulu, lalu terbaru.

**Modal** (tutup lewat tombol X, klik backdrop, Escape; body tidak bisa scroll saat terbuka)

| Modal | Isi |
|---|---|
| Tambah QRIS Statis | **[Diubah]** unggah gambar (PNG/JPG/WebP, maks 10 MB); nama dan kota tampil read-only; checkbox "Jadikan sebagai QRIS Utama akun"; Batal / Simpan QRIS |
| Preview QRIS | nama, kota, QR. **[Diubah]** "Salin Payload String EMVCo" dihapus |
| Tambah Rekening / E-Wallet | **[Diubah]** Nama bank atau e-wallet diketik bebas (placeholder "Contoh: BCA atau GoPay"), tanpa preset dan tanpa master data; Nomor; Atas Nama (default nama user); checkbox "Jadikan sebagai Rekening Utama" |
| Edit Rekening Bank | Nama Bank, Nomor, Atas Nama (semua wajib) |

**[Diubah]** Tidak ada input payload manual di layar mana pun.

State submit: tombol disabled + overlay loading; sukses: toast + reload 500-600 ms; gagal: toast `data.message`; error jaringan: "Terjadi kesalahan jaringan."

Dialog hapus: "Hapus QRIS?" / "Apakah Anda yakin ingin menghapus QRIS "{nama}"?" dan "Hapus Rekening?" / "...rekening {bank} ({nomor})?", tombol "Ya, Hapus" / "Batal".

### 4.4 Aturan bisnis

- Item pertama otomatis Utama.
- Menandai Utama melepas tanda dari item lain milik user yang sama.
- Menghapus item Utama: item **terbaru** yang tersisa menjadi Utama.
- Edit rekening tidak mengubah status Utama.
- Hapus QRIS juga menghapus file gambarnya di disk `public`.
- Perubahan/penghapusan tidak mengubah rekening atau payload yang sudah disalin ke kumpul dana/tagihan (snapshot).
- Duplikat diperbolehkan.

### 4.5 Kontrak endpoint

Semua: `auth` + `verified.new`. Bila `Accept: application/json` atau AJAX, balasan JSON `{success,message,...}`; selain itu redirect back dengan flash `success`.

| Method, path | Input (validasi) | Output sukses | Error |
|---|---|---|---|
| `GET /payment-methods` | - | HTML | - |
| `POST /payment-methods/banks` | `bank_name`*, `account_number`*, `account_holder`* (string, max 100); `is_default` (bool) | `bank`; "Rekening {bank} ({nomor}) berhasil ditambahkan!" | 422 |
| `PUT /payment-methods/banks/{id}` | tiga field wajib yang sama | `bank`; "Rekening {bank} berhasil diperbarui!" | 404, 422 |
| `DELETE /payment-methods/banks/{id}` | - | "Rekening {bank} berhasil dihapus." | 404 |
| `POST /payment-methods/banks/{id}/default` | - | `bank_id`; "Rekening ... dijadikan rekening utama." | 404 |
| `POST /payment-methods/qris` (multipart) | **[Diubah]** `payload`* (min 30, hasil decode gambar); `qris_image` (image, max 10240 KB); `is_default` (bool). Nama dan kota diambil server dari payload | `qris`; `QRIS "{nama}" berhasil disimpan!` | 422 |
| `DELETE /payment-methods/qris/{id}` | - | `QRIS "{nama}" berhasil dihapus.` | 404 |
| `POST /payment-methods/qris/{id}/default` | - | `qris_id` | 404 |

Pesan kustom: "Nama bank atau e-wallet wajib diisi.", "Nomor rekening atau nomor HP e-wallet wajib diisi.", "Nama pemilik rekening wajib diisi.", "Kode QRIS statis wajib diisi.", "Format kode QRIS tidak valid."

Payload gagal `isValidQris`: `422 "Format QRIS tidak sesuai standar EMVCo Indonesia (000201...). Pastikan Anda mengunggah QRIS statis yang valid."`

Gambar disimpan ke `public:qris/`.

### 4.6 Edge case

- Gambar disimpan tetapi tidak ditampilkan di view mana pun; QR selalu dirender ulang dari payload.
- QRIS dinamis orang lain lolos validasi dan bisa disimpan.

### 4.7 Acceptance criteria

- [ ] Tamu diarahkan ke login.
- [ ] Rekening pertama menjadi Utama walau `is_default=0`.
- [ ] Set default memindahkan tanda; hanya satu Utama per jenis.
- [ ] Hapus item Utama mempromosikan item terbaru.
- [ ] Ubah/hapus milik user lain menghasilkan 404.
- [ ] Payload tidak valid ditolak 422.
- [ ] Unggah gambar QRIS mengisi payload, nama, dan kota otomatis.

---

## 5. Tujuan Pembayaran di Form Pembuatan (`PayoutSnapshotService`)

Komponen bersama (dipakai form kumpul dana; split bill punya logika serupa sendiri di controller-nya). Partial: `partials/payout-fields`, `partials/payout-scripts`.

### 5.1 UI

**Bagian "QRIS Penerima Pembayaran"** (radio `qris_choice`)

| Opsi | Label | Isi tambahan |
|---|---|---|
| `saved` (hanya jika ada QRIS tersimpan; default) | "Gunakan QRIS tersimpan di akun" | select `{nama} ({kota}) · Utama` |
| `new` (default jika belum punya) | "Upload gambar QRIS statis baru" | "Pilih file QRIS statis", status decode, checkbox "Simpan QRIS ini ke akun untuk dipakai lagi" (default tercentang) |
| `none` | "Tanpa QRIS (hanya transfer bank / e-wallet)" | - |

Payload hasil decode disimpan di hidden input `new_qris_payload`. Tidak ada input manual payload di form ini.

**Bagian "Transfer Bank & E-Wallet"** (checkbox "Aktifkan")

- Aktif secara default jika user punya rekening tersimpan.
- Daftar rekening tersimpan (checkbox `selected_bank_ids[]`): default yang tercentang hanya rekening Utama; jika tidak ada Utama, semua.
- "Tambah baris": blok "Rekening baru #N" berisi Bank/e-wallet, Nomor, Atas nama, checkbox "Simpan ke akun saya" (default tercentang), tombol hapus baris.

### 5.2 Validasi

| Field | Aturan |
|---|---|
| `qris_choice` | required, `saved`/`new`/`none` |
| `saved_qris_id` | nullable integer |
| `new_qris_payload` | nullable string |
| `new_qris_image` | nullable image, max 10240 KB |
| `save_new_qris`, `enable_bank` | nullable boolean |
| `selected_bank_ids[]` | integer |
| `new_banks[i][bank_name/account_number/account_holder]` | nullable string max 100 |
| `new_banks[i][save_to_profile]` | nullable boolean |

### 5.3 Resolusi

Keluaran: `{qris:{qris_payload,qris_merchant_name,qris_merchant_city,qris_image_path}, banks:[{bank_name,account_number,account_holder,is_primary}]}`.

- `saved`: ambil QRIS **milik user**. Tidak ditemukan: semua null (tanpa error).
- `new`: trim, cek `isValidQris`. Valid: ekstrak nama/kota, simpan gambar ke folder pemilik (`pools/qris`), jika `save_new_qris` buat `UserQris` (Utama bila belum ada). Tidak valid atau kosong: semua null (tanpa error).
- Bank: hanya jika `enable_bank`. Rekening tersimpan difilter milik user, Utama dulu, `is_primary = is_default`. Baris baru tanpa nama bank atau nomor **dilewati diam-diam**; pemilik kosong diisi nama user; `is_primary=false`; bila `save_to_profile`, buat `UserBank` (Utama bila belum ada).

Data disalin (snapshot) ke record pemilik; perubahan profil sesudahnya tidak berpengaruh.

### 5.4 Acceptance criteria

- [ ] ID QRIS/rekening milik user lain tidak pernah ikut tersalin.
- [ ] Rekening baru dengan "Simpan ke akun saya" muncul di Metode Pembayaran.
- [ ] Bank nonaktif menghasilkan nol rekening.
- [ ] **[Diubah]** QRIS baru yang gagal dibaca menampilkan error dan pembuatan ditahan (T6). **Diputuskan:** minimal satu tujuan pembayaran wajib.

---

## 6. Kumpul Dana

### 6.1 Tujuan

Host membuat satu link untuk mengumpulkan uang (kado, iuran, arisan, sewa bersama). Peserta membayar sendiri tanpa akun. Host mengonfirmasi tiap pembayaran.

### 6.2 Konsep

- **Mode** `free` (nominal bebas, minimum opsional) atau `fixed` (nominal sama per klaim).
- **Target** opsional, dihitung dari klaim **terkonfirmasi** saja.
- **Deadline** opsional.
- **auto_close** (default true): tutup saat target tercapai pada konfirmasi.
- **Status tersimpan:** `active` | `closed`.
- **Status tampilan** (urutan prioritas): `open` (active, belum lewat deadline, target belum tercapai), `target`, `expired`, `closed`.
- **Klaim (contribution):** `pending` → `confirmed`; `confirmed` → `pending` (batalkan); ditolak = **dihapus permanen**.
- **Nama:** `real_name` (hanya host, kecuali alias kosong), `payer_name` (alias publik), `is_anonymous` (publik melihat "Anonim").

### 6.3 User flow

**[Diubah] Host membuat:** tombol plus atau halaman daftar Kumpul Dana (6.11) → `/pools/create`, dua langkah: info dan nominal, lalu target dan cara bayar (05.1, 05.2) → "Buat Link Kumpul Dana" → redirect ke `/p/{slug}` dengan flash "Kumpul dana berhasil dibuat! Bagikan link ini ke teman-temanmu." → bagikan.

**Peserta membayar:**

1. Buka link. Isi nama asli, alias (opsional), nominal (mode bebas), opsi anonim.
2. "Lanjut ke Pembayaran": cek panjang nama, cek kewajaran nama (`/name-check`), lalu `/calculate`.
3. Tampil total, nama penerima QRIS, QR dinamis, daftar rekening.
4. Bayar di aplikasi bank, lalu "Saya Sudah Bayar" → `/contribute`.
5. Layar terima kasih (05.7): "Lihat kumpul dana", "Ikut bayar lagi", "Traktir Kopi Mas Dev".

Klaim dibuat **hanya** pada langkah 4. Orang yang sama boleh berkali-kali.

**Host mengonfirmasi:** di halaman yang sama, konfirmasi satu, sekaligus, tolak, atau batalkan konfirmasi. Halaman diperbarui tanpa reload.

**Host menutup/membuka/menghapus:** tombol di panel host, banner, atau hapus dari dashboard.

**[Diubah]** Mode bebas menawarkan nominal cepat (25rb, 50rb, 100rb) dan "Lainnya" yang membuka keypad nominal (05.4).

**[Baru]** Edit terbatas: host hanya boleh mengubah **judul** setelah kumpul dana dibuat. Harga, jumlah, nominal, diskon, dan isian lain yang memengaruhi uang tidak bisa diubah; kalau salah, hapus lalu buat ulang. Perlu validasi judul yang sama seperti saat membuat, hanya untuk pemiliknya; link publik tidak berubah. Mockup 05.18: tombol pensil di header halaman host membuka dialog "Ubah judul".

Sistem lama tidak punya fitur edit kumpul dana setelah dibuat.

### 6.4 Layar: Buat Kumpul Dana (`/pools/create`)

Judul "Buat Kumpul Dana", subjudul "Kado, iuran, arisan, atau sewa bersama. Teman bayar sendiri lewat link."

| Bagian | Field |
|---|---|
| 1 Informasi Kumpul Dana | Judul* (placeholder "Contoh: Kado Ulang Tahun Rina, Sewa Villa Bromo"), Keterangan (opsional, textarea, max 1000) |
| 2 Nominal per Orang | Kartu radio "Nominal Bebas" ("Teman isi sendiri, boleh ada minimum.") / "Nominal Tetap" ("Semua teman bayar jumlah yang sama."). Bebas: "Nominal Minimum (opsional, min. Rp 1.000)". Tetap: "Nominal per Orang"* |
| 3 Target & Batas Waktu | "Target Total", "Batas Waktu" (`datetime-local`), checkbox "Tutup otomatis saat target tercapai (dihitung dari pembayaran yang sudah kamu konfirmasi)" |
| 4 dan 5 | Tujuan pembayaran (bagian 5) |

- Semua input uang: teks `inputmode=numeric`, atribut `data-rupiah`, diformat ribuan saat diketik dengan posisi kursor dipertahankan; saat submit dikirim digit saja.
- Panel "Ringkasan" (layar xl): Judul, Nominal (`Nominal tetap` atau `Nominal bebas, min.`, default Rp 1.000), Target ("Tanpa target"), Batas waktu ("Tanpa batas"), Pembayaran (`QRIS akun`/`QRIS baru`/`Tanpa QRIS` · `Transfer bank`/`Bank nonaktif`). Di bawah xl diganti tombol submit melekat di bawah layar.
- Error: kotak ringkasan `role="alert"` + error inline per field; isian teks dipertahankan (baris rekening baru dan file tidak).

### 6.5 Layar: Halaman Kumpul Dana (`/p/{slug}`)

Layout 2 kolom pada xl: kiri informasi dan daftar, kanan panel bayar (sticky). Judul tab "{judul} - Kumpul Dana PayMe"; meta description `Ikut kumpul dana "{judul}" dari {host}. Bayar lewat QRIS atau transfer bank.`

**a. Banner host** (hanya pemilik): "Mode Host" / "Kamu pembuat kumpul dana ini. Konfirmasi pembayaran teman di sini.", tombol hapus (ikon), tombol "Konfirmasi {n} pembayaran menunggu" bila n > 0.

**b. Coffee nudge** (05.16): host saja, saat status `target`, atau `closed` dengan >= 1 klaim terkonfirmasi. Teks "Beres! Kalau PayMe membantu, yuk traktir kopi Mas Dev". Bisa ditutup; disimpan di `localStorage` `payme_coffee_nudge_pool-{id}`.

**c. Kartu header**

- Strip status: hijau "SEDANG DIBUKA" + "Berakhir {relatif}" atau "Silakan ikut bayar"; abu "SUDAH DITUTUP" + "Target tercapai" / "Batas waktu berakhir" / "Ditutup oleh host".
- "Dari {nama host}", judul, deskripsi (baris baru dipertahankan).
- Progres: total terkonfirmasi, "dari target Rp X", progress bar (persen 1 desimal, maksimum 100).
- "{n} teman sudah bayar" (jumlah klaim terkonfirmasi, bukan orang unik), "Rp X menunggu konfirmasi" (publik juga melihat), "Sampai {d M Y, H:i}".
- **Share:** "Salin Tautan" (berubah "Tautan Disalin!" 2,5 detik; toast "Tautan kumpul dana berhasil disalin!"; fallback `prompt`), "Bagikan WhatsApp" → `https://api.whatsapp.com/send?text=...`:

```
Halo! Yuk ikut kumpul dana "{judul}" (target Rp X).
Bayar lewat QRIS/transfer di link ini ya:
{url}
```
Bagian target hanya bila ada target.

**d. Panel "Ikut Bayar"** (hanya status `open`)

Langkah 1:

- "Nama pembayar *" (placeholder "Nama aslimu", max 100); bantuan "Hanya host yang bisa melihat nama ini, supaya transfermu mudah dikenali."
- **[Diubah]** "Alias (tampil di publik)": tidak diisi otomatis; bila dikosongkan, nama pembayar yang tampil ke publik (bantuan: "Kalau dikosongkan, nama pembayar yang tampil ke publik."), sama dengan patungan. Bantuan di bawah nama pembayar: "Supaya host mudah mengenali transfermu."; disembunyikan saat anonim dicentang.
- Mode tetap: kotak "Nominal yang harus dibayar". Mode bebas: "Nominal (min. Rp X)".
- Checkbox "Sembunyikan namaku dari peserta lain (tampil sebagai Anonim)".
- Tombol "Lanjut ke Pembayaran". Saat cek nama: spinner "Memeriksa nama...".
- Error: "Nama pembayar wajib diisi." (nama < 2 karakter) atau pesan server.
- Peringatan nama (05.17; sekali per nama; klik kedua melanjutkan): "Pastikan nama aslimu dapat dikenali oleh host agar konfirmasi transaksi lebih mudah. Kalau sudah benar, kirim lagi untuk melanjutkan."

Langkah 2:

- "TOTAL PEMBAYARAN".
- Blok QRIS (bila ada payload): "PENERIMA QRIS", nama, kota, QR, "Scan dengan aplikasi bank atau e-wallet apa pun. Nominal sudah terisi otomatis."
- "ATAU TRANSFER MANUAL": bank, nomor, "a.n {pemilik}", tombol "Salin" → "Tersalin".
- "Kembali" dan "Saya Sudah Bayar". Gagal: kembali ke langkah 1 dengan pesan.

Langkah 3: "Terima kasih!" / "Pembayaranmu menunggu konfirmasi dari host." / "Ikut bayar lagi" (mengosongkan semua field).

Selain `open`, panel diganti: "Target kumpul dana sudah tercapai. Terima kasih semuanya!" atau "Kumpul dana ini sudah ditutup."

**e. Panel host "Menunggu Konfirmasimu (n)"**

- "Konfirmasi {n} pembayaran menunggu" bila n > 1.
- "Tutup Kumpul Dana" / "Buka Kembali" (berdasarkan status tersimpan).
- Baris (urut paling lama): nama asli, "· alias X" bila beda, badge "Anonim", nominal • waktu klaim "j M, H:i WIB" + waktu relatif, tombol "Konfirmasi", tombol tolak (X).
- Kosong: "Tidak ada pembayaran yang perlu dikonfirmasi."

**f. "Yang Sudah Bayar (n)"** (urut konfirmasi terbaru)

- Publik: alias atau "Anonim", nominal.
- Host: nama asli + alias + badge, "Klaim {waktu} • dikonfirmasi {waktu}", tombol batalkan konfirmasi.
- Kosong: "Belum ada pembayaran yang dikonfirmasi."
- Klaim pending tidak pernah menampilkan nama ke publik.

**g. Modal "Konfirmasi Sekaligus"**: penjelasan "Centang teman yang dananya sudah masuk ke mutasi rekeningmu. Yang belum transfer bisa kamu hilangkan centangnya.", "Pilih Semua (x/y)", daftar checkbox (semua tercentang saat dibuka), "Total Akan Dikonfirmasi: n orang terpilih / Rp", "Batal" / "Konfirmasi Terpilih" (disabled bila 0). Tutup via X, Batal, backdrop, Escape.

**Dialog konfirmasi** (05.9 sampai 05.12)

**[Diubah]** Tampilan, judul, dan redaksi tombol mengikuti mockup; tombol aksi bernama "Konfirmasi", bukan "Konfirmasi Dana Masuk". Isi tabel di bawah tetap acuan untuk akibat tiap aksi.

| Aksi | Judul | Pesan | Tombol |
|---|---|---|---|
| Konfirmasi | Konfirmasi Dana Masuk | "Konfirmasi bahwa dana dari {nama} sejumlah {Rp} sudah masuk ke rekening/QRIS kamu?" | Ya, Konfirmasi / Batal |
| Batalkan konfirmasi (danger) | Batalkan Konfirmasi? | "Pembayaran dari {nama} ({Rp}) akan dikembalikan ke status menunggu konfirmasi dan tidak dihitung ke total." | Ya, Batalkan / Kembali |
| Tolak (danger) | Tolak Klaim Pembayaran? | "Klaim dari {nama} ({Rp}) akan dihapus dan tidak dihitung ke total." | Ya, Tolak / Batal |
| Tutup (danger) | Tutup Kumpul Dana? | "Teman tidak bisa lagi ikut bayar. Kamu tetap bisa membukanya kembali nanti." | Ya, Tutup / Batal |
| Buka | Buka Kembali Kumpul Dana? | "Teman bisa kembali ikut bayar lewat link ini." | Ya, Buka / Batal |
| Hapus (danger) | Hapus Kumpul Dana? | "Apakah Anda yakin ingin menghapus {judul}? Seluruh riwayat pembayaran akan dihapus permanen." | Ya, Hapus / Batal |

Hapus dari halaman pool mengarahkan ke dashboard.

**Pembaruan tanpa reload:** sesudah aksi, halaman di-fetch ulang dan elemen ber-`data-region` (`host-banner`, `status-strip`, `progress`, `host-panel`, `contributors`, `batch-list`) diganti. Panel samping (`#poolSidePanel`, `data-state`) hanya diganti bila status berubah, agar isian peserta tidak hilang.

### 6.6 Dashboard (bagian kumpul dana)

- **[Diubah]** Aksi cepat "Kumpul"; banner pengumuman tidak dipakai lagi di versi baru.
- "Kumpul Dana Kamu": judul, badge "Menunggu Konfirmasi (n)", "Dibuka"/"Ditutup", tanggal • jumlah klaim terkonfirmasi • persen target, progress bar, total terkonfirmasi, **[Diubah]** hapus memakai dialog aplikasi (05.12), bukan `confirm()` browser.
- Urut terbaru. Bagian disembunyikan bila tidak ada pool.

### 6.7 Aturan bisnis dan validasi

| Aturan | Nilai |
|---|---|
| Kontribusi minimum global | Rp 1.000 |
| Kontribusi maksimum | Rp 100.000.000 |
| Minimum efektif mode bebas | `max(1000, min_amount)` |
| Mode tetap | nominal dari client diabaikan |
| Target | >= Rp 1.000, tanpa batas atas |
| Deadline | harus > sekarang; **[Diubah]** ditafsirkan dan ditampilkan dalam zona waktu user, disimpan UTC (T2) |
| Slug | 10 karakter acak huruf kecil/angka, unik (kolom max 16) |
| `min_amount` / `fixed_amount` | disimpan hanya sesuai mode |

- Klaim ditolak bila status bukan `active`, deadline lewat, atau target tercapai (**terlepas dari auto_close**).
- Klaim pending tidak menghitung target, jadi total terkonfirmasi bisa melebihi target.
- Setelah confirm, batch confirm, atau reject: bila `active` && `auto_close` && target tercapai, status menjadi `closed`; pesan ditambah " Target tercapai, kumpul dana ditutup otomatis."
- Unconfirm: bila sebelumnya `closed` && `auto_close` && target tercapai, lalu kini di bawah target dan belum lewat deadline, status kembali `active`; pesan ditambah " Kumpul dana dibuka kembali karena target belum tercapai."
- Tutup/buka = toggle status, tanpa syarat.
- Konfirmasi tetap bisa dilakukan setelah ditutup atau lewat deadline.
- `contribute` berjalan dalam transaksi dengan `lockForUpdate` pada baris pool.

### 6.8 Kontrak endpoint

**Publik**

| Method, path | Throttle | Input | Sukses | Error |
|---|---|---|---|---|
| `GET /p/{slug}` | - | - | HTML | 404 |
| `POST /p/{slug}/calculate` | 60/menit | `amount` (string boleh berpemisah) | `{success, total_payable, dynamic_qris_payload}` (string kosong bila tanpa QRIS) | 422 `{success:false,message}` "Nominal minimal Rp X." / "Nominal maksimal Rp 100.000.000."; 404 |
| `POST /p/{slug}/contribute` | 20/menit | `real_name`* (2-100); `payer_name` (max 100); `amount` (numeric); `payment_method` (`qris`/`bank`); `is_anonymous` (bool) | `{success, message:"Terima kasih! Pembayaranmu dicatat dan menunggu konfirmasi dari host.", amount, contribution_id}` | 422 "Kumpul dana ini sudah ditutup." / "Target kumpul dana sudah tercapai." / nominal; 422 validasi "Nama pembayar wajib diisi agar host dapat mengenali transfermu." / "Nama pembayar minimal 2 karakter."; 404; 429 |
| `POST /name-check` | 30/menit | `name`* (max 100) | `{plausible: bool}` | 422, 429 |

`/name-check` (komponen bersama): bila `services.ninerouter.api_key` diisi, nama dikirim ke layanan AI eksternal yang kompatibel OpenAI untuk diklasifikasi nama asli atau julukan (timeout 6 detik, client menyerah setelah 8 detik, cache 1 hari). Semua kegagalan dianggap `plausible:true`; tidak pernah memblokir.

**Host** (`auth` + `verified.new`; bukan pemilik: 404)

| Method, path | Input | Sukses |
|---|---|---|
| `GET /pools/create` | - | HTML |
| `POST /pools` | `title`* (max 255); `description` (max 1000); `mode`* (`free`/`fixed`); `fixed_amount` (wajib bila fixed, 1.000-100.000.000); `min_amount` (1.000-100.000.000); `target_amount` (>= 1.000); `auto_close` (bool, default true); `deadline_at` (date, after:now); field bagian 5 | 302 ke `/p/{slug}`. Gagal: redirect back dengan error. Pesan: "Judul kumpul dana wajib diisi.", "Nominal per orang wajib diisi untuk mode nominal tetap.", "Batas waktu harus di masa depan." |
| `POST /p/{slug}/close` | - | JSON `{success,message,summary:{status}}` atau redirect back. "Kumpul dana ditutup." / "Kumpul dana dibuka kembali." |
| `POST /p/{slug}/contributions/{id}/confirm` | - | JSON ringkasan; "Pembayaran dari {nama} dikonfirmasi." |
| `POST /p/{slug}/contributions/{id}/unconfirm` | - | JSON ringkasan; 404 bila klaim tidak berstatus confirmed |
| `POST /p/{slug}/contributions/batch-confirm` | `contribution_ids`* array min 1, integer | JSON ringkasan; "{n} pembayaran dikonfirmasi." (hanya pending milik pool ini) |
| `DELETE /p/{slug}/contributions/{id}/reject` | - | JSON ringkasan; "Klaim dari {nama} ditolak." |
| `DELETE /pools/{id}` | - | `{success, message:"Kumpul dana berhasil dihapus."}` |

"JSON ringkasan": `{success, message, summary:{confirmed_total, pending_total, progress|null, status}}`.

Nominal berbentuk string dinormalisasi dengan membuang semua non-digit sebelum validasi.

### 6.9 Edge case

- Pool tanpa QRIS: blok QR disembunyikan, hanya rekening.
- Pool tanpa QRIS dan tanpa rekening: bisa dibuat; peserta tidak melihat tujuan bayar.
- `calculate` tetap menjawab untuk pool yang sudah ditutup.
- Status berubah saat peserta di langkah 2: `contribute` menolak dengan pesan (uang mungkin sudah ditransfer).
- Pool lewat deadline: "Buka Kembali" tidak membuatnya menerima klaim lagi.
- Hapus pool menghapus rekening snapshot dan klaim (cascade); file QRIS di `pools/qris` tetap ada.

### 6.10 Acceptance criteria

- [ ] Tamu tidak bisa membuka `/pools/create`; bisa membuka `/p/{slug}`.
- [ ] Mode tetap tanpa nominal ditolak; `300.000` diterima sebagai 300000.
- [ ] Mode bebas menolak di bawah minimum dan di atas maksimum.
- [ ] Mode tetap mengabaikan nominal kiriman client.
- [ ] Alias kosong diisi nama asli; bila alias diisi, nama asli tidak pernah ada di HTML publik.
- [ ] Nama anonim tampil "Anonim" untuk publik, tetap terlihat oleh host.
- [ ] Waktu klaim (WIB) hanya terlihat oleh host.
- [ ] Bukan pemilik mendapat 404 pada semua aksi host; tamu 401.
- [ ] Target tercapai saat konfirmasi menutup pool bila `auto_close`; tetap `active` bila tidak.
- [ ] Unconfirm membuka kembali pool yang tertutup otomatis bila kini di bawah target.
- [ ] Pool tertutup/lewat deadline menolak klaim.
- [ ] (Perbaikan) Semua tombol host berfungsi pada halaman pool yang sudah ditutup.
- [ ] (Perbaikan) Deadline ditafsirkan dalam zona waktu user.

### 6.11 [Baru] Daftar Kumpul Dana (05.14, 05.15)
Rute *(usulan)* `GET /pools`, dibuka dari menu Kumpul Dana. Pola sama dengan daftar Patungan (01 bagian 3.9): tombol "Buat kumpul dana", tabel, cari nama, rentang tanggal (date picker custom), status, hapus per baris di desktop, keadaan kosong.

---

## 7. QR Instant

### 7.1 Tujuan

Membuat QRIS dinamis ber-nominal tanpa membuat tagihan: ketik nominal, tunjukkan, unduh, salin, atau bagikan. Tidak ada riwayat dan tidak ada status pembayaran.

### 7.2 User flow

- **[Diubah] Belum punya QRIS** (07.4): onboarding → unggah gambar → "Simpan & Lanjutkan ke QR Instant" → tersimpan sebagai Utama → reload.
- **[Diubah] Sudah punya:** pilih QRIS (bila > 1) → isi nominal lewat keypad → "Buat QR" → layar hasil dengan aksi (07.1 sampai 07.3).

### 7.3 Layar `/qr-instant` (`/instant-qr` redirect ke sini)

**[Diubah]** Sebelum nominal diisi, halaman langsung menampilkan **QRIS statis** milik host (tanpa nominal, pembayar mengisi sendiri) dengan tombol "Tunjukkan ke pembayar". Nominal bersifat opsional; begitu diisi, tombolnya menjadi "Buat QR" dan hasilnya QRIS dinamis ber-nominal pas (mockup 07.1 dan 07.2). Uraian berikut adalah perilaku lama.

Header: "QR Instant" + badge "New", "Ketik nominal, langsung jadi QRIS dinamis ber-nominal pas. Tunjukkan ke pembayar atau unduh kartu gambar.", tombol "Kelola QRIS".

**[Diubah] Onboarding:** "Unggah QRIS pertamamu", input gambar ("PNG, JPG, atau WebP. Maks. 10MB"), keterangan "Nama merchant dan kota terbaca otomatis dari kode QRIS.", tombol "Simpan dan lanjutkan". Tanpa textarea kode dan tanpa input nama/kota.

**Normal, kolom kiri:**

1. "Tujuan Pembayaran (QRIS Aktif)": > 1 QRIS berupa pill yang bisa digeser (aktif: ikon centang); 1 QRIS berupa kartu dengan badge "Default" dan "{kota} • Host: {nama}".
2. "Nominal Pembayaran": input besar ber-prefix Rp, autofocus, hanya digit, diformat ribuan; "Nominal pas terkunci di QR". Tidak ada batas minimum/maksimum.
3. "Keterangan / Catatan (Opsional)", maks. 50 karakter. Hanya tampil di layar/gambar; **tidak** dimasukkan ke payload.
4. Kotak "Tanpa Tagihan & Tanpa Potongan".

**Kolom kanan, kartu "PayMe • QRIS DINAMIS / Nominal Terkunci":** nama, kota • Host, badge catatan, area QR (placeholder "Ketik nominal di samping untuk memunculkan QRIS Dinamis"), "Total yang Harus Dibayar".

**Aksi** (disabled selama nominal 0):

| Tombol | Perilaku |
|---|---|
| Tunjukkan ke Pembayar | modal layar penuh: badge "QRIS DINAMIS • NOMINAL TERKUNCI", nama, kota, catatan, QR, nominal besar, "Selesai / Tutup Layar Penuh". Tutup via X, tombol, backdrop, Escape |
| Unduh Card (PNG) | file `QRIS-Instant-{nominal}-{timestamp}.png`, toast "Kartu QRIS berhasil diunduh!" |
| Bagikan Gambar | hanya bila `navigator.share`; file PNG, title "QRIS Pembayaran Rp X", text "Scan QRIS berikut untuk bayar Rp X ({catatan}) ke {nama}"; tanpa dukungan file: teks saja |

**[Diubah]** Tombol "Salin Kode" dihapus dari QR Instant (tidak terpakai). Desain kartu unduhan baru ada di mockup 07.5 (380x560 logis): header hijau gelap berlogo dengan jenis kartu, nama, subjudul, catatan opsional, QR berbingkai sudut lime, nominal (atau "Bebas"), dan kalimat petunjuk scan. Dipakai untuk "Unduh" QR Instant, "Simpan gambar QR" patungan/kumpul dana, dan "Unduh QRIS" Traktir Kopi. Spesifikasi di bawah adalah kartu lama.

**Spesifikasi PNG** (canvas, skala 3x; ukuran logis 380x510, atau 380x530 bila ada catatan): latar `#F4F4F5`; header `#064E3B` setinggi 68 berisi "PayMe • QRIS DINAMIS" dan "Scan & Bayar Otomatis Nominal Pas"; "TUJUAN PEMBAYARAN", nama, "{kota} • Host: {nama}"; catatan dalam tanda kutip; kotak putih 230x230 radius 14 berisi QR 190x190; "TOTAL PEMBAYARAN", nominal; footer "Scan dengan aplikasi BCA, Mandiri, BRI, GoPay, OVO, ShopeePay, DANA dll."; garis tepi `#E4E4E7`.

### 7.4 Aturan bisnis

- Urutan QRIS: Utama dulu, lalu terbaru; aktif awal = Utama atau yang pertama.
- Server (saat render, tanpa menyimpan): nama kosong/`Merchant QRIS` diisi dari payload, lalu fallback nama user; kota kosong dari payload, lalu `Indonesia`.
- Pilihan QRIS tidak disimpan.

### 7.5 Endpoint

| Method, path | Input | Output | Error |
|---|---|---|---|
| `GET /qr-instant` | - | HTML (memuat semua payload QRIS milik user) | redirect login |
| `POST /qr-instant/generate` | `qris_id`* int; `amount`* numeric min 1; `note` max 100 | `{success, dynamic_payload, merchant_name, merchant_city, amount, formatted_amount, note|null, qris_id}` | 422 ("Pilih QRIS yang ingin digunakan.", "Nominal pembayaran wajib diisi.", "Nominal pembayaran minimal Rp 1."); 404 `{success:false,message:"QRIS tidak ditemukan atau bukan milik akun Anda."}` |

Endpoint `generate` **tidak dipanggil oleh UI saat ini** (konversi dilakukan di browser). Putuskan saat dibangun ulang: dipakai atau dibuang.

### 7.6 Acceptance criteria

- [ ] Tamu diarahkan ke login; `/instant-qr` redirect ke `/qr-instant`.
- [ ] Tanpa QRIS tampil onboarding.
- [ ] Payload untuk 45000 mengandung `540545000` dan `010212`, CRC valid.
- [ ] QRIS milik user lain: 404. Nominal 0: 422.
- [ ] Nama/kota kosong diambil dari payload.
- [ ] Tombol aksi nonaktif saat nominal 0.
- [ ] (Perbaikan) Nama atau payload berisi `&`, `'`, `"` tampil dan dikodekan dengan benar.

---

## 8. Data Model

Semua tabel punya `id`, `created_at`, `updated_at`. DB contoh di `.env.example`: MySQL.

**user_qris:** `user_id` FK cascade; `merchant_name`, `merchant_city` nullable; `payload` text; `image_path` nullable; `is_default` bool false.

**user_banks:** `user_id` FK cascade; `bank_name`, `account_number`, `account_holder` string; `is_default` bool false.

**pools:** `user_id` FK cascade; `slug` string(16) unik; `title`; `description` text nullable; `mode` string(10) `free`; `min_amount`, `fixed_amount`, `target_amount` decimal(12,2) nullable; `auto_close` bool true; `deadline_at` timestamp nullable; `qris_payload` text nullable; `qris_merchant_name`, `qris_merchant_city`, `qris_image_path` nullable; `status` string(20) `active`.

**pool_banks:** `pool_id` FK cascade; `bank_name`, `account_number`, `account_holder`; `is_primary` bool false. Urut: primary dulu, lalu id.

**pool_contributions:** `pool_id` FK cascade; `payer_name`; `real_name` string(100) nullable (ditambahkan migrasi belakangan; data lama null sehingga host melihat `payer_name`); `amount` decimal(12,2); `payment_method` string(50) `qris`; `is_anonymous` bool false; `status` string(20) `pending`; `confirmed_at` nullable. Komentar migrasi menyebut `rejected`, tetapi tolak = hapus baris.

Nilai turunan (tidak disimpan): `confirmed_total`, `pending_total`, `progress_percentage`, `hasReachedTarget`, `isExpired`, `isOpen` (active dan belum lewat deadline; **tidak** melihat target).

Migrasi: `2026_09_24_040022_create_user_qris_table`, `2026_09_24_040023_create_user_banks_table`, `2026_12_02_000001_create_pools_table`, `2026_12_16_000001_add_real_name_to_claims_and_contributions`.

## 9. Cakupan Test yang Ada

Tidak dijalankan saat penyusunan.

- `PoolTest`: pembuatan, normalisasi nominal, batas min/maks, mode tetap, status halaman, visibilitas nama dan waktu, otorisasi, confirm/unconfirm/batch/reject/close/delete, auto-close, dashboard.
- `PaymentMethodTest`: CRUD dan default rekening, isolasi user, simpan/validasi/ubah/hapus QRIS, ekstraksi merchant.
- `InstantQrTest`: akses, onboarding, generate, isolasi, validasi nominal, redirect alias, auto-ekstraksi.

Belum tercakup: verifikasi CRC terhadap vektor, seluruh JavaScript, `PayoutSnapshotService` jalur `saved`/`new`/bank, deadline lintas zona waktu, upload gambar.

---

## 10. Temuan

Semua temuan berasal dari pembacaan kode. **Tidak satu pun diuji** di aplikasi yang berjalan.

### Tinggi

| # | Lokasi | Temuan | Saran |
|---|---|---|---|
| T1 | `resources/views/pools/show.blade.php:420` | `getElementById('realName').addEventListener` tanpa cek null. Pada halaman yang dimuat dalam status bukan `open`, elemen tidak ada sehingga muncul TypeError dan sisa script tidak terpasang: konfirmasi, tolak, batalkan, batch, hapus, dan salin tautan mati. "Buka Kembali" jatuh ke submit form biasa tanpa dialog. Justru terjadi saat host perlu mengonfirmasi klaim pada pool yang sudah ditutup. | Pakai optional chaining; tambah test browser |
| T2 | `app/Http/Controllers/PoolController.php:44,71`; `config/app.php:68` | `datetime-local` tanpa zona waktu diparse sebagai UTC. Untuk user WIB, pool tutup 7 jam lebih lambat dari yang diketik; label "Berakhir ..." ikut meleset; waktu yang sudah lewat hingga 7 jam lolos `after:now`. | Konversi dari zona user ke UTC saat simpan, dan balik saat tampil |
| T3 | `app/Http/Controllers/PoolController.php:127`; `resources/views/pools/show.blade.php:16`; `resources/views/dashboard.blade.php:154` | `auto_close=false` praktis tidak berpengaruh: klaim tetap ditolak dan halaman menampilkan "Sudah Ditutup" saat target tercapai, sementara status tetap `active`, dashboard menampilkan "Dibuka", dan tombol host "Tutup Kumpul Dana". | Definisikan "terbuka" di satu tempat yang menghormati `auto_close` |
| T4 | `app/Services/QrisService.php:146` | Jika `5802ID` tidak ada (payload lolos validasi lewat `5303360`), payload asli tanpa nominal dikembalikan diam-diam, padahal UI menyatakan nominal sudah terisi. | Urai TLV dan sisipkan tag 54 secara struktural; gagal dengan error |
| T5 | `resources/views/instant-qr.blade.php:381,514-519` | Nilai disisipkan ke string JS dengan `{{ }}` (entity HTML tidak didekode di `<script>`). Nama/payload berisi `&`, `'`, `"`, `<`, `>` menjadi rusak. Payload rusak menghasilkan QR dengan panjang TLV salah (CRC dihitung atas string rusak) untuk QRIS default. | Gunakan `@json` |
| T6 | `app/Services/PayoutSnapshotService.php:76,102` | QRIS `new` yang kosong/tidak valid, atau `saved_qris_id` tak ditemukan, diabaikan tanpa error. Tidak ada syarat minimal satu tujuan pembayaran, sehingga pool bisa terbit tanpa cara bayar. Karena tidak ada fitur edit, harus dibuat ulang. | Validasi dan tampilkan error |

### Sedang

| # | Lokasi | Temuan |
|---|---|---|
| S1 | `app/Services/QrisService.php:44` | CRC tidak diverifikasi, tag 01 tidak dicek. QRIS rusak atau dinamis diterima; konversi QRIS yang sudah punya tag 54 menghasilkan tag 54 ganda. Tag tip 55-57 dibiarkan. |
| S2 | `app/Services/QrisService.php:139-141`; `resources/views/instant-qr.blade.php:682` | `str_replace` mengganti semua `010211` termasuk di dalam data merchant; JS hanya yang pertama. CRC dipotong berdasarkan posisi tanpa trim. |
| S3 | `resources/views/partials/payout-fields.blade.php:4,71` | Setelah validasi gagal, bank yang tadinya dinonaktifkan atau tidak dicentang kembali ke default (aktif/tercentang). Rekening bisa terpublikasi tanpa disadari. |
| S4 | `app/Http/Controllers/PoolController.php:42` | `target_amount` tanpa batas atas; di atas 9.999.999.999,99 melampaui decimal(12,2) (kemungkinan error 500 di MySQL). |
| S5 | `app/Http/Controllers/PoolController.php:273` | Normalisasi membuang titik/koma/minus: string `"25000.00"` menjadi 2500000, `"-5000"` menjadi 5000. Berdampak ke client non-UI. |
| S6 | `app/Http/Controllers/PoolController.php:107,136` | UI tidak mengirim `payment_method`, sehingga transfer bank pun tercatat `qris`. |
| S7 | `app/Http/Controllers/PoolController.php:202-208` | Pool yang ditutup **manual** saat target sudah tercapai (dengan `auto_close`) ikut terbuka lagi saat unconfirm. |
| S8 | `app/Http/Controllers/PoolController.php:181,233` | confirm/reject tidak memeriksa status: confirm ulang menimpa `confirmed_at`; reject lewat API bisa menghapus klaim terkonfirmasi tanpa jejak dan tanpa membuka kembali pool. |
| S9 | `resources/views/payment-methods/index.blade.php:992` | Nama user berisi `'` atau `&` terisi sebagai entity (mis. `&#039;`) di field "Atas Nama" dan bisa tersimpan. |
| S10 | `resources/views/payment-methods/index.blade.php:209` | Nomor/nama bank disisipkan ke `onclick` tanpa escaping JS: tanda petik merusak tombol salin; berpotensi self-XSS (hanya data milik sendiri). |
| S11 | `bootstrap/app.php:18` | `trustProxies('*')`: bila aplikasi dapat diakses langsung, `X-Forwarded-For` bisa dipalsukan untuk melewati throttle; klaim palsu bisa membanjiri pool (tidak ada batas pending). Tergantung deployment. |
| S12 | `app/Services/NameCheckService.php:114`; `resources/views/pools/show.blade.php:152` | Teks UI menyatakan nama asli hanya dilihat host, padahal (bila API key diisi) nama dikirim ke layanan AI eksternal. |

### Rendah

| # | Lokasi | Temuan |
|---|---|---|
| R1 | `app/Http/Controllers/PoolController.php:159` | `calculate` tetap menghasilkan QR untuk pool tertutup. |
| R2 | `resources/views/pools/show.blade.php:428-437,538-546` | `fetch` di "Lanjut" dan "Saya Sudah Bayar" tanpa `catch`; saat jaringan gagal tidak ada pesan dan "Saya Sudah Bayar" tetap disabled. |
| R3 | `resources/views/pools/show.blade.php:381-392,449-451` | Panel bayar yang ditukar lewat refresh tidak mendapat listener alias/anonim. |
| R4 | `app/Http/Controllers/PaymentMethodController.php:256` | Kota merchant tidak bisa dikosongkan. |
| R5 | `app/Http/Controllers/PaymentMethodController.php:283` | File gambar dihapus walau path yang sama dirujuk snapshot pool/bill. Belum berdampak visual karena `qris_image_path` tidak ditampilkan. |
| R6 | `app/Http/Controllers/PoolController.php` (`destroy`) | File `pools/qris` tidak dihapus bersama pool; file juga tidak di-rollback bila transaksi gagal. |
| R7 | `resources/views/instant-qr.blade.php:478` | Onboarding tidak mengunggah gambar QRIS, berbeda dengan modal Metode Pembayaran. |
| R8 | `app/Http/Controllers/InstantQrController.php:61` | Endpoint `generate` tidak dipakai UI dan tanpa batas maksimum nominal. |

### Pertanyaan terbuka (belum dapat dipastikan)

- Zona waktu, locale, dan konfigurasi proxy di produksi.
- Kompatibilitas payload hasil konversi dengan tiap aplikasi bank/e-wallet tidak bisa diverifikasi dari kode.
- Apakah `auto_close=false` dimaksudkan "tetap menerima pembayaran setelah target" (label checkbox mengisyaratkan demikian).
