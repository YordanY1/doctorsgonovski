<footer class="relative mt-24 bg-ink-950 text-ink-300 overflow-hidden">
    {{-- ambient glow --}}
    <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 h-64 w-[46rem] rounded-full bg-brand-600/20 blur-3xl"></div>

    {{-- ECG divider --}}
    <div class="relative text-brand-500/70">
        <svg class="ecg h-10 w-full opacity-70" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 20 L360 20 L380 20 L392 8 L404 32 L416 20 L470 20 L486 20 L498 4 L512 36 L526 20 L1200 20" />
        </svg>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-10">
        <div class="grid gap-12 md:grid-cols-2 lg:grid-cols-4">
            {{-- Brand --}}
            <div class="space-y-5 lg:col-span-1">
                <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-white/10 ring-1 ring-white/10">
                        <img src="{{ asset('images/logo_heart-1.png') }}" alt="Doctors Gonovski" class="h-7 w-auto">
                    </span>
                    <span class="font-display text-lg font-extrabold text-white">Doctors Gonovski</span>
                </a>
                <p class="text-sm leading-relaxed text-ink-400">
                    Медицински кабинет по кардиология и ортопедия в Пловдив и Асеновград — прецизна диагностика
                    и индивидуален подход към всеки пациент.
                </p>
                <div class="flex items-center gap-3">
                    <a href="https://www.facebook.com/profile.php?id=61551589160117" target="_blank" rel="noopener"
                        aria-label="Facebook"
                        class="grid h-10 w-10 place-items-center rounded-full bg-white/5 ring-1 ring-white/10 text-ink-200 hover:bg-brand-600 hover:text-white transition">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                </div>
            </div>

            {{-- Navigation --}}
            <div>
                <h3 class="font-display text-sm font-bold uppercase tracking-[0.16em] text-white">Навигация</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    @foreach ([['home', 'Начало'], ['about', 'За нас'], ['doctors', 'Доктори'], ['blog', 'Блог'], ['contact', 'Контакти']] as [$r, $l])
                        <li>
                            <a href="{{ route($r) }}" wire:navigate
                                class="inline-flex items-center gap-2 text-ink-400 hover:text-brand-400 transition">
                                <i class="fas fa-angle-right text-xs text-brand-500"></i> {{ $l }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Specialties --}}
            <div>
                <h3 class="font-display text-sm font-bold uppercase tracking-[0.16em] text-white">Специалности</h3>
                <ul class="mt-5 space-y-4 text-sm">
                    <li class="flex items-start gap-3">
                        <i class="fas fa-heart-pulse mt-0.5 text-brand-500"></i>
                        <div>
                            <p class="font-semibold text-ink-200">Кардиология</p>
                            <p class="text-ink-500">Д-р Иванка Кулевска-Гоновска</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fas fa-bone mt-0.5 text-brand-500"></i>
                        <div>
                            <p class="font-semibold text-ink-200">Ортопедия и травматология</p>
                            <p class="text-ink-500">Д-р Кристиян Гоновски</p>
                        </div>
                    </li>
                </ul>
            </div>

            {{-- Contacts --}}
            <div>
                <h3 class="font-display text-sm font-bold uppercase tracking-[0.16em] text-white">Контакти</h3>
                <ul class="mt-5 space-y-4 text-sm">
                    <li class="flex items-start gap-3">
                        <i class="fas fa-location-dot mt-1 text-brand-500"></i>
                        <a href="https://www.google.com/maps/search/?api=1&query=бул.+Шипка+23,+Пловдив" target="_blank"
                            rel="noopener" class="text-ink-400 hover:text-brand-400 transition">
                            бул. „Шипка“ 23, Пловдив
                        </a>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fas fa-phone mt-1 text-brand-500"></i>
                        <div class="space-y-1">
                            <a href="tel:+359897707804" class="block text-ink-400 hover:text-brand-400 transition">
                                +359 897 70 7804 <span class="text-ink-500">· д-р Кулевска-Гоновска</span>
                            </a>
                            <a href="tel:+359899152547" class="block text-ink-400 hover:text-brand-400 transition">
                                +359 899 15 2547 <span class="text-ink-500">· д-р Гоновски</span>
                            </a>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fas fa-envelope mt-1 text-brand-500"></i>
                        <a href="mailto:g.kristijan@yahoo.com" class="text-ink-400 hover:text-brand-400 transition break-all">
                            g.kristijan@yahoo.com
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-6 text-sm text-ink-500 md:flex-row">
            <p>&copy; {{ date('Y') }} Doctors Gonovski. Всички права запазени.</p>
            <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                <a href="{{ route('terms-of-use') }}" wire:navigate class="hover:text-brand-400 transition">
                    Условия за ползване и поверителност
                </a>
                <button type="button" x-data x-on:click="Livewire.dispatch('open-cookie-consent')"
                    class="hover:text-brand-400 transition">
                    Бисквитки
                </button>
            </div>
        </div>
    </div>
</footer>
