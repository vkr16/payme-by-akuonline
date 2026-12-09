{{-- Live totals box for the create-bill form. Values are bound via [data-sum]; rendered once per placement. --}}
<div class="p-3.5 rounded-xl bg-zinc-50 border border-zinc-200 space-y-1.5 text-xs">
    <div class="flex justify-between items-center gap-2 text-zinc-600">
        <span>Subtotal Item:</span>
        <span data-sum="subtotal" class="font-bold text-zinc-900 tabular-nums whitespace-nowrap text-right">Rp 0</span>
    </div>
    <div class="flex justify-between items-center gap-2 text-zinc-600">
        <span>Ongkos Kirim:</span>
        <span data-sum="delivery" class="font-medium text-zinc-900 tabular-nums whitespace-nowrap text-right">Rp 0</span>
    </div>
    <div class="flex justify-between items-center gap-2 text-zinc-600">
        <span>Biaya Layanan:</span>
        <span data-sum="service" class="font-medium text-zinc-900 tabular-nums whitespace-nowrap text-right">Rp 0</span>
    </div>
    <div class="flex justify-between items-center gap-2 text-emerald-700">
        <span>Potongan Diskon:</span>
        <span data-sum="discount" class="font-bold tabular-nums whitespace-nowrap text-right">-Rp 0</span>
    </div>
    <div class="pt-2 border-t border-zinc-200 flex justify-between items-center gap-2 text-sm font-bold text-zinc-900">
        <span>Grand Total Struk:</span>
        <span data-sum="grand" class="text-base text-emerald-800 font-extrabold tabular-nums whitespace-nowrap text-right">Rp 0</span>
    </div>
</div>
