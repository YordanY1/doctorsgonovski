{{--
    "Запази час" window. Opened by any link with [data-booking] (see resources/js/booking.js);
    without JavaScript those links simply lead to the contact page. A doctor key in the event
    (data-booking="gonovski") shows only that doctor, with a way back to both.
--}}
@php($doctors = config('clinic.doctors'))

<div x-data="{ open: false, doctor: null, doctors: @js(array_keys($doctors)) }"
    x-on:open-booking.window="doctor = doctors.includes($event.detail?.doctor) ? $event.detail.doctor : null; open = true"
    x-on:keydown.escape.window="open = false"
    x-show="open" x-cloak data-booking-modal
    class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6"
    role="dialog" aria-modal="true" aria-labelledby="booking-title">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink-950/60 backdrop-blur-sm" @click="open = false"></div>

    <div x-show="open" x-trap.noscroll="open"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-6 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="relative max-h-[92vh] w-full overflow-y-auto rounded-t-4xl bg-white p-6 shadow-glow sm:rounded-4xl sm:p-8"
        :class="doctor ? 'max-w-md' : 'max-w-3xl'">
        <div class="flex items-start justify-between gap-4">
            <div>
                <span class="eyebrow">Запази час</span>
                <h2 id="booking-title" class="mt-3 font-display text-2xl font-extrabold text-ink-900 sm:text-3xl"
                    x-text="doctor ? 'Как предпочитате?' : 'При кой лекар искате час?'">
                    При кой лекар искате час?
                </h2>
            </div>
            <button type="button" @click="open = false" aria-label="Затвори"
                class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink-100 text-ink-600 transition hover:bg-ink-200">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <div class="mt-6 grid gap-4" :class="doctor ? '' : 'sm:grid-cols-2'">
            @foreach ($doctors as $key => $doctor)
                <div wire:key="booking-{{ $key }}" x-show="!doctor || doctor === @js($key)"
                    class="flex flex-col rounded-3xl border border-ink-100 bg-ink-50/60 p-5">
                    <div class="flex items-center gap-4">
                        <img src="{{ asset($doctor['photo']) }}" alt="{{ $doctor['name'] }}" loading="lazy"
                            class="h-16 w-16 shrink-0 rounded-2xl object-cover object-top ring-1 ring-ink-100">
                        <div>
                            <p class="font-display font-bold leading-snug text-ink-900">{{ $doctor['name'] }}</p>
                            <p class="mt-1 text-sm font-semibold text-brand-600">
                                <i class="fas fa-{{ $doctor['icon'] }}"></i> {{ $doctor['specialty'] }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-1 flex-col justify-end gap-2.5">
                        @if ($doctor['superdoc_url'])
                            <a href="{{ $doctor['superdoc_url'] }}" target="_blank" rel="noopener" class="btn btn-primary justify-center">
                                <i class="fas fa-calendar-check"></i> Запази онлайн
                            </a>
                            <p class="-mt-1 text-center text-xs text-ink-400">Свободните часове в Superdoc</p>
                        @endif

                        <a href="tel:{{ $doctor['phone'] }}"
                            class="btn {{ $doctor['superdoc_url'] ? 'btn-ghost' : 'btn-primary' }} justify-center">
                            <i class="fas fa-phone"></i> {{ $doctor['phone_display'] }}
                        </a>

                        <a href="{{ route('contact', ['lekar' => $key]) }}#zapitvane" @click="open = false"
                            class="btn btn-ghost justify-center">
                            <i class="fas fa-envelope"></i> Изпрати запитване
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" x-show="doctor" x-cloak @click="doctor = null"
            class="mx-auto mt-4 flex items-center gap-2 text-sm font-semibold text-brand-600 transition hover:text-brand-700">
            <i class="fas fa-user-doctor"></i> Вижте и другия лекар
        </button>

        <p class="mt-6 text-center text-sm text-ink-500">
            <i class="fas fa-location-dot text-brand-500"></i>
            Прегледи в Пловдив и Асеновград, по предварително записан час.
        </p>
    </div>
</div>
