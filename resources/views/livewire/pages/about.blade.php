<div>
    {{-- ======================================================= INTRO --}}
    <section class="relative overflow-hidden bg-white pt-16 pb-20 lg:pt-24">
        <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-50 blur-3xl"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <span class="eyebrow">За нас</span>
                    <h1 class="mt-4 font-display text-4xl md:text-5xl font-extrabold leading-tight text-ink-900">
                        Медицински кабинет <span class="gradient-text">Doctors Gonovski</span>
                    </h1>
                    <p class="mt-6 text-lg leading-relaxed text-ink-600">
                        Вашето здраве и благополучие са наш приоритет. Гордеем се с водещи специалисти, които
                        предлагат индивидуален подход и задълбочени медицински прегледи за всеки пациент.
                    </p>
                    <p class="mt-4 text-lg leading-relaxed text-ink-600">
                        Обединяваме кардиологичен и ортопедичен опит на едно място — с грижа, внимание и модерни
                        методи на диагностика и лечение.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4">
                        <a href="{{ route('doctors') }}" wire:navigate class="btn btn-primary">
                            Запознай се с екипа <i class="fas fa-arrow-right text-sm"></i>
                        </a>
                        <a href="{{ route('contact') }}" wire:navigate data-track="book" class="btn btn-ghost">
                            <i class="fas fa-calendar-check text-brand-500"></i> Запази час
                        </a>
                    </div>
                </div>

                {{-- Highlight card --}}
                <div class="relative">
                    <div class="card p-8 lg:p-10">
                        <div class="rule-heartbeat mb-6">
                            <i class="fas fa-heart-pulse animate-heartbeat"></i>
                        </div>
                        <p class="font-display text-xl font-semibold text-ink-900">
                            „Вярваме, че доброто здравеопазване започва с изслушване на пациента.“
                        </p>
                        <div class="mt-8 grid grid-cols-2 gap-6">
                            <div>
                                <p class="font-display text-3xl font-extrabold text-brand-600">15+</p>
                                <p class="mt-1 text-sm text-ink-500">години опит</p>
                            </div>
                            <div>
                                <p class="font-display text-3xl font-extrabold text-brand-600">2</p>
                                <p class="mt-1 text-sm text-ink-500">специалности на едно място</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================== VALUES --}}
    <section class="bg-ink-50 py-20 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">Нашите ценности</span>
                <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                    Принципите, които ни водят
                </h2>
            </div>
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['user-shield', 'Професионализъм', 'Съвременни методи и утвърдени европейски стандарти на лечение.'],
                    ['heart', 'Емпатия', 'Отношение с внимание, търпение и уважение към всеки пациент.'],
                    ['eye', 'Прозрачност', 'Ясна комуникация — разбираемо обясняваме диагнозата и плана.'],
                    ['clock-rotate-left', 'Проследяване', 'Дългосрочна грижа и контрол след всеки преглед.'],
                ] as [$icon, $title, $text])
                    <div class="card h-full p-7">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-{{ $icon }}"></i>
                        </span>
                        <h3 class="mt-5 font-display text-lg font-bold text-ink-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================================================== GALLERY --}}
    <section class="bg-white py-20 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-end">
                <div class="max-w-2xl">
                    <span class="eyebrow">Нашата практика</span>
                    <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                        Погледнете отвътре
                    </h2>
                </div>
                <p class="text-sm text-ink-400">Кабинети · Прегледи · Събития</p>
            </div>

            @php
                $gallery = ['24.jpg', '10.jpg', '26.jpg', '21.jpg', '14.jpg', '17.jpg', '22.jpg', '25.jpg', '4.jpg', 'about_4.jpg', 'about_5.jpg', 'about_6.jpg', 'about_7.jpg'];
            @endphp

            <div class="relative mt-12 group">
                <div class="swiper mySwiper overflow-hidden rounded-4xl bg-ink-950 shadow-soft ring-1 ring-ink-100">
                    <div class="swiper-wrapper">
                        @foreach ($gallery as $i => $img)
                            <div class="swiper-slide">
                                <div class="relative h-[360px] w-full overflow-hidden sm:h-[500px] lg:h-[620px]">
                                    {{-- Blurred fill so mixed portrait/landscape photos never get cropped --}}
                                    <img src="{{ asset('images/about/' . $img) }}" alt="" aria-hidden="true"
                                        class="absolute inset-0 h-full w-full scale-110 object-cover opacity-40 blur-2xl">

                                    {{-- The photo itself, always shown in full --}}
                                    <img src="{{ asset('images/about/' . $img) }}"
                                        alt="Медицински кабинет Doctors Gonovski — снимка {{ $i + 1 }}"
                                        loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async"
                                        class="relative mx-auto h-full w-auto max-w-full object-contain">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="swiper-pagination"></div>
                </div>

                {{-- Controls --}}
                <button type="button" aria-label="Предишна снимка"
                    class="gallery-prev absolute left-3 top-1/2 z-10 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-800 shadow-soft transition hover:bg-white hover:scale-105 md:left-5">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" aria-label="Следваща снимка"
                    class="gallery-next absolute right-3 top-1/2 z-10 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink-800 shadow-soft transition hover:bg-white hover:scale-105 md:right-5">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    {{-- ========================================================= CTA --}}
    <section class="bg-white pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-4xl bg-ink-950 px-6 py-14 text-center sm:px-12">
                <h2 class="font-display text-3xl font-extrabold text-white">Имате въпрос към нас?</h2>
                <p class="mx-auto mt-4 max-w-xl text-ink-300">
                    Свържете се с екипа на Doctors Gonovski — ще ви насочим към подходящия специалист.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('contact') }}" wire:navigate class="btn btn-primary">
                        <i class="fas fa-envelope"></i> Свържете се с нас
                    </a>
                    <a href="{{ route('doctors') }}" wire:navigate class="btn btn-outline-light">
                        Виж лекарите <i class="fas fa-arrow-right text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
