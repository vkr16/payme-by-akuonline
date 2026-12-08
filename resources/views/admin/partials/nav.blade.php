{{-- Admin section tabs --}}
<nav class="flex items-center gap-1.5 overflow-x-auto" aria-label="Navigasi admin">
    @foreach ([
        ['admin.dashboard', 'Ringkasan', 'fa-chart-line', 'admin.dashboard'],
        ['admin.users.index', 'Pengguna', 'fa-users', 'admin.users.*'],
    ] as [$route, $label, $icon, $match])
        <a href="{{ route($route) }}" class="touch-target shrink-0 inline-flex items-center gap-2 px-4 rounded-xl text-xs sm:text-sm font-semibold border transition-colors {{ request()->routeIs($match) ? 'bg-emerald-800 text-white border-emerald-900' : 'bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50' }}">
            <i class="fa-light {{ $icon }} text-xs"></i>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
