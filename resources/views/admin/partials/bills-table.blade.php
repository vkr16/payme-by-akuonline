{{-- All bills of all users, filterable --}}
@php
    $field = 'touch-target w-full px-3 py-2.5 text-xs bg-white border border-zinc-300 rounded-xl text-zinc-700 focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/10';
    $hasFilter = $filters['user'] || $filters['q'] !== '' || $filters['status'] !== '' || $filters['from'] || $filters['to'] || $filters['min'] !== null || $filters['max'] !== null || $filters['sort'] !== 'newest';
    $statusUi = [
        'settled' => ['Lunas', 'bg-emerald-50 text-emerald-800 border-emerald-200', 'fa-check'],
        'pending' => ['Menunggu Konfirmasi', 'bg-amber-50 text-amber-800 border-amber-200', 'fa-hourglass-half'],
        'ongoing' => ['Berjalan', 'bg-sky-50 text-sky-800 border-sky-200', 'fa-clock'],
    ];
@endphp
<div class="card-solid rounded-2xl overflow-hidden" id="semua-tagihan">
    <div class="p-5 border-b border-zinc-100 space-y-4">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-800 flex items-center justify-center">
                <i class="fa-light fa-receipt text-sm"></i>
            </div>
            <div>
                <h2 class="font-bold text-zinc-900 text-sm sm:text-base">Semua Tagihan</h2>
                <p class="text-xs text-zinc-500">Seluruh tagihan dari semua pengguna, bisa difilter</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}#semua-tagihan" class="space-y-3">
            <input type="hidden" name="top" value="{{ $topSort }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <input type="search" name="q" aria-label="Cari judul atau kode tagihan" value="{{ $filters['q'] }}" placeholder="Cari judul / kode tagihan" class="{{ $field }}">
                <select name="user" aria-label="Pengguna" class="{{ $field }}">
                    <option value="">Semua pengguna</option>
                    @foreach ($hostOptions as $h)
                        <option value="{{ $h->id }}" @selected($filters['user'] === $h->id)>{{ $h->name }} ({{ $h->email }})</option>
                    @endforeach
                </select>
                <select name="status" aria-label="Status" class="{{ $field }}">
                    <option value="">Semua status</option>
                    <option value="settled" @selected($filters['status'] === 'settled')>Lunas</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Menunggu konfirmasi</option>
                    <option value="ongoing" @selected($filters['status'] === 'ongoing')>Berjalan</option>
                </select>
                <select name="sort" aria-label="Urutkan" class="{{ $field }}">
                    <option value="newest" @selected($filters['sort'] === 'newest')>Terbaru</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Nominal terbesar</option>
                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Nominal terkecil</option>
                </select>
                <label class="flex items-center gap-2 text-xs font-semibold text-zinc-500">Dari
                    <input type="date" name="from" value="{{ $filters['from']?->format('Y-m-d') }}" class="{{ $field }}">
                </label>
                <label class="flex items-center gap-2 text-xs font-semibold text-zinc-500">Sampai
                    <input type="date" name="to" value="{{ $filters['to']?->format('Y-m-d') }}" class="{{ $field }}">
                </label>
                <input type="number" min="0" name="min" aria-label="Nominal minimum" value="{{ $filters['min'] }}" placeholder="Nominal min (Rp)" class="{{ $field }}">
                <input type="number" min="0" name="max" aria-label="Nominal maksimum" value="{{ $filters['max'] }}" placeholder="Nominal maks (Rp)" class="{{ $field }}">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="touch-target px-5 rounded-xl btn-primary font-semibold text-xs cursor-pointer">Terapkan Filter</button>
                @if ($hasFilter)
                    <a href="{{ route('admin.dashboard', ['top' => $topSort]) }}#semua-tagihan" class="touch-target inline-flex items-center px-4 rounded-xl bg-zinc-100 hover:bg-zinc-200/80 text-zinc-700 border border-zinc-200 font-semibold text-xs">Reset</a>
                @endif
                <span class="ml-auto text-xs text-zinc-500 text-right">
                    <strong class="text-zinc-800">{{ number_format($filteredCount, 0, ',', '.') }}</strong> tagihan ·
                    total <strong class="text-zinc-800 tabular-nums">Rp {{ number_format($filteredTotal, 0, ',', '.') }}</strong>
                </span>
            </div>
        </form>
    </div>

    <p class="sm:hidden px-5 pt-3 text-xs text-zinc-500">Geser tabel ke samping untuk melihat kolom lain.</p>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-zinc-50 text-zinc-500 uppercase tracking-wider font-semibold border-b border-zinc-100">
                <tr>
                    <th class="py-3 px-4">Tagihan</th>
                    <th class="py-3 px-4">Penalang</th>
                    <th class="py-3 px-4 text-right">Nominal</th>
                    <th class="py-3 px-4 text-right">Terkumpul</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4">Dibuat</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($bills as $bill)
                    @php [$sLabel, $sClass, $sIcon] = $statusUi[$billStatuses[$bill->id]]; @endphp
                    <tr class="hover:bg-zinc-50/70 transition-colors">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-zinc-900 text-sm">{{ $bill->title }}</div>
                            <div class="text-xs text-zinc-500 font-mono mt-0.5">#{{ $bill->slug }} &bull; {{ $bill->items->count() }} item</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if ($bill->user)
                                <a href="{{ route('admin.users.edit', $bill->user) }}" class="font-medium text-zinc-800 hover:text-emerald-800">{{ $bill->user->name }}</a>
                                <div class="text-xs text-zinc-500">{{ $bill->user->email }}</div>
                            @else
                                <span class="text-zinc-500">User #{{ $bill->user_id }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right tabular-nums font-bold text-zinc-900 whitespace-nowrap">Rp {{ number_format($bill->grand_total, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4 text-right tabular-nums text-emerald-800 font-semibold whitespace-nowrap">Rp {{ number_format($bill->total_confirmed_paid, 0, ',', '.') }}</td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border whitespace-nowrap {{ $sClass }}">
                                <i class="fa-light {{ $sIcon }} text-xs"></i><span>{{ $sLabel }}</span>
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-zinc-500 whitespace-nowrap">{{ $bill->created_at->translatedFormat('d M Y, H:i') }}</td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('bills.show', $bill->slug) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-emerald-800 bg-emerald-50 hover:bg-emerald-100 font-semibold transition-colors">
                                <span>Buka</span><i class="fa-light fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-zinc-500">
                            <i class="fa-light fa-folder-open text-3xl mb-2 block"></i>
                            Tidak ada tagihan yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($bills->hasPages())
        <div class="p-4 border-t border-zinc-100">{{ $bills->fragment('semua-tagihan')->links() }}</div>
    @endif
</div>
