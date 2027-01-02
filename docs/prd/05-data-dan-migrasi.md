# 05. Data dan migrasi

**Diputuskan:** aplikasi baru adalah **project Laravel baru** yang memakai **database MySQL yang sama** dengan aplikasi lama. Data tidak dipindahkan.

## Cara yang dipakai

1. **Salin semua 16 file migrasi lama** dari `database/migrations/` ke project baru, **nama filenya persis sama**. Laravel mengenali migrasi dari nama file di tabel `migrations`, jadi di database lama file-file ini dianggap sudah jalan dan dilewati. Di database kosong (lokal, test) file-file ini membangun struktur yang sama.
2. **Satu file dibersihkan isinya:** `2026_09_25_102113_add_bill_and_tip_amount_to_bill_claims_table.php` memakai model `BillClaim` untuk mengisi data lama. Hapus bagian pengisian data itu (di database lama sudah jalan), sisakan penambahan dan penghapusan kolomnya. Nama file tidak berubah.
3. **Fitur baru lewat file migrasi tambahan**, bertanggal setelah yang lama. File lama tidak disunting lagi.

Schema dump (`php artisan schema:dump`) tidak dipakai: menyalin migrasi lebih mudah diperiksa dan dicocokkan.

## Aturan migrasi tambahan

- Hanya **menambah** tabel, kolom, atau indeks. Tidak mengubah tipe, mengganti nama, atau menghapus yang lama.
- Kolom baru `nullable` atau punya nilai default, supaya baris lama tetap sah dan aplikasi lama masih bisa dijalankan kalau harus kembali.
- Nama tabel dan kolom lama dipakai apa adanya di model baru.

## Kebutuhan skema yang sudah diketahui

| Fitur | Perubahan |
|---|---|
| Catat pembayaran oleh host (label "Dicatat host") | Usulan: kolom `recorded_by_host` boolean, default `false`, di `bill_claims` |
| Email lewat antrean (lihat 03) | Tabel baru `jobs`, `job_batches`, `failed_jobs`, dan worker yang jalan. Database lama belum punya tabelnya menurut file migrasi |
| Ubah judul | Tidak ada |
| Hapus akun lewat link email | Tidak ada bila memakai signed URL; sekali pakai dijamin karena akunnya sudah terhapus |

Fitur baru lain diperiksa lagi saat dikerjakan.

## Sebelum menyentuh database yang sedang jalan

1. Backup database dan folder `storage/app/public`.
2. Pulihkan backup ke database salinan, lalu arahkan project baru ke sana.
3. Bandingkan struktur salinan (`mysqldump --no-data`) dengan hasil `php artisan migrate` di database kosong. Perbedaan (misalnya kolom yang ditambah manual) diselesaikan dulu.
4. `php artisan migrate:status`: 16 migrasi lama harus berstatus sudah jalan.
5. `php artisan migrate --pretend`: SQL yang muncul hanya boleh menambah.
6. Jalankan `php artisan migrate`, lalu uji login akun lama dan buka link `/b/{slug}` dan `/p/{slug}` lama.

**Dilarang** pada database ini: `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`. Test otomatis memakai database sendiri, bukan salinan maupun yang asli.

## Di luar database

- `APP_KEY` disamakan dengan aplikasi lama.
- Folder `storage/app/public` dipindahkan ke project baru (gambar QRIS dan struk; database hanya menyimpan path).
- `slug` dan rute `/b/{slug}`, `/p/{slug}` dipertahankan.
- Aturan baru (harga minimal Rp 1, wajib satu tujuan pembayaran) hanya berlaku untuk data baru; data lama yang melanggarnya tetap bisa dibuka.
- Kedua aplikasi tidak dijalankan bersamaan ke database asli saat rilis: matikan yang lama, migrasi, lalu nyalakan yang baru.

## Syarat rilis: data lama terbukti utuh

Aplikasi baru **tidak boleh dirilis** sebelum semua butir ini lulus pada salinan data asli terbaru.

- [ ] Jumlah baris setiap tabel sebelum dan sesudah `migrate` sama persis.
- [ ] Nilai kolom lama tidak berubah: bandingkan dump data (`mysqldump --no-create-info`, hanya kolom lama) atau checksum per tabel, sebelum dan sesudah.
- [ ] Total uang sama: jumlah `bill_claims.amount` dan `pool_contributions.amount` per status.
- [ ] Setiap `slug` patungan dan kumpul dana lama membuka halaman (respons 200), diperiksa otomatis untuk semuanya.
- [ ] Untuk sampel tagihan di aplikasi lama dan baru: total per orang, sisa, dan status klaim sama. Perbedaan yang disengaja karena perbaikan bug dicatat satu per satu.
- [ ] Setiap path gambar QRIS dan struk di database punya filenya di `storage/app/public`.
- [ ] Akun lama bisa login dengan kata sandi lama, termasuk satu akun admin.
- [ ] Rollback dicoba: aplikasi lama tetap jalan pada database yang sudah dimigrasi.

Saat rilis: matikan aplikasi lama, backup lagi, migrasi, ulangi pemeriksaan jumlah baris dan total, baru nyalakan aplikasi baru. Kalau ada yang tidak cocok, kembalikan dari backup.
