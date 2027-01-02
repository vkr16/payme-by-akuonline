# PRD PayMe (PayMe by AkuOnline)

Dokumen induk untuk membangun ulang PayMe. Isinya disusun dari **pembacaan kode** sistem yang ada; aplikasi dan test tidak dijalankan.

## Daftar dokumen

| Dokumen | Isi |
|---|---|
| [01-split-bill.md](01-split-bill.md) | Buat tagihan, scan struk AI, pilih menu, bayar, klaim, konfirmasi host, rumus alokasi |
| [02-kumpul-dana-qris.md](02-kumpul-dana-qris.md) | Engine QRIS, decode/render QR, metode pembayaran, kumpul dana, QR Instant |
| [03-akun-admin-platform.md](03-akun-admin-platform.md) | Registrasi, login, akun, dashboard, admin, design token, layout, PWA, environment, non-fungsional |
| [04-daftar-layar.md](04-daftar-layar.md) | Nomor dan nama file tiap layar mockup |
| [05-data-dan-migrasi.md](05-data-dan-migrasi.md) | Pakai database lama dari project baru: aturan migrasi, pemeriksaan sebelum rilis |
| [06-rencana-implementasi.md](06-rencana-implementasi.md) | Stack, fase implementasi, dan pertanyaan yang masih perlu dijawab |

PRD 01-03 sudah disinkronkan dengan keputusan di bawah (2027-01-02).

## 1. Produk

Web app berbahasa Indonesia (bisa dipasang sebagai PWA) untuk patungan dan menagih. Uang mengalir langsung ke QRIS atau rekening host. Aplikasi hanya menghitung, menampilkan cara bayar, dan mencatat klaim.

## 2. Peran

| Peran | Akun | Kemampuan |
|---|---|---|
| Peserta | Tidak perlu | Buka link, pilih menu atau isi nominal, bayar, klaim "Saya Sudah Bayar" |
| Host | Wajib | Buat tagihan dan kumpul dana, kelola QRIS/rekening, konfirmasi atau tolak klaim |
| Admin | Wajib, `roles = 1` | Dashboard agregat dan kelola pengguna |

## 3. Peta fitur

| Fitur | URL utama | Detail |
|---|---|---|
| Split Bill | `/bills/create`, `/b/{slug}` | 01 |
| Kumpul Dana | `/pools/create`, `/p/{slug}` | 02 bagian 6 |
| Metode Pembayaran | `/payment-methods` | 02 bagian 4 |
| QR Instant | `/qr-instant` | 02 bagian 7 |
| Akun dan autentikasi | `/register`, `/login`, `/account` | 03 bagian 4-9 |
| Dashboard host | `/dashboard` | 03 bagian 10 |
| Admin | `/admin/dashboard`, `/admin/users` | 03 bagian 11-12 |
| PWA | manifest, service worker, offline | 03 bagian 17 |

## 4. Konsep inti lintas fitur

1. **QRIS dinamis.** QRIS statis host diubah menjadi QRIS bernominal (EMVCo, tag 54 dan CRC16). Algoritma di 02 bagian 2.
2. **Klaim lalu konfirmasi.** Peserta mengklaim, host mengecek mutasi lalu mengonfirmasi. Tidak ada verifikasi otomatis ke bank.
3. **Snapshot tujuan bayar.** QRIS dan rekening disalin ke tagihan atau kumpul dana saat dibuat.
4. **Alokasi proporsional** (split bill). Ongkir, biaya layanan, dan diskon dibagi sesuai porsi subtotal item. Rumus di 01 bagian 5.
5. **Nama asli dan alias.** Publik melihat alias. Bila alias dikosongkan, publik melihat nama asli, dan teks di form harus menyatakannya.

## 5. Integrasi eksternal

Gateway AI 9Router (API bergaya OpenAI) untuk OCR struk dan pengecekan nama asli. SMTP untuk email verifikasi, reset password, dan notifikasi perubahan akun.

## 6. Prioritas perbaikan

Semua dari pembacaan kode, **belum direproduksi**. Daftar lengkap ada di bagian "Temuan" tiap dokumen. Nomor temuan berlaku per dokumen.

### Keamanan dan privasi (berlaku juga bila aplikasi lama sedang dipakai)

| Masalah | Dampak | Rujukan |
|---|---|---|
| Hapus tagihan lewat slug tidak memfilter pemilik | User login mana pun bisa menghapus tagihan orang lain | 01 T-01 |
| `payment_method` tidak di-escape | Peserta anonim bisa menjalankan script di browser host | 01 T-02 |
| Nama item dan judul tidak di-escape | Pembuat tagihan bisa menjalankan script di browser peserta | 01 T-04 |
| Alias otomatis menyalin nama asli | Nama asli tampil publik walau UI menyatakan sebaliknya. Perbaikan: kolom alias tidak diisi otomatis, dan UI jujur bahwa alias kosong menampilkan nama asli | 01 T-03 |

### Fungsional

| Masalah | Rujukan |
|---|---|
| Klaim bersamaan bisa melebihi qty | 01 T-06 |
| Qty dipangkas diam-diam, kelebihan bayar tercatat sebagai tip | 01 T-05 |
| Halaman kumpul dana yang tertutup: script error, tombol host mati | 02 T1 |
| Deadline kumpul dana dan jam "WIB" meleset 7 jam | 02 T2, 03 T-12 |
| `auto_close=false` tidak berpengaruh | 02 T3 |
| QRIS tidak valid diabaikan tanpa error | 01 T-08, 02 T6 |

## 7. Arahan untuk recreate

### Wajib dipertahankan
- Peserta tidak perlu akun.
- Rumus alokasi, pembulatan, dan algoritma QRIS (pakai contoh di 02 sebagai bahan test).
- Alur klaim dan konfirmasi manual.

### Sudah diputuskan
- **Semua bug di bagian "Temuan" diperbaiki di versi baru**, bukan ditiru. Bagian "perilaku saat ini" yang bertentangan dengan temuan tidak boleh disalin.
- **Stack: tetap Laravel**, dengan alasan relatif mudah di-maintain dan di-deploy, serta sistem yang ada juga Laravel.
- **Desain baru yang sangat modern**, bergaya aplikasi fintech masa kini. Design token lama di 03 bagian 15 hanya referensi, tidak wajib diikuti. Perilaku dan isi layar tetap mengikuti PRD.
- **Acuan gaya: aplikasi bank digital** seperti Jago, myBCA, dan blu by BCA. Tiru polanya, bukan merek, logo, atau identitasnya.
- [Mockup](https://claude.ai/artifact/3AhgtyaLNUqF7Bwn8qerKk): acuan tampilan semua layar, ponsel dan desktop; daftarnya di [04-daftar-layar.md](04-daftar-layar.md). Perilaku mengikuti PRD 01-03.
- **Aturan desain:**
  - Tidak kaku: tidak ada sudut 90 derajat, rounded di semua elemen.
  - Gradien boleh, tetapi halus dan tidak berlebihan.
  - Latar tidak polos: beri aksen warna atau pola tipis.
  - Jangan pakai `#000000` maupun `#FFFFFF`.
- **Tahan data panjang (semua layar):** layout harus tetap rapi saat nominal mencapai jutaan atau lebih dan nama atau judul panjang. Sampelnya ada di mockup (panel "v5").
  - Usulan aturan: nominal tidak pernah dipotong atau dibungkus (ukuran huruf mengecil bertahap); judul maksimal 2-3 baris; nama di daftar 1-2 baris dengan elipsis; konten bisa digulir di bawah bar melayang.
- Scrollbar daftar geser horizontal disembunyikan. Lekukan kartu tiket harus berupa potongan asli (mask), bukan lingkaran berwarna.
- **Jarak di dekat sudut bulat:** teks tidak boleh terasa mepet ke sudut. Usulan angka: radius 32-36 px memakai padding 26-30 px, radius 22-28 px memakai 18-22 px, kolom isian berbentuk bulat memakai padding samping 22 px.
- **Kartu header bernominal besar (pilihan sementara 2027-01-02, panel "Warna H" di mockup):** dasar pine gelap (gradasi `#21503F` ke `#14332B`, lalu `#14332B` ke `#0F2A22`), pola titik halus, glow putih gading `rgba(244,239,226,.20)` dari sudut kanan atas, tombol aksi lime `#C8F169`.
- **Font:** Bricolage Grotesque dan Schibsted Grotesk; identitas warna tetap dominan hijau.
- **Navigasi bawah (panel "Navigasi: ikon saja, plus menyatu"):** Beranda, Patungan, tombol plus, Rekening, Akun. Ikon tanpa teks (tetap berlabel untuk pembaca layar), tab aktif ditandai warna saja, tanpa titik (ikon aktif `#0B6B55` dengan garis 2,5, ikon lain `#758C83` dengan garis 1,8; panel "Navigasi: tanpa titik, highlight warna"). Tombol plus pine menonjol ke atas, tanpa bayangan sendiri, dengan lingkar sewarna bar. Saat ditekan muncul pilihan melayang: Buat patungan, Buat kumpul dana, QR Instant. Ini menggantikan tombol QR di tengah navigasi.
- **Ikon aksi di bawah header (panel "Ikon aksi: dalam kartu, hijau lebih tegas", acuan beranda terbaru):** Patungan, Kumpul, Scan struk, Rekening dikelompokkan dalam satu kartu terang `#FBFDFC` bergaris `#CFE0D8` radius 24 px; lingkaran `#CDEADC` dengan ikon `#0F3D30`, keempatnya seragam.
- **Judul kartu "Lagi jalan":** satu baris dengan elipsis; judul lengkap tampil saat kartu dibuka.
- **Catat pembayaran oleh host (fitur baru, belum ada di aplikasi lama; panel "Final, sheet: catat pembayaran"):** untuk teman yang tidak membuka link. Host hanya mencatat: nama, item dan porsi, metode (tunai, transfer, QRIS). Pilihan metode ada di atas rincian, tanpa pilihan bawaan; tombol simpan baru aktif setelah dipilih dan menuliskan nominal serta metodenya. Transfer wajib memilih rekening atau e-wallet tersimpan milik host (bisa tambah rekening), dan riwayat menuliskannya, misalnya "Transfer BCA". Tampil rincian dan total pesanan. "Bulatkan sebagai tip" membulatkan ke atas ke ribuan berikutnya. Tunai dan transfer: total dibayar bisa diisi manual; kurang dari total pesanan ditolak, lebihnya jadi tip. QRIS: nominal tidak bisa diedit. Klaim langsung lunas dan berlabel "Dicatat host".
- **Kartu terang di dalam sheet atau drawer (misalnya "Total dibayar"):** tanpa bayangan; warna mint `#E0F1E8` dengan garis tepi hijau 1 px `#B5D5C5` yang mengikuti lekukan tiket.

### Usulan teknis (belum disetujui)
- Frontend Inertia + React, database SQLite atau PostgreSQL.
- Deploy sebagai container Docker (misalnya FrankenPHP) lewat `docker compose`.
- Mobile first, nyaman juga di desktop, tetap bisa dipasang sebagai PWA.

### Usulan cara memperbaiki (detailnya belum disetujui)
- Otorisasi lewat policy, output selalu di-escape, rate limit bernama di endpoint publik.
- Transaksi dan lock saat klaim.
- Simpan waktu dalam UTC, tampilkan dan terima input dalam zona waktu user.

### Keputusan yang masih terbuka

| # | Pertanyaan | Usulan |
|---|---|---|
| 2 | Arti `auto_close=false`: tetap menerima setelah target tercapai? | Diputuskan: ya, tetap menerima |
| 3 | Endpoint `/qr-instant/generate` (tidak dipakai UI) dipertahankan? | Diputuskan: dibuang |
| 4 | Data lama perlu dimigrasikan? | Diputuskan: pakai database yang sama, lihat 05 |
| 6 | Perlu fitur edit tagihan/kumpul dana? (sekarang tidak ada) | Diputuskan: ada, hanya untuk judul |
| 8 | Bulatkan sebagai tip untuk Transfer/Tunai: cukup lewat pilihan nominal (seperti di mockup)? | Diputuskan: ya, lewat pilihan nominal |
| 10 | Landing: simulator dan FAQ | Diputuskan: halaman terpisah tanpa simulator, lihat 03 §14.1 |
| 11 | Jawaban FAQ Bantuan di halaman Akun | Sudah ditulis, lihat 03 §8.6 |

Juga diputuskan: minimal satu tujuan pembayaran (QRIS atau rekening) wajib saat membuat patungan atau kumpul dana; metrik "Nominal Dibuat" dan "Tip" di halaman admin tetap ditampilkan.

### Data dari aplikasi lama

Project Laravel baru, database yang sama. Strategi migrasinya ada di [05-data-dan-migrasi.md](05-data-dan-migrasi.md).

### Data QRIS tidak bisa diubah

Nama merchant dan kota selalu dibaca dari kode QRIS dan hanya ditampilkan. Tidak ada input kota atau nama, dan tidak ada aksi "Ubah" untuk QRIS (hanya lihat, jadikan utama, hapus). Rekening bank tetap bisa diubah.

### Nama bank isian bebas

Nama bank atau e-wallet diketik bebas, tanpa master data bank. Tidak ada pintasan atau pilihan cepat; placeholder memberi contoh ("Contoh: BCA atau GoPay").

### QRIS ditambahkan lewat gambar saja

Tidak ada input atau tempel manual kode QRIS; kode selalu dibaca dari gambar yang diunggah. Jika gambar tidak terbaca, pengguna mengunggah gambar lain.

### Harga item minimal Rp 1

Harga satuan Rp 0 ditolak, baik isian manual maupun hasil pindai AI (harus diperbaiki sebelum lanjut). Ini sekaligus menutup kasus ongkir yang tidak tertagih karena semua item Rp 0.

### Unggah QRIS baru saat membuat patungan

Unggah terjadi di langkah 3 itu juga, tanpa pindah halaman. Nama dan kota tampil read-only, ada centang "Simpan QRIS ini ke akun" (default aktif). Jika gambar tidak terbaca, tombol "Buat link patungan" nonaktif sampai gambar diganti atau opsi lain dipilih; tagihan tidak boleh dibuat diam-diam tanpa QRIS (bug T-08).

### Sidebar desktop

Semua halaman host yang sudah login memakai sidebar di desktop, termasuk alur buat patungan, kelola patungan, dan kumpul dana. Tanpa sidebar: halaman peserta, halaman masuk/daftar, dan QR layar penuh untuk pembayar.

### Halaman kelola Patungan dan Kumpul Dana

Menu Patungan dan Kumpul Dana membuka halaman daftar (usulan rute `/bills` dan `/pools`), bukan langsung form buat. Di halaman itu ada tombol "Buat patungan" / "Buat kumpul dana", daftar berbentuk tabel dengan filter di atasnya (cari nama, rentang tanggal, status), hapus per baris di desktop (dengan dialog konfirmasi; di ponsel hapus dari halaman detail), dan keadaan kosong. Daftar ini belum ada di sistem lama (hanya di dashboard).

### Date picker rentang tanggal: custom

Dipakai filter tanggal di daftar Patungan dan Kumpul Dana. Custom, bukan `<input type="date">` bawaan (yang hanya satu tanggal dan tampilannya berbeda tiap browser). Preset (Semua, 7 hari, 30 hari, Bulan ini, Pilih sendiri), kalender satu bulan, Reset dan Terapkan. Bottom sheet di ponsel, popover di desktop. Harus bisa dipakai lewat keyboard dan pembaca layar; boleh memakai library date picker yang sudah matang lalu diberi tema.

### Bantuan dan hapus akun (fitur baru)

Halaman Akun punya bagian Bantuan (FAQ lipat) dan Hapus akun. Keduanya belum ada di sistem lama. Hapus akun selalu boleh, juga saat masih ada klaim pending atau patungan/kumpul dana yang berjalan. Alurnya: (1) dialog meminta kata sandi lalu mengirim email; (2) link di email berlaku 60 menit, sekali pakai, dan hanya membuka halaman konfirmasi (membuka link tidak menghapus apa pun); (3) di halaman itu pengguna mencentang pernyataan lalu menekan "Hapus permanen"; (4) data terhapus permanen, semua sesi diakhiri, link publik mati.

Struktur email: subjek "Konfirmasi penghapusan akun PayMe"; logo; sapaan; apa yang akan hilang; tombol "Konfirmasi hapus akun"; masa berlaku; catatan bila bukan pemilik yang meminta; link cadangan; footer. Alamat pengirim dan domain di mockup hanya contoh.

Jawaban FAQ ada di 03 §8.6.

### Traktir Kopi Mas Dev (dipertahankan dari sistem lama)

Dialog berisi QRIS developer (nominal bebas) dengan "Unduh QRIS". Dibuka dari sidebar desktop, halaman Akun, dan layar terima kasih setelah membayar. Ajakan kecil untuk host saat tagihan lunas atau kumpul dana tercapai (04.15 dan 05.16): kartu di bawah ringkasan, tombol "Traktir" membuka dialog, bisa ditutup dan diingat per tagihan/kumpul dana. Aturan tampil mengikuti PRD 01 dan 02. QR di mockup adalah contoh; payload asli diambil dari konfigurasi, tidak disalin ke dokumen.

### Ubah kata sandi lewat modal

Sama seperti ubah nama dan ubah email: sheet di ponsel, dialog di desktop, di atas halaman Akun. Tidak ada halaman tersendiri.

### Layar pelengkap (dari perbandingan dengan sistem lama)

- Bayar patungan: sheet punya pilihan "QRIS | Transfer" (03.7); layar sukses setelah klaim (03.8); keadaan tagihan lunas (03.9); cari nama menu; peringatan nama tidak dikenali (03.10 dan 05.17, kirim kedua tetap diteruskan).
- Host: konfirmasi banyak klaim memakai centang dan "Pilih semua"; rincian klaim punya "Salin rincian".
- Rekening: daftar lebih dari satu QRIS (06.9) dan dialog hapus QRIS (06.10).
- Akun: peringatan email belum diverifikasi; email verifikasi, atur ulang kata sandi, email diubah, dan kata sandi diubah.
- Halaman offline dan halaman error umum (09.9, 09.10).

Rincian perilaku ada di PRD 01-03.

### Logo

Dipakai: konsep C "Belah Struk" (struk terpotong jadi dua, tiap orang bayar bagiannya). Papan acuan ada di canvas mockup, halaman "11 Logo". Lockup (sidebar, halaman publik, email): tanda di kiri; "PayMe" Bricolage Grotesque 800 warna `#14332B`; "by AkuOnline" di bawahnya, Schibsted Grotesk 600 warna `#4F665E`. File: `assets/logo/mark-c.svg` (32 px ke atas) dan `assets/logo/mark-c-small.svg` (24 px ke bawah dan favicon). Yang belum: wordmark dijadikan vektor dan cek kemiripan dengan merek lain.

## 8. Catatan

- Belum ada cara membuat admin pertama selain mengubah database.
- Font Awesome Pro yang disertakan berlisensi komersial; pastikan lisensinya sebelum dipakai di versi baru.
- `README.md` dan `agent-knowledge/PROJECT_KNOWLEDGE.md` di repo sudah usang; jadikan folder ini acuan.
