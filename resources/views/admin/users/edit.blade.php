@extends('layouts.shell')

@section('title', 'Kelola '.$target->name.' - PayMe')
@section('page_title', 'Kelola Pengguna')
@section('back', route('admin.users.index'))
@section('hide_tabbar', true)

@php
    $isSelf = auth()->id() === $target->id;
    $input = 'touch-target w-full px-3.5 py-2.5 text-xs sm:text-sm bg-white border rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-400 transition-colors';
    $ok = 'border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10';
    $bad = 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20';
    $btn = 'touch-target inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm cursor-pointer transition-colors';
@endphp

@section('content')
<div class="space-y-5 pb-16 max-w-3xl mx-auto">
    @include('admin.partials.nav')

    {{-- Identity --}}
    <div class="card-solid rounded-2xl p-5 flex items-center gap-4">
        <span class="w-14 h-14 shrink-0 rounded-2xl bg-zinc-100 border border-zinc-200 flex items-center justify-center text-xl font-extrabold text-zinc-700">{{ strtoupper(mb_substr($target->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5 flex-wrap">
                <h1 class="text-lg font-extrabold text-zinc-900 tracking-tight truncate">{{ $target->name }}</h1>
                @if ($target->is_active)
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">Aktif</span>
                @else
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200">Nonaktif</span>
                @endif
                @if ($isSelf)
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Anda</span>
                @endif
            </div>
            <p class="text-xs text-zinc-500 truncate">{{ $target->email }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach ([['Tagihan', $target->bills_count], ['Kumpul Dana', $target->pools_count], ['Rekening', $target->banks_count], ['QRIS', $target->qris_count]] as [$l, $v])
            <div class="card-solid rounded-2xl p-3.5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ $l }}</div>
                <div class="text-xl font-extrabold tabular-nums text-zinc-900 mt-0.5">{{ $v }}</div>
            </div>
        @endforeach
    </div>
    <p class="text-[11px] text-zinc-400 -mt-2">
        Terdaftar {{ $target->created_at->translatedFormat('d M Y, H:i') }} · Login terakhir {{ $target->last_login_at?->translatedFormat('d M Y, H:i') ?? 'belum pernah' }}
    </p>

    {{-- Profile --}}
    <form action="{{ route('admin.users.update', $target) }}" method="POST" class="card-solid rounded-2xl p-5 sm:p-6 space-y-4">
        @csrf
        @method('PUT')
        <h2 class="text-sm font-extrabold text-zinc-900">Data Pengguna</h2>

        <div class="space-y-1.5">
            <label for="name" class="block text-xs font-bold text-zinc-700">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name', $target->name) }}" required maxlength="255" class="{{ $input }} @error('name') {{ $bad }} @else {{ $ok }} @enderror">
            @error('name') <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="email" class="block text-xs font-bold text-zinc-700">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $target->email) }}" required maxlength="255" class="{{ $input }} @error('email') {{ $bad }} @else {{ $ok }} @enderror">
            @error('email') <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p> @enderror
            <p class="text-[11px] text-zinc-400">Mengubah email akan mereset status verifikasi dan mengirim email verifikasi ke alamat baru.</p>
        </div>

        <div class="space-y-1.5">
            <label for="phone_number" class="block text-xs font-bold text-zinc-700">Nomor HP</label>
            <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $target->phone_number) }}" maxlength="30" class="{{ $input }} @error('phone_number') {{ $bad }} @else {{ $ok }} @enderror">
            @error('phone_number') <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="roles" class="block text-xs font-bold text-zinc-700">Role</label>
            <select id="roles" name="roles" @disabled($isSelf) class="{{ $input }} {{ $ok }} disabled:bg-zinc-50 disabled:text-zinc-500">
                <option value="{{ \App\Models\User::ROLE_USER }}" @selected((int) old('roles', $target->roles) === \App\Models\User::ROLE_USER)>User</option>
                <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected((int) old('roles', $target->roles) === \App\Models\User::ROLE_ADMIN)>Admin</option>
            </select>
            @if ($isSelf)
                <input type="hidden" name="roles" value="{{ $target->roles }}">
                <p class="text-[11px] text-zinc-400">Anda tidak dapat mengubah role akun sendiri.</p>
            @endif
        </div>

        <button type="submit" class="{{ $btn }} btn-primary w-full sm:w-auto">Simpan Perubahan</button>
    </form>

    {{-- Email verification --}}
    <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-3">
        <h2 class="text-sm font-extrabold text-zinc-900">Verifikasi Email</h2>
        @if ($target->hasVerifiedEmail())
            <p class="text-xs text-emerald-800 font-semibold"><i class="fa-light fa-circle-check mr-1"></i>Terverifikasi pada {{ $target->email_verified_at->translatedFormat('d M Y, H:i') }}</p>
        @else
            <p class="text-xs text-zinc-500">Email belum diverifikasi.</p>
            <div class="flex flex-col sm:flex-row gap-2">
                <form action="{{ route('admin.users.resend_verification', $target) }}" method="POST" class="sm:flex-none">
                    @csrf
                    <button type="submit" class="{{ $btn }} w-full bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700">Kirim Ulang Email Verifikasi</button>
                </form>
                <form action="{{ route('admin.users.verify_email', $target) }}" method="POST" class="sm:flex-none">
                    @csrf
                    <button type="submit" class="{{ $btn }} w-full bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700">Tandai Terverifikasi</button>
                </form>
            </div>
        @endif
    </div>

    {{-- Password --}}
    <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-4">
        <h2 class="text-sm font-extrabold text-zinc-900">Kata Sandi</h2>

        <div class="space-y-2">
            <p class="text-xs text-zinc-500">Kirim tautan atur ulang ke email pengguna. Cara ini yang disarankan karena admin tidak perlu mengetahui kata sandi.</p>
            <form action="{{ route('admin.users.reset_link', $target) }}" method="POST">
                @csrf
                <button type="submit" class="{{ $btn }} w-full sm:w-auto bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700">
                    <i class="fa-light fa-envelope text-xs"></i>Kirim Tautan Reset
                </button>
            </form>
        </div>

        <hr class="border-zinc-100">

        <form action="{{ route('admin.users.password', $target) }}" method="POST" class="space-y-3" data-confirm-submit="Ganti kata sandi {{ $target->name }}? Semua perangkat pengguna akan dikeluarkan.">
            @csrf
            @method('PUT')
            <p class="text-xs text-zinc-500">Atau tetapkan kata sandi baru secara langsung.</p>
            <div class="grid sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="new_password" class="block text-xs font-bold text-zinc-700">Kata Sandi Baru</label>
                    <input type="password" id="new_password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }} @error('password') {{ $bad }} @else {{ $ok }} @enderror">
                    @error('password') <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label for="new_password_confirmation" class="block text-xs font-bold text-zinc-700">Konfirmasi</label>
                    <input type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }} {{ $ok }}">
                </div>
            </div>
            <button type="submit" class="{{ $btn }} w-full sm:w-auto bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700">Ganti Kata Sandi</button>
        </form>
    </div>

    {{-- Danger zone --}}
    <div class="card-solid rounded-2xl p-5 sm:p-6 space-y-3 border-rose-200/70">
        <h2 class="text-sm font-extrabold text-zinc-900">Status Akun</h2>
        @if ($isSelf)
            <p class="text-xs text-zinc-500">Anda tidak dapat menonaktifkan akun Anda sendiri.</p>
        @else
            <p class="text-xs text-zinc-500">
                @if ($target->is_active)
                    Akun nonaktif tidak bisa masuk dan semua sesi login yang sedang aktif langsung dikeluarkan. Data tidak dihapus.
                @else
                    Akun ini sedang dinonaktifkan. Aktifkan kembali agar pengguna bisa masuk.
                @endif
            </p>
            <form action="{{ route('admin.users.toggle_active', $target) }}" method="POST" data-confirm-submit="{{ $target->is_active ? 'Nonaktifkan akun '.$target->name.'? Semua sesi login akan dikeluarkan.' : 'Aktifkan kembali akun '.$target->name.'?' }}" data-danger="{{ $target->is_active ? '1' : '' }}">
                @csrf
                <button type="submit" class="{{ $btn }} w-full sm:w-auto {{ $target->is_active ? 'bg-rose-600 hover:bg-rose-700 text-white border border-rose-700' : 'btn-primary' }}">
                    <i class="fa-light {{ $target->is_active ? 'fa-user-slash' : 'fa-user-check' }} text-xs"></i>
                    {{ $target->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('form[data-confirm-submit]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed) return;
            e.preventDefault();
            window.PayUI.confirm({
                title: 'Konfirmasi',
                message: form.dataset.confirmSubmit,
                okText: 'Lanjutkan',
                cancelText: 'Batal',
                danger: !!form.dataset.danger,
                onOk: function () { form.dataset.confirmed = '1'; form.submit(); },
            });
        });
    });
</script>
@endpush
