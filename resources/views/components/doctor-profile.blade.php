@props([
    'doctor',
    'title',
    'accent' => 'heart-pulse',
    'education' => null,
    'qualifications' => [],
    'specializations' => [],
    'biographyPoints' => [],
    'biographyText' => null,
])

@php
    $profile = config("clinic.doctors.{$doctor}");
    $name = $profile['name'];
@endphp

<article class="card overflow-hidden">
    <div class="grid lg:grid-cols-[400px_1fr]">
        {{-- Image column --}}
        <div class="relative min-h-[420px] lg:min-h-full">
            <img src="{{ asset($profile['photo']) }}" alt="{{ $name }}"
                class="absolute inset-0 h-full w-full object-cover object-top">
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950/90 via-ink-950/10 to-ink-950/20"></div>

            {{-- Contact actions --}}
            <div class="absolute right-4 top-4 flex gap-2">
                <a href="tel:{{ $profile['phone'] }}" aria-label="Обади се на {{ $name }}"
                    class="grid h-10 w-10 place-items-center rounded-full bg-white/95 text-brand-600 shadow hover:bg-brand-500 hover:text-white transition">
                    <i class="fas fa-phone"></i>
                </a>
                <a href="https://wa.me/{{ ltrim($profile['phone'], '+') }}" target="_blank" rel="noopener" aria-label="WhatsApp"
                    class="grid h-10 w-10 place-items-center rounded-full bg-white/95 text-green-600 shadow hover:bg-green-500 hover:text-white transition">
                    <i class="fab fa-whatsapp"></i>
                </a>
            </div>

            {{-- Name --}}
            <div class="absolute inset-x-5 bottom-5 text-white">
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-500 px-3 py-1 text-xs font-semibold">
                    <i class="fas fa-{{ $accent }}"></i> {{ $title }}
                </span>
                <h2 class="mt-3 font-display text-2xl font-bold leading-tight">{{ $name }}</h2>
            </div>
        </div>

        {{-- Content column --}}
        <div class="p-7 lg:p-10 space-y-8">
            @if ($education)
                <div class="flex gap-4">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-graduation-cap"></i>
                    </span>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink-900">Образование</h3>
                        <p class="mt-2 leading-relaxed text-ink-600">{{ $education }}</p>
                    </div>
                </div>
            @endif

            @if (!empty($qualifications))
                <div class="flex gap-4">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-certificate"></i>
                    </span>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink-900">Квалификации</h3>
                        <ul class="mt-3 space-y-2.5">
                            @foreach ($qualifications as $q)
                                <li class="flex gap-3 text-ink-600">
                                    <i class="fas fa-circle-check mt-1 text-brand-500"></i><span>{{ $q }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if (!empty($specializations))
                <div class="flex gap-4">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-star"></i>
                    </span>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink-900">Специализации</h3>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($specializations as $s)
                                <span class="pill">{{ $s }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if (!empty($biographyPoints))
                <div class="flex gap-4">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-user-group"></i>
                    </span>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink-900">Членства и участия</h3>
                        <ul class="mt-3 space-y-2.5">
                            @foreach ($biographyPoints as $b)
                                <li class="flex gap-3 text-ink-600">
                                    <i class="fas fa-circle-check mt-1 text-brand-500"></i><span>{{ $b }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($biographyText)
                <div class="flex gap-4">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-briefcase-medical"></i>
                    </span>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink-900">Професионален път</h3>
                        <p class="mt-2 leading-relaxed text-ink-600">{{ $biographyText }}</p>
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap gap-3 border-t border-ink-100 pt-6">
                @if ($profile['superdoc_url'])
                    <a href="{{ $profile['superdoc_url'] }}" target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="fas fa-calendar-check"></i> Запази час онлайн
                    </a>
                @endif
                <a href="tel:{{ $profile['phone'] }}" class="btn {{ $profile['superdoc_url'] ? 'btn-ghost' : 'btn-primary' }}">
                    <i class="fas fa-phone {{ $profile['superdoc_url'] ? 'text-brand-500' : '' }}"></i> {{ $profile['phone_display'] }}
                </a>
                <a href="{{ route('contact', ['lekar' => $doctor]) }}#zapitvane" class="btn btn-ghost">
                    <i class="fas fa-envelope text-brand-500"></i> Изпрати запитване
                </a>
            </div>
        </div>
    </div>

    <x-superdoc-reviews :doctor="$doctor" class="border-t border-ink-100 p-7 lg:p-10" />
</article>
