# Daftar layar per fitur

Sumber desain: canvas "PayMe Mockup Bank Digital". Satu halaman canvas per fitur. Nomor yang sama berarti layar yang sama di ponsel dan desktop.

## 01 Beranda

Rute: `/dashboard`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 01.1 | Beranda | `FinalBeranda.dc.html` | `FinalDeskBeranda.dc.html` |
| 01.2 | Beranda pengguna baru | `FinalBerandaKosong.dc.html` | `FinalDeskBerandaKosong.dc.html` |
| 01.3 | Beranda: notifikasi berhasil | `FinalBerandaToast.dc.html` | `FinalDeskBerandaToast.dc.html` |
| 01.4 | Beranda: email belum diverifikasi | `FinalBerandaVerifikasi.dc.html` | `FinalDeskBerandaVerifikasi.dc.html` |

## 02 Buat patungan

Rute: `/bills/create`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 02.1 | Upload struk | `FinalBuatUpload.dc.html` | `FinalDeskBuatUpload.dc.html` |
| 02.2 | AI sedang membaca struk | `FinalBuatMembaca.dc.html` | `FinalDeskBuatMembaca.dc.html` |
| 02.3 | AI gagal membaca struk | `FinalBuatGagal.dc.html` | `FinalDeskBuatGagal.dc.html` |
| 02.4 | Periksa menu dan biaya | `FinalBuat.dc.html` | `FinalDeskBuat.dc.html` |
| 02.5 | Kesalahan isian form | `FinalBuatError.dc.html` | `FinalDeskBuatError.dc.html` |
| 02.6 | Metode pembayaran | `FinalBuatBayar.dc.html` | `FinalDeskBuatBayar.dc.html` |
| 02.7 | Unggah QRIS baru | `FinalBuatQrisUnggah.dc.html` | `FinalDeskBuatQrisUnggah.dc.html` |
| 02.8 | QRIS baru terbaca | `FinalBuatQrisTerbaca.dc.html` | `FinalDeskBuatQrisTerbaca.dc.html` |
| 02.9 | QRIS baru tidak terbaca | `FinalBuatQrisGagal.dc.html` | `FinalDeskBuatQrisGagal.dc.html` |
| 02.10 | Dialog: cek ulang | `FinalDialogCekUlang.dc.html` | `FinalDeskDialogCekUlang.dc.html` |

## 03 Bayar patungan (peserta)

Rute: `/b/{slug}`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 03.1 | Pilih pesanan | `FinalBayar.dc.html` | `FinalDeskBayar.dc.html` |
| 03.2 | Siapa yang pesan | `FinalSheetItem.dc.html` | `FinalDeskItem.dc.html` |
| 03.3 | Nota asli | `FinalNotaAsli.dc.html` | `FinalDeskNotaAsli.dc.html` |
| 03.4 | QR pembayaran | `FinalSheetQr.dc.html` | `FinalDeskQr.dc.html` |
| 03.5 | Kirim klaim | `FinalSheetKlaim.dc.html` | `FinalDeskKlaim.dc.html` |
| 03.6 | Link tidak ditemukan | `FinalTidakDitemukan.dc.html` | `FinalDeskTidakDitemukan.dc.html` |
| 03.7 | Bayar lewat transfer | `FinalTransfer.dc.html` | `FinalDeskTransfer.dc.html` |
| 03.8 | Klaim terkirim | `FinalKlaimTerkirim.dc.html` | `FinalDeskKlaimTerkirim.dc.html` |
| 03.9 | Tagihan sudah lunas | `FinalBayarLunas.dc.html` | `FinalDeskBayarLunas.dc.html` |
| 03.10 | Peringatan nama tidak dikenali | `FinalKlaimNama.dc.html` | `FinalDeskKlaimNama.dc.html` |
| 03.11 | Bayar tunai | `FinalBayarTunai.dc.html` | `FinalDeskBayarTunai.dc.html` |
| 03.12 | Klaim: transfer, nominal bebas | `FinalKlaimTransfer.dc.html` | `FinalDeskKlaimTransfer.dc.html` |
| 03.13 | Klaim: tunai | `FinalKlaimTunai.dc.html` | `FinalDeskKlaimTunai.dc.html` |

## 04 Kelola patungan (host)

Rute: `/b/{slug}`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 04.1 | Halaman host | `FinalPatungan.dc.html` | `FinalDeskPatungan.dc.html` |
| 04.2 | Catat pembayaran | `FinalSheetCatat.dc.html` | `FinalDeskCatat.dc.html` |
| 04.3 | Dialog: konfirmasi semua | `FinalDialogKonfirmasiSemua.dc.html` | `FinalDeskDialogKonfirmasiSemua.dc.html` |
| 04.4 | Rincian, menunggu | `FinalSheetDetail.dc.html` | `FinalDeskDetail.dc.html` |
| 04.5 | Dialog: konfirmasi | `FinalDialogKonfirmasi.dc.html` | `FinalDeskDialogKonfirmasi.dc.html` |
| 04.6 | Dialog: tolak | `FinalDialogTolak.dc.html` | `FinalDeskDialogTolak.dc.html` |
| 04.7 | Rincian, lunas | `FinalSheetDetailLunas.dc.html` | `FinalDeskSheetDetailLunas.dc.html` |
| 04.8 | Dialog: batalkan | `FinalDialogBatalkan.dc.html` | `FinalDeskDialogBatalkan.dc.html` |
| 04.9 | Rincian, data panjang | `FinalSheetDetailBesar.dc.html` | `FinalDeskSheetDetailBesar.dc.html` |
| 04.10 | Dialog: tolak, data panjang | `FinalDialogTolakBesar.dc.html` | `FinalDeskDialogTolakBesar.dc.html` |
| 04.11 | Dialog: hapus patungan | `FinalDialogHapus.dc.html` | `FinalDeskDialogHapus.dc.html` |
| 04.12 | Daftar patungan | `FinalPatunganDaftar.dc.html` | `FinalDeskPatunganDaftar.dc.html` |
| 04.13 | Daftar patungan kosong | `FinalPatunganDaftarKosong.dc.html` | `FinalDeskPatunganDaftarKosong.dc.html` |
| 04.14 | Pilih rentang tanggal (juga dipakai 05.14) | `FinalDaftarTanggal.dc.html` | `FinalDeskDaftarTanggal.dc.html` |
| 04.15 | Halaman host lunas, ajakan kopi | `FinalPatunganKopi.dc.html` | `FinalDeskPatunganKopi.dc.html` |
| 04.16 | Dialog: ubah judul | `FinalUbahJudul.dc.html` | `FinalDeskUbahJudul.dc.html` |

## 05 Kumpul dana

Rute: `/pools/create, /p/{slug}`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 05.1 | Buat kumpul dana: info dan nominal | `FinalKumpulBuat.dc.html` | `FinalDeskKumpulBuat.dc.html` |
| 05.2 | Buat kumpul dana: target dan cara bayar | `FinalKumpulBuatBayar.dc.html` | — |
| 05.3 | Halaman peserta | `FinalKumpul.dc.html` | `FinalDeskKumpul.dc.html` |
| 05.4 | Nominal lainnya | `FinalKumpulNominal.dc.html` | `FinalDeskKumpulNominal.dc.html` |
| 05.5 | Data pembayar | `FinalKumpulData.dc.html` | `FinalDeskKumpulData.dc.html` |
| 05.6 | QR pembayaran | `FinalKumpulQr.dc.html` | `FinalDeskKumpulQr.dc.html` |
| 05.7 | Terima kasih | `FinalKumpulTerima.dc.html` | `FinalDeskKumpulTerima.dc.html` |
| 05.8 | Halaman host | `FinalKumpulHost.dc.html` | `FinalDeskKumpulHost.dc.html` |
| 05.9 | Dialog: konfirmasi sekaligus | `FinalKumpulDialogKonfirmasi.dc.html` | `FinalDeskKumpulDialogKonfirmasi.dc.html` |
| 05.10 | Dialog: batalkan konfirmasi | `FinalKumpulDialogBatalkan.dc.html` | `FinalDeskKumpulDialogBatalkan.dc.html` |
| 05.11 | Dialog: tutup kumpul dana | `FinalKumpulDialogTutup.dc.html` | `FinalDeskKumpulDialogTutup.dc.html` |
| 05.12 | Dialog: hapus kumpul dana | `FinalKumpulDialogHapus.dc.html` | `FinalDeskKumpulDialogHapus.dc.html` |
| 05.13 | Sudah ditutup | `FinalKumpulDitutup.dc.html` | `FinalDeskKumpulDitutup.dc.html` |
| 05.14 | Daftar kumpul dana | `FinalKumpulDaftar.dc.html` | `FinalDeskKumpulDaftar.dc.html` |
| 05.15 | Daftar kumpul dana kosong | `FinalKumpulDaftarKosong.dc.html` | `FinalDeskKumpulDaftarKosong.dc.html` |
| 05.16 | Target tercapai, ajakan kopi | `FinalKumpulKopi.dc.html` | `FinalDeskKumpulKopi.dc.html` |
| 05.17 | Peringatan nama tidak dikenali | `FinalKumpulNama.dc.html` | `FinalDeskKumpulNama.dc.html` |
| 05.18 | Dialog: ubah judul | `FinalKumpulUbahJudul.dc.html` | `FinalDeskKumpulUbahJudul.dc.html` |

## 06 Rekening

Rute: `/payment-methods`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 06.1 | Daftar QRIS dan rekening | `FinalRekening.dc.html` | `FinalDeskRekening.dc.html` |
| 06.2 | Keadaan kosong | `FinalRekKosong.dc.html` | `FinalDeskRekKosong.dc.html` |
| 06.3 | Tambah QRIS | `FinalRekQrisTambah.dc.html` | `FinalDeskRekQrisTambah.dc.html` |
| 06.4 | Gambar QRIS tidak terbaca | `FinalRekQrisGagal.dc.html` | `FinalDeskRekQrisGagal.dc.html` |
| 06.5 | Lihat QR | `FinalRekQrisLihat.dc.html` | `FinalDeskRekQrisLihat.dc.html` |
| 06.6 | Tambah rekening | `FinalRekBankTambah.dc.html` | `FinalDeskRekBankTambah.dc.html` |
| 06.7 | Ubah rekening | `FinalRekBankUbah.dc.html` | `FinalDeskRekBankUbah.dc.html` |
| 06.8 | Dialog: hapus rekening | `FinalRekDialogHapus.dc.html` | `FinalDeskRekDialogHapus.dc.html` |
| 06.9 | Dua QRIS tersimpan | `FinalRekDuaQris.dc.html` | `FinalDeskRekDuaQris.dc.html` |
| 06.10 | Dialog: hapus QRIS | `FinalRekHapusQris.dc.html` | `FinalDeskRekHapusQris.dc.html` |

## 07 QR Instant

Rute: `/qr-instant`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 07.1 | Isi nominal | `FinalQrNominal.dc.html` | `FinalDeskQrNominal.dc.html` |
| 07.2 | Hasil QR | `FinalQrHasil.dc.html` | `FinalDeskQrHasil.dc.html` |
| 07.3 | Layar penuh untuk pembayar | `FinalQrPenuh.dc.html` | `FinalDeskQrPenuh.dc.html` |
| 07.4 | Belum punya QRIS | `FinalQrBelum.dc.html` | `FinalDeskQrBelum.dc.html` |
| 07.5 | Kartu QR hasil unduhan | `FinalQrKartu.dc.html` | sama |

## 08 Akun

Rute: `/account`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 08.1 | Profil | `FinalAkun.dc.html` | `FinalDeskAkun.dc.html` |
| 08.2 | Ubah nama | `FinalAkunNama.dc.html` | `FinalDeskAkunNama.dc.html` |
| 08.3 | Ubah email | `FinalAkunEmail.dc.html` | `FinalDeskAkunEmail.dc.html` |
| 08.4 | Ubah kata sandi | `FinalAkunSandi.dc.html` | `FinalDeskAkunSandi.dc.html` |
| 08.5 | Dialog: keluar | `FinalAkunKeluar.dc.html` | `FinalDeskAkunKeluar.dc.html` |
| 08.6 | Dialog: hapus akun | `FinalAkunHapus.dc.html` | `FinalDeskAkunHapus.dc.html` |
| 08.7 | Hapus akun: cek email | `FinalAkunHapusEmail.dc.html` | `FinalDeskAkunHapusEmail.dc.html` |
| 08.8 | Konfirmasi dari email | `FinalAkunHapusKonfirmasi.dc.html` | `FinalDeskAkunHapusKonfirmasi.dc.html` |
| 08.9 | Akun sudah dihapus | `FinalAkunDihapus.dc.html` | `FinalDeskAkunDihapus.dc.html` |
| 08.10 | Traktir Kopi Mas Dev | `FinalTraktirKopi.dc.html` | `FinalDeskTraktirKopi.dc.html` |
| 08.11 | Email: konfirmasi hapus akun | `FinalEmailHapusAkun.dc.html` | `FinalDeskEmailHapusAkun.dc.html` |
| 08.12 | Akun: email belum diverifikasi | `FinalAkunVerifikasi.dc.html` | `FinalDeskAkunVerifikasi.dc.html` |
| 08.13 | Email: alamat email diubah | `FinalEmailGantiEmail.dc.html` | `FinalDeskEmailGantiEmail.dc.html` |
| 08.14 | Email: kata sandi diubah | `FinalEmailGantiSandi.dc.html` | `FinalDeskEmailGantiSandi.dc.html` |

## 09 Masuk dan daftar

Rute: `/, /login, /register, /forgot-password`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 09.2 | Masuk | `FinalLogin.dc.html` | `FinalDeskLogin.dc.html` |
| 09.3 | Daftar | `FinalDaftar.dc.html` | `FinalDeskDaftar.dc.html` |
| 09.4 | Lupa kata sandi | `FinalLupa.dc.html` | `FinalDeskLupa.dc.html` |
| 09.5 | Reset kata sandi | `FinalReset.dc.html` | `FinalDeskReset.dc.html` |
| 09.6 | Verifikasi email | `FinalVerifikasi.dc.html` | `FinalDeskVerifikasi.dc.html` |
| 09.7 | Email: verifikasi akun | `FinalEmailVerifikasiAkun.dc.html` | `FinalDeskEmailVerifikasiAkun.dc.html` |
| 09.8 | Email: atur ulang kata sandi | `FinalEmailReset.dc.html` | `FinalDeskEmailReset.dc.html` |
| 09.9 | Sedang offline | `FinalOffline.dc.html` | `FinalDeskOffline.dc.html` |
| 09.10 | Terjadi kesalahan | `FinalGalat.dc.html` | `FinalDeskGalat.dc.html` |

## 10 Admin

Rute: `/admin`

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 10.1 | Dashboard admin | `FinalAdmin.dc.html` | `FinalDeskAdmin.dc.html` |
| 10.2 | Daftar pengguna | `FinalAdminPengguna.dc.html` | `FinalDeskAdminPengguna.dc.html` |
| 10.3 | Ubah pengguna | `FinalAdminUbah.dc.html` | `FinalDeskAdminUbah.dc.html` |
| 10.4 | Dialog: nonaktifkan akun | `FinalAdminDialog.dc.html` | `FinalDeskAdminDialog.dc.html` |

## 11 Logo

Dipakai: konsep C. File SVG ada di `assets/logo/`.

## 12 Halaman depan (pengganti 09.1)

| No | Layar | Ponsel | Desktop |
|---|---|---|---|
| 12.1 | Landing per fitur | `FinalSitusLanding.dc.html` | `FinalDeskSitusLanding.dc.html` |
| 12.2 | FAQ | `FinalSitusFaq.dc.html` | `FinalDeskSitusFaq.dc.html` |
| 12.3 | Tentang | `FinalSitusTentang.dc.html` | `FinalDeskSitusTentang.dc.html` |
| 12.4 | Kebijakan Privasi (draf) | `FinalSitusPrivasi.dc.html` | `FinalDeskSitusPrivasi.dc.html` |
| 12.5 | Syarat Layanan (draf) | `FinalSitusSyarat.dc.html` | `FinalDeskSitusSyarat.dc.html` |
