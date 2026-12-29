@extends('layouts.shell')

@section('title', 'Manajemen Pengguna - PayMe')
@section('page_title', 'Pengguna')

@section('content')
<div class="space-y-5 pb-16">
    @include('admin.partials.nav')

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([['Total', $totals['all'], 'text-zinc-900'], ['Aktif', $totals['active'], 'text-emerald-800'], ['Nonaktif', $totals['inactive'], 'text-rose-700'], ['Admin', $totals['admins'], 'text-amber-700']] as [$label, $value, $color])
            <div class="card-solid rounded-2xl p-4">
                <div class="text-xs font-bold text-zinc-500">{{ $label }}</div>
                <div class="text-2xl font-extrabold tabular-nums mt-1 {{ $color }}">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="card-solid rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1 flex items-center">
            <span class="absolute left-3.5 text-zinc-400 pointer-events-none text-xs"><i class="fa-light fa-magnifying-glass"></i></span>
            <input type="search" name="q" aria-label="Cari pengguna" value="{{ $search }}" placeholder="Cari nama, email, atau nomor HP" class="touch-target w-full pl-9 pr-3 py-2.5 text-xs sm:text-sm bg-white border border-zinc-300 focus:border-emerald-700 focus:ring-emerald-700/10 rounded-xl focus:outline-none focus:ring-2 text-zinc-900 placeholder:text-zinc-500">
        </div>
        <select name="role" aria-label="Role" class="touch-target px-3 py-2.5 text-xs sm:text-sm bg-white border border-zinc-300 rounded-xl text-zinc-700 focus:outline-none focus:border-emerald-700">
            <option value="">Semua role</option>
            <option value="1" @selected($role === '1')>Admin</option>
            <option value="2" @selected($role === '2')>User</option>
        </select>
        <select name="status" aria-label="Status" class="touch-target px-3 py-2.5 text-xs sm:text-sm bg-white border border-zinc-300 rounded-xl text-zinc-700 focus:outline-none focus:border-emerald-700">
            <option value="">Semua status</option>
            <option value="active" @selected($status === 'active')>Aktif</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="touch-target px-5 rounded-xl btn-primary font-semibold text-xs sm:text-sm cursor-pointer">Terapkan</button>
    </form>

    {{-- List --}}
    <div class="card-solid rounded-2xl overflow-hidden">
        <ul class="divide-y divide-zinc-100">
            @forelse ($users as $u)
                <li>
                    <a href="{{ route('admin.users.edit', $u) }}" class="flex items-center gap-3 px-4 py-3.5 hover:bg-zinc-50/70 transition-colors">
                        <span class="w-10 h-10 shrink-0 rounded-full bg-zinc-100 border border-zinc-200 flex items-center justify-center text-sm font-bold text-zinc-700">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        <span class="flex-1 min-w-0">
                            <span class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-sm text-zinc-900 truncate">{{ $u->name }}</span>
                                @if ($u->isAdmin())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200"><i class="fa-solid fa-crown text-xs"></i>Admin</span>
                                @endif
                                @unless ($u->is_active)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200">Nonaktif</span>
                                @endunless
                                @unless ($u->hasVerifiedEmail())
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">Belum verifikasi</span>
                                @endunless
                            </span>
                            <span class="block text-xs text-zinc-500 truncate mt-0.5">{{ $u->email }}</span>
                            <span class="block text-xs text-zinc-500 mt-0.5">
                                {{ $u->bills_count }} bill · {{ $u->pools_count }} pool · Login terakhir: {{ $u->last_login_at?->diffForHumans() ?? 'belum pernah' }}
                            </span>
                        </span>
                        <i class="fa-light fa-chevron-right text-xs text-zinc-300 shrink-0"></i>
                    </a>
                </li>
            @empty
                <li class="py-10 text-center text-zinc-500 text-sm">
                    <i class="fa-light fa-users text-3xl mb-2 block"></i>
                    Tidak ada pengguna yang cocok.
                </li>
            @endforelse
        </ul>
    </div>

    @if ($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif
</div>
@endsection
