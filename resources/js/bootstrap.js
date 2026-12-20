import axios from "axios";
window.axios = axios;

// Swiper styles come from resources/css/app.css, before the site theming that overrides them.
import Swiper from "swiper";
import { Navigation, Pagination, Autoplay, Keyboard, A11y } from "swiper/modules";

let gallery = null;

const prefersReducedMotion = () =>
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

function initGallery() {
    const el = document.querySelector(".mySwiper");

    if (gallery) {
        gallery.destroy(true, true);
        gallery = null;
    }

    if (!el) {
        return;
    }

    gallery = new Swiper(el, {
        modules: [Navigation, Pagination, Autoplay, Keyboard, A11y],
        loop: true,
        speed: 600,
        spaceBetween: 24,
        slidesPerView: 1,
        autoplay: prefersReducedMotion()
            ? false
            : { delay: 4500, disableOnInteraction: false, pauseOnMouseEnter: true },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        navigation: {
            prevEl: ".gallery-prev",
            nextEl: ".gallery-next",
        },
        keyboard: { enabled: true },
        a11y: {
            prevSlideMessage: "Предишна снимка",
            nextSlideMessage: "Следваща снимка",
        },
    });
}

// Runs on first paint and after every Livewire SPA navigation.
document.addEventListener("DOMContentLoaded", initGallery);
document.addEventListener("livewire:navigated", initGallery);

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
