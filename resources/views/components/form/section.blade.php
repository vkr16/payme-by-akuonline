@props(['step', 'title', 'subtitle' => null])

{{-- Numbered form card used by the create flows. Optional named slot: action (right of the title). --}}
<section {{ $attributes->class('card-solid rounded-2xl p-5 sm:p-6 space-y-4') }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-7 h-7 shrink-0 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 flex items-center justify-center text-xs font-bold">{{ $step }}</span>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-bold text-zinc-900">{{ $title }}</h2>
                @if($subtitle)
                    <p class="form-hint">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        @isset($action)
            <div class="shrink-0">{{ $action }}</div>
        @endisset
    </div>
    {{ $slot }}
</section>
