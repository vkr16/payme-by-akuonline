{{-- Live thousand-separator formatting for inputs marked with [data-rupiah]. Exposes window.rupiahDigits(). --}}
<script>
(function () {
    const digits = (v) => String(v ?? '').replace(/\D/g, '');
    const format = (d) => d === '' ? '' : Number(d).toLocaleString('id-ID');

    window.rupiahDigits = digits;

    function bind(input) {
        const render = function () {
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
            try { input.setSelectionRange(pos, pos); } catch (e) {}
        };
        input.addEventListener('input', render);
        if (input.value) input.value = format(digits(input.value));
    }

    document.querySelectorAll('input[data-rupiah]').forEach(bind);

    // Submit plain digits so the server never sees separators.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('input[data-rupiah]').forEach(function (i) { i.value = digits(i.value); });
        });
    });
})();
</script>
