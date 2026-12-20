<!DOCTYPE html>
<html lang="bg" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Google tracking (renders only when IDs are configured in .env) --}}
    @include('partials.analytics')

    {{-- Fonts: Sofia Sans (display, Cyrillic-native) + Inter (body), self-hosted in resources/fonts --}}
    @foreach (['inter-cyrillic', 'sofia-sans-cyrillic'] as $font)
        <link rel="preload" href="{{ Vite::asset("resources/fonts/{$font}.woff2") }}" as="font" type="font/woff2" crossorigin>
    @endforeach

    {{-- Meta --}}
    <title>{{ $metaTitle ?? 'Doctors Gonovski – Специалисти по кардиология и ортопедия' }}</title>
    <meta name="description"
        content="{{ $metaDescription ?? 'Медицински кабинет Гоновски – експертна грижа от доказани специалисти по кардиология и ортопедия в Пловдив и Асеновград.' }}">
    <meta name="keywords"
        content="{{ $metaKeywords ?? 'кардиолог, ортопед, доктор Гоновски, доктор Кулевска, Пловдив, преглед, медицина' }}">
    <meta name="author" content="{{ $metaAuthor ?? 'Doctors Gonovski' }}">
    <meta name="theme-color" content="#f97316">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Favicons --}}
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo_heart-1.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logo_heart-1.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo_heart-1.png') }}">
    <link rel="shortcut icon" href="{{ asset('images/logo_heart-1.png') }}">

    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $metaTitle ?? 'Doctors Gonovski – Кардиология и Ортопедия' }}">
    <meta property="og:description"
        content="{{ $metaDescription ?? 'Посетете доказани специалисти – д-р Кристиян Гоновски и д-р Иванка Кулевска-Гоновска. Медицински кабинет с грижа към пациента.' }}">
    <meta property="og:image" content="{{ $ogImage ?? asset('images/logo_heart-1.png') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Doctors Gonovski">
    <meta name="twitter:card" content="summary_large_image">

    {{-- Structured data. "@@context" is escaped: Laravel 12 ships a @context Blade directive. --}}
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "MedicalClinic",
        "name": "Doctors Gonovski",
        "description": "Медицински кабинет по кардиология и ортопедия в Пловдив.",
        "medicalSpecialty": ["Cardiovascular", "Orthopedic"],
        "url": "{{ url('/') }}",
        "image": "{{ asset('images/logo_heart-1.png') }}",
        "telephone": "+359897707804",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "бул. Шипка 23",
            "addressLocality": "Пловдив",
            "addressCountry": "BG"
        },
        "areaServed": ["Пловдив", "Асеновград"]
    }
    </script>

    {{-- Page-specific structured data (e.g. BlogPosting on articles) --}}
    @isset($structuredData)
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endisset

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="min-h-screen flex flex-col bg-white text-ink-800 antialiased overflow-x-hidden">
    <a href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-full focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
        Към съдържанието
    </a>

    <x-header />

    <main id="main" class="flex flex-1 flex-col">
        {{ $slot }}
    </main>

    <x-footer />

    {{-- Floating quick action (mobile): opens the booking window with both doctors' phones --}}
    <div class="fixed bottom-5 right-4 z-40 flex flex-col gap-3 lg:hidden">
        <a href="{{ route('contact') }}" data-booking aria-label="Обади се или запази час"
            class="grid h-14 w-14 place-items-center rounded-full bg-brand-600 text-white shadow-glow animate-heartbeat">
            <i class="fas fa-phone text-lg"></i>
        </a>
    </div>

    <x-booking-modal />

    @livewire('cookie-consent')

    @livewireScripts
</body>

</html>
