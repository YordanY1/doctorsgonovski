/**
 * "Запази час" links carry [data-booking]: instead of leaving for the contact
 * page they open the booking window (components/booking-modal.blade.php).
 * data-booking="gonovski" opens it for that doctor only.
 * The listener sits on the document, so it survives wire:navigate.
 */
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-booking]');

    if (!opener || !document.querySelector('[data-booking-modal]')) {
        return;
    }

    event.preventDefault();
    window.dispatchEvent(new CustomEvent('open-booking', {
        detail: { doctor: opener.dataset.booking || null },
    }));
});
