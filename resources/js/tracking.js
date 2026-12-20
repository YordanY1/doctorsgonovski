/**
 * Conversion tracking for Google Ads + GA4.
 *
 * Fires GA4 events (always, when gtag is present) and Google Ads conversions
 * (only when the matching label is configured via .env). Everything is a no-op
 * until window.__tracking is populated by partials/analytics.blade.php, so the
 * site is safe to run before the Google accounts exist.
 *
 * Tracked conversions:
 *   phone_call_click      — clicks on tel: links
 *   whatsapp_click        — clicks on wa.me links
 *   book_appointment_click— clicks on SuperDoc links (and any data-track="book" link)
 *   contact_form_submit   — successful contact form submission (Livewire event)
 */

function fire(eventName, params, adsLabelKey) {
    if (typeof window.gtag !== 'function') {
        return;
    }

    window.gtag('event', eventName, params || {});

    const t = window.__tracking;
    if (t && t.ads && adsLabelKey && t.labels && t.labels[adsLabelKey]) {
        window.gtag('event', 'conversion', {
            send_to: `${t.ads}/${t.labels[adsLabelKey]}`,
        });
    }
}

// Delegated click listener on the document survives Livewire wire:navigate,
// so it only needs to be attached once.
document.addEventListener(
    'click',
    (event) => {
        const link = event.target.closest('a');
        if (!link) {
            return;
        }

        const href = link.getAttribute('href') || '';

        if (href.startsWith('tel:')) {
            fire('phone_call_click', { phone_number: href.replace('tel:', '') }, 'call');
        } else if (href.includes('wa.me')) {
            fire('whatsapp_click', {}, 'call');
        } else if (href.includes('superdoc.bg') || link.dataset.track === 'book') {
            fire(
                'book_appointment_click',
                { method: href.includes('superdoc.bg') ? 'superdoc' : 'contact' },
                'book',
            );
        }
    },
    { capture: true },
);

document.addEventListener('livewire:init', () => {
    if (!window.Livewire) {
        return;
    }

    // Successful contact form submission
    window.Livewire.on('contact-submitted', () => {
        fire('contact_form_submit', {}, 'form');
    });

    // Consent withdrawn from the footer "Бисквитки" link -> lock Google storage again
    window.Livewire.on('cookie-consent-revoked', () => {
        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', {
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied',
                analytics_storage: 'denied',
            });
        }
    });

    // Cookie consent accepted -> unlock Google storage
    window.Livewire.on('cookie-consent-granted', () => {
        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', {
                ad_storage: 'granted',
                ad_user_data: 'granted',
                ad_personalization: 'granted',
                analytics_storage: 'granted',
            });
        }
    });
});
