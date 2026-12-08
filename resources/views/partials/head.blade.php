    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PayMe - Split Bill & Dynamic QRIS')</title>

    <!-- Standard SEO & OpenGraph Meta Tags -->
    <meta name="description" content="@yield('meta_description', 'Bagi tagihan patungan dan buat invoice instan dengan konversi QRIS statis ke dinamis ber-nominal presisi.')">
    <meta property="og:title" content="@yield('title', 'PayMe - Split Bill & Dynamic QRIS')">
    <meta property="og:description" content="@yield('meta_description', 'Bagi tagihan patungan dan buat invoice instan dengan konversi QRIS statis ke dinamis ber-nominal presisi.')">
    <meta property="og:image" content="{{ asset('images/scan-qr-code.svg') }}">
    <meta property="og:type" content="website">

    <!-- PWA Primary & Mobile Capabilities -->
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#064E3B">
    <meta name="color-scheme" content="light">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PayMe">

    <!-- Favicon & Touch Icons -->
    <link rel="icon" type="image/png" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Pro 7.1.0 (Local) -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.css') }}">

    <!-- Tailwind CSS v4 & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [id^=NotiflixReportWrap] > div[class*="-content"] {
            max-height: 88vh !important;
            overflow-y: auto !important;
        }
        [id^=NotiflixReportWrap] > div[class*="-content"] > p {
            white-space: pre-line;
            word-break: break-word;
        }
    </style>

