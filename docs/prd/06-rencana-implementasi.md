# 06. Rencana implementasi

## Keputusan dasar

| Hal | Keputusan |
|---|---|
| Stack | Laravel 13, Inertia + React + TypeScript, Tailwind 4, Vite |
| Animasi | Motion; NumberFlow untuk angka; View Transitions antar halaman; sheet/dialog memakai Base UI atau Radix |
| Lokasi | Repo GitHub baru; PRD dan mockup disalin ke sana |
| Pengerja | Pemilik produk bersama Claude Code, fase dikerjakan berurutan |
| Rilis | Sekali ganti, setelah semua fitur selesai |
| Database | MySQL yang sama dengan aplikasi lama ([05](05-data-dan-migrasi.md)) |

## Aturan yang berlaku di semua fase

- **Acuan:** PRD untuk perilaku, mockup `Final*` (bukan halaman arsip) untuk tampilan. Kalau bertentangan atau tidak jelas, **tanya dulu, jangan berasumsi**.
- **Desain:** tanpa `#000` dan `#FFF`; sudut membulat; isi tidak mepet ke sudut; tiap layar jadi di ponsel dan desktop.
- **Animasi:** spring 150 sampai 300 ms; hanya `transform` dan `opacity`; hormati "kurangi gerakan"; tombol bayar tidak menunggu animasi.
- **Uang:** hitungan sah hanya di server; angka di layar cuma pratinjau.
- **Data lama:** hanya migrasi tambahan. Dilarang `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` pada data asli maupun salinannya.
- **Bug lama:** butir bagian "Temuan" di PRD 01, 02, 03 diperbaiki pada fase fiturnya, masing-masing dengan test.

**Fase selesai** bila: fiturnya jalan di ponsel dan desktop, acceptance criteria PRD lulus, test lulus, temuan terkait tertutup, dan pemilik produk sudah mencoba lalu setuju. Fase berikutnya baru dimulai setelah itu. Satu fase, satu branch dan satu pull request.

## Fase

### Fase 0. Persiapan
- Repo baru, Laravel 13 + Inertia + React + TypeScript + Tailwind 4, linter, test runner, CI.
- Salin `docs/prd` dan `docs/mockup`; tulis `CLAUDE.md` berisi aturan di atas.
- Salin 16 migrasi lama dan bersihkan satu file backfill (05).
- Pulihkan salinan database asli; bandingkan strukturnya dengan hasil migrasi (05).
- **Selesai:** aplikasi kosong jalan lokal, CI hijau, struktur database cocok.

### Fase 1. Fondasi tampilan
- Design token, font, logo, komponen dasar (tombol, input, kartu, sheet, dialog, toast, tabel, date picker, nominal).
- Layout publik, layout app (nav ponsel dan sidebar desktop), pola animasi.
- **Selesai:** halaman contoh berisi semua komponen disetujui, termasuk rasa animasinya di HP.

### Fase 2. Akun (mockup 08, 09; PRD 03)
- Login kata sandi lama, daftar, logout, lupa/reset, verifikasi email, akun nonaktif, throttle.
- Akun: nama, email, kata sandi (modal), Bantuan, hapus akun lewat email.
- Email lewat antrean (tabel `jobs` baru).
- **Selesai:** akun dari salinan database lama bisa login; semua email terkirim lewat SMTP uji.

### Fase 3. QRIS, rekening, QR Instant (mockup 06, 07; PRD 02)
- Engine QRIS (parser, validasi, statis ke dinamis, CRC) dengan **test kesetaraan** terhadap aplikasi lama.
- Rekening dan QRIS, decode gambar, render QR, kartu unduhan (07.5), QR Instant.
- **Selesai:** payload dinamis sama persis dengan aplikasi lama untuk contoh yang sama, dan berhasil dipindai aplikasi pembayaran sungguhan.

### Fase 4. Patungan: buat dan kelola (mockup 02, 04; PRD 01)
- Buat patungan, scan struk AI (9Router), cek nama, tujuan pembayaran wajib.
- Halaman host, konfirmasi/tolak/batalkan, catat pembayaran, ubah judul, hapus.
- Rumus alokasi dipindah dengan **test kesetaraan** memakai data salinan.
- **Selesai:** semua tagihan lama terbuka di halaman host dengan total dan status yang sama.

### Fase 5. Patungan: bayar (mockup 03; PRD 01)
- Halaman `/b/{slug}`, pilih menu, rincian hitungan (persen porsi, ongkir, layanan, diskon), bayar QRIS/transfer/tunai, klaim, nota asli.
- **Selesai:** alur host dan peserta jalan dari awal sampai lunas, termasuk dua orang mengklaim item yang sama bersamaan.

### Fase 6. Kumpul dana (mockup 05; PRD 02)
- Buat, halaman publik `/p/{slug}`, kontribusi, konfirmasi, target, tenggat, tutup, ubah judul, hapus.
- **Selesai:** semua kumpul dana lama terbuka dengan jumlah terkumpul yang sama.

### Fase 7. Beranda dan daftar (mockup 01, daftar di 04 dan 05)
- Beranda, "Uangmu yang belum kembali", Ingatkan, daftar patungan dan kumpul dana dengan filter.
- **Selesai:** angka beranda cocok dengan hitungan dari data salinan.

### Fase 8. Admin, halaman depan, PWA (mockup 09b, 10; PRD 03)
- Dashboard admin, kelola pengguna, landing, FAQ, Tentang, Privasi, Syarat, Traktir Kopi, PWA, halaman offline.
- **Selesai:** akun admin lama bisa mengelola pengguna; halaman publik disetujui.

### Fase 9. Pengerasan dan rilis
- Cek keamanan, performa di HP murah, cek silang semua layar dengan mockup.
- Gladi migrasi dan seluruh "Syarat rilis" di 05, termasuk rollback.
- Rilis: matikan yang lama, backup, migrasi, periksa, nyalakan yang baru.
- **Selesai:** semua syarat rilis tercentang.

## Yang perlu dijawab sebelum fasenya

| Sebelum | Pertanyaan |
|---|---|
| Fase 0 | Nama repo baru dan pemiliknya (`vkr16`?) |
| Fase 0 | Bagaimana mendapat salinan database dan folder gambar asli? |
| Fase 0 | Aplikasi lama jalan di server apa (versi PHP dan MySQL, Docker atau tidak), dan aplikasi baru ditaruh di sana juga? |
| Fase 2 | Akun SMTP mana untuk pengujian dan produksi? |
| Fase 4 | Kredensial dan model 9Router untuk pengembangan |
