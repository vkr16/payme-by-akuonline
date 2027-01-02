# PRD 01: Split Bill (Patungan Tagihan)

Dokumen ini mendeskripsikan fitur Split Bill untuk dibangun ulang tanpa melihat kode lama.

> **Status 2027-01-02: sudah disinkronkan dengan keputusan versi baru.** Bertanda **[Baru]** atau **[Diubah]** = perilaku versi baru. Selebihnya perilaku sistem lama yang dipertahankan, kecuali yang disebut bug di bagian Temuan (semuanya diperbaiki). Rute, endpoint, dan kolom bertanda *(usulan)* belum disetujui. Nomor layar mengacu ke [04-daftar-layar.md](04-daftar-layar.md).

- Sumber: pembacaan kode (controller, model, service, Blade, JavaScript, migrasi, test). Aplikasi dan test **tidak dijalankan**.
- Bagian 1 sampai 9 bertolak dari perilaku sistem lama, dengan perubahan yang ditandai. Bug dan celah dikumpulkan di bagian 10 (Temuan).
- Rujukan `[T-xx]` menunjuk ke Temuan.
- Di luar cakupan: Kumpul Dana (Pool), QR Instant, autentikasi, manajemen metode pembayaran, admin. Hanya bagian yang bersinggungan yang disebut.

---

## 1. Tujuan dan Peran

**Tujuan:** host yang menalangi belanja bersama membagikan satu link. Teman memilih item yang diambil, sistem menghitung bagian masing-masing (ongkir, biaya layanan, dan diskon dibagi proporsional), lalu teman membayar lewat QRIS dinamis bernominal, transfer bank/e-wallet, atau tunai. Host memverifikasi pembayaran secara manual.

Tidak ada integrasi payment gateway. Sistem tidak pernah tahu apakah uang benar-benar masuk; status lunas sepenuhnya berdasarkan konfirmasi host. Aplikasi tidak memotong biaya.

| Peran | Akun | Bisa apa |
|---|---|---|
| **Host** | Wajib login. Akun baru (dibuat sejak tanggal pemberlakuan di konfigurasi `auth.verification.enforce_from`) wajib verifikasi email | Buat tagihan, scan struk, lihat nama asli pembayar, konfirmasi/tolak klaim, konfirmasi massal, hapus tagihan |
| **Peserta** | Tanpa akun | Buka link, pilih item, lihat nominal, bayar, klaim "sudah bayar", lihat riwayat pembayaran (alias saja) |

Dikenali sebagai host: user login yang `id`-nya sama dengan `bills.user_id`. Akun nonaktif otomatis di-logout.

---

## 2. Konsep Inti

- **Tagihan (bill):** judul, daftar item (nama, qty, harga satuan), ongkir, biaya layanan, diskon, tujuan pembayaran (QRIS dan/atau rekening), foto struk opsional. Diakses lewat `/b/{slug}`.
- **Klaim (claim):** pernyataan peserta "saya sudah bayar untuk item ini". Status `pending` lalu `confirmed`. **Tolak** (klaim pending) dan **Batalkan** (klaim confirmed) sama-sama menghapus klaim dan mengembalikan stok. **[Baru]** Host juga bisa mencatat klaim sendiri (3.8).
- **Stok item:** klaim `pending` maupun `confirmed` sama-sama mengurangi sisa. Sisa = `max(0, qty - qty diklaim)`.
- **Snapshot:** QRIS dan rekening disalin ke tagihan saat dibuat. Perubahan di profil tidak mengubah tagihan lama.
- **[Baru]** Edit terbatas: host hanya boleh mengubah **judul** setelah tagihan dibuat. Harga, jumlah, nominal, diskon, dan isian lain yang memengaruhi uang tidak bisa diubah; kalau salah, hapus lalu buat ulang. Perlu validasi judul yang sama seperti saat membuat, hanya untuk pemiliknya; link publik tidak berubah. Mockup 04.16: tombol pensil di header halaman host membuka dialog "Ubah judul".
- (Sistem lama) **Tidak ada fitur edit tagihan**, tutup tagihan, atau kedaluwarsa. Kesalahan input diperbaiki dengan hapus lalu buat ulang. Kolom `status` selalu `active`.

---

## 3. User Flow

### 3.1 Buat tagihan (host)
1. **[Diubah]** Beranda, tombol plus, atau halaman daftar Patungan (3.9), lalu "Buat patungan" (`/bills/create`). Alurnya tiga langkah: (1) unggah struk, (2) cek menu dan biaya, (3) pilih cara bayar (layar 02.1 sampai 02.9).
2. Isi nama acara.
3. Isi item secara manual atau scan struk (3.2). Isi diskon, ongkir, biaya layanan.
4. Pilih QRIS: tersimpan / upload baru / tanpa QRIS.
5. Aktifkan transfer bank bila perlu: centang rekening tersimpan dan/atau tambah rekening baru.
6. Tekan "Buat Link Patungan". Validasi HTML5, lalu cek minimal 1 item, lalu modal cek ulang.
7. "Ya, Buat Link". Redirect ke `/b/{slug}` dengan toast "Tagihan patungan berhasil dibuat! Bagikan link ini ke teman-temanmu."
8. Host membagikan link (salin tautan atau WhatsApp).

### 3.2 Scan struk dengan AI
1. (Opsional) Pilih "Format Struk": **Harga Satuan** (default) atau **Harga Total**.
2. Pilih satu atau beberapa gambar. Proses langsung berjalan.
3. Bila berhasil, **seluruh baris item diganti** hasil AI (bila kosong, satu baris kosong). Diskon, ongkir, biaya layanan diisi hanya jika nilainya > 0. Judul diisi "Makan di {merchant}" hanya bila judul masih kosong dan merchant bukan "Toko / Restoran".
4. Host memeriksa dan mengoreksi hasil.
5. Gambar yang terpilih ikut tersimpan sebagai "Nota Asli" saat form dikirim.

### 3.3 Pilih menu (peserta)
1. Buka link. Pilihan selalu mulai dari 0 (direset juga saat kembali lewat tombol back).
2. Tambah qty dengan stepper. Bisa mencari item berdasarkan nama.
3. Setiap perubahan memanggil server untuk menghitung ulang.
4. (Opsional) Centang "Bulatkan sebagai tip".
5. (Opsional) Klik badan kartu item untuk melihat siapa saja yang sudah mengambil item itu.

### 3.4 Bayar
1. "Bayar Sekarang" (atau "Bayar" di bar bawah mobile). Wajib minimal 1 item.
2. Modal menampilkan QR dinamis sesuai nominal dan/atau daftar rekening.
3. Peserta membayar di aplikasi bank/e-wallet (scan, unduh kartu QR, atau salin nomor rekening).
4. "Saya Sudah Selesai Bayar / Transfer" membuka form klaim.

Jalur pintas: "Saya Sudah Transfer / Bayar" langsung membuka form klaim. Bila tagihan tanpa QRIS dan tanpa rekening, hanya tombol ini yang ada (bayar tunai).

### 3.5 Klaim
1. Isi Nama Pembayar (wajib, min 2) dan Alias (publik; opsional). **[Diubah]** Kolom alias tidak diisi otomatis; bila dikosongkan, nama pembayar yang tampil ke publik.
2. Pilih metode; untuk non-QRIS nominal bisa dinaikkan (tip).
3. "Kirim Klaim Pembayaran". Validasi klien, lalu cek nama oleh AI (peringatan sekali, tidak memblokir), lalu kirim.
4. Tanpa reload: klaim muncul di riwayat berstatus menunggu, stok diperbarui, pilihan direset, **[Diubah]** lalu layar terima kasih (03.8).

### 3.6 Konfirmasi dan tolak (host)
- **[Diubah] Satu per satu:** tombol "Konfirmasi", dialog "Konfirmasi dana dari {nama}?" berisi metode dan jumlah (04.5).
- **Massal:** tombol "Konfirmasi {n} klaim menunggu", dialog berisi centang per klaim dan "Pilih semua" (default semua tercentang), tombol "Konfirmasi ({x})" (04.3). **[Diubah]** Tidak ada dialog kedua.
- **[Diubah] Tolak** (klaim pending): dialog "Tolak klaim {nama}?" / "Klaim dihapus, dan item yang dipilih tersedia lagi untuk diambil teman lain." (04.6).
- **[Diubah] Batalkan** (klaim confirmed): dialog "Batalkan konfirmasi {nama}?" / "Pembayaran Rp X yang sudah lunas dihapus dari riwayat, dan itemnya tersedia lagi." (04.8).
- Semua aksi yang mengubah atau menghapus data memakai dialog konfirmasi.

### 3.7 Hapus tagihan (host)
**[Diubah]** Dari tombol "Hapus patungan" di halaman host, atau per baris di daftar Patungan (desktop). Dialog "Hapus patungan ini?" / "Menu, rekening, dan semua klaim di “{judul}” ikut terhapus. Tidak bisa dibatalkan." Item, rekening, klaim ikut terhapus; file struk dihapus.

### 3.8 [Baru] Catat pembayaran oleh host (04.2)
Untuk teman yang tidak membuka link.
1. Host menekan "Catat pembayaran teman", mengisi nama teman, lalu memilih menu dan porsi (maksimum = sisa).
2. Pilih metode: Tunai, Transfer, atau QRIS. Tidak ada pilihan bawaan; tombol simpan baru aktif setelah dipilih dan menuliskan nominal serta metodenya.
3. Transfer wajib memilih rekening atau e-wallet tersimpan milik host (bisa tambah rekening); riwayat menuliskannya, misalnya "Transfer BCA".
4. Rincian dan total pesanan ditampilkan. "Bulatkan sebagai tip" membulatkan ke atas ke ribuan berikutnya.
5. Tunai dan Transfer: total dibayar boleh diisi manual; kurang dari total pesanan ditolak, lebihnya jadi tip. QRIS: nominal tidak bisa diedit.
6. Klaim langsung `confirmed` dan berlabel "Dicatat host".

Kontrak *(usulan)*: `POST /b/{slug}/claims/manual` (host), input `name`, `items{id:qty}`, `payment_method` (`cash`/`transfer`/`qris`), `bank_id` (wajib bila transfer), `round_up`, `actual_amount` (diabaikan untuk `qris`). Data *(usulan)*: `bill_claims.recorded_by_host` (bool) dan `bill_claims.bill_bank_id` (null).

### 3.9 [Baru] Daftar Patungan (04.12 sampai 04.14)
Rute *(usulan)* `GET /bills`, dibuka dari menu Patungan. Tombol "Buat patungan", tabel (nama, tanggal, total, status), filter: cari nama, rentang tanggal, status (Semua, Berjalan, Selesai). Hapus per baris di desktop dengan dialog; di ponsel hapus dari halaman detail. Ada keadaan kosong. Date picker custom: preset Semua, 7 hari, 30 hari, Bulan ini, Pilih sendiri; kalender satu bulan; Reset dan Terapkan; bottom sheet di ponsel, popover di desktop; bisa dipakai lewat keyboard dan pembaca layar. Pagination di server *(usulan)*.

---

## 4. Spesifikasi Layar

Semua teks UI berbahasa Indonesia. Desain mobile-first; modal tampil sebagai dialog (di mobile bergaya bottom sheet dengan handle). Toast, loading overlay, dan dialog konfirmasi adalah komponen buatan sendiri (API mirip Notiflix).

### 4.1 Dashboard (bagian tagihan)

**[Diubah]** Susunan beranda versi baru ada di 03 bagian 10; daftar lengkap pindah ke halaman daftar (3.9). Badge status di bawah tetap dipakai.

**Angka ringkasan:** jumlah tagihan dan berapa yang selesai; "Nominal Dibuat" (jumlah grand total semua tagihan); "Tip Diperoleh" (jumlah tip klaim confirmed).

**Daftar "Tagihan Patungan Kamu"** (terbaru dulu), header "{n} Selesai • {m} Berlangsung". Tiap baris: judul (link), tanggal, "{n} menu pesanan", progress bar, grand total, tombol hapus, dan satu badge dengan prioritas:
1. "Selesai (Lunas)" bila lunas penuh.
2. "Menunggu Konfirmasi ({n})" bila ada klaim pending.
3. "Sebagian ({persen}%)" bila total confirmed > 0.
4. "Aktif".

**Kosong:** kartu onboarding "Langkah Pertama Sebagai Host". Tidak ada paginasi, filter, atau pencarian.

### 4.2 Buat Patungan (`/bills/create`)

**[Diubah]** Dipecah tiga langkah (3.1). Di desktop memakai sidebar. Isi tiap langkah mengikuti daftar di bawah. Gagal baca AI punya layar sendiri (02.3) dan kesalahan isian ditandai di kolomnya (02.5).

Layout: form bagian 1 sampai 4; layar lebar punya panel "Ringkasan" sticky, layar kecil punya bar bawah "Target Patungan" + tombol.

**1. Informasi Patungan:** badge "Host: {nama}"; input "Nama Acara / Pesanan" (wajib; placeholder "Contoh: Makan Siang Bebek Sinjay, Kopi Sore Tim").

**2. Daftar Pesanan & Biaya**
- Kotak "Scan Struk (AI)": select format, tombol "Panduan Format" (panel penjelasan dua format dengan contoh `2x Nasi Goreng @ 25.000` = satuan vs `2x Nasi Goreng 50.000` = total), hint satu baris yang berubah sesuai pilihan.
- Dropzone "Pilih / Foto Struk Belanja" (multi-file, gambar).
- State: loading "Menganalisis {n} gambar struk via AI Vision..."; sukses "Struk berhasil dianalisis! Ditemukan {n} item pesanan."; gagal menampilkan pesan error; jaringan "Terjadi kesalahan jaringan saat memproses struk.".
- Baris item: nama, harga satuan, stepper qty (min 1), tombol hapus. Awal: 1 baris kosong. Tombol "Tambah Item". Kosong: "Belum ada item tagihan. Klik Tambah Item atau Pindai Struk.".
- "Biaya Tambahan & Diskon": Diskon / Voucher Promo, Ongkos Kirim, Biaya Layanan / Lainnya (default 0, min 0, desimal boleh).
- Ringkasan: Subtotal Item, Ongkos Kirim, Biaya Layanan, Potongan Diskon, Grand Total Struk (tampilan dibulatkan ke rupiah).

**3. QRIS Penerima Pembayaran** (dipakai bersama fitur Kumpul Dana)
- Radio "Gunakan QRIS tersimpan di akun" (hanya bila ada; default terpilih; select berisi "{merchant} ({kota}) · Utama").
- Radio "Upload gambar QRIS statis baru" (default bila belum ada QRIS tersimpan): **[Diubah]** diunggah di langkah 3 itu juga (02.7 sampai 02.9); nama dan kota tampil read-only; bila gambar tidak terbaca, "Buat link patungan" nonaktif sampai gambar diganti atau opsi lain dipilih. Input file; QR didekode **di browser** dan payload dikirim lewat input tersembunyi. Status: "Membaca QRIS statis...", "QRIS statis valid terdeteksi!", "QR Code terdeteksi namun bukan standar QRIS EMVCo.", "Gagal membaca QR Code dari gambar ini. Pastikan gambar jelas dan tidak buram.". Checkbox "Simpan QRIS ini ke akun untuk dipakai lagi" (default tercentang).
- Radio "Tanpa QRIS (hanya transfer bank / e-wallet)".

**4. Transfer Bank & E-Wallet**
- Checkbox "Aktifkan" (default aktif bila punya rekening tersimpan).
- Kartu rekening tersimpan (bank, nomor, "a.n ...", badge Utama). Default tercentang: rekening utama; bila tidak ada rekening utama, semua.
- "Tambah baris": bank/e-wallet, nomor, atas nama, checkbox "Simpan ke akun saya" (default tercentang).

**Modal "Konfirmasi & Cek Ulang Tagihan":** peringatan "Periksa Hasil Pindai AI" (AI sangat mungkin salah membaca harga, qty, nama); ringkasan nama acara, "{n} jenis ({m} item)", subtotal, ongkir/layanan/diskon (hanya bila > 0), total, label metode ("QRIS Akun" / "QRIS Baru" / "Tanpa QRIS" • "Transfer Bank Aktif" / "Bank Nonaktif"). Tombol "Cek Kembali" dan "Ya, Buat Link". Tutup via X, backdrop, Escape. Submit dengan Enter juga harus lewat modal ini. Setelah "Ya", tombol berstatus loading (cegah dobel submit).

**Error server:** daftar error di atas form; judul, diskon, ongkir, layanan dipertahankan [T-09].

### 4.3 Halaman Tagihan (`/b/{slug}`)

**[Diubah]** Host melihat halaman kelola (04.1) dengan sidebar di desktop; peserta melihat halaman bayar (03.1) tanpa sidebar. Slug tidak ada: 404 (03.6).

**a. Banner "Mode Host"** (host): "Kamu pembuat tagihan ini. Konfirmasi pembayaran teman di sini.", tombol hapus, tombol "Konfirmasi {n} klaim menunggu" (bila n > 0).

**b. Nudge kopi** (host, tagihan lunas saat halaman dimuat): kartu di bawah ringkasan (04.15), tombol "Traktir" membuka dialog kopi, bisa ditutup, diingat per tagihan di `localStorage`.

**c. [Diubah] Layar terima kasih** (setelah klaim, 03.8): berisi "Lihat patungan", "Traktir Kopi Mas Dev", dan "Terima kasih, {alias}! 🎉", "Klaim pembayaranmu sebesar Rp X telah dicatat.", badge "Menunggu Konfirmasi". Query `?donasi` memunculkan layar ini dan dialog donasi.

**d. Header:** "Ditalangi oleh: {nama host}", tanggal, tombol "Lihat Nota Asli" (bila ada struk), badge "LUNAS TERVERIFIKASI", judul, "Merchant: {nama} ({kota})".

**e. Aksi share**
- "Salin Tautan": menyalin URL halaman saat ini; label jadi "Tautan Berhasil Disalin!" 2,5 detik; toast "Tautan tagihan berhasil disalin!".
- "Bagikan" (WhatsApp, `https://api.whatsapp.com/send?text=...`), teks:
  ```
  Halo teman-teman! Ini link patungan "{judul}" (Total: Rp {grand total}).
  Silakan pilih item yang kamu ambil dan bayar via QRIS/Transfer di link ini ya:
  {url}/b/{slug}
  ```

**f. Progres:** "Total Tagihan Patungan", "Terkonfirmasi: Rp X (p%)" + bar, "Sisa: Rp Y", "Pembulatan & Tip: Rp Z" (bila > 0), "{n} item total".

**g. "Pilih Bagian Tagihanmu":** pencarian "Cari nama item/pesanan..." (filter substring, tidak peka huruf besar, tombol hapus; kosong: "Item tidak ditemukan"). **[Diubah]** Bila lunas (03.9): stepper hilang, item berlabel "Habis", dan bar bayar diganti "Tagihan sudah lunas". Kartu item: nama, "@ Rp harga", badge "sisa {s}/{q} item" atau "Habis terbayar", "Lihat pembayar", stepper (maksimum = sisa), subtotal baris. Item habis: tampil redup, stepper disembunyikan, teks "Selesai"; tetap bisa diklik untuk melihat pembayar. Item terpilih diberi highlight.

**[Dipertahankan, wajib]** Rincian hitungan terlihat oleh pembayar **sebelum** membayar, supaya bisa dinilai adil atau tidak: subtotal menu yang dipilih; porsinya dalam persen terhadap total menu tagihan (satu desimal) beserta total menunya; ongkir, biaya layanan, dan diskon bagiannya masing-masing beserta nilai total tiap komponen; lalu totalnya. Baris bernilai nol disembunyikan. Rumus: porsi = subtotal dipilih / total menu; tiap komponen = porsi x nilai komponen. Rincian yang sama tampil pada detail pembayaran (host dan riwayat) dan "Salin rincian".

**h. Panel "Pembayaranmu"** (sticky di desktop): Subtotal Item Terpilih; Porsi Belanja dari Total Tagihan (%); Alokasi Ongkir & Layanan; Alokasi Potongan Diskon; toggle "Bulatkan sebagai tip" dengan badge "+Rp"; "Total yang Harus Kamu Bayar"; tombol "Bayar Sekarang" (bila ada QRIS atau rekening) dan "Saya Sudah Transfer / Bayar".

**i. Bar checkout mobile:** muncul bila ada item terpilih: "{n} item dipilih", total, tombol "Bayar".

**j. "Riwayat Pembayaran ({n})"** (terbaru dulu, terlihat publik). Kartu: inisial, nama (publik: alias; host: nama asli + "· alias X" bila beda), nominal, "+Pembulatan/Tip Rp" (desimal ditampilkan hanya bila ada), "{j} jenis ({q} item)", waktu relatif, "Rincian", badge "Lunas Terkonfirmasi" atau "Menunggu Konfirmasi Host", badge metode (QRIS / Tunai / nama bank). Host: "Konfirmasi Dana Masuk" (pending) dan "Tolak"; tombol "Konfirmasi Sekaligus ({n})". Kosong: "Belum ada teman yang klaim pembayaran".

Halaman **tidak auto-refresh**; klaim dari perangkat lain baru terlihat setelah reload.

### 4.4 Modal "Pilihan Pembayaran"
**[Diubah]** Sheet dengan pilihan "QRIS | Transfer | Tunai" (03.4, 03.7, 03.11), bukan blok bertumpuk. Tab yang tidak punya tujuan bayar disembunyikan. Footer: "Saya sudah bayar"; di QRIS juga "Simpan gambar QR".

- Kartu "QRIS DINAMIS" + badge "Nominal Pas" (bila ada QRIS): tujuan (merchant, fallback nama host), kota, "Host: {nama}", QR (dibuat di browser, koreksi error M, warna hijau tua), "Total Tagihan Kamu". Bila payload kosong: "QRIS tidak tersedia untuk tagihan ini.".
- "Unduh Card QR": PNG 1140x1560 berisi header "PayMe • QRIS DINAMIS", tujuan, QR, total, judul tagihan; nama file `QRIS-PayMe-{slug}.png`.
- "Transfer Bank / E-Wallet": nominal, daftar rekening (utama di atas, badge "Utama"), tombol "Salin" (toast "Nomor rekening {bank} ({nomor}) berhasil disalin!").
- Lipatan "Lihat Rincian Item & Biaya": item dipilih, Subtotal, Proporsi Ongkir, Proporsi Layanan/Pajak, Proporsi Diskon, Pembulatan (baris nol disembunyikan), Total Tagihan Pokok (nilainya total bayar termasuk pembulatan).
- Footer: "Saya Sudah Selesai Bayar / Transfer". Tutup hanya lewat X.

### 4.5 Modal "Konfirmasi Klaim Pembayaran"
**[Diubah]** Urutan (03.5, 03.12, 03.13): total, "Dibayar lewat" (QRIS, Transfer, Tunai; mengikuti tab yang dipakai), rekening tujuan (Transfer), nominal dengan pilihan Pas, +2rb, +5rb, +10rb (Transfer dan Tunai; minimal sebesar tagihan, lebihnya tip), lalu nama. "Bulatkan" hanya untuk QRIS. Di desktop dialog dua kolom. Aturan di tabel bawah tetap berlaku.

| Elemen | Detail |
|---|---|
| Info | "Klaim ini dikirim ke Host ({nama}) untuk dicocokkan dengan mutasi rekeningnya." |
| Nama Pembayar * | maks 100; "Hanya host yang bisa melihat nama ini, supaya transfermu mudah dikenali." |
| Alias (tampil di publik) | maks 100; "Boleh diganti sesukamu" |
| Metode | "QRIS Dinamis" (bila ada QRIS, default), "Transfer {bank}" per rekening, "Tunai / Cash". Default tanpa QRIS: rekening pertama; tanpa keduanya: Tunai |
| Nominal Dibayarkan | QRIS: terkunci ("Terkunci (QRIS)"). Lainnya: bisa diedit ("Bebas edit / tambah Tip"), chip "Pas", "+Rp 2.000", "+Rp 5.000", "+Rp 10.000" (dihitung dari total, tidak kumulatif) |
| Rincian (lipatan) | item + biaya + "Total Ditransfer" |
| Tombol | "Batal", "Kirim Klaim Pembayaran" (status "Memeriksa nama..." lalu "Mengirim...") |

Pesan validasi klien:
- **[Diubah]** Alias diisi terpisah dan tidak disalin otomatis ke kolomnya. **Diputuskan:** alias kosong berarti nama pembayar (nama asli) tampil publik. Teks bantuan harus menyatakannya: di bawah alias "Kalau dikosongkan, nama pembayar yang tampil ke publik.", dan tidak boleh menulis bahwa nama pembayar hanya dilihat host (T-03).
- Nama < 2 karakter: "Silakan isi nama pembayar terlebih dahulu."
- Alias sudah ada: `Alias "{x}" sudah terdaftar dalam klaim tagihan ini. Gunakan alias lain atau tambahkan pembeda (contoh: {x} 2).`
- Nominal kurang: "Nominal yang dibayarkan (Rp a) tidak boleh lebih kecil dari tagihan kamu (Rp b)."
- Belum pilih item: "Silakan pilih minimal satu menu pesanan kamu!"

**Cek nama:** `POST /name-check` dengan batas tunggu klien 8 detik. Bila hasil `plausible: false`, tampil "Pastikan nama aslimu dapat dikenali oleh host agar konfirmasi transaksi lebih mudah. Kalau sudah benar, kirim lagi untuk melanjutkan." dan pengiriman ditahan sekali. Kirim kedua dengan nama sama diteruskan. Gagal/timeout dianggap lolos. Peringatan tampil di bawah kolom nama (03.10).

### 4.6 Modal "Rincian Pembayaran" (klik kartu riwayat; juga Enter/Spasi)
Inisial, nama (host: "{asli} (alias: {alias})"), waktu "d M Y, H:i WIB (relatif)", status, metode, total dibayar, badge "+Rp Pembulatan & Tip", "Proporsi Beban Pesanan" (persen, bar, penjelasan), daftar item, rincian biaya, "Total Dibayarkan". **[Diubah]** Tombol "Salin rincian" selalu ada. Untuk host: klaim pending punya "Konfirmasi" dan "Tolak"; klaim lunas punya "Bagikan" dan "Batalkan" (bagikan hanya setelah dikonfirmasi). Format salinan:
```
*Rincian Pembayaran PayMe*
Tagihan: {judul}
Nama: {nama asli atau alias}
Status: Lunas Terkonfirmasi ✅ | Menunggu Konfirmasi ⏳
Metode: {METODE}
Waktu: {waktu}

*Item Dipilih:*
- {qty}x {nama} ({subtotal})

*Rincian Biaya:*
Subtotal Item: ...
Proporsi Ongkir: +...      (bila > 0)
Proporsi Layanan: +...     (bila > 0)
Proporsi Diskon: -...      (bila > 0)
Pembulatan & Tip: +...     (bila > 0)
*TOTAL DIBAYAR: ...*
```

### 4.7 Modal "Rincian Pembayar Item"
Nama item, harga, "{diklaim}/{qty} Item Terklaim (Sisa {s})", daftar pembayar (alias, waktu relatif, qty, subtotal, badge "Lunas"/"Menunggu"). Kosong: "Belum ada yang mengklaim item ini".

### 4.8 Modal "Konfirmasi Sekaligus" (host)
"Centang teman yang dananya sudah masuk ke mutasi rekeningmu...", "Pilih Semua ({x}/{y})" (dengan state indeterminate), baris klaim pending (nama asli + alias, metode, nominal), "{x} orang terpilih" + total, "Batal" / "Konfirmasi Terpilih" (nonaktif bila 0). Dialog: "Konfirmasi sekaligus pembayaran dari {x} teman sejumlah Rp Y?" dengan "Ya, Konfirmasi Semua". Kosong: "Semua klaim pembayaran sudah terkonfirmasi!".

### 4.9 Modal "Nota Asli"
Semua gambar struk ditampilkan vertikal. "Tutup" dan "Buka di Tab Baru" (membuka tiap gambar; bisa diblokir popup blocker, belum diuji). File tidak ada: "Gambar Nota Tidak Tersedia". Gagal muat: "Gambar Nota Gagal Dimuat". Tutup juga via backdrop dan Escape. Struk terlihat oleh siapa pun yang punya link.

---

## 5. Aturan Bisnis dan Rumus

### 5.1 Total tagihan
```
subtotal_item = round2( Σ round2(harga × qty) )
biaya_bersih  = round2( ongkir + layanan - diskon )
grand_total   = max(0, round2(subtotal_item + biaya_bersih))
```

### 5.2 Bagian peserta
```
S = Σ (harga × qty_dipilih)          qty_dipilih = min(diminta, sisa)
p = S / subtotal_item                 (hanya bila subtotal_item > 0 dan S > 0)
ongkir_p  = round2(p × ongkir)
layanan_p = round2(p × layanan)
diskon_p  = round2(p × diskon)
biaya_p   = round2(ongkir_p + layanan_p - diskon_p)    # bulatkan tiap komponen dulu
exact     = max(0, round2(S + biaya_p))
bayar     = ceil(exact)                                 # selalu ke rupiah utuh
```
Dengan "Bulatkan sebagai tip": `bayar = ceil(round(exact/1000, 4)) × 1000` (ke ribuan; bila sudah kelipatan 1000, tidak bertambah).

`round_up_extra = bayar - exact`.

Contoh: item 20.000 dari subtotal 50.000 (40%), ongkir 10.000, layanan 2.000, diskon 2.000 menghasilkan 24.000.

Contoh pecahan: S=1.000 dari 10.000, ongkir 4,73, layanan 2,82, diskon 9,49 menghasilkan 0,47 + 0,28 - 0,95 = -0,20; exact 999,80; bayar 1.000; tip 0,20.

### 5.3 Nominal dan tip klaim
- `total_dibayar` = `actual_amount` bila dikirim (harus ≥ `exact`, jika tidak ditolak), selain itu `bayar` sesuai pembulatan. Bila `actual_amount` dikirim, `round_up` diabaikan. UI selalu mengirim `actual_amount`.
- `bill_amount = min(total_dibayar, exact)`.
- `tip_amount = max(0, round2(total_dibayar - bill_amount))`.
- Akibatnya selisih pembulatan ke rupiah juga tercatat sebagai tip, walau toggle tidak dicentang.
- Bila `bill_amount` ≤ 0 saat disimpan: `bill_amount = amount`, `tip_amount = 0`.
- Tip **tidak** mengurangi sisa tagihan peserta lain.
- "QRIS terkunci" hanya aturan tampilan; server menerima nominal berapa pun ≥ `exact` untuk metode apa pun.

### 5.4 Progres dan status lunas
- `total_confirmed_paid` = Σ `bill_amount` klaim confirmed (data lama tanpa `bill_amount`: min(amount, exact), lalu amount). Bila semua item sudah confirmed penuh dan selisih dengan grand total ≤ 0,05, dinormalkan menjadi grand total.
- `total_confirmed_tips` = Σ tip klaim confirmed.
- `sisa` = max(0, grand_total - total_confirmed_paid). Bila semua item confirmed penuh dan (sisa ≤ 0,05 atau Σ `amount` confirmed ≥ grand_total), sisa = 0.
- `progres` = min(100, round1(total_confirmed_paid / grand_total × 100)); grand total ≤ 0 menghasilkan 100.
- **Lunas penuh** bila semua terpenuhi: ada item; total_confirmed_paid > 0; setiap item qty confirmed ≥ qty; tidak ada klaim pending; sisa ≤ 0,05.
- Konsekuensi: porsi host juga harus diklaim (host mengklaim sendiri) agar tagihan bisa lunas.

### 5.5 Validasi dan batasan

**Buat tagihan**
| Field | Aturan |
|---|---|
| title | wajib, maks 255 ("Nama acara atau pesanan wajib diisi.") |
| qris_choice | wajib: `saved` / `new` / `none` |
| saved_qris_id | integer; harus milik user (selain itu diabaikan diam-diam) |
| new_qris_payload | string; diabaikan diam-diam bila tidak valid [T-08] |
| new_qris_image, receipt_image(s) | gambar, maks 10 MB per file; jumlah tidak dibatasi |
| save_new_qris, enable_bank | boolean |
| selected_bank_ids | integer[]; difilter milik user |
| new_banks.*.bank_name / account_number / account_holder | maks 100; baris tanpa bank atau nomor dilewati; atas nama kosong = nama user |
| delivery_fee, service_fee, discount | numerik ≥ 0, opsional; tanpa batas atas |
| items | wajib, minimal 1 |
| items.*.name | wajib, maks 255 |
| items.*.qty | wajib, integer ≥ 1 |
| items.*.price | **[Diubah]** wajib, numerik ≥ 1 (isian manual maupun hasil AI). Item gratis yang perlu dibagi diisi Rp 1 |

Tagihan **boleh** tanpa QRIS dan tanpa rekening (hanya tunai). Diskon boleh melebihi subtotal.

**Validasi QRIS (server):** panjang ≥ 30, diawali `000201`, tag 00 = `01`, dan ada negara `ID` atau mata uang `360`. CRC tidak diverifikasi. Nama merchant dari tag 59, kota tag 60; default "Merchant QRIS" / "Indonesia".

**Penyimpanan ke profil:** QRIS/rekening pertama yang disimpan menjadi default bila user belum punya default. Urutan rekening di tagihan: `is_primary` dulu, lalu `id`.

**Klaim**
| Field | Aturan |
|---|---|
| real_name | wajib, 2 sampai 100 |
| payer_name | opsional, maks 100; kosong = real_name |
| payment_method | opsional, maks 50, teks bebas, default `qris`; UI mengirim `qris`, `cash`, atau nama bank |
| actual_amount | opsional, numerik ≥ 0 |
| round_up | boolean |
| items | wajib, objek `{item_id: qty}`, tiap qty integer ≥ 1 |

Alias unik per tagihan (trim + tidak peka huruf besar). **[Diubah]** Qty melebihi sisa tidak boleh dipangkas diam-diam (T-05); usulan: klaim ditolak dan peserta diminta memilih ulang. Cek stok dan alias dilakukan dalam transaksi dengan lock (T-06).

### 5.6 QRIS dinamis
1. Buang 4 karakter CRC di akhir.
2. Ganti `010211` (statis) menjadi `010212` (dinamis).
3. Sisipkan tag `54` + panjang 2 digit + nominal (integer rupiah) tepat sebelum `5802ID`.
4. Hitung CRC16-CCITT (init `0xFFFF`, poly `0x1021`), tambahkan 4 digit hex kapital.
5. Bila `5802ID` tidak ditemukan, payload asli dipakai tanpa nominal [T-11].

### 5.7 Parser struk (AI)
- Penyedia: gateway AI kompatibel OpenAI (`POST {base}/chat/completions`), konfigurasi `services.ninerouter` (`NINEROUTER_API_KEY`, `NINEROUTER_API_BASE`, `NINEROUTER_MODEL`). Satu request per gambar, gambar sebagai data URL base64, `temperature` 0,1, timeout 45 detik, `stream: false` tetapi respons SSE tetap didukung.
- Prompt meminta JSON: `merchant_name`, `items[{name, qty, price}]`, `delivery_fee`, `service_fee` (semua biaya layanan/penanganan/aplikasi/pembulatan), `discount`, `total`. Instruksi: `price` = harga satuan bulat; mode "Harga Total" harus dibagi qty; promo tidak masuk items; varian (level, es, gula, topping) dimasukkan ke nama; struk terpotong tanpa rincian: total dan biaya = 0. Prompt tidak menyebut pajak secara eksplisit.
- Normalisasi: qty ≥ 1, harga ≥ 0 (**[Diubah]** item berharga di bawah 1 ditandai dan harus diperbaiki sebelum lanjut), biaya ≥ 0, JSON diambil dari `{...}` dalam teks.
- Koreksi mode "Harga Total": bila `total > 0`, ada item qty > 1, dan Σ harga lebih dekat ke (total - ongkir - layanan + diskon) daripada Σ harga×qty, maka harga item qty > 1 dibagi qty (dibulatkan).
- Multi-gambar: item dari semua gambar digabung lalu dideduplikasi berdasarkan nama ternormalisasi + harga (qty diambil **maksimum**, nama terpanjang) [T-10]. Ongkir, layanan, diskon, total diambil nilai **maksimum**. Gambar yang gagal dilewati bila minimal satu berhasil.
- `auto_corrected` dikembalikan tetapi tidak ditampilkan UI.

### 5.8 Cek nama
Layanan yang sama, model sama, `temperature` 0, `max_tokens` 300, connect timeout 3 detik, timeout 6 detik. Prompt mengklasifikasikan `real` atau `alias`: kata yang jelas bukan nama (hewan, benda, makanan, aktivitas, pekerjaan lelucon, bagian tubuh, sifat, tempat/merek, slang, angka/simbol) membuatnya `alias`, termasuk campuran seperti "Dadang Knalpot"; inisial, satu kata nama, sapaan + nama, dan nama asing boleh; ragu dianggap `real`. Hasil valid di-cache 24 jam per nama (lowercase, spasi dirapikan). Semua kegagalan (termasuk API key kosong) dianggap `plausible: true` dan tidak di-cache. Server tidak memakai hasil ini saat menyimpan klaim.

---

## 6. Kontrak Endpoint

Semua route web (sesi + CSRF). JSON dikembalikan bila request meminta JSON. "Host" = auth + email terverifikasi (sesuai aturan di bagian 1) + pemilik tagihan.

| Method & path | Auth | Rate limit |
|---|---|---|
| GET `/bills/create` | login | tidak ada |
| POST `/bills/parse-receipt` | login | tidak ada |
| POST `/bills` | login | tidak ada |
| GET `/b/{slug}` | publik | tidak ada |
| POST `/b/{slug}/calculate` | publik | tidak ada |
| POST `/b/{slug}/claim` | publik | tidak ada |
| POST `/b/{slug}/claims/batch-confirm` | host | tidak ada |
| POST `/b/{slug}/claims/{claimId}/confirm` | host | tidak ada |
| DELETE `/b/{slug}/claims/{claimId}/reject` | host | tidak ada |
| DELETE `/bills/{id}` | login (pemilikan, lihat [T-01]) | tidak ada |
| POST `/name-check` | publik | 30/menit |

Error umum: 419 CSRF tidak valid; 422 validasi (`{message, errors}`); tamu pada route host diarahkan ke `/login` (atau 401 untuk JSON); 403 bila email belum diverifikasi atau akun nonaktif; 404 bila slug/klaim tidak ditemukan atau bukan milik host.

### POST `/bills/parse-receipt`
Input (multipart): `receipt_images[]` atau `receipt_image`; `receipt_price_type` = `unit_price` (default) | `total_price`.
Output 200:
```json
{"success":true,"merchant_name":"...","items":[{"name":"...","qty":1,"price":25000}],
 "delivery_fee":0,"service_fee":0,"discount":0,"total":0,
 "auto_corrected":false,"auto_corrected_message":""}
```
Gagal AI: **HTTP 200** dengan `success:false`, `error`, nilai kosong. Tanpa file: 422 `{success:false, error:"Tidak ada file gambar struk yang diunggah."}`.

### POST `/bills`
Input: field di 5.5 (multipart). Output: 302 ke `/b/{slug}` dengan flash sukses; gagal validasi 302 kembali dengan error. Transaksional. Slug: 10 karakter acak huruf kecil/angka, unik.

### POST `/b/{slug}/calculate`
Input `{"items":{"12":1,"13":2},"round_up":false}`. Tanpa validasi; qty ≤ 0 diabaikan, dipangkas ke sisa.
Output:
```json
{"success":true,"items_subtotal":0,"items_count":0,"fee_share":0,
 "delivery_fee_share":0,"service_fee_share":0,"discount_share":0,
 "exact_payable":0,"round_up_extra":0,"total_payable":0,
 "proportion_percent":0,"dynamic_qris_payload":""}
```

### POST `/b/{slug}/claim`
Input:
```json
{"real_name":"...","payer_name":"...","payment_method":"qris",
 "actual_amount":24000,"round_up":false,"items":{"12":1}}
```
Output 200: `success, message, amount, claim_id, claim_data, items_remaining{itemId:{remaining,total}}, bill_summary`.
Pesan sukses: "Terima kasih {alias}! Klaim pembayaranmu telah dicatat dan menunggu konfirmasi dari Host."
Error 422 `{success:false, message}`: alias duplikat; "Menu yang kamu pilih sudah habis terbayar oleh kawan lain."; "Nominal yang dibayarkan tidak boleh lebih kecil dari total tagihan (Rp X)."; serta error validasi standar ("Nama pembayar wajib diisi agar host dapat mengenali transfermu.", "Nama pembayar minimal 2 karakter.", "Pilih minimal satu menu pesanan yang ingin kamu bayar.").

`claim_data`: `id, payer_name, real_name (null kecuali untuk host), amount, bill_amount, tip_amount, has_tip, payment_method, status, created_at_formatted, created_at_relative, items[{item_id,name,qty,price,subtotal}], items_count, items_total_qty, items_subtotal, bill_subtotal, proportion_percent, share_delivery, share_service, share_discount, fee_share, exact_payable, surplus`.

`bill_summary`: `grand_total, total_confirmed_paid, total_confirmed_tips, remaining_confirmed_amount` (masing-masing juga versi `_formatted`), `has_tips, progress_percentage, is_fully_settled, total_claims_count, pending_claims_count`.

### POST `/b/{slug}/claims/batch-confirm`
Input `{"claim_ids":[1,2]}`. Hanya klaim pending milik tagihan yang diproses, dalam transaksi. Output: `success, message ("Berhasil mengonfirmasi {n} klaim pembayaran (Rp X)!"), confirmed_ids, confirmed_count, total_amount, total_amount_formatted, bill_summary`. 422 "Tidak ada klaim berstatus menunggu yang dapat dikonfirmasi.".

### POST `/b/{slug}/claims/{claimId}/confirm`
Set `confirmed` + `confirmed_at` (status sebelumnya tidak dicek). JSON: `success, message, claim_id, status, bill_summary`. Non-JSON: redirect back.

### DELETE `/b/{slug}/claims/{claimId}/reject`
Hapus permanen klaim (status apa pun) beserta itemnya. JSON: `success, message, claim_id, items_remaining, bill_summary`.

### DELETE `/bills/{id}`
`{id}` menerima id numerik atau slug. Hapus file struk lalu tagihan (cascade). JSON: `{success, message, redirect_url}`; non-JSON redirect ke dashboard. File gambar QRIS tidak dihapus.

### POST `/name-check`
Input `{"name":"..."}` (wajib, maks 100). Output `{"plausible":true|false}`.

---

## 7. Model Data

Semua tabel punya `id`, `created_at`, `updated_at`. Uang: `decimal(12,2)`.

| Tabel | Kolom |
|---|---|
| `bills` | user_id (FK, cascade), slug (string 16, unik), title, qris_payload (text, null), qris_merchant_name, qris_merchant_city, qris_image_path, delivery_fee, service_fee, discount, receipt_image_path, receipt_image_paths (json, null), status (default `active`, tidak dipakai) |
| `bill_items` | bill_id (cascade), name, qty (int), price (satuan) |
| `bill_banks` | bill_id (cascade), bank_name, account_number, account_holder, is_primary (bool) |
| `bill_claims` | bill_id (cascade), payer_name (alias publik), real_name (string 100, null untuk data lama), amount, bill_amount, tip_amount, payment_method (default `qris`), status (`pending`/`confirmed`; `rejected` tercatat di komentar skema tapi tidak pernah diisi), confirmed_at |
| `bill_claim_items` | bill_claim_id (cascade), bill_item_id (cascade), qty |
| `user_qris` | user_id, merchant_name, merchant_city, payload, image_path, is_default |
| `user_banks` | user_id, bank_name, account_number, account_holder, is_default |

Tidak ada unique constraint untuk alias per tagihan. File disimpan di disk `public`: `bills/receipts/`, `bills/qris/` (perlu `storage:link`).

---

## 8. Edge Case

| Kasus | Perilaku saat ini |
|---|---|
| Harga item 0 | **[Diubah]** Ditolak; minimal Rp 1 |
| Semua harga 0 tetapi ada ongkir | **[Diubah]** Tidak bisa terjadi (harga minimal Rp 1) |
| Diskon ≥ subtotal + biaya | grand_total 0, progres 100%, tetapi tidak pernah "lunas" karena total confirmed 0 |
| Qty diminta > sisa | **[Diubah]** Tidak dipangkas diam-diam (5.5) |
| Tagihan tanpa QRIS dan rekening | Hanya klaim tunai |
| Host membuka linknya sendiri | Bisa memilih dan mengklaim seperti peserta |
| Klaim confirmed ditolak | Dihapus, progres dan status lunas mundur |
| Nama alias sama setelah klaim ditolak | Boleh dipakai lagi |
| File struk hilang | Tombol tetap ada, modal menampilkan "tidak tersedia" |
| Akun host dihapus | Tagihan ikut terhapus (cascade DB); file tidak dibersihkan |
| JS mati / gagal | Halaman terbaca, tetapi memilih dan klaim tidak bisa |

---

## 9. Acceptance Criteria

**Buat**
- [ ] Harga item 0 ditolak, baik manual maupun dari AI.
- [ ] Unggahan QRIS yang tidak terbaca tidak pernah menghasilkan tagihan tanpa QRIS.
- [ ] Tamu yang membuka `/bills/create` diarahkan ke login.
- [ ] Tagihan manual tersimpan beserta item dan biaya, lalu redirect ke `/b/{slug}`.
- [ ] Submit selalu melewati modal cek ulang.
- [ ] QRIS dan rekening baru bisa disimpan ke profil dan menjadi default bila yang pertama.
- [ ] QRIS/rekening tersimpan bisa dipakai; disalin sebagai snapshot dengan penanda utama.
- [ ] Beberapa foto struk tersimpan dan tampil di "Nota Asli"; terhapus saat tagihan dihapus.

**Hitung dan klaim**
- [ ] Contoh di 5.2 menghasilkan angka yang sama (24.000; 999,80 menjadi 1.000).
- [ ] exact 1.230,45 menjadi 1.231 (tip 0,55); dengan pembulatan ribuan menjadi 2.000 (tip 769,55).
- [ ] `actual_amount` < exact ditolak 422; lebih besar dicatat sebagai tip.
- [ ] Alias duplikat (beda huruf/spasi) ditolak.
- [ ] `real_name` wajib; alias kosong memakai nama.
- [ ] Bila alias diisi, nama asli tidak pernah muncul di HTML untuk non-host.
- [ ] Klaim mengurangi sisa item; item habis tidak bisa dipilih.
- [ ] Cek nama tidak pernah memblokir permanen.

**Verifikasi**
- [ ] Catat pembayaran: transfer tanpa rekening dan nominal kurang ditolak; klaim tersimpan sebagai lunas dan mengurangi stok.
- [ ] Hanya pemilik yang bisa konfirmasi, tolak, batch (lainnya 404).
- [ ] Batch hanya mengubah klaim pending yang dipilih.
- [ ] Lunas hanya bila semua aturan 5.4 terpenuhi; tip tidak menutup kekurangan peserta lain.
- [ ] 3 orang dengan ongkir tidak habis dibagi tetap mencapai lunas dengan total tepat 56.000.
- [ ] Menolak klaim mengembalikan stok dan progres.

**Hapus**
- [ ] Hanya pemilik yang bisa menghapus, **baik lewat id maupun slug** (saat ini tidak terpenuhi, [T-01]).

**Perbaikan yang disarankan untuk versi baru** (bukan perilaku saat ini; perlu persetujuan): otorisasi hapus berbasis policy; escape semua output; `payment_method` berupa enum; klaim dengan lock transaksi + unique index alias; tolak (bukan pangkas) bila stok berubah; rate limit endpoint publik dan AI; alias tidak otomatis sama dengan nama asli.

---

## 10. Temuan

Semua temuan berasal dari **pembacaan kode; tidak ada yang dijalankan atau direproduksi**. Kolom "Test" menyatakan apakah ada test yang menyentuh skenarionya.

| ID | Tingkat | Temuan | Lokasi | Test |
|---|---|---|---|---|
| T-01 | Kritis | Hapus tagihan: `$user->bills()->where('id',$id)->orWhere('slug',$id)` tidak dikelompokkan, sehingga SQL efektif `(user_id = X AND id = ?) OR slug = ?`. User login mana pun yang tahu slug (ada di link share) bisa menghapus tagihan orang lain | `app/Http/Controllers/BillController.php:615` | Hanya jalur id numerik; jalur slug belum diuji |
| T-02 | Kritis | Stored XSS oleh peserta anonim terhadap host: `payment_method` (teks bebas, maks 50) dimasukkan ke `innerHTML` tanpa escape pada modal rincian (juga modal batch, di sana diuppercase) | `resources/views/bills/show.blade.php:3258`, `:2900`; validasi `BillController.php:361` | Tidak ada |
| T-03 | Tinggi (privasi) | Alias otomatis menyalin "Nama Pembayar", dan alias kosong memakai nama asli. Jadi secara default nama asli tampil publik, bertentangan dengan teks "Hanya host yang bisa melihat nama ini" | `show.blade.php:706`, `:1213-1216`, `:2445`; `BillController.php:373` | Test hanya menguji alias berbeda |
| T-04 | Tinggi | XSS oleh pembuat tagihan terhadap peserta: nama item masuk `innerHTML` tanpa escape (rincian bayar, klaim, detail). Judul diinterpolasi ke template literal JS sehingga backtick / `${...}` dieksekusi saat "Salin Rincian" | `show.blade.php:1637`, `:1998`, `:3288`, `:3348` | Tidak ada |
| T-05 | Tinggi | Bila sisa berkurang karena orang lain, qty dipangkas diam-diam tetapi nominal lama (QRIS yang sudah dibayar) tetap diterima; kelebihannya tercatat sebagai "tip" dan item peserta berkurang tanpa pemberitahuan | `BillController.php:392-440` | Tidak ada |
| T-06 | Tinggi | Race condition: cek alias dan sisa stok dilakukan di luar transaksi tanpa lock atau unique index; dua klaim bersamaan bisa melebihi qty | `BillController.php:380-419`, `:446` | Tidak ada |
| T-07 | Sedang | Modal klaim non-QRIS mempertahankan nominal lama: bila pilihan dikurangi lalu modal dibuka lagi, nilai lama yang lebih besar tetap terisi dan menjadi tip tanpa disadari | `show.blade.php:1959-1964` | Tidak ada |
| T-08 | Sedang | QRIS gagal didekode, payload invalid, atau id tersimpan tidak ditemukan: tagihan tetap dibuat **tanpa QRIS** tanpa peringatan; modal cek ulang tetap menulis "QRIS Baru" | `BillController.php:124-165`; `create.blade.php:453-458` | Tidak ada |
| T-09 | Sedang | Setelah validasi server gagal, item, rekening baru, dan file struk/QRIS hilang dari form | `create.blade.php:758-759` | Test hanya memeriksa diskon |
| T-10 | Sedang | Deduplikasi multi-gambar menggabungkan baris bernama dan berharga sama (qty diambil maksimum, bukan dijumlah), termasuk dua baris sah pada gambar yang sama | `app/Services/ReceiptParserService.php:359-385` | Tidak ada |
| T-11 | Sedang | Konversi QRIS bisa gagal diam-diam (tanpa `5802ID`, padahal validator menerima cukup mata uang 360) sementara UI tetap menulis "Nominal Pas". QRIS yang sudah dinamis (punya tag 54) akan mendapat tag 54 ganda; dampak di aplikasi pembayar belum diketahui | `app/Services/QrisService.php:65`, `:133-147` | Tidak ada |
| T-12 | Sedang | Tidak ada rate limit pada klaim, calculate, dan parse-receipt. Siapa pun dengan link bisa menghabiskan stok dengan klaim palsu; user login bisa membebani biaya AI | `routes/web.php:32-33`, `:75` | Tidak ada |
| T-13 | Sedang | Error upstream AI (potongan respons 200 karakter, pesan exception) dikirim ke browser | `ReceiptParserService.php:192`, `:280` | Tidak ada |
| T-14 | Rendah | Judul/merchant/nama host berkarakter `&`, `'` tampil sebagai entitas HTML pada kartu QR unduhan dan teks salinan | `show.blade.php:1774-1789`, `:3348` | Tidak ada |
| T-15 | Rendah | Hitung ulang tanpa urutan request: klik cepat bisa menampilkan total basi; "Bayar" sebelum respons tiba menampilkan "QRIS tidak tersedia" | `show.blade.php:1409-1465` | Tidak ada |
| T-16 | Rendah | Multi-gambar diproses berurutan (hingga 45 detik per gambar); kemungkinan melewati batas waktu PHP/proxy. Konfigurasi server tidak diketahui | `ReceiptParserService.php:52-53`, `:185` | Tidak ada |
| T-17 | Rendah | Hitung ulang stok/progres menjalankan query per item (N+1), terasa di dashboard. Belum diukur | `app/Models/BillItem.php:48-68`, `app/Models/Bill.php:300` | Tidak ada |
| T-18 | Rendah | Server mengizinkan konfirmasi ulang klaim yang sudah confirmed (menimpa `confirmed_at`); penolakan menghapus tanpa jejak audit | `BillController.php:545-607` | Tidak ada |
| T-19 | Rendah | Logika simpan QRIS/rekening diduplikasi di controller, padahal ada `PayoutSnapshotService` | `BillController.php:117-244` | Tidak berlaku |
| T-20 | Info | Dokumen internal `agent-knowledge/PROJECT_KNOWLEDGE.md` sudah usang (versi framework, status fitur); jangan dijadikan acuan | berkas tersebut | Tidak berlaku |

### Hal yang belum pasti
- Apakah test yang ada lulus (dependensi belum dipasang).
- Akurasi AI pada struk nyata dan perilaku gateway AI.
- Apakah QRIS dinamis hasil konversi diterima semua aplikasi pembayar.
- Batas upload dan waktu eksekusi di server produksi.
