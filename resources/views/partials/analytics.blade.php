@php
    $ga = config('services.google.analytics_id');
    $ads = config('services.google.ads_id');
    $trackingEnabled = filled($ga) || filled($ads);
    // A returning visitor who already accepted cookies starts with consent granted.
    $consented = (bool) request()->cookie('cookie_consent_accepted');
    $loaderId = filled($ga) ? $ga : $ads;
@endphp

@if ($trackingEnabled)
    {{-- Google tag (gtag.js) with Consent Mode v2 --}}
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}

        // Consent Mode v2 — default state (denied for new visitors, granted if already accepted)
        gtag('consent', 'default', {
            ad_storage: '{{ $consented ? 'granted' : 'denied' }}',
            ad_user_data: '{{ $consented ? 'granted' : 'denied' }}',
            ad_personalization: '{{ $consented ? 'granted' : 'denied' }}',
            analytics_storage: '{{ $consented ? 'granted' : 'denied' }}',
            functionality_storage: 'granted',
            security_storage: 'granted',
            wait_for_update: 500,
        });

        gtag('js', new Date());
        @if (filled($ga))
            gtag('config', @json($ga));
        @endif
        @if (filled($ads))
            gtag('config', @json($ads));
        @endif

        // Exposed for resources/js/tracking.js
        window.__tracking = {
            ga: @json($ga),
            ads: @json($ads),
            labels: {
                call: @json(config('services.google.ads_call_label')),
                form: @json(config('services.google.ads_form_label')),
                book: @json(config('services.google.ads_book_label')),
            },
        };
    </script>
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $loaderId }}"></script>
@endif
