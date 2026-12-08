@props(['id', 'title' => null])

{{-- Bottom sheet on mobile, centered dialog on desktop. Open with [data-sheet-open="{id}"]. --}}
<dialog id="{{ $id }}" class="shell-sheet" aria-labelledby="{{ $id }}-title">
    <div class="shell-sheet-panel">
        <div class="shell-sheet-handle" data-sheet-handle aria-hidden="true"><span></span></div>
        <div class="flex items-center justify-between px-5 pt-1 pb-3 lg:pt-5">
            <h2 id="{{ $id }}-title" class="text-base font-extrabold text-zinc-900 tracking-tight">{{ $title }}</h2>
            <button type="button" data-sheet-close class="touch-target w-9 h-9 -mr-2 inline-flex items-center justify-center rounded-full text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100" aria-label="Tutup">
                <i class="fa-light fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="px-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] lg:pb-6 overflow-y-auto overscroll-contain">
            {{ $slot }}
        </div>
    </div>
</dialog>
