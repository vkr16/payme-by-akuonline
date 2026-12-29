{{-- Leaderboard: hosts who front (talangi) the most --}}
@php
    $tabs = ['amount' => 'Total Ditalangi', 'count' => 'Jumlah Tagihan', 'collected' => 'Dana Terkumpul'];
@endphp
<div class="card-solid rounded-2xl overflow-hidden">
    <div class="p-5 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                <i class="fa-light fa-trophy text-sm"></i>
            </div>
            <div>
                <h2 class="font-bold text-zinc-900 text-sm sm:text-base">Top Penalang</h2>
                <p class="text-xs text-zinc-500">Pengguna yang paling banyak menalangi tagihan patungan</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['top' => $key, 'page' => null]) }}" class="shrink-0 min-h-11 inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold border transition-colors {{ $topSort === $key ? 'bg-emerald-800 text-white border-emerald-900' : 'bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <p class="sm:hidden px-5 pt-3 text-xs text-zinc-500">Geser tabel ke samping untuk melihat kolom lain.</p>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-zinc-50 text-zinc-500 uppercase tracking-wider font-semibold border-b border-zinc-100">
                <tr>
                    <th class="py-3 px-4 w-10">#</th>
                    <th class="py-3 px-4">Pengguna</th>
                    <th class="py-3 px-4 text-right">Total Ditalangi</th>
                    <th class="py-3 px-4 text-right">Dana Terkumpul</th>
                    <th class="py-3 px-4 text-right">Tagihan</th>
                    <th class="py-3 px-4 text-right">Lunas</th>
                    <th class="py-3 px-4">Tagihan Terakhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($topUsers as $i => $row)
                    <tr class="hover:bg-zinc-50/70 transition-colors">
                        <td class="py-3.5 px-4 font-extrabold {{ $i < 3 ? 'text-amber-700' : 'text-zinc-500' }}">{{ $i + 1 }}</td>
                        <td class="py-3.5 px-4">
                            <a href="{{ route('admin.users.edit', $row->user) }}" class="font-bold text-zinc-900 hover:text-emerald-800">{{ $row->user->name }}</a>
                            <div class="text-xs text-zinc-500">{{ $row->user->email }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-right tabular-nums font-bold text-zinc-900">Rp {{ number_format($row->total_fronted, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 text-right tabular-nums text-emerald-800 font-semibold">Rp {{ number_format($row->total_collected, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 text-right tabular-nums text-zinc-700 font-semibold">{{ $row->bills_count }}</td>
                        <td class="py-3.5 px-4 text-right tabular-nums text-zinc-700">{{ $row->settled_count }}</td>
                        <td class="py-3.5 px-4 text-zinc-500 whitespace-nowrap">{{ $row->last_bill_at?->translatedFormat('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-zinc-500">Belum ada data tagihan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
