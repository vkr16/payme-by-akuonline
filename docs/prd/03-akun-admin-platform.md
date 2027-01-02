# PRD 03: Akun, Admin, dan Platform PayMe

Dokumen ini mendeskripsikan akun, admin, dan platform untuk dibangun ulang tanpa melihat kode lama.

> **Status 2027-01-02: sudah disinkronkan dengan keputusan versi baru.** Bertanda **[Baru]** atau **[Diubah]** = perilaku versi baru. Selebihnya perilaku sistem lama yang dipertahankan, kecuali yang disebut bug di bagian Temuan (semuanya diperbaiki). Rute, endpoint, dan kolom bertanda *(usulan)* belum disetujui. Nomor layar mengacu ke [04-daftar-layar.md](04-daftar-layar.md).

Di luar cakupan (ditulis di PRD lain): split bill, kumpul dana, metode pembayaran (QRIS dan rekening), QR instant, dan `/name-check`. Fitur tersebut hanya disebut sejauh bersinggungan dengan dashboard, navigasi, dan admin.

Metode penyusunan: pembacaan kode saja. Dependency tidak dipasang, aplikasi dan test tidak dijalankan. Perilaku yang berasal dari default framework (bukan kode proyek) ditandai **(default framework)** dan perlu diverifikasi.

## Daftar isi

1. Ringkasan produk dan peran
2. Data model
3. Aturan lintas fitur (middleware, sesi, konfigurasi)
4. Registrasi
5. Login, remember me, rate limit, logout
6. Lupa dan reset password
7. Verifikasi email
8. Halaman akun
9. Akun nonaktif
10. Dashboard host
11. Admin: dashboard
12. Admin: manajemen pengguna
13. Notifikasi email
14. Landing page dan design guide
15. Design token dan komponen
16. Layout, navigasi, dan komponen bersama
17. PWA
18. Scheduler, konfigurasi, dan environment
19. Kebutuhan non-fungsional
20. Temuan

---

## 1. Ringkasan produk dan peran

PayMe ("by AkuOnline") adalah aplikasi web mobile-first untuk membagi tagihan (split bill) dan kumpul dana dengan QRIS dinamis. UI seluruhnya berbahasa Indonesia. Gratis, dengan ajakan donasi sukarela.

| Peran | Nilai `roles` | Kemampuan |
|---|---|---|
| Tamu / partisipan | tanpa akun | Landing, design guide, halaman publik tagihan `/b/{slug}` dan kumpul dana `/p/{slug}` |
| Host (user) | `2` (default) | Dashboard, membuat dan mengelola tagihan/kumpul dana, metode pembayaran, QR instant, akun |
| Admin | `1` | Semua kemampuan host ditambah `/admin/*` |

Stack lama (acuan, tidak wajib sama): Laravel 13 (`^13.17`), PHP `^8.3`, Blade, Tailwind CSS v4, Vite 8, JavaScript vanilla, MySQL (`.env.example`) atau SQLite (test).

Tidak ada: login sosial, 2FA, hapus akun oleh admin, ganti foto profil, edit nomor HP oleh user sendiri. **[Baru]** Hapus akun oleh user (8.7) dan halaman error kustom (17.3).

---

## 2. Data model

### 2.1 `users`

| Kolom | Tipe | Aturan |
|---|---|---|
| id | bigint PK | |
| name | string(255) | wajib |
| email | string | unik |
| email_verified_at | timestamp null | null = belum verifikasi |
| phone_number | string(20) null | hanya bisa diisi lewat admin |
| password | string | hash bcrypt (cast `hashed`) |
| roles | tinyint unsigned | default `2`; `1` = admin, `2` = user |
| avatar | string null | tidak dipakai di UI |
| is_active | boolean | default true |
| last_login_at | timestamp null | diisi saat login dan registrasi |
| remember_token | string(100) null | |
| created_at, updated_at | timestamp | `created_at` menentukan wajib tidaknya verifikasi email |

Relasi: satu user punya banyak `qris`, `banks`, `bills`, `pools`; masing-masing boleh punya satu QRIS dan satu rekening default (`is_default`).

### 2.2 Tabel pendukung

| Tabel | Kolom |
|---|---|
| password_reset_tokens | email (PK), token (hash), created_at |
| sessions | id (PK), user_id (FK users, null on delete, index), ip_address(45), user_agent, payload, last_activity (index) |
| cache | key (PK), value, expiration |
| cache_locks | key (PK), owner, expiration |

Tidak ada migrasi untuk tabel antrean (`jobs`, `failed_jobs`) karena tidak ada job yang di-queue.

### 2.3 Seeder

Seeder bawaan hanya membuat satu user contoh biasa. **Tidak ada mekanisme membuat admin pertama**; harus diubah manual di database atau lewat tinker (`roles = 1`). Rebuild sebaiknya menyediakan command khusus.

---

## 3. Aturan lintas fitur

### 3.1 Middleware

| Nama | Cakupan | Perilaku |
|---|---|---|
| `EnsureAccountActive` | semua route web | Jika user login dan `is_active=false`: logout, invalidasi sesi, ganti token CSRF. JSON: `403 {"success":false,"message":"Akun Anda dinonaktifkan."}`. Selain itu redirect `/login` dengan flash error "Akun Anda dinonaktifkan sementara. Silakan hubungi admin." |
| `auth` (default framework) | route host dan admin | Tamu diarahkan ke `/login`; request JSON mendapat 401 |
| `guest` (default framework) | login, register, lupa/reset password | User login diarahkan keluar (ke dashboard) |
| `verified.new` | grup route host | Lihat bagian 7 |
| `admin` | `/admin/*` | Tamu ke `/login`; bukan admin `403` "Akses ditolak. Halaman ini hanya dapat diakses oleh Administrator." |
| `signed` | link verifikasi email | 403 jika tanda tangan salah atau kedaluwarsa |
| `throttle:N,M` | endpoint tertentu | 429 (lihat temuan T-03) |

### 3.2 Bootstrap aplikasi

- Route: `web`, `console`, health check `GET /up`.
- Semua proxy dipercaya (`trustProxies('*')`).
- Exception dirender sebagai JSON jika path `api/*` atau request meminta JSON. Tidak ada route API.
- HTTPS dipaksa jika environment `production` atau header `X-Forwarded-Proto: https`; dalam kondisi itu root URL dipaksa ke `APP_URL`.
- CSRF wajib untuk semua POST/PUT/DELETE. Token juga tersedia di `<meta name="csrf-token">` untuk AJAX. Token salah: 419 (default framework).
- Redirect lama: `/instant-qr` ke `/qr-instant`.

### 3.3 Sesi

Driver `database`, umur 120 menit, cookie HTTP-only, SameSite `lax`, tidak dienkripsi, serialisasi JSON.

### 3.4 Format error form

Validasi gagal: redirect kembali dengan pesan per field dan input lama (password tidak diisi ulang). Request JSON: 422 `{message, errors}` (default framework). Pesan yang tidak dikustomisasi tampil dalam bahasa Inggris (tidak ada file bahasa Indonesia).

---

## 4. Registrasi

**Tujuan:** membuat akun host secepat mungkin.

**User flow:** `/register` > isi form > akun dibuat dan langsung login (remember aktif) > email verifikasi dikirim > halaman `/email/verify` dengan flash "Akun Anda berhasil dibuat. Cek email Anda untuk verifikasi."

**Layar** (layout publik, kartu tengah lebar maks `md`):
- Ikon user-plus, judul "Buat Akun PayMe", subjudul "Mulai buat tagihan lebih praktis dengan QRIS".
- **[Diubah]** Banner "Tanpa Verifikasi Email Rumit" dihapus (T-09). Subjudul: "Gratis. Cukup sekali untuk semua patunganmu." (09.3)
- Field: "Nama Lengkap / Panggilan" (hint: "Nama ini akan dilihat temanmu di halaman tagihan patungan."), "Alamat Email", "Kata Sandi" (placeholder "Minimal 8 karakter", tombol mata), "Ulangi Kata Sandi".
- Teks persetujuan: "Dengan mendaftar, kamu menyetujui penggunaan PayMe untuk pembagian tagihan yang adil dan transparan."
- Tombol "Buat Akun Sekarang"; link "Masuk di sini".
- Catatan bawah: "Data rekening dan QRIS tersimpan aman untuk memudahkan pembagian tagihan berikutnya."

**Validasi**

| Field | Aturan | Pesan |
|---|---|---|
| name | wajib, string, maks 255 | "Nama lengkap atau panggilan wajib diisi." |
| email | wajib, format email, maks 255, unik | "Alamat email wajib diisi." / "Format alamat email tidak valid." / "Alamat email ini sudah terdaftar. Silakan langsung masuk." |
| password | wajib, min 8, sama dengan konfirmasi | "Kata sandi wajib diisi." / "Kata sandi minimal berisi 8 karakter." / "Konfirmasi kata sandi tidak cocok." |

**Aturan bisnis:** `roles=2`, `is_active=true`, `last_login_at=now`. Sesi diregenerasi. Tidak ada rate limit.

**Kontrak**

| Method dan path | Auth | Input | Sukses | Error |
|---|---|---|---|---|
| GET `/register` | guest | | 200 HTML | |
| POST `/register` | guest | name, email, password, password_confirmation | 302 `/email/verify` | 302 kembali dengan error; 419 |

**Edge case:** email tidak di-lowercase saat registrasi (T-07). Pengiriman email sinkron, jadi kegagalan SMTP menghasilkan 500 padahal akun sudah tersimpan (T-08, belum diuji).

**Acceptance criteria**
- [ ] Data valid membuat user aktif ber-role 2, login, dan diarahkan ke halaman verifikasi.
- [ ] Email verifikasi terkirim dan `email_verified_at` masih null.
- [ ] Email duplikat, password < 8, atau konfirmasi beda ditolak tanpa membuat akun.
- [ ] User yang sudah login tidak bisa membuka `/register`.

---

## 5. Login, remember me, rate limit, logout

**Tujuan:** masuk ke akun host dan tetap masuk di perangkat pribadi (termasuk PWA).

**User flow:** `/login` > email + password > `/dashboard` dengan flash "Selamat datang kembali, {nama}!". Tujuan awal (intended URL) **diabaikan** (T-02).

**Layar:** ikon, judul "Selamat Datang Kembali", subjudul "Masuk ke akun PayMe untuk kelola tagihan & QRIS". Field email; field password dengan link "Lupa kata sandi?" di kanan label dan tombol mata. Checkbox "Ingat saya di perangkat ini (PWA Standalone)" **tercentang secara default**. Tombol "Masuk ke Akun". Link "Daftar sekarang gratis". Catatan bawah: "Teman yang ikut patungan tidak perlu login atau buat akun."

**Aturan bisnis** (urut):
1. Validasi: email wajib dan berformat email; password wajib.
2. Cek rate limit: kunci = email (lowercase, ditransliterasi) + IP; maks **5 kegagalan**, jendela **60 detik**. Jika terlampaui, error di field email: "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {n} detik."
3. Autentikasi dengan flag remember. Gagal: tambah hitungan, error "Kombinasi email atau kata sandi tidak cocok dengan data kami."
4. Berhasil: hapus hitungan.
5. Jika akun nonaktif: logout lagi, invalidasi sesi, kembali dengan flash error "Akun Anda dinonaktifkan sementara. Silakan hubungi admin." Pesan ini hanya muncul bila password benar.
6. Perbarui `last_login_at`, regenerasi ID sesi, redirect dashboard.

**Remember me:** cookie remember bawaan framework berumur panjang (default framework, sekitar 400 hari). `remember_token` diganti saat ganti/reset password, saat admin menonaktifkan akun atau menetapkan password, dan saat logout (default framework).

**Logout:** POST saja. Logout, invalidasi sesi, ganti token CSRF, redirect `/` dengan flash "Anda telah berhasil keluar." Tombol ada di sidebar, halaman akun, dan halaman verifikasi. Layout publik (`layouts.app`) tidak punya tombol logout di header.

**Kontrak**

| Method dan path | Auth | Input | Sukses | Error |
|---|---|---|---|---|
| GET `/login` | guest | | 200 | |
| POST `/login` | guest | email, password, remember (`1`, opsional) | 302 `/dashboard` | 302 kembali + error `email`/`password` atau flash `error` |
| POST `/logout` | auth | | 302 `/` | 419 |

**Acceptance criteria**
- [ ] Kredensial benar menuju dashboard dan mengisi `last_login_at`.
- [ ] Kredensial salah tidak membuat sesi; percobaan ke-6 dalam 60 detik ditolak meski password benar.
- [ ] Akun nonaktif tidak bisa masuk.
- [ ] Logout mengakhiri sesi dan kembali ke landing.
- [ ] Tamu yang membuka `/dashboard` diarahkan ke `/login`.

---

## 6. Lupa dan reset password

**Tujuan:** memulihkan akses lewat email tanpa membocorkan apakah suatu email terdaftar.

**User flow:** `/login` > "Lupa kata sandi?" > isi email > pesan netral > buka link di email > isi password baru > `/login` dengan flash "Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru Anda." User **tidak** otomatis login.

**Layar lupa password:** ikon kunci, judul "Lupa Kata Sandi?", subjudul "Masukkan email akun Anda, kami kirimkan tautan untuk mengatur ulang kata sandi.", field email (autofocus), tombol "Kirim Tautan Reset", link "Kembali masuk". Status sukses tampil sebagai kotak hijau.

Pesan netral: "Jika alamat email tersebut terdaftar, kami telah mengirimkan tautan untuk mengatur ulang kata sandi. Periksa kotak masuk (dan folder spam) Anda."

**Layar reset:** judul "Buat Kata Sandi Baru", "Minimal 8 karakter." Field email (terisi dari query `email`), password baru, konfirmasi (keduanya punya tombol mata), tombol "Simpan Kata Sandi Baru", link "Tautan kedaluwarsa? Minta tautan baru". Halaman dikirim dengan header `Referrer-Policy: no-referrer` dan `Cache-Control: no-store, private`.

**Aturan bisnis**
- Email di-lowercase.
- Limiter per email+IP: **3 permintaan per 15 menit**. Terlampaui tetap menampilkan pesan netral.
- Broker: token berlaku **30 menit** (`AUTH_PASSWORD_RESET_EXPIRE`), sekali pakai, jeda minimal **60 detik** antar pembuatan token.
- Link hanya dikirim jika user ada **dan aktif**.
- Reset berhasil: ganti password, ganti `remember_token`, hapus **semua** sesi user di tabel `sessions`, picu event `PasswordReset`, kirim notifikasi "password diubah" berisi IP.
- Semua kegagalan broker (email tak dikenal, token salah, kedaluwarsa) memakai satu pesan di field email: "Tautan atur ulang tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru."

**Validasi reset:** token wajib; email wajib dan valid; password wajib, min 8, terkonfirmasi (pesan "Kata sandi baru wajib diisi.", "Kata sandi minimal berisi 8 karakter.", "Konfirmasi kata sandi tidak cocok.").

**Kontrak**

| Method dan path | Auth | Throttle | Input | Sukses | Error |
|---|---|---|---|---|---|
| GET `/forgot-password` | guest | | | 200 | |
| POST `/forgot-password` | guest | 10/menit | email (maks 255) | 302 back + `status` | error `email`; 429 |
| GET `/reset-password/{token}?email=` | guest | | | 200 | |
| POST `/reset-password` | guest | 10/menit | token, email, password, password_confirmation | 302 `/login` | error `email`/`password`; 429 |

**Acceptance criteria**
- [ ] Respons untuk email terdaftar, tidak terdaftar, dan nonaktif identik; hanya yang terdaftar dan aktif menerima email.
- [ ] Enam permintaan beruntun hanya menghasilkan satu email.
- [ ] Token valid mengganti password, mengakhiri semua sesi, dan tidak bisa dipakai ulang.
- [ ] Token salah atau lewat 30 menit ditolak tanpa mengubah password.

---

## 7. Verifikasi email

**Tujuan:** mewajibkan akun baru memverifikasi email tanpa memblokir akun lama.

**Aturan inti.** Konfigurasi `auth.verification.enforce_from` dari env `EMAIL_VERIFICATION_ENFORCE_FROM` (default `2026-12-09 00:00:00`, zona UTC).

| Kondisi user belum verifikasi | Perlakuan |
|---|---|
| `created_at >= enforce_from` | Diblokir dari grup route host, kecuali `verification.*`, `logout`, `account.*` |
| `created_at < enforce_from` | Tidak diblokir; hanya diingatkan lewat alert di dashboard dan akun |
| `enforce_from` bernilai null | Tidak ada yang diblokir |

Saat diblokir: request biasa redirect `/email/verify`; JSON `403 {"success":false,"message":"Verifikasi email Anda terlebih dahulu."}`.

Halaman publik `/b/*`, `/p/*`, landing, dan `/admin/*` tidak terkena aturan ini (lihat T-10).

**Link verifikasi:** signed URL sementara **60 menit** (`AUTH_VERIFICATION_EXPIRE`) berisi `{id}` dan `{hash}` = SHA-1 email (default framework). Wajib login sebagai user yang sama; membuka dari perangkat yang belum login akan mampir ke `/login` dan kehilangan tujuan (T-02). Ganti email membuat link lama tidak valid karena hash berubah.

**Layar `/email/verify`** (layout publik): ikon amplop, judul "Verifikasi Email Kamu", "Kami mengirim tautan verifikasi ke **{email}**. Buka emailnya dan ketuk tautan di dalamnya untuk mulai memakai PayMe.", tombol "Kirim Ulang Email", "Tidak ketemu? Cek folder spam, atau salah alamat? Ubah email." (ke `/account`), tombol "Keluar". User yang sudah verifikasi diarahkan ke dashboard.

**Alert pengingat** (01.4 dan 08.12; komponen bersama, tampil bila belum verifikasi): judul "Email kamu belum diverifikasi", "Verifikasi {email} supaya akunmu aman dan kamu bisa memulihkan kata sandi kapan saja.", tombol "Kirim Email Verifikasi". Catatan: teks ini menyiratkan reset password butuh email terverifikasi, padahal kode tidak mensyaratkannya.

**Kontrak**

| Method dan path | Auth | Throttle | Sukses | Error |
|---|---|---|---|---|
| GET `/email/verify` | auth | | 200, atau 302 dashboard jika sudah verifikasi | |
| GET `/email/verify/{id}/{hash}` | auth + signed | 6/menit | 302 dashboard, flash "Email berhasil diverifikasi. Terima kasih!" | 403 |
| POST `/email/verification-notification` | auth | 3/menit | 302 back, flash "Email verifikasi dikirim ke {email}. Cek kotak masuk atau folder spam." (sudah verifikasi: 302 dashboard) | 429 |

**Acceptance criteria**
- [ ] Akun baru belum verifikasi diarahkan ke halaman verifikasi saat membuka dashboard atau buat tagihan, tetapi bisa membuka `/account`.
- [ ] Akun lama belum verifikasi tetap bisa memakai aplikasi dan melihat alert.
- [ ] Link valid mengisi `email_verified_at`; hash atau tanda tangan salah ditolak 403.
- [ ] Akun terverifikasi tidak melihat alert.

---

## 8. Halaman akun

### 8.1 Ringkasan `/account`

Layout shell. Di desktop dua kolom: kartu profil (avatar inisial, nama, email; sticky) dan daftar menu.

- Alert verifikasi di atas.
- **Profil:** baris "Nama" (buka sheet), baris "Email" dengan badge "Terverifikasi" atau "Belum diverifikasi" (buka sheet).
- **Keamanan:** "Ubah kata sandi" / "Keluarkan perangkat lain". **[Diubah]** Membuka modal, bukan halaman.
- **[Baru]** "Rekening dan QRIS", bagian Bantuan (8.6), dan Hapus akun (8.7).
- **Lainnya:** "Admin Control Center" (hanya admin), "Traktir Kopi Mas Dev" (modal).
- Tombol "Keluar", footer "PayMe by AkuOnline • © {tahun}".

Jika ada error validasi, sheet terkait dibuka otomatis saat halaman dimuat. Error disimpan dalam bag terpisah `name` dan `email`.

### 8.2 Ubah nama

Sheet "Ubah Nama": input nama (maks 255), hint "Nama ini tampil di tagihan dan kumpul dana yang kamu buat.", tombol "Simpan Nama".

Validasi: wajib ("Nama wajib diisi."), maks 255 ("Nama maksimal 255 karakter."). Nilai di-trim.

### 8.3 Ubah email

Sheet "Ubah Email": "Email Baru", "Kata Sandi Saat Ini", catatan "Demi keamanan, kami minta kata sandi. Pemberitahuan dikirim ke email lama.", tombol "Simpan Email".

Aturan (urut):
1. Limiter kata sandi salah: 5 per 5 menit per user ("Terlalu banyak percobaan. Silakan coba lagi dalam {n} detik.").
2. Email di-trim dan lowercase; wajib, valid, maks 255. Password wajib.
3. Password salah: "Kata sandi saat ini tidak sesuai."
4. Sama dengan email sekarang: "Email baru sama dengan email saat ini."
5. Dipakai akun lain (tanpa peka huruf besar/kecil): "Alamat email ini sudah dipakai akun lain."
6. Dalam satu transaksi: ganti email, kosongkan `email_verified_at`, hapus token reset milik email lama.
7. Kirim notifikasi ke **email lama** dan email verifikasi ke email baru.

Email langsung berganti tanpa menunggu verifikasi alamat baru. Akun pasca-`enforce_from` langsung terblokir sampai verifikasi.

### 8.4 Ubah password

**[Diubah]** Sheet di ponsel dan dialog di desktop di atas halaman Akun, sama seperti ubah nama dan email (08.4). Tidak ada halaman tersendiri. Judul "Ubah Kata Sandi", "Setelah diubah, semua perangkat lain akan dikeluarkan dari akun Anda." Tiga field dengan tombol mata, tombol "Simpan Kata Sandi".

Aturan:
- Limiter kata sandi saat ini salah: 5 per 5 menit per user.
- `current_password` wajib ("Kata sandi saat ini wajib diisi."); `password` wajib, min 8, terkonfirmasi, berbeda dari yang lama ("Kata sandi baru harus berbeda dari kata sandi saat ini.").
- Berhasil: ganti password dan `remember_token`, hapus sesi lain di tabel `sessions`, login ulang dengan remember, regenerasi sesi, kirim notifikasi berisi IP.
- Flash: "Kata sandi berhasil diubah. Perangkat lain telah dikeluarkan dari akun Anda."

### 8.5 Kontrak

| Method dan path | Auth | Throttle | Input | Sukses | Error |
|---|---|---|---|---|---|
| GET `/account` | auth | | | 200 | |
| PUT `/account/name` | auth | 20/menit | name | 302 `/account`, "Nama berhasil diperbarui." | bag `name` |
| PUT `/account/email` | auth | 10/menit | email, current_password | 302 `/account`, "Email diperbarui. Kami mengirim tautan verifikasi ke email baru." | bag `email` |
| PUT `/account/password` | auth | 10/menit | current_password, password, password_confirmation | **[Diubah]** 302 `/account` | error per field, modal dibuka lagi; 429 |

### 8.6 [Baru] Bantuan
FAQ lipat di halaman Akun; pertanyaan pertama terbuka, sisanya tertutup. Teks di bawah ditulis oleh Claude atas permintaan pemilik produk dan bisa disunting.

| Pertanyaan | Jawaban |
|---|---|
| Bagaimana cara membagi struk? | Unggah foto struk, cek menunya, pilih cara bayar, lalu bagikan link ke teman. |
| Kenapa QRIS saya tidak terbaca? | Pakai QRIS statis merchant, bukan QR transfer antar rekening pribadi. Pastikan gambarnya terang, tidak buram, dan seluruh kode terlihat. Kalau masih gagal, unduh ulang gambar QRIS dari aplikasi merchant lalu unggah lagi. |
| Bagaimana mengonfirmasi pembayaran? | Buka patungan atau kumpul dananya, cocokkan klaim dengan mutasi rekening atau aplikasi merchant, lalu tekan "Konfirmasi". Kalau uangnya belum masuk, tekan "Tolak". |
| Apakah teman perlu punya akun? | Tidak. Mereka cukup membuka link di browser lalu membayar. Akun hanya perlu untuk membuat patungan atau kumpul dana. |

### 8.7 [Baru] Hapus akun (08.6 sampai 08.9, email 08.11)
Selalu boleh, juga saat masih ada klaim pending atau patungan/kumpul dana berjalan.
1. Dialog "Hapus akun ini?" meminta kata sandi, tombol "Kirim email".
2. Email "Konfirmasi penghapusan akun PayMe". Link berlaku 60 menit, sekali pakai, dan hanya membuka halaman konfirmasi (membuka link tidak menghapus apa pun).
3. Halaman itu merinci yang hilang (jumlah patungan, kumpul dana, QRIS, rekening, termasuk yang belum selesai), centang "Saya paham penghapusan ini tidak bisa dibatalkan", tombol "Hapus permanen".
4. Data terhapus permanen beserta file unggahan, semua sesi diakhiri, link publik mati.

Kontrak *(usulan)*: `POST /account/deletion` (auth, `current_password`, rate limit); `GET /account/deletion/{token}` (halaman konfirmasi); `DELETE /account/deletion/{token}` (`agree`). Data *(usulan)*: tabel token penghapusan (user_id, hash token, expires_at). Penghapusan satu-satunya admin belum diatur.

### 8.8 Acceptance criteria

- [ ] Nama tersimpan tanpa spasi di ujung; kosong ditolak.
- [ ] Akun tidak terhapus tanpa kata sandi, link email yang masih berlaku, dan centang persetujuan; link tidak bisa dipakai dua kali.
- [ ] Ganti email butuh password benar, menolak duplikat beda kapital, mereset verifikasi, memberi tahu alamat lama.
- [ ] Ganti password mengeluarkan perangkat lain, perangkat ini tetap login, email notifikasi terkirim.
- [ ] Lima kali salah password mengunci percobaan berikutnya.
- [ ] Tamu diarahkan ke login.

---

## 9. Akun nonaktif

**Tujuan:** admin bisa memblokir akun tanpa menghapus data.

| Titik | Perilaku |
|---|---|
| Admin menonaktifkan | `is_active=false`, `remember_token` diganti, semua sesi database dihapus |
| Login | Ditolak setelah password benar |
| Sesi yang masih hidup | Dikeluarkan pada request berikutnya oleh `EnsureAccountActive` |
| Lupa password | Tidak dikirim link, respons tetap netral |
| Admin kirim link reset | Ditolak |
| Data publik | Kode yang dibaca tidak menyembunyikan halaman tagihan/kumpul dana milik akun nonaktif (verifikasi di PRD split bill dan kumpul dana) |

**Acceptance criteria**
- [ ] Akun yang dinonaktifkan kehilangan akses seketika dan tidak bisa login lagi.
- [ ] Mengaktifkan kembali memulihkan akses tanpa kehilangan data.
- [ ] Admin tidak bisa menonaktifkan dirinya sendiri.

---

## 10. Dashboard host

**Tujuan:** ringkasan tagihan, uang yang ditalangi, tip, dan pintasan membuat.

**Endpoint:** `GET /dashboard`, auth + `verified.new`, HTML. Judul "Dashboard Penagih - PayMe", judul halaman "Beranda". Semua data hanya milik user, terbaru dulu, **tanpa pagination**.

**Metrik**

| Metrik | Definisi |
|---|---|
| Total tagihan | jumlah tagihan user |
| Selesai | tagihan yang `isFullySettled` (definisi di PRD split bill) |
| Nominal dibuat | jumlah grand total seluruh tagihan (kumpul dana tidak dihitung) |
| Tip diperoleh | dari klaim berstatus `confirmed`: `tip_amount` jika > 0, jika tidak `surplus` |
| QRIS / Rekening | jumlah record masing-masing |

**[Diubah] Susunan beranda versi baru** (01.1 sampai 01.4): sapaan; alert verifikasi; kartu "Uangmu yang belum kembali" dengan "dari {n} patungan belum lunas" (asal angkanya; klaim yang menunggu tetap di "Perlu kamu cek") dan tombol "Ingatkan"; pintasan Patungan, Kumpul, Scan struk, Rekening; "Lagi jalan" (progres per patungan/kumpul dana); "Perlu kamu cek" (klaim menunggu, bisa dikonfirmasi). Daftar lengkap dan hapus pindah ke halaman daftar. Pengguna baru punya keadaan kosong. 
**Rumus "Uangmu yang belum kembali" (diputuskan):** jumlah `sisa` (01 bagian 5.4) dari semua patungan milik host yang belum lunas, yaitu total tagihan dikurangi pembayaran yang sudah dikonfirmasi. Bagian host sendiri **tidak** dikurangkan; ia tetap terhitung belum kembali sampai host mencatat pembayarannya lewat "Catat pembayaran" (01 bagian 3.8). Klaim yang masih menunggu belum mengurangi, tip tidak dihitung, dan kumpul dana tidak masuk.

**Tombol "Ingatkan" (diputuskan):** membuka menu share bawaan perangkat (`navigator.share`) berisi teks tagihan; host memilih WhatsApp lalu kontak atau grupnya sendiri. Bukan link `wa.me` ke nomor tertentu, dan PayMe tidak menyimpan nomor peserta. Bila menu share tidak tersedia (umumnya desktop): salin teks dan tampilkan toast.

Teks *(usulan)*, satu blok per patungan yang belum lunas:
```
Halo teman-teman, ada patungan yang belum lunas:
- {judul}: sisa Rp {sisa}
  {url}/b/{slug}
Bantu cek dan bayar bagianmu ya. Makasih!
```
Teks tidak menyebut nama yang belum bayar: peserta tidak punya akun, jadi aplikasi tidak tahu siapa mereka.

**Diputuskan:** metrik Nominal Dibuat dan Tip tetap ditampilkan.

**Susunan layar lama (acuan)**
1. Alert verifikasi email.
2. Mobile: sapaan "Selamat datang kembali / Halo, {nama}!" dan avatar inisial.
3. Desktop (>=1024px): hero hijau tua berisi tanggal berbahasa Indonesia, sapaan, "Ringkasan tagihan dan pembayaran dari teman-temanmu.", dan tiga angka: Total Tagihan ("{n} selesai"), Nominal Dibuat, Tip Diperoleh.
4. Di bawah 1280px: tiga tombol cepat Patungan, Kumpul Dana, QR Instant.
5. Pengumuman "Baru: Kumpul Dana sudah hadir!" dengan tombol "Coba Sekarang", bisa ditutup permanen (localStorage `payme_pool_announcement_dismissed=1`).
6. Mobile: kartu "Total Tagihan Dibuat" (nominal + "Tip diperoleh:"), "Total Tagihan", "QRIS & Rekening" (link kelola).
7. **Kumpul Dana Kamu** (hanya jika ada): judul (link `/p/{slug}`), badge "Menunggu Konfirmasi (n)" bila ada kontribusi pending, badge "Dibuka"/"Ditutup", tanggal, jumlah peserta terkonfirmasi, "% dari target", progress bar (disembunyikan tanpa target), total terkonfirmasi, tombol hapus.
8. **Tagihan Patungan Kamu:** judul (link `/b/{slug}`), satu badge status dengan prioritas: "Selesai (Lunas)" > "Menunggu Konfirmasi (n)" > "Sebagian (x%)" > "Aktif"; tanggal, "{n} menu pesanan", progress, grand total, tombol hapus.
9. Jika belum ada tagihan: kartu "Langkah Pertama Sebagai Host" dengan dua langkah ("Scan Struk atau Input Item", "Simpan QRIS & Rekening Sekali Saja").
10. Desktop lebar (>=1280px): rail kanan sticky berisi "Aksi cepat" dan kartu "Metode pembayaran".

Seluruh baris daftar dapat diklik (stretched link). Tombol hapus di desktop baru terlihat saat hover atau fokus.

**Hapus dari dashboard** (**[Diubah]** di versi baru hapus dilakukan dari daftar atau detail, selalu dengan dialog aplikasi)
- Tagihan: dialog konfirmasi gaya danger "Hapus Tagihan Patungan?" / "Ya, Hapus Tagihan" / "Batal", lalu `DELETE /bills/{id}` (AJAX, header CSRF, `Accept: application/json`), loading overlay, toast, reload setelah 500 ms.
- Kumpul dana: `confirm()` bawaan browser, lalu `DELETE /pools/{id}`, reload. Gagal: `alert()`.

**Acceptance criteria**
- [ ] Angka hanya mencakup data milik user yang login.
- [ ] Rp diformat dengan pemisah ribuan titik tanpa desimal.
- [ ] Pengumuman yang ditutup tidak muncul lagi di browser yang sama.
- [ ] Hapus meminta konfirmasi dan hanya bisa menghapus milik sendiri (kode lama tidak memenuhi ini untuk tagihan, T-01).

---

## 11. Admin: dashboard

**Tujuan:** memantau seluruh platform. **Endpoint:** `GET /admin/dashboard` (auth + admin).

Navigasi admin berupa dua tab: "Ringkasan" dan "Pengguna".

### 11.1 Header dan KPI

Header "Admin Control Center", badge "Super Administrator", tombol "Dashboard Host" dan "Buat Patungan".

| Kartu | Isi |
|---|---|
| Gross Transaksi (GTV) | total grand total semua tagihan; sub: rata-rata per tagihan |
| Total Terlunasi | jumlah `bill_amount` (fallback `amount`) klaim confirmed; sub: tingkat pelunasan = tagihan lunas / total, 1 desimal |
| Total Pengguna | total; aktif, nonaktif, "+n baru" (30 hari) |
| Total Tagihan | total; lunas, berjalan (= total - lunas) |
| Total Tip Pengguna | `tip_amount` (fallback `surplus`) klaim confirmed |
| Total Klaim Terdata | total; Sukses, Pending, Ditolak (lihat T-13) |
| Metode Pembayaran | jumlah QRIS + rekening, dirinci |

Kumpul dana **tidak** masuk metrik mana pun.

### 11.2 Top Penalang

10 besar user dikelompokkan dari semua tagihan (tidak terpengaruh filter tabel). Tab urut lewat query `top`: `amount` (default, "Total Ditalangi"), `count` ("Jumlah Tagihan"), `collected` ("Dana Terkumpul"). Kolom: peringkat (3 teratas diberi warna), pengguna (nama + email, link ke halaman kelola), total ditalangi, dana terkumpul, jumlah tagihan, lunas, tanggal tagihan terakhir. Kosong: "Belum ada data tagihan."

### 11.3 Semua Tagihan (anchor `#semua-tagihan`)

Form GET. Nilai tidak valid diabaikan, bukan error.

| Query | Arti |
|---|---|
| `q` | substring judul atau slug, tidak peka kapital |
| `user` | ID pemilik (dropdown user yang punya tagihan, "Nama (email)", urut nama) |
| `status` | `settled` (lunas), `pending` (belum lunas dan ada klaim pending), `ongoing` (sisanya) |
| `sort` | `newest` (default), `oldest`, `amount_desc`, `amount_asc` |
| `from`, `to` | `YYYY-MM-DD`, inklusif, berdasarkan `created_at` (UTC) |
| `min`, `max` | numerik, berdasarkan grand total, inklusif |
| `page` | 15 baris per halaman |

Menampilkan jumlah dan total nominal hasil filter; tombol "Terapkan Filter" dan "Reset" (muncul bila ada filter). Kolom: Tagihan (judul, `#slug`, jumlah item), Penalang, Nominal, Terkumpul, Status, Dibuat, Aksi "Buka" (tab baru). Kosong: "Tidak ada tagihan yang cocok dengan filter."

### 11.4 10 Klaim Pembayaran Terbaru

Kolom: partisipan (nama asli bila ada, dengan "alias {nama samaran}"), tagihan (link), host, nominal (+ tip), status (Confirmed/Pending/Rejected), waktu. Kosong: "Belum ada klaim pembayaran yang masuk."

**Acceptance criteria**
- [ ] Non-admin mendapat 403; tamu diarahkan ke login.
- [ ] Data lintas user tampil; semua filter bekerja dan bisa dikombinasikan; nilai ngawur tidak membuat error.
- [ ] Pindah halaman dan tab Top Penalang mempertahankan filter.

---

## 12. Admin: manajemen pengguna

### 12.1 Daftar `GET /admin/users`

- Empat kartu total: Total, Aktif, Nonaktif, Admin (tidak terpengaruh filter).
- Filter GET: `q` (nama, email, nomor HP; wildcard `%` `_` di-escape), `role` (`1`/`2`), `status` (`active`/`inactive`).
- 15 per halaman, terbaru dulu.
- Baris: avatar inisial, nama, badge Admin / Nonaktif / Belum verifikasi, email, "{n} bill · {n} pool · Login terakhir: {relatif | belum pernah}".
- Kosong: "Tidak ada pengguna yang cocok."

### 12.2 Kelola `GET /admin/users/{user}`

Tanpa tab bar bawah, tombol kembali ke daftar. Berisi:
1. Identitas (badge Aktif/Nonaktif, "Anda" bila diri sendiri), empat hitungan (Tagihan, Kumpul Dana, Rekening, QRIS), tanggal daftar dan login terakhir.
2. **Data Pengguna:** nama, email, nomor HP, role (User/Admin; disabled untuk diri sendiri). Catatan: "Mengubah email akan mereset status verifikasi dan mengirim email verifikasi ke alamat baru."
3. **Verifikasi Email:** tanggal verifikasi, atau tombol "Kirim Ulang Email Verifikasi" dan "Tandai Terverifikasi".
4. **Kata Sandi:** "Kirim Tautan Reset" (disarankan) atau tetapkan langsung (baru + konfirmasi).
5. **Status Akun:** "Nonaktifkan Akun" / "Aktifkan Akun"; disembunyikan untuk diri sendiri.

Ganti password dan ubah status memakai dialog konfirmasi ("Konfirmasi" / "Lanjutkan" / "Batal"; gaya danger saat menonaktifkan):
- "Ganti kata sandi {nama}? Semua perangkat pengguna akan dikeluarkan."
- "Nonaktifkan akun {nama}? Semua sesi login akan dikeluarkan."
- "Aktifkan kembali akun {nama}?"

### 12.3 Kontrak (semua auth + admin; respons 302 back dengan flash `success`/`error`; user tidak ada = 404)

| Method dan path | Input | Aturan |
|---|---|---|
| PUT `/admin/users/{user}` | name (wajib, maks 255), email (wajib, valid, maks 255, unik kecuali diri), phone_number (opsional, maks 30), roles (wajib, 1 atau 2) | Role sendiri tidak bisa diubah. Email disimpan lowercase; jika berubah, verifikasi direset dan email verifikasi dikirim. HP kosong disimpan null. |
| POST `/admin/users/{user}/toggle-active` | | Tidak bisa untuk diri sendiri. Menonaktifkan: ganti `remember_token`, hapus sesi. |
| POST `/admin/users/{user}/reset-link` | | Ditolak jika nonaktif: "Aktifkan akun terlebih dahulu sebelum mengirim tautan reset." Gagal broker (mis. jeda 60 detik): "Tautan belum dapat dikirim. Coba lagi beberapa saat." |
| PUT `/admin/users/{user}/password` | password (min 8), password_confirmation | Ganti password dan `remember_token`; hapus sesi (kecuali diri sendiri); email notifikasi dengan IP admin. |
| POST `/admin/users/{user}/verify-email` | | Isi `email_verified_at` bila kosong. |
| POST `/admin/users/{user}/resend-verification` | | Jika sudah verifikasi: error "Email pengguna sudah terverifikasi." |

Pesan sukses: "Data pengguna berhasil diperbarui." (+ " Email verifikasi dikirim ke alamat baru."), "Akun berhasil diaktifkan kembali.", "Akun dinonaktifkan dan seluruh sesi login pengguna dikeluarkan.", "Tautan atur ulang kata sandi dikirim ke {email}.", "Kata sandi diganti. Pengguna diberi tahu lewat email dan perangkat lain dikeluarkan.", "Email ditandai sudah terverifikasi.", "Email verifikasi dikirim ulang ke {email}."

**Audit log:** setiap aksi menulis log info `admin.user.{update|enable|disable|send_reset_link|set_password|verify_email|resend_verification}` berisi `admin_id`, `target_id`, `ip`. Tidak ada tabel atau layar audit.

**Acceptance criteria**
- [ ] Non-admin 403 di semua endpoint.
- [ ] Pencarian dan filter bekerja.
- [ ] Admin tidak bisa menurunkan role atau menonaktifkan diri sendiri.
- [ ] Ganti email oleh admin mewajibkan verifikasi ulang.
- [ ] Link reset tidak dikirim ke akun nonaktif.

---

## 13. Notifikasi email

**[Diubah]** Dikirim lewat queue (butuh tabel jobs dan worker), berbahasa Indonesia; mockup memakai sapaan "kamu" (08.11, 08.13, 08.14, 09.7, 09.8). Kegagalan kirim tidak menggagalkan aksi utama.

| Notifikasi | Pemicu | Penerima | Subjek | Isi |
|---|---|---|---|---|
| Verifikasi | registrasi, kirim ulang, ganti email (user/admin) | email akun | "Verifikasi Email Akun PayMe" | "Halo, {nama}!", "Satu langkah lagi: verifikasi alamat email Anda agar akun PayMe dapat dipakai sepenuhnya.", tombol "Verifikasi Email", "berlaku selama 60 menit. Anda bisa meminta tautan baru dari halaman Akun.", "Jika Anda tidak merasa mendaftar di PayMe, abaikan email ini." |
| Reset password | lupa password, admin kirim link | email akun | "Atur Ulang Kata Sandi PayMe" | permintaan reset, tombol "Atur Ulang Kata Sandi", "berlaku selama 30 menit dan hanya bisa dipakai satu kali", abaikan jika tidak meminta |
| Password diubah | ganti, reset, atau ditetapkan admin | email akun | "Kata Sandi PayMe Anda Telah Diubah" | waktu, IP, peringatan, tombol ke `/forgot-password` |
| Email diubah | user ganti email | **email lama** | "Email Akun PayMe Anda Telah Diubah" | email baru, waktu, IP, "Jika ini bukan Anda, segera hubungi kami..." (tanpa kontak) |

**[Diubah]** Waktu ditampilkan WIB dengan label.

**[Baru]** Email "Konfirmasi penghapusan akun PayMe" (8.7): apa yang akan hilang, tombol "Konfirmasi hapus akun", masa berlaku 60 menit, catatan bila bukan pemilik yang meminta, link cadangan.

**[Diubah] Template:** kartu dengan logo (17.4), sapaan, isi, tombol, kotak catatan, link cadangan, footer "PayMe by AkuOnline · Email otomatis, tidak perlu dibalas." Warna mengikuti bagian 15.

---

## 14. Landing page dan design guide

### 14.1 Landing `GET /` (publik, layout publik)

**[Diubah]** Diputuskan: halaman depan dirombak menjadi beberapa halaman, dengan pemisahan per fitur (halaman lama dirancang untuk patungan saja, kumpul dana terasa diselipkan). Mockup 12.1–12.3 menggantikan 09.1. **Simulator interaktif dibatalkan** (desainnya dirasa mengganggu); gantinya cuplikan layar aplikasi.

| Halaman | Rute *(usulan)* | Isi |
|---|---|---|
| Landing | `/` | Hero, tiga pintasan, lalu satu blok terpisah untuk Patungan, Kumpul Dana, dan QR Instant (masing-masing dengan 2–3 cuplikan layar berurutan dan tombol "Buat …") |
| FAQ | `/faq` | Dikelompokkan: Umum, Patungan, QRIS dan pembayaran. Jawabannya draf dari halaman lama, perlu dicek pemilik produk |
| Tentang | `/tentang` | Gratis, dana tidak ditampung PayMe, peserta tanpa akun, Traktir Kopi |
| Privasi | `/privasi` | **[Baru]** Data yang disimpan, yang terlihat lewat link, layanan AI, hapus akun. **Draf**: perlu dicek pemilik produk sebelum dipakai. Email kontak: dev@akuonline.my.id |
| Syarat | `/syarat` | **[Baru]** Aturan singkat untuk pembuat tagihan dan pembayar. **Draf**, sama seperti di atas |

Saat rebuild, cuplikan diambil dari layar aplikasi yang sebenarnya supaya tidak melenceng.

Uraian di bawah ini adalah **halaman lama**, sebagai referensi.

Judul: "PayMe - Split Bill & Kumpul Dana, Bayar Pakai QRIS Lebih Praktis".

1. **Hero:** pil "Baru · Kumpul Dana kini hadir di PayMe"; H1 "Tagih & Kumpulkan Uang Bareng Teman, Tanpa Ribet Pakai QRIS."; subjudul tentang bagi tagihan dari foto struk atau kumpul dana, satu link, nominal pas, host mengonfirmasi. CTA "Mulai Gratis Sekarang" (register) dan "Pilih Fitur" (anchor `#dua-fitur`). Tiga centang: "100% Bebas Biaya Layanan", "Standar QRIS Nasional", "Teman Tak Perlu Buat Akun".
2. **Simulator interaktif** (murni JS, tanpa request):
   - Item (harga, maks dipilih, awal, label): Nasi Goreng Spesial (35.000, 2, 1, "1/3 terbayar"), Jus Alpukat (18.000, 2, 1, "0/2"), Ayam Bakar Madu (32.000, 1, 0, "2/3"), Es Teh Manis (6.000, 3, 0, "1/4").
   - Konstanta struk: total produk 261.000, diskon 26.100, ongkir 15.000, pajak+kemasan 31.100.
   - `rasio = subtotal / 261000`; diskon, ongkir, tambahan = `round(konstanta x rasio)`; total = subtotal - diskon + ongkir + tambahan. Persentase 1 desimal berkoma. Subtotal 0 menonaktifkan tombol klaim.
   - Panel QR (gambar contoh `images/qris-saya.svg`) dan alur: "1. Teman: Klaim Sudah Bayar" (status "Menunggu Konfirmasi Host") > "2. Host: Konfirmasi Dana Masuk" (status "Lunas Terverifikasi", stempel LUNAS beranimasi) > "Reset Simulasi".
3. **Dua fitur** (`#dua-fitur`): kartu "Split Bill" (scan struk AI, pembagian per item, QRIS nominal terkunci) dan kartu "Kumpul Dana" berbadge "Baru" dan disorot (nominal bebas/tetap, target dan progress, batas waktu dan tutup otomatis). CTA menuju halaman buat jika login, register jika tamu.
4. **Mengapa PayMe:** "Scan Struk Otomatis", "QRIS Dinamis Presisi", "Proporsional Murni Berdasarkan Nilai Produk".
5. **Cara kerja** (3 langkah): "Unggah Struk & QRIS", "Teman Pilih Bagian Sendiri", "Scan, Klaim & Konfirmasi Host".
6. **Untuk yang sering nalangin:** "Rekening & QRIS Tersimpan", "Konfirmasi Dana Terkendali", "Teman Tak Perlu Buat Akun", bar CTA.
7. **FAQ** 7 butir: teman tidak perlu akun; klaim diverifikasi host; QRIS yang didukung adalah QRIS statis merchant (bukan QR transfer antar-rekening pribadi); selain QRIS bisa rekening bank/e-wallet dengan salin satu klik; biaya di luar struk bisa diinput manual; diskon dialokasikan proporsional; gratis tanpa potongan, donasi opsional.
8. **CTA penutup:** "Siap Berhenti Ribet Hitung Tagihan Patungan?".

**Acceptance criteria:** simulator menghitung sesuai rumus; stepper tidak melewati batas; CTA menyesuaikan status login; tampil baik mulai lebar 360px.

### 14.2 Design guide `GET /design-guide` (publik)

Halaman pamer komponen statis untuk developer: kartu split bill demo dengan toggle stempel LUNAS, generator QR demo, hierarki tombol, badge status, kartu rekening dengan salin, feed pembayaran, toast, modal contoh (ESC dan klik luar menutup). Seluruh datanya dummy. Halaman ini sudah tertinggal dari token terbaru (radius, komponen shell, dialog `PayUI` tidak ditampilkan). Untuk rebuild, bagian 15 adalah acuan; halaman ini opsional dan sebaiknya tidak publik di produksi. `welcome.blade.php` bawaan tidak dipakai route mana pun.

---

## 15. Design token dan komponen

**[Diubah]** Menggantikan token lama. Acuan gaya: aplikasi bank digital (Jago, myBCA, blu); tiru polanya, bukan mereknya. Sumber rinci: mockup.

### 15.1 Warna
- Identitas dominan hijau. **Dilarang** `#000000` dan `#FFFFFF`.
- Teks `#14332B`, teks sekunder `#4F665E`, primer `#064E3B`, permukaan `#FBFDFC`, latar `#F4F8F6`, garis `#CFE0D8`, lembut `#E8F2ED`, aksen lime `#C8F169`, bahaya `#9A2F1B` di atas `#FBE6E1`.
- Latar tidak polos: aksen radial hijau/lime tipis. Gradien halus, tidak berlebihan.
- Kartu header nominal besar: gradasi pine `#21503F` ke `#14332B` lalu `#0F2A22`, pola titik halus, glow gading dari kanan atas, tombol aksi lime.
- Latar kartu QR: pine `#14332B` dengan pola riak.

### 15.2 Tipografi
Bricolage Grotesque (judul) dan Schibsted Grotesk (isi). Angka uang `tabular-nums`. Di bawah 1024px input teks 16px.

### 15.3 Bentuk dan jarak
- Tidak ada sudut 90 derajat. Radius 32-36px memakai padding 26-30px; 22-28px memakai 18-22px; kolom isian pil memakai padding samping 22px.
- Kartu tiket memakai potongan asli (mask). Kartu terang di dalam sheet tanpa bayangan: mint `#E0F1E8` bergaris `#B5D5C5`.
- Animasi dimatikan pada `prefers-reduced-motion`.

### 15.4 Komponen
- Tombol pil; aksi utama berikon; dua aksi di footer sheet berjejer.
- Touch target minimal 44px; fokus terlihat.
- Nominal tidak pernah dipotong atau dibungkus; judul maksimal 2-3 baris; nama di daftar 1-2 baris dengan elipsis; judul kartu "Lagi jalan" satu baris.
- Scrollbar geser horizontal disembunyikan. Tombol melayang diberi kartu latar agar tidak menyatu dengan isi.
- Modal: sheet di ponsel, dialog di desktop. Keadaan kosong dan gagal punya layar sendiri.

### 15.5 Ikon

Sistem lama memakai Font Awesome **Pro** 7.1.0 self-hosted (berlisensi komersial). **[Diubah]** Mockup memakai ikon garis sederhana; pilih set berlisensi bebas atau pastikan lisensinya. Pustaka lain: jsQR dan qrcode.js (self-hosted).

---

## 16. Layout, navigasi, dan komponen bersama

### 16.1 Head (semua halaman)

`lang="id"`, viewport `viewport-fit=cover`, meta CSRF, title dan description per halaman, Open Graph (gambar `images/scan-qr-code.svg`), manifest, theme color, meta PWA Apple/Android, favicon dan apple-touch-icon 192px, font, CSS ikon, bundle Vite.

### 16.2 Layout publik (`app`)

Dipakai landing, auth, verifikasi, design guide, dan halaman publik lain.
- Header sticky: logo (17.4); badge nama environment bila bukan produksi (>=640px).
- Tamu: "Masuk", "Daftar". Login: "Admin" (admin saja), "Dashboard", avatar inisial ke akun.
- Konten maks `5xl`; flash `success` hijau dan `error` merah di atas konten.
- Footer: tagline "Split Bill Lebih Adil, Bayar Pakai QRIS Lebih Praktis", "Traktir Kopi Mas Dev", "© {tahun} AkuOnline."

### 16.3 Layout app (`shell`)

Dipakai beranda, daftar, akun, admin, dan semua halaman host.
- **[Diubah] Desktop >=1024px:** sidebar berisi logo, Beranda, Patungan, Kumpul Dana, QR Instant, Rekening, Akun, dan "Traktir Kopi". Tanpa sidebar: halaman peserta, masuk/daftar, dan QR layar penuh.
- **[Diubah] Ponsel:** navigasi bawah ikon saja (tetap berlabel untuk pembaca layar): Beranda, Patungan, tombol plus menonjol, Rekening, Akun. Tab aktif ditandai warna saja (`#0B6B55`, garis 2,5; lainnya `#758C83`, garis 1,8).
- **[Diubah]** Tombol plus memunculkan pilihan melayang: Buat patungan, Buat kumpul dana, QR Instant.
- Flash `success`/`error` tampil sebagai toast (01.3). Transisi antar dokumen dengan sidebar/bar tetap.

### 16.4 Perilaku JS shell

- Progress bar tipis di atas saat klik link internal atau submit; direset pada `pageshow`.
- Submit form biasa: tombol di-disable dan ikonnya jadi spinner (dikecualikan form `data-ajax` atau `data-manual-loading`).
- Link `data-back` memakai history bila referrer satu origin, selain itu mengikuti href.
- Sheet: elemen `<dialog>`; bottom sheet di mobile, dialog tengah di desktop; buka lewat `data-sheet-open`; tutup lewat tombol, klik backdrop, ESC, atau seret handle ke bawah > 100px; scroll halaman dikunci.

### 16.5 UI feedback (`ui-feedback`, dipakai kedua layout)

API global `PayUI`:
- `toast.success|error|warning|info(pesan, {timeout})`: pojok atas (mobile lebar penuh, desktop kanan 22rem), maks 4, otomatis hilang 3,5 detik (error 5 detik), klik untuk menutup. Teks diisi sebagai text node (aman XSS).
- `loading.show(pesan)` / `hide()`: overlay blur dengan spinner, default "Memproses...". Disembunyikan pada `pageshow`.
- `confirm({title, message, okText, cancelText, danger, icon, onOk, onCancel})`: dialog aksesibel (bottom sheet di mobile); ESC/klik luar = batal; Tab terkurung; fokus awal pada Batal jika danger.

Fasad `window.Notiflix` dipertahankan agar pemanggil lama tetap jalan (rebuild tidak perlu). `showPageLoading`/`hidePageLoading` juga global. Di layout publik, submit form POST biasa otomatis memunculkan overlay "Sedang memproses...".

### 16.6 Komponen lain

| Komponen | Fungsi |
|---|---|
| Alert verifikasi email | bagian 7 |
| Daftar error form | kotak merah berisi semua error (dipakai form buat tagihan/kumpul dana) |
| Seksi form bernomor | kartu dengan nomor langkah, judul, subjudul, slot aksi |
| Sheet | bagian 16.4 |
| Coffee nudge | kotak amber "Beres! 🎉 {pesan}" + "Traktir Kopi" + tutup; dismiss disimpan di localStorage `payme_coffee_nudge_{key}`; dipakai di halaman tagihan dan kumpul dana |
| Modal traktir kopi | lihat di bawah |

**Modal "Traktir Kopi Mas Dev":** label "Dukung PayMe", "Dukungan sukarela agar aplikasi PayMe tetap aktif, bebas iklan, dan terus dikembangkan.", kartu QRIS statis developer (gambar `images/qris-developer.svg`, nama dan kota merchant ditulis tetap di template), badge "Nominal Bebas", daftar aplikasi pendukung, tombol "Tutup" dan "Unduh QRIS Donasi". Dibuka lewat `[data-open-buy-coffee]`, link `#traktir-kopi`, atau URL ber-hash itu; ditutup lewat tombol, backdrop, ESC. Unduh: kartu PNG 1140x1560 digambar di canvas (banner `#064E3B`, merchant, QR, "NOMINAL BEBAS", ucapan terima kasih), nama file `QRIS-Donasi-Developer-PayMe.png`, toast sukses; fallback mengunduh SVG.

Rebuild: jadikan data merchant dan gambar QR donasi sebagai konfigurasi.

---

## 17. PWA

### 17.1 Manifest (`/manifest.webmanifest`)

- `name` "PayMe by AkuOnline", `short_name` "PayMe", `description` "Split Bill Lebih Adil, Bayar Pakai QRIS Lebih Praktis".
- `id` dan `start_url` `/dashboard`, `scope` `/`, `display` standalone, `orientation` any, `background_color` #F3F6F4, `theme_color` #064E3B, kategori finance dan utilities.
- Ikon 192 dan 512, masing-masing `any` dan `maskable` (path maskable lama salah, T-05).
- Shortcut: Buat Patungan (`/bills/create`), Kumpul Dana (`/pools/create`), QR Instant (`/qr-instant`), Buka Dashboard (`/dashboard`).

Ikon tersedia: 16, 32, 48, 64, 96, 128, 144, 152, 180, 192, 384, 512, serta 192 dan 512 maskable.

### 17.2 Service worker (`/sw.js`)

Didaftarkan pada event `load`; gagal daftar hanya `console.warn`.
- Cache `payme-cache-v2`.
- Install: precache CSS Font Awesome, qrcode.js, jsQR, dua SVG (`scan-qr-code`, `qris-saya`), ikon 192 dan 512, manifest, `offline.html`; `skipWaiting`.
- Activate: hapus cache versi lain; `clients.claim`.
- Fetch (hanya GET http/https):
  - Path `/vendor/`, `/icons/`, `/images/`, atau berakhiran `.svg`, `.png`, `.webmanifest`: **cache-first**, simpan respons 200.
  - Lainnya: **network-first**; bila gagal pakai cache yang ada, untuk navigasi tampilkan `offline.html`. Respons dinamis tidak disimpan.

### 17.3 Halaman offline

HTML mandiri tanpa aset eksternal: "Kamu sedang offline", "Periksa koneksi internet, lalu coba lagi.", tombol "Coba lagi" (reload). **[Diubah]** Tampilan mengikuti 09.9.

**[Baru] Halaman error umum** (09.10): "Ada yang tidak beres", tombol "Muat ulang" dan "Ke halaman utama".

**Acceptance criteria**
- [ ] Aplikasi bisa dipasang dan dibuka standalone di dashboard.
- [ ] Navigasi saat offline menampilkan halaman offline.
- [ ] Halaman berisi data pribadi tidak tersimpan di cache service worker.
- [ ] Rilis aset baru tidak tertahan cache lama.

### 17.4 [Baru] Logo
Konsep C "Belah Struk". Lockup (sidebar, halaman publik, email): tanda di kiri; "PayMe" Bricolage Grotesque 800 `#14332B`; "by AkuOnline" di bawahnya Schibsted Grotesk 600 `#4F665E`. File `assets/logo/mark-c.svg` (32px ke atas) dan `mark-c-small.svg` (24px ke bawah, favicon). Ikon PWA perlu dibuat ulang dari tanda ini. Wordmark vektor dan cek kemiripan merek belum dilakukan.

---

## 18. Scheduler, konfigurasi, environment

### 18.1 Scheduler

`auth:clear-resets` harian (hapus token reset kedaluwarsa). Produksi butuh cron `schedule:run` tiap menit. Tidak ada scheduler lain yang terdaftar (termasuk tidak ada tugas terjadwal untuk menutup kumpul dana).

### 18.2 Variabel environment

| Variabel | Contoh/default | Keterangan |
|---|---|---|
| APP_NAME | `Laravel` di contoh | **Set `PayMe`**: dipakai di header/footer email, nama cookie, prefix cache |
| APP_ENV, APP_DEBUG, APP_KEY, APP_URL | local, true, kosong, http://localhost:8000 | `production` dan debug false di produksi; APP_URL menentukan root URL HTTPS |
| APP_LOCALE, APP_FALLBACK_LOCALE | en | memengaruhi nama bulan, waktu relatif, pesan validasi default |
| BCRYPT_ROUNDS | 12 | |
| LOG_CHANNEL, LOG_STACK, LOG_LEVEL | stack, single, debug | |
| DB_CONNECTION, DB_* | mysql | default config sqlite |
| SESSION_DRIVER, SESSION_LIFETIME, SESSION_ENCRYPT | database, 120, false | revokasi sesi bergantung pada `database` |
| CACHE_STORE | database | dipakai rate limiter |
| QUEUE_CONNECTION | database | belum ada tabel jobs dan belum ada job |
| FILESYSTEM_DISK | local | upload publik memakai disk `public` (butuh `storage:link`) |
| MAIL_MAILER, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, MAIL_FROM_NAME | log | wajib SMTP nyata di produksi |
| EMAIL_VERIFICATION_ENFORCE_FROM | `2026-12-09 00:00:00` | `null` untuk mematikan |
| AUTH_PASSWORD_RESET_EXPIRE, AUTH_VERIFICATION_EXPIRE | 30, 60 (menit) | tidak ada di `.env.example` |
| NINEROUTER_API_KEY, NINEROUTER_API_BASE, NINEROUTER_MODEL | kosong, URL API OpenAI-compatible, `Gemini` | OCR struk (PRD split bill) |
| REDIS_*, MEMCACHED_HOST, AWS_*, VITE_APP_NAME | | bawaan, tidak dipakai fitur di dokumen ini |

Zona waktu aplikasi ditulis tetap `UTC` di `config/app.php`.

### 18.3 Menjalankan

`composer install`, salin `.env`, `key:generate`, `migrate`, `storage:link`, `npm install`, `npm run build`. `.npmrc` mematikan install script (`ignore-scripts=true`). Skrip composer `setup`, `dev`, `test` tersedia.

---

## 19. Kebutuhan non-fungsional

| Area | Kebutuhan |
|---|---|
| Perangkat | Mobile-first; nyaman di 360px; breakpoint 640, 1024, 1280; browser modern dengan `<dialog>`, `:has`, `roundRect` |
| Bahasa | Seluruh UI, validasi, email, dan tanggal berbahasa Indonesia |
| Waktu | Simpan UTC, tampilkan WIB (Asia/Jakarta) secara konsisten (kode lama belum, T-12) |
| Keamanan | CSRF; bcrypt; regenerasi sesi saat login; anti-enumerasi pada lupa password; rate limit per aksi; signed URL; cek kepemilikan di setiap operasi; proxy tepercaya dibatasi; audit aksi admin; HTTPS di produksi |
| Privasi | Nama asli partisipan hanya untuk host dan admin; halaman reset tidak di-cache dan tanpa referrer |
| Aksesibilitas | Touch target 44px, fokus terlihat, label pada input, `aria` pada dialog/toast, hormati reduced motion |
| Performa | Pagination di semua daftar dan agregasi di database (kode lama memuat semua tagihan); email lewat queue |
| Keandalan | Health check `/up`; kegagalan email tidak boleh menggagalkan aksi utama |
| Pengujian | Acceptance criteria di dokumen ini menjadi test otomatis. Test lama memakai SQLite in-memory, mailer array, session array, queue sync |

---

## 20. Temuan

Semua temuan berasal dari pembacaan kode. **Tidak ada yang diuji dengan menjalankan aplikasi.** "Pasti dari kode" berarti alurnya terlihat jelas di sumber; "perlu diuji" berarti bergantung pada perilaku framework atau lingkungan.

| ID | Tingkat | Temuan | Lokasi | Status | Saran untuk rebuild |
|---|---|---|---|---|---|
| T-01 | Kritis | Hapus tagihan: `->where('id',$id)->orWhere('slug',$id)` tidak dikelompokkan, sehingga cabang `slug` lepas dari filter pemilik. User login mana pun diduga bisa menghapus tagihan orang lain lewat `DELETE /bills/{slug}`, padahal slug ada di link publik. | `app/Http/Controllers/BillController.php:615` | perlu diuji (di luar cakupan dokumen ini, prioritas tertinggi) | Kelompokkan kondisi dalam closure atau pakai policy |
| T-02 | Sedang | Login selalu ke dashboard; `url.intended` dibaca lalu diabaikan. Link verifikasi yang dibuka saat belum login hilang setelah login. | `app/Http/Controllers/Auth/AuthController.php:65-72`, `routes/web.php:61` | pasti dari kode | `redirect()->intended()` |
| T-03 | Sedang | Semua `throttle:N,1` tanpa prefix diduga berbagi satu penghitung per user (atau per domain+IP untuk tamu). Contoh: kalkulasi publik bisa membuat lupa password kena 429; beberapa aksi akun bisa memblokir kirim ulang verifikasi (batas 3). | `routes/web.php:28,37,38,50,52,61,62,69,70,72` | perlu diuji (default framework) | Named rate limiter atau prefix per endpoint |
| T-04 | Sedang | `trustProxies('*')`: bila aplikasi bisa diakses langsung, `X-Forwarded-For` bisa dipalsukan untuk melewati semua limit berbasis IP (login, lupa password). | `bootstrap/app.php:18` | perlu diuji, tergantung infrastruktur | Batasi ke IP proxy |
| T-05 | Sedang | Manifest menunjuk `icon-maskable-192x192.png` dan `-512x512`, file yang ada `icon-192x192-maskable.png` dan `icon-512x512-maskable.png`. Ikon maskable 404. | `public/manifest.webmanifest:23,35` | pasti dari daftar file | Samakan nama |
| T-06 | Sedang | Validasi HP admin `max:30`, kolom `varchar(20)`: 21-30 karakter diduga error 500 di MySQL strict. | `app/Http/Controllers/Admin/UserManagementController.php:65`, migrasi users baris 18 | perlu diuji | Samakan batas |
| T-07 | Sedang | Registrasi tidak melowercase email, lupa password melowercase lalu mencari persis. Di SQLite/PostgreSQL, akun ber-email huruf besar tidak bisa reset dan duplikat beda kapital bisa terdaftar. MySQL `_ci` tidak terdampak. | `AuthController.php:90,104`, `PasswordResetController.php:52` | perlu diuji | Normalisasi di semua jalur |
| T-08 | Sedang | Email dikirim sinkron (komentar di model menyebut "queued"). SMTP gagal membuat 500 setelah data berubah; juga memberi selisih waktu respons yang membocorkan keberadaan email di lupa password. | `app/Models/User.php` (sendPasswordResetNotification), `AuthController.php:111` | perlu diuji | Queue semua notifikasi |
| T-09 | Rendah | Halaman daftar menjanjikan "Tanpa Verifikasi Email Rumit / Akun langsung aktif", padahal akun baru diblokir sampai verifikasi. | `resources/views/auth/register.blade.php:28-29` | pasti dari kode | Perbaiki copy |
| T-10 | Sedang | Grup admin tidak memakai `verified.new`; admin yang belum verifikasi tetap punya akses penuh. | `routes/web.php:113` | pasti dari kode | Wajibkan verifikasi untuk admin |
| T-11 | Rendah | Registrasi tanpa rate limit; bisa dipakai membuat akun massal dan mengirim email ke alamat orang lain. | `routes/web.php` (POST `/register`) | pasti dari kode | Tambah throttle/captcha |
| T-12 | Sedang | Zona waktu `UTC` tetap: email dan admin menampilkan UTC tanpa label; detail klaim menempel label "WIB" tanpa konversi (selisih 7 jam), sementara halaman kumpul dana mengonversi benar. | `config/app.php:68`, `app/Models/BillClaim.php:205`, `resources/views/pools/show.blade.php:12` | pasti dari kode, tampilan belum diuji | Konversi ke Asia/Jakarta |
| T-13 | Rendah | Metrik "Ditolak" selalu 0: menolak klaim menghapus record, status `rejected` tidak pernah ditulis. | `AdminDashboardController.php:42`, `BillController.php:582` | pasti dari kode | Simpan status rejected atau hapus metrik |
| T-14 | Sedang | Dashboard admin memuat seluruh tagihan beserta relasi lalu memfilter di memori; `getSummary`/status memicu hitungan berulang. Dashboard host juga tanpa pagination. | `AdminDashboardController.php:30`, `DashboardController.php` | pasti dari kode, dampak belum diukur | Query dan agregasi di DB |
| T-15 | Rendah | Admin menetapkan password sendiri: sesi perangkat lain tidak dihapus, tetapi pesan menyatakan dikeluarkan. | `UserManagementController.php:157,165` | pasti dari kode | Samakan dengan ganti password user |
| T-16 | Sedang | Admin mengganti email: token reset alamat lama tidak dihapus, alamat lama tidak diberi tahu, sesi tidak dicabut. Token lama bisa berlaku untuk akun baru yang memakai alamat itu dalam 30 menit. | `UserManagementController.php:60-101` | perlu diuji | Samakan dengan alur user |
| T-17 | Sedang | Tidak ada konfirmasi password admin untuk aksi sensitif (set password, ubah role/email, termasuk terhadap admin lain). | `UserManagementController.php` | pasti dari kode | Re-autentikasi |
| T-18 | Rendah | Pencabutan sesi saat ganti/reset password menghapus tabel `sessions` langsung; dengan driver lain sesi lain tetap hidup. Di alur admin, penghapusan dilewati. | `PasswordController.php:63`, `PasswordResetController.php:108` | pasti dari kode | Gunakan mekanisme yang tidak bergantung driver |
| T-19 | Rendah | Cache-first tanpa versi untuk `/vendor`, ikon, dan semua `.png`/`.svg` (termasuk upload): aset lama bertahan sampai `CACHE_NAME` dinaikkan. | `public/sw.js:51-57` | perlu diuji | Versi/hash aset; kecualikan `/storage` |
| T-20 | Rendah | `APP_NAME=Laravel` dan `APP_LOCALE=en` di contoh: email memakai nama "Laravel", nama bulan, waktu relatif, pagination, dan sebagian validasi berbahasa Inggris. | `.env.example:1,7` | pasti dari kode (bila `.env` mengikuti contoh) | Default `PayMe`, `id`, file bahasa |
| T-21 | Rendah | Checkbox "Ingat saya" tercentang lagi setelah login gagal meski sebelumnya dilepas; registrasi selalu remember. | `resources/views/auth/login.blade.php:75` | pasti dari kode | Default off atau hormati input |
| T-22 | Rendah | Query `q` berbentuk array (`?q[]=x`) diduga menghasilkan 500 di halaman admin. | `AdminDashboardController.php`, `UserManagementController.php` (`(string) $request->query`) | perlu diuji | Validasi tipe |
| T-23 | Rendah | Dokumentasi usang: README menyebut Laravel 12 dan `GEMINI_API_KEY` (yang dipakai NINEROUTER); knowledge base masih menyebut registrasi tanpa verifikasi. | `README.md:14,129`, `agent-knowledge/PROJECT_KNOWLEDGE.md` | pasti | Perbarui |
