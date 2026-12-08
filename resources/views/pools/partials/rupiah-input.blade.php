{{-- Live thousand-separator formatting for inputs marked with [data-rupiah] (delegated, survives DOM swaps). Exposes window.rupiahDigits(). --}}
<script>
(function () {
    const digits = (v) => String(v ?? '').replace(/\D/g, '');
    const format = (d) => d === '' ? '' : Number(d).toLocaleString('id-ID');

    window.rupiahDigits = digits;

    document.addEventListener('input', function (e) {
        const input = e.target;
        if (!input.matches || !input.matches('input[data-rupiah]')) return;
        const caret = input.selectionStart ?? input.value.length;
        const digitsBeforeCaret = digits(input.value.slice(0, caret)).length;
        const formatted = format(digits(input.value));
        input.value = formatted;

        // Restore caret after the same number of digits.
        let pos = 0, seen = 0;
        while (pos < formatted.length && seen < digitsBeforeCaret) {
            if (/\d/.test(formatted[pos])) seen++;
            pos++;
        }
        try { input.setSelectionRange(pos, pos); } catch (err) {}
    });

    document.querySelectorAll('input[data-rupiah]').forEach(function (i) { if (i.value) i.value = format(digits(i.value)); });

    // Submit plain digits so the server never sees separators.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.querySelectorAll) return;
        form.querySelectorAll('input[data-rupiah]').forEach(function (i) { i.value = digits(i.value); });
    }, true);
})();
</script>
