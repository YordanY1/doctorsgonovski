@php
    $links = [
        ['route' => 'home', 'label' => 'Начало'],
        ['route' => 'about', 'label' => 'За нас'],
        ['route' => 'doctors', 'label' => 'Доктори'],
        ['route' => 'blog', 'label' => 'Блог'],
        ['route' => 'contact', 'label' => 'Контакти'],
    ];
@endphp

<header x-data="{ open: false, scrolled: false }"
    @scroll.window="scrolled = window.scrollY > 20"
    class="sticky top-0 z-50 transition-all duration-300"
    :class="scrolled ? 'bg-white/90 backdrop-blur-md shadow-[0_10px_30px_-18px_rgba(15,23,42,0.35)] border-b border-ink-100'
                     : 'bg-white/80 backdrop-blur-sm border-b border-transparent'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-18 items-center justify-between gap-4 py-3">
            {{-- Logo --}}
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 shrink-0">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand-50 ring-1 ring-brand-100">
                    <img src="{{ asset('images/logo_heart-1.png') }}" alt="Doctors Gonovski" class="h-7 w-auto">
                </span>
                <span class="flex flex-col leading-none">
                    <span class="font-display text-lg font-extrabold text-ink-900">Doctors Gonovski</span>
                    <span class="mt-1 text-[0.68rem] font-semibold uppercase tracking-[0.18em] text-brand-600">
                        Кардиология · Ортопедия
                    </span>
                </span>
            </a>

            {{-- Desktop nav --}}
            <nav class="hidden lg:flex items-center gap-1">
                @foreach ($links as $link)
                    <x-nav-link :route="$link['route']" :label="$link['label']" />
                @endforeach
            </nav>

            {{-- Desktop actions --}}
            <div class="hidden lg:flex items-center gap-4">
                {{-- Both numbers on wide screens --}}
                <div class="hidden xl:flex flex-col items-end leading-tight">
                    <a href="tel:+359897707804"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap text-[0.82rem] font-semibold text-ink-700 hover:text-brand-600 transition">
                        <i class="fas fa-phone text-[0.7rem] text-brand-500"></i> +359 897 70 7804
                    </a>
                    <a href="tel:+359899152547"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap text-[0.82rem] font-semibold text-ink-700 hover:text-brand-600 transition">
                        <i class="fas fa-phone text-[0.7rem] text-brand-500"></i> +359 899 15 2547
                    </a>
                </div>
                {{-- Single compact number on narrower desktop --}}
                <a href="tel:+359897707804"
                    class="xl:hidden inline-flex items-center gap-1.5 whitespace-nowrap text-sm font-semibold text-ink-700 hover:text-brand-600 transition">
                    <i class="fas fa-phone text-brand-500"></i> +359 897 70 7804
                </a>
                <a href="{{ route('contact') }}" wire:navigate data-track="book" class="btn btn-primary whitespace-nowrap text-sm">
                    <i class="fas fa-calendar-check"></i>
                    Запази час
                </a>
            </div>

            {{-- Mobile toggle --}}
            <button @click="open = !open" class="lg:hidden grid h-11 w-11 place-items-center rounded-xl text-ink-800 hover:bg-ink-100 transition"
                aria-label="Меню" :aria-expanded="open">
                <i x-show="!open" class="fas fa-bars text-xl"></i>
                <i x-show="open" x-cloak class="fas fa-xmark text-xl"></i>
            </button>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="open" x-cloak x-collapse class="lg:hidden border-t border-ink-100 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col gap-1">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" wire:navigate @click="open = false"
                    class="flex items-center justify-between rounded-xl px-4 py-3 text-base font-semibold transition
                    {{ Route::currentRouteName() === $link['route'] ? 'bg-brand-50 text-brand-700' : 'text-ink-700 hover:bg-ink-100' }}">
                    {{ $link['label'] }}
                    <i class="fas fa-chevron-right text-xs text-ink-400"></i>
                </a>
            @endforeach

            <div class="mt-3 grid grid-cols-2 gap-3">
                <a href="tel:+359897707804" class="btn btn-ghost text-sm">
                    <i class="fas fa-phone text-brand-500"></i> +359 897 70 7804
                </a>
                <a href="tel:+359899152547" class="btn btn-ghost text-sm">
                    <i class="fas fa-phone text-brand-500"></i> +359 899 15 2547
                </a>
                <a href="{{ route('contact') }}" wire:navigate @click="open = false" data-track="book" class="btn btn-primary text-sm col-span-2">
                    <i class="fas fa-calendar-check"></i> Запази час
                </a>
            </div>
        </div>
    </div>
</header>
