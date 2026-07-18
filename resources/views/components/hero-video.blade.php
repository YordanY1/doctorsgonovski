@props([
    'src' => null,
    'poster' => null,
])

<section class="relative min-h-[92vh] w-full overflow-hidden bg-ink-950">
    {{-- Media --}}
    <video class="absolute inset-0 h-full w-full object-cover" autoplay muted loop playsinline
        preload="metadata" aria-hidden="true" tabindex="-1"
        @if ($poster) poster="{{ asset($poster) }}" @endif>
        <source src="{{ asset($src) }}" type="video/mp4" />
    </video>

    {{-- Scrims: darken + brand tint from the left for readable text --}}
    <div class="absolute inset-0 bg-gradient-to-r from-ink-950/90 via-ink-950/60 to-ink-950/30"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-transparent to-ink-950/40"></div>
    <div class="pointer-events-none absolute -left-40 top-1/3 h-96 w-96 rounded-full bg-brand-600/25 blur-3xl"></div>

    {{-- Content --}}
    <div class="relative z-10 mx-auto flex min-h-[92vh] max-w-7xl flex-col justify-center px-4 sm:px-6 lg:px-8 py-24">
        {{ $slot }}
    </div>

    {{-- ECG heartbeat trace along the bottom --}}
    <div class="absolute inset-x-0 bottom-0 z-10 text-brand-500">
        <svg class="ecg h-16 w-full opacity-80" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 30 L420 30 L448 30 L462 10 L478 50 L494 30 L560 30 L590 30 L604 2 L620 58 L636 30 L1200 30" />
        </svg>
    </div>

    {{-- Scroll cue --}}
    <a href="#intro" aria-label="Надолу"
        class="absolute bottom-6 left-1/2 z-20 hidden -translate-x-1/2 flex-col items-center gap-2 text-white/70 md:flex">
        <span class="text-[0.7rem] font-semibold uppercase tracking-[0.2em]">Разгледай</span>
        <span class="grid h-9 w-9 place-items-center rounded-full border border-white/30">
            <i class="fas fa-chevron-down animate-bounce"></i>
        </span>
    </a>
</section>
