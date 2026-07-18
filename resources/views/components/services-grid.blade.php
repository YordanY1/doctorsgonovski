<section id="intro" class="relative bg-white py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="eyebrow">Нашите специалности</span>
            <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                Две области. <span class="gradient-text">Един стандарт на грижа.</span>
            </h2>
            <p class="mt-4 text-lg text-ink-500">
                Обединяваме кардиологичен и ортопедичен опит на едно място, за да получите точна диагноза
                и ясен план за лечение.
            </p>
        </div>

        <div class="mt-14 grid gap-6 lg:grid-cols-2">
            {{-- Cardiology --}}
            <article class="group relative overflow-hidden rounded-4xl border border-ink-100 bg-ink-50/50 p-8 lg:p-10 transition duration-300 hover:border-brand-200 hover:shadow-soft">
                <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-brand-100/60 blur-2xl transition group-hover:bg-brand-200/60"></div>
                <div class="relative">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-2xl text-brand-600 shadow-soft ring-1 ring-brand-100">
                        <i class="fas fa-heart-pulse animate-heartbeat"></i>
                    </span>
                    <h3 class="mt-6 font-display text-2xl font-bold text-ink-900">Кардиология</h3>
                    <p class="mt-1 text-sm font-semibold text-brand-600">Д-р Иванка Кулевска-Гоновска</p>
                    <p class="mt-4 text-ink-600 leading-relaxed">
                        Профилактика, диагностика и проследяване на сърдечно-съдови заболявания — от хипертония
                        до ехокардиография и оценка на риска.
                    </p>
                    <ul class="mt-6 grid gap-2.5 text-sm text-ink-600">
                        @foreach (['Преглед и ЕКГ', 'Ехокардиография', 'Контрол на кръвно налягане', 'Оценка на сърдечно-съдов риск'] as $item)
                            <li class="flex items-center gap-3">
                                <i class="fas fa-circle-check text-brand-500"></i> {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('doctors') }}" wire:navigate
                        class="mt-8 inline-flex items-center gap-2 font-semibold text-brand-700 hover:gap-3 transition-all">
                        Научете повече <i class="fas fa-arrow-right text-sm"></i>
                    </a>
                </div>
            </article>

            {{-- Orthopedics --}}
            <article class="group relative overflow-hidden rounded-4xl border border-ink-100 bg-ink-50/50 p-8 lg:p-10 transition duration-300 hover:border-brand-200 hover:shadow-soft">
                <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-ink-200/50 blur-2xl transition group-hover:bg-brand-100/60"></div>
                <div class="relative">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-2xl text-brand-600 shadow-soft ring-1 ring-brand-100">
                        <i class="fas fa-bone"></i>
                    </span>
                    <h3 class="mt-6 font-display text-2xl font-bold text-ink-900">Ортопедия и травматология</h3>
                    <p class="mt-1 text-sm font-semibold text-brand-600">Д-р Кристиян Гоновски</p>
                    <p class="mt-4 text-ink-600 leading-relaxed">
                        Лечение на ставни и костни проблеми, спортни травми и следоперативно проследяване с
                        фокус върху бързо и пълно възстановяване.
                    </p>
                    <ul class="mt-6 grid gap-2.5 text-sm text-ink-600">
                        @foreach (['Ортопедичен преглед', 'Спортни травми', 'Ставни заболявания', 'Ехография на стави при деца'] as $item)
                            <li class="flex items-center gap-3">
                                <i class="fas fa-circle-check text-brand-500"></i> {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('doctors') }}" wire:navigate
                        class="mt-8 inline-flex items-center gap-2 font-semibold text-brand-700 hover:gap-3 transition-all">
                        Научете повече <i class="fas fa-arrow-right text-sm"></i>
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>
