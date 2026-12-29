@extends('layouts.app')

@section('title', 'Privasi - PayMe')
@section('meta_description', 'Data apa yang disimpan PayMe, siapa yang bisa melihatnya, dan cara menghapusnya.')

@section('content')
<article class="max-w-2xl mx-auto card-solid rounded-2xl p-5 sm:p-8 space-y-6 text-sm text-zinc-700 leading-relaxed">
    <h1 class="text-2xl font-extrabold text-zinc-900 tracking-tight">Privasi</h1>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-zinc-900">Data yang disimpan</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li>Akun: nama, email, nomor HP kalau diisi, dan kata sandi dalam bentuk hash.</li>
            <li>Penerimaan pembayaran: rekening bank, e-wallet, dan QRIS yang kamu simpan.</li>
            <li>Patungan dan kumpul dana: item, nominal, foto struk, serta nama dan alias orang yang membayar.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-zinc-900">Layanan luar yang menerima data</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li>Foto struk yang dipindai dikirim ke layanan AI untuk dibaca.</li>
            <li>Nama pembayar bisa dikirim ke layanan AI yang sama untuk mengecek apakah mirip nama asli.</li>
            <li>Huruf halaman dimuat dari Google Fonts.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-zinc-900">Siapa yang bisa melihat</h2>
        <p>Siapa pun yang punya tautan patungan atau kumpul dana bisa membuka halamannya. Nama pembayar hanya terlihat oleh pembuat patungan, sedangkan alias terlihat oleh semua yang membuka tautan. Administrator PayMe bisa melihat data akun dan tagihan.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-zinc-900">Menghapus data</h2>
        <p>Pembuat bisa menghapus patungan, kumpul dana, rekening, dan QRIS miliknya kapan saja. Penghapusan akun belum tersedia di aplikasi, jadi hubungi pengelola PayMe (AkuOnline).</p>
    </section>
</article>
@endsection
