<div>
    {{-- ============================================================ HERO --}}
    <x-hero-video src="images/videos/hero.mp4" poster="images/videos/hero-poster.jpg">
        <div class="max-w-2xl reveal">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-white ring-1 ring-white/20 backdrop-blur">
                <i class="fas fa-heart-pulse text-brand-400"></i> Кардиология · Ортопедия · Пловдив
            </span>

            <h1 class="mt-6 font-display text-4xl font-extrabold leading-[1.05] text-white sm:text-5xl lg:text-6xl">
                Грижа за сърцето и <span class="text-brand-400">опората</span> на вашето тяло
            </h1>

            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-200">
                Медицински кабинет Гоновски — прецизна диагностика и индивидуален подход от доказани
                специалисти по кардиология и ортопедия в Пловдив и Асеновград.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="{{ route('contact') }}" wire:navigate data-track="book" class="btn btn-primary">
                    <i class="fas fa-calendar-check"></i> Запази час
                </a>
                <a href="#intro" class="btn btn-outline-light">
                    Виж специалностите <i class="fas fa-arrow-down text-sm"></i>
                </a>
            </div>

            <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-ink-300">
                <span class="inline-flex items-center gap-2"><i class="fas fa-location-dot text-brand-400"></i> Пловдив & Асеновград</span>
                <span class="inline-flex items-center gap-2"><i class="fas fa-award text-brand-400"></i> Член на ESC</span>
                <span class="inline-flex items-center gap-2"><i class="fas fa-award text-brand-400"></i> Член на БОТА</span>
            </div>
        </div>
    </x-hero-video>

    {{-- ==================================================== SPECIALTIES --}}
    <x-services-grid />

    {{-- ====================================================== FEATURES --}}
    <section class="bg-ink-50 py-20 lg:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">Защо да ни изберете</span>
                <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                    Медицина, в която <span class="gradient-text">пациентът е център</span>
                </h2>
            </div>

            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['user-doctor', 'Доказан опит', 'Специалисти с над 15 години практика във водещи болници в България.'],
                    ['hand-holding-heart', 'Индивидуален подход', 'Всеки план за лечение е съобразен с конкретния пациент и неговите нужди.'],
                    ['wave-square', 'Съвременна диагностика', 'Прецизни изследвания — ЕКГ, ехокардиография и ортопедична образна диагностика.'],
                    ['location-dot', 'Удобни локации', 'Прегледи в Пловдив и Асеновград, с гъвкави часове за записване.'],
                ] as [$icon, $title, $text])
                    <div class="card group h-full p-7 transition duration-300 hover:-translate-y-1">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-xl text-brand-600 ring-1 ring-brand-100 transition group-hover:bg-brand-500 group-hover:text-white">
                            <i class="fas fa-{{ $icon }}"></i>
                        </span>
                        <h3 class="mt-5 font-display text-lg font-bold text-ink-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ========================================================= STATS --}}
    <section class="bg-white py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-4xl bg-ink-950 px-6 py-12 sm:px-12">
                <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-brand-600/30 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 left-10 h-64 w-64 rounded-full bg-brand-500/10 blur-3xl"></div>
                <div class="relative grid grid-cols-2 gap-8 text-center lg:grid-cols-4">
                    @foreach ([
                        ['15+', 'години опит'],
                        ['2', 'медицински специалности'],
                        ['2', 'локации — Пловдив & Асеновград'],
                        ['ESC · БОТА', 'професионални членства'],
                    ] as [$num, $label])
                        <div>
                            <p class="font-display text-3xl font-extrabold text-white sm:text-4xl">{{ $num }}</p>
                            <p class="mt-2 text-sm text-ink-400">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ================================================ DOCTORS PREVIEW --}}
    <x-section-about />

    {{-- ======================================================= PROCESS --}}
    <section class="bg-ink-50 py-20 lg:py-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">Лесно записване</span>
                <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                    Как да запишете час
                </h2>
                <p class="mt-4 text-lg text-ink-500">Три прости стъпки до вашия преглед.</p>
            </div>

            <div class="mt-14 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['Свържете се', 'Обадете се или изпратете съобщение през контактната форма.', 'phone'],
                    ['Изберете час', 'Заедно избираме удобно за вас време и локация.', 'calendar-days'],
                    ['Прегледът', 'Идвате на място за прецизен преглед и ясен план за лечение.', 'stethoscope'],
                ] as $i => [$title, $text, $icon])
                    <div class="relative card p-8">
                        <span class="font-display text-5xl font-extrabold text-brand-100">0{{ $i + 1 }}</span>
                        <span class="absolute right-8 top-8 grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-{{ $icon }}"></i>
                        </span>
                        <h3 class="mt-4 font-display text-xl font-bold text-ink-900">{{ $title }}</h3>
                        <p class="mt-2 text-ink-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =========================================================== CTA --}}
    <section class="bg-white pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-4xl bg-gradient-to-br from-brand-500 to-brand-700 px-6 py-14 text-center sm:px-12 lg:py-20">
                <div class="pointer-events-none absolute inset-0 text-white/10">
                    <svg class="ecg h-full w-full" viewBox="0 0 1200 200" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M0 100 L480 100 L505 100 L520 55 L536 150 L552 100 L620 100 L648 100 L662 30 L680 175 L696 100 L1200 100" />
                    </svg>
                </div>
                <div class="relative mx-auto max-w-2xl">
                    <h2 class="font-display text-3xl font-extrabold text-white sm:text-4xl">
                        Готови сме да се погрижим за вас
                    </h2>
                    <p class="mt-4 text-lg text-white/90">
                        Не отлагайте грижата за здравето си. Запишете час днес — ние сме насреща.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                        <a href="{{ route('contact') }}" wire:navigate data-track="book"
                            class="btn bg-white text-brand-700 hover:-translate-y-0.5 hover:shadow-lg">
                            <i class="fas fa-calendar-check"></i> Запази час
                        </a>
                        <a href="tel:+359897707804" class="btn btn-outline-light">
                            <i class="fas fa-phone"></i> +359 897 70 7804
                        </a>
                        <a href="tel:+359899152547" class="btn btn-outline-light">
                            <i class="fas fa-phone"></i> +359 899 15 2547
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
