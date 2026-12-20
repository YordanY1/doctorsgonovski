@props([
    'doctor',
    'title',
    'accent' => 'heart-pulse',
])

@php
    $profile = config("clinic.doctors.{$doctor}");
@endphp

<div class="group card overflow-hidden flex flex-col transition duration-300 hover:-translate-y-1 hover:shadow-glow">
    {{-- Image --}}
    <div class="relative aspect-[4/5] overflow-hidden">
        <img src="{{ asset($profile['photo']) }}" alt="{{ $profile['name'] }}"
            class="h-full w-full object-cover object-top transition duration-700 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950/85 via-ink-950/10 to-transparent"></div>

        {{-- Specialty pill --}}
        <span class="absolute left-4 top-4 inline-flex items-center gap-2 rounded-full bg-white/95 px-3 py-1.5 text-xs font-semibold text-brand-700 shadow-sm">
            <i class="fas fa-{{ $accent }} text-brand-500"></i> {{ $title }}
        </span>

        {{-- Quick contact --}}
        <div class="absolute right-4 top-4 flex gap-2">
            <a href="tel:{{ $profile['phone'] }}" aria-label="Обади се на {{ $profile['name'] }}"
                class="grid h-9 w-9 place-items-center rounded-full bg-white/95 text-brand-600 shadow-sm hover:bg-brand-500 hover:text-white transition">
                <i class="fas fa-phone text-sm"></i>
            </a>
            <a href="https://wa.me/{{ ltrim($profile['phone'], '+') }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                class="grid h-9 w-9 place-items-center rounded-full bg-white/95 text-green-600 shadow-sm hover:bg-green-500 hover:text-white transition">
                <i class="fab fa-whatsapp"></i>
            </a>
        </div>

        {{-- Name over image --}}
        <div class="absolute inset-x-4 bottom-4 text-white">
            <p class="font-display text-lg font-bold leading-tight">{{ $profile['name'] }}</p>
        </div>
    </div>

    {{-- Footer --}}
    <div class="flex items-center justify-between gap-3 p-4">
        <a href="{{ route('doctors') }}" wire:navigate
            class="text-sm font-semibold text-ink-600 hover:text-brand-600 transition inline-flex items-center gap-1.5">
            Профил <i class="fas fa-arrow-right text-xs"></i>
        </a>
        <a href="{{ route('contact', ['lekar' => $doctor]) }}#zapitvane" data-booking="{{ $doctor }}"
            class="btn btn-primary px-4 py-2 text-sm">
            Запази час
        </a>
    </div>
</div>
