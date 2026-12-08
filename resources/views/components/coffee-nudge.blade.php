@props(['key', 'message' => 'Kalau PayMe membantu, yuk traktir kopi Mas Dev ☕'])

{{-- Soft, dismissible thank-you nudge. Hidden until JS confirms it was not dismissed before. --}}
<div data-coffee-nudge="{{ $key }}" hidden class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/70 flex items-center gap-3">
    <span class="w-9 h-9 shrink-0 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
        <i class="fa-light fa-mug-hot"></i>
    </span>
    <p class="flex-1 min-w-0 text-xs text-amber-950/80 leading-snug">
        <strong class="text-amber-950">Beres! 🎉</strong> {{ $message }}
    </p>
    <button type="button" data-open-buy-coffee class="touch-target shrink-0 px-3.5 rounded-xl bg-white border border-amber-200 hover:border-amber-400 text-amber-900 font-bold text-xs shadow-2xs cursor-pointer transition-colors">Traktir Kopi</button>
    <button type="button" data-coffee-nudge-dismiss class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-amber-700/60 hover:text-amber-900 hover:bg-amber-100/70 cursor-pointer transition-colors" aria-label="Tutup">
        <i class="fa-light fa-xmark text-sm"></i>
    </button>
</div>

@once
    @push('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-coffee-nudge]').forEach(function (el) {
                const k = 'payme_coffee_nudge_' + el.dataset.coffeeNudge;
                try { if (localStorage.getItem(k)) return; } catch (e) {}
                el.hidden = false;
                el.querySelector('[data-coffee-nudge-dismiss]').addEventListener('click', function () {
                    el.hidden = true;
                    try { localStorage.setItem(k, '1'); } catch (e) {}
                });
            });
        })();
    </script>
    @endpush
@endonce
