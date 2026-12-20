<div class="bg-white">
    {{-- ======================================================= INTRO --}}
    <section class="pt-16 pb-10 lg:pt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="eyebrow">Контакти</span>
                <h1 class="mt-4 font-display text-4xl md:text-5xl font-extrabold leading-tight text-ink-900">
                    Свържете се с <span class="gradient-text">нас</span>
                </h1>
                <p class="mt-5 text-lg text-ink-600">
                    Имате въпрос или искате да запишете час? Пишете ни — ще ви отговорим възможно най-бързо.
                </p>
            </div>
        </div>
    </section>

    {{-- =============================================== INFO + FORM --}}
    <section class="pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr]">
                {{-- Info column --}}
                <div class="space-y-4">
                    <a href="https://www.google.com/maps/search/?api=1&query=бул.+Шипка+23,+Пловдив" target="_blank"
                        rel="noopener" class="card flex items-start gap-4 p-6 transition hover:-translate-y-0.5 hover:shadow-soft">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-location-dot text-lg"></i>
                        </span>
                        <div>
                            <p class="font-display font-bold text-ink-900">Адрес</p>
                            <p class="mt-1 text-ink-600">бул. „Шипка“ 23, Пловдив</p>
                            <p class="mt-1 text-sm font-semibold text-brand-600">Виж в Google Maps →</p>
                        </div>
                    </a>

                    <div class="card flex items-start gap-4 p-6">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-phone text-lg"></i>
                        </span>
                        <div class="space-y-3">
                            <p class="font-display font-bold text-ink-900">Телефони</p>
                            <div>
                                <a href="tel:+359897707804" class="font-medium text-ink-700 hover:text-brand-600 transition">+359 897 70 7804</a>
                                <p class="text-sm text-ink-400">Д-р Иванка Кулевска-Гоновска</p>
                            </div>
                            <div>
                                <a href="tel:+359899152547" class="font-medium text-ink-700 hover:text-brand-600 transition">+359 899 15 2547</a>
                                <p class="text-sm text-ink-400">Д-р Кристиян Гоновски</p>
                            </div>
                        </div>
                    </div>

                    <a href="mailto:g.kristijan@yahoo.com" class="card flex items-start gap-4 p-6 transition hover:-translate-y-0.5 hover:shadow-soft">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-envelope text-lg"></i>
                        </span>
                        <div>
                            <p class="font-display font-bold text-ink-900">Имейл</p>
                            <p class="mt-1 break-all text-ink-600">g.kristijan@yahoo.com</p>
                        </div>
                    </a>

                    <div class="card flex items-start gap-4 p-6">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-clock text-lg"></i>
                        </span>
                        <div>
                            <p class="font-display font-bold text-ink-900">Прегледи</p>
                            <p class="mt-1 text-ink-600">По предварително записан час</p>
                            <p class="mt-1 text-sm text-ink-400">Пловдив &amp; Асеновград</p>
                        </div>
                    </div>
                </div>

                {{-- Form column --}}
                <div id="zapitvane" class="card scroll-mt-28 p-7 sm:p-9">
                    <h2 class="font-display text-2xl font-bold text-ink-900">Изпратете запитване</h2>
                    <p class="mt-2 text-ink-500">Оставете телефон и ще ви се обадим, за да уточним удобен час.</p>

                    @if ($success)
                        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800" role="status">
                            <i class="fas fa-circle-check mt-0.5 text-green-600"></i>
                            <p class="text-sm font-medium">Благодарим Ви! Съобщението е изпратено успешно — ще се свържем с вас скоро.</p>
                        </div>
                    @endif

                    <form wire:submit.prevent="send" class="mt-6 space-y-5" novalidate>
                        <div>
                            <label for="contact-doctor" class="mb-1.5 block text-sm font-semibold text-ink-700">При кой лекар?</label>
                            <select id="contact-doctor" wire:model="doctor" class="w-full rounded-xl border border-ink-200 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100 focus:outline-none">
                                <option value="">Не съм сигурен / общ въпрос</option>
                                @foreach ($doctors as $key => $doctorInfo)
                                    <option value="{{ $key }}" @selected($doctor === $key)>{{ $doctorInfo['name'] }} — {{ $doctorInfo['specialty'] }}</option>
                                @endforeach
                            </select>
                            @error('doctor') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="contact-name" class="mb-1.5 block text-sm font-semibold text-ink-700">Вашето име</label>
                                <input id="contact-name" type="text" wire:model="fullName" placeholder="Име и фамилия" autocomplete="name"
                                    class="w-full rounded-xl border border-ink-200 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100 focus:outline-none">
                                @error('fullName') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="contact-phone" class="mb-1.5 block text-sm font-semibold text-ink-700">Телефон</label>
                                <input id="contact-phone" type="tel" wire:model="phone" placeholder="08X XXX XXXX" autocomplete="tel" inputmode="tel"
                                    class="w-full rounded-xl border border-ink-200 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100 focus:outline-none">
                                @error('phone') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="contact-email" class="mb-1.5 block text-sm font-semibold text-ink-700">
                                Имейл <span class="font-normal text-ink-400">(по желание)</span>
                            </label>
                            <input id="contact-email" type="email" wire:model="emailAddress" placeholder="you@example.com" autocomplete="email"
                                class="w-full rounded-xl border border-ink-200 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100 focus:outline-none">
                            @error('emailAddress') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="contact-message" class="mb-1.5 block text-sm font-semibold text-ink-700">Вашето съобщение</label>
                            <textarea id="contact-message" wire:model="message" rows="5" placeholder="Как можем да ви помогнем? Например: искам час за преглед следващата седмица."
                                class="w-full rounded-xl border border-ink-200 bg-white px-4 py-3 text-ink-900 placeholder:text-ink-400 transition focus:border-brand-400 focus:ring-4 focus:ring-brand-100 focus:outline-none"></textarea>
                            @error('message') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                        </div>

                        {{-- Honeypot: invisible to people, bots fill it in --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="contact-website">Уебсайт</label>
                            <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                        </div>

                        <button type="submit" wire:loading.attr="disabled" wire:target="send"
                            class="btn btn-primary w-full sm:w-auto disabled:opacity-70">
                            <span wire:loading.remove wire:target="send"><i class="fas fa-paper-plane"></i> Изпрати запитване</span>
                            <span wire:loading wire:target="send" class="inline-flex items-center gap-2">
                                <i class="fas fa-spinner fa-spin"></i> Изпращане…
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================= MAP --}}
    {{-- Google Maps sets its own cookies, so the map loads only when the visitor asks for it --}}
    <section class="pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div x-data="{ showMap: false }" class="relative h-[460px] overflow-hidden rounded-4xl bg-ink-50 shadow-soft ring-1 ring-ink-100">
                <template x-if="showMap">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d11835.037029215568!2d24.7987875!3d42.1340368!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14acd193468a68b9%3A0x83655cded4bb9e6e!2sDOCTORS%20Gonovski!5e0!3m2!1sbg!2sbg!4v1691823121289!5m2!1sbg!2sbg"
                        class="h-full w-full border-0" allowfullscreen loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" title="Doctors Gonovski — карта"></iframe>
                </template>

                <div x-show="!showMap" class="flex h-full flex-col items-center justify-center gap-5 px-6 text-center">
                    <span class="grid h-16 w-16 place-items-center rounded-full bg-white text-2xl text-brand-500 shadow-soft">
                        <i class="fas fa-map-location-dot"></i>
                    </span>
                    <div>
                        <p class="font-display text-xl font-bold text-ink-900">бул. „Шипка“ 23, Пловдив</p>
                        <p class="mt-1 text-sm text-ink-500">Картата се зарежда от Google Maps, който използва свои бисквитки.</p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-3">
                        <button type="button" @click="showMap = true" class="btn btn-primary">
                            <i class="fas fa-map"></i> Покажи картата
                        </button>
                        <a href="https://www.google.com/maps/search/?api=1&query=бул.+Шипка+23,+Пловдив" target="_blank" rel="noopener"
                            class="btn btn-ghost">
                            Отвори в Google Maps <i class="fas fa-arrow-up-right-from-square text-sm"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
