    <!-- Notiflix Notification & Modal Suite -->
    <script src="{{ asset('vendor/notiflix/notiflix.min.js') }}"></script>
    <script>
        if (window.Notiflix) {
            Notiflix.Notify.init({
                position: 'right-top',
                cssAnimationStyle: 'from-top',
                useIcon: true,
                fontFamily: 'inherit',
                borderRadius: '12px',
                success: {
                    background: '#064E3B',
                    textColor: '#FFFFFF',
                    childClassName: 'notiflix-notify-success',
                    notiflixIconColor: '#FFFFFF',
                },
                failure: {
                    background: '#E11D48',
                    textColor: '#FFFFFF',
                },
                warning: {
                    background: '#D97706',
                    textColor: '#FFFFFF',
                }
            });

            Notiflix.Loading.init({
                svgColor: '#064E3B',
                backgroundColor: 'rgba(255,255,255,0.75)',
                messageColor: '#064E3B',
                fontFamily: 'inherit',
            });

            Notiflix.Confirm.init({
                borderRadius: '16px',
                titleColor: '#064E3B',
                okButtonBackground: '#064E3B',
                cancelButtonBackground: '#F4F4F5',
                cancelButtonColor: '#3F3F46',
                fontFamily: 'inherit',
            });

            Notiflix.Report.init({
                className: 'notiflix-report',
                width: '440px',
                backgroundColor: '#FFFFFF',
                borderRadius: '16px',
                rtl: false,
                zindex: 4002,
                backOverlay: true,
                backOverlayColor: 'rgba(0,0,0,0.5)',
                backOverlayClickToClose: false,
                fontFamily: 'inherit',
                svgSize: '80px',
                plainText: false,
                titleFontSize: '16px',
                titleMaxLength: 255,
                messageFontSize: '13px',
                messageMaxLength: 50000,
                buttonFontSize: '14px',
                buttonMaxLength: 64,
                cssAnimation: true,
                cssAnimationDuration: 360,
                cssAnimationStyle: 'fade',
                success: {
                    svgColor: '#064E3B',
                    titleColor: '#064E3B',
                    messageColor: '#27272A',
                    buttonBackground: '#064E3B',
                    buttonColor: '#FFFFFF',
                    backOverlayColor: 'rgba(6,78,59,0.2)',
                },
                failure: {
                    svgColor: '#E11D48',
                    titleColor: '#9F1239',
                    messageColor: '#27272A',
                    buttonBackground: '#E11D48',
                    buttonColor: '#FFFFFF',
                    backOverlayColor: 'rgba(225,29,72,0.2)',
                },
                warning: {
                    svgColor: '#D97706',
                    titleColor: '#92400E',
                    messageColor: '#27272A',
                    buttonBackground: '#D97706',
                    buttonColor: '#FFFFFF',
                    backOverlayColor: 'rgba(217,119,6,0.2)',
                },
                info: {
                    svgColor: '#0284C7',
                    titleColor: '#075985',
                    messageColor: '#27272A',
                    buttonBackground: '#0284C7',
                    buttonColor: '#FFFFFF',
                    backOverlayColor: 'rgba(2,132,199,0.2)',
                },
            });
        }

        window.showPageLoading = function(message = 'Memuat ulang data terbaru...') {
            if (window.Notiflix) {
                Notiflix.Loading.pulse(message);
            }
        };
        window.hidePageLoading = function() {
            if (window.Notiflix) {
                Notiflix.Loading.remove();
            }
        };

        // Automatic smooth loading overlay for standard POST transitions
        document.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (!document.body.hasAttribute('data-shell') && form && form.method && form.method.toUpperCase() === 'POST' && !form.dataset.ajax && !form.dataset.manualLoading) {
                window.showPageLoading('Sedang memproses...');
            }
        });
    </script>

