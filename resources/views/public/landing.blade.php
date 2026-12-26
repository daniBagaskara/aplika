@php
    $ogImage = $siteUrl.'/assets/images/og-aplika.jpg';
    $offers = collect($plans)->map(function (array $plan) use ($canonicalUrl): array {
        return [
            '@type' => 'Offer',
            'name' => 'Paket '.$plan['name'],
            'description' => $plan['description'],
            'price' => (string) $plan['monthly_price'],
            'priceCurrency' => 'IDR',
            'url' => $canonicalUrl.'#harga',
        ];
    })->values()->all();

    $lowestPrice = collect($plans)->min('monthly_price') ?? 199000;
    $highestPrice = collect($plans)->max('monthly_price') ?? 799000;

    $faqEntities = collect($faqs)->map(function (array $item): array {
        return [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['a'],
            ],
        ];
    })->values()->all();

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl.'/#website',
                'name' => $seo['site_name'],
                'alternateName' => ['Aplika Portal Sekolah', 'Aplika Indonesia'],
                'url' => $canonicalUrl,
                'inLanguage' => 'id-ID',
                'description' => $seo['meta_description'],
            ],
            [
                '@type' => 'Organization',
                '@id' => $siteUrl.'/#organization',
                'name' => 'Aplika',
                'url' => $canonicalUrl,
                'logo' => $siteUrl.'/assets/images/icon-512.png',
                'contactPoint' => array_filter([
                    '@type' => 'ContactPoint',
                    'contactType' => 'sales',
                    'telephone' => '+'.$whatsappNumber,
                    'email' => $seo['contact_email'] ?: null,
                    'areaServed' => 'ID',
                    'availableLanguage' => ['Indonesian'],
                ]),
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $siteUrl.'/#software',
                'name' => 'Aplika — Portal Sekolah & ERP Administrasi',
                'applicationCategory' => 'EducationalApplication',
                'operatingSystem' => 'Web, Android, iOS (PWA)',
                'url' => $canonicalUrl,
                'inLanguage' => 'id-ID',
                'description' => $seo['meta_description'],
                'image' => $ogImage,
                'featureList' => [
                    'PPDB / SPMB Online Mandiri & Multi-Gelombang',
                    'Absensi QR Kiosk & Pengajuan Izin Online',
                    'Jadwal Pelajaran, Nilai & E-Raport PDF',
                    'Manajemen Ujian & Kartu Ujian PDF',
                    'Tagihan SPP, Beasiswa & Kwitansi Verifikasi QR',
                    'Surat-Menyurat Otomatis & Template Mandiri',
                    'Inventaris Aset & Log Perawatan Sekolah',
                    'Portal Siswa PWA & Manajemen Multi-Unit Yayasan',
                ],
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'IDR',
                    'lowPrice' => (string) $lowestPrice,
                    'highPrice' => (string) $highestPrice,
                    'offerCount' => count($offers),
                    'offers' => $offers,
                ],
                'publisher' => [
                    '@id' => $siteUrl.'/#organization',
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $siteUrl.'/#faq',
                'mainEntity' => $faqEntities,
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo['meta_title'] }}</title>
    <meta name="description" content="{{ $seo['meta_description'] }}">
    <meta name="keywords" content="{{ $seo['meta_keywords'] }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="author" content="Aplika Indonesia">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    @if(!empty($seo['google_site_verification']))
        <meta name="google-site-verification" content="{{ $seo['google_site_verification'] }}">
    @endif

    {{-- Open Graph / WhatsApp / Facebook --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:title" content="{{ $seo['meta_title'] }}">
    <meta property="og:description" content="{{ $seo['meta_description'] }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Aplika — Portal Sekolah dan Aplikasi Administrasi Digital">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['meta_title'] }}">
    <meta name="twitter:description" content="{{ $seo['meta_description'] }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    {{-- Icons & PWA --}}
    <link rel="icon" type="image/jpeg" href="{{ asset('assets/images/aplika-logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/images/icon-maskable-192.png') }}?v=2">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <meta name="theme-color" content="#0D9488">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Aplika">

    {{-- Fonts & Local Styles (zero build step untuk cPanel) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v={{ file_exists(public_path('assets/css/landing.css')) ? filemtime(public_path('assets/css/landing.css')) : 1 }}">

    {{-- JSON-LD Structured Data --}}
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    @if(!empty($seo['ga_measurement_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $seo['ga_measurement_id'] }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($seo['ga_measurement_id']));
        </script>
    @endif
</head>
<body class="lp-body" data-wa-number="{{ $whatsappNumber }}" data-trial-days="{{ $trialDays }}">

    @include('public.landing.partials.navbar')

    <main id="konten-utama">
        @include('public.landing.partials.hero')
        @include('public.landing.partials.modules')
        @include('public.landing.partials.pricing')
        @include('public.landing.partials.calculator')
        @include('public.landing.partials.faq')
    </main>

    @include('public.landing.partials.footer')

    {{-- Floating WhatsApp CTA --}}
    <a href="{{ $whatsappUrl }}"
       target="_blank"
       rel="noopener noreferrer"
       class="lp-wa-float js-wa-track"
       data-wa-source="floating_button"
       aria-label="Chat WhatsApp Aplika untuk coba gratis">
        <i class="bi bi-whatsapp" aria-hidden="true"></i>
        <span class="lp-wa-float-label">Coba Gratis</span>
    </a>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('assets/js/landing.js') }}?v={{ file_exists(public_path('assets/js/landing.js')) ? filemtime(public_path('assets/js/landing.js')) : 1 }}" defer></script>
</body>
</html>
