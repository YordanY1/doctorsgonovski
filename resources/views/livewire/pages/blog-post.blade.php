<div class="bg-white">
    @php $mins = $post->readingMinutes(); @endphp

    <article class="pt-10 pb-16 lg:pt-14">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-2 text-sm text-ink-400">
                <a href="{{ route('blog') }}" wire:navigate class="hover:text-brand-600 transition">Блог</a>
                <i class="fas fa-angle-right text-xs"></i>
                <span class="truncate text-ink-500">{{ \Illuminate\Support\Str::limit($post->title, 40) }}</span>
            </nav>

            {{-- Meta --}}
            <div class="mt-6 flex flex-wrap items-center gap-3 text-sm">
                <span class="pill">{{ $post->excerpt }}</span>
                <span class="text-ink-400">{{ $post->created_at?->translatedFormat('d F Y') }}</span>
                <span class="h-1 w-1 rounded-full bg-ink-300"></span>
                <span class="text-ink-400">{{ $mins }} мин четене</span>
            </div>

            <h1 class="mt-4 font-display text-3xl md:text-4xl font-extrabold leading-tight text-ink-900">
                {{ $post->title }}
            </h1>
        </div>

        {{-- Cover: the image (or the video) keeps its own proportions, over a blurred copy of itself --}}
        <div class="mx-auto mt-8 max-w-4xl px-4 sm:px-6 lg:px-8">
            @if ($post->video || $post->image)
                <div class="relative overflow-hidden rounded-4xl shadow-soft {{ $post->video ? 'bg-ink-950' : 'bg-ink-100' }}">
                    @if ($post->image)
                        <img src="{{ asset('storage/' . $post->image) }}" alt="" aria-hidden="true" onerror="this.remove()"
                            class="absolute inset-0 h-full w-full scale-125 object-cover blur-2xl {{ $post->video ? 'opacity-40' : 'opacity-60 saturate-150' }}">
                    @endif

                    @if ($post->video)
                        <video src="{{ asset('storage/' . $post->video) }}"
                            @if ($post->image) poster="{{ asset('storage/' . $post->image) }}" @endif
                            controls playsinline preload="metadata" aria-label="{{ $post->title }}"
                            class="relative mx-auto block max-h-[80vh] w-auto max-w-full">
                        </video>
                    @else
                        <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}"
                            onerror="this.parentElement.remove()"
                            class="relative mx-auto block max-h-[80vh] w-auto max-w-full">
                    @endif
                </div>
            @else
                <div class="relative aspect-[16/9] overflow-hidden rounded-4xl bg-gradient-to-br from-brand-500 to-brand-700 shadow-soft">
                    <i class="fas fa-heart-pulse absolute inset-0 grid place-items-center text-6xl text-white/30"></i>
                </div>
            @endif
        </div>

        {{-- Body --}}
        <div class="mx-auto mt-10 max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="article-body">
                {!! $post->content !!}
            </div>

            @if ($post->external_url)
                <a href="{{ $post->external_url }}" target="_blank" rel="noopener"
                    class="mt-8 flex items-center gap-3 rounded-2xl border border-brand-100 bg-brand-50 p-5 transition hover:border-brand-300">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white text-brand-600 ring-1 ring-brand-100">
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </span>
                    <span>
                        <span class="block font-semibold text-ink-900">Прочети оригиналния източник</span>
                        <span class="block text-sm text-ink-500">Отваря се в нов раздел</span>
                    </span>
                </a>
            @endif

            {{-- Booking prompt: readers become patients --}}
            <div data-article-booking
                class="mt-10 rounded-3xl bg-gradient-to-br from-brand-500 to-brand-700 p-6 text-white shadow-glow sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-display text-xl font-extrabold sm:text-2xl">Имате въпрос към нашите лекари?</p>
                        <p class="mt-1.5 text-white/90">Запишете час при кардиолог или ортопед в Пловдив и Асеновград.</p>
                    </div>
                    <a href="{{ route('contact') }}" data-booking
                        class="btn shrink-0 bg-white text-brand-700 hover:-translate-y-0.5 hover:shadow-lg">
                        <i class="fas fa-calendar-check"></i> Запази час
                    </a>
                </div>
            </div>

            {{-- Share + back --}}
            <div class="mt-10 flex flex-col items-start justify-between gap-4 border-t border-ink-100 pt-6 sm:flex-row sm:items-center">
                <a href="{{ route('blog') }}" wire:navigate
                    class="inline-flex items-center gap-2 font-semibold text-ink-700 hover:text-brand-600 transition">
                    <i class="fas fa-arrow-left text-sm"></i> Назад към блога
                </a>
                <div class="flex items-center gap-2">
                    <span class="text-sm text-ink-400">Сподели:</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
                        target="_blank" rel="noopener" aria-label="Сподели във Facebook"
                        class="grid h-9 w-9 place-items-center rounded-full bg-ink-100 text-ink-600 hover:bg-brand-500 hover:text-white transition">
                        <i class="fab fa-facebook-f text-sm"></i>
                    </a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}"
                        target="_blank" rel="noopener" aria-label="Сподели в LinkedIn"
                        class="grid h-9 w-9 place-items-center rounded-full bg-ink-100 text-ink-600 hover:bg-brand-500 hover:text-white transition">
                        <i class="fab fa-linkedin-in text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </article>

    {{-- Related --}}
    @if (!empty($related) && $related->isNotEmpty())
        <section class="border-t border-ink-100 bg-ink-50 py-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-display text-2xl font-bold text-ink-900">Още от блога</h2>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $r)
                        <a href="/blog/{{ $r->slug }}" wire:navigate wire:key="rel-{{ $r->id }}"
                            class="group flex flex-col overflow-hidden rounded-3xl border border-ink-100 bg-white shadow-soft transition hover:-translate-y-1">
                            <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-brand-500 to-brand-700">
                                <x-post-cover :post="$r" icon-size="text-3xl" />
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <span class="text-xs text-ink-400">{{ $r->created_at?->translatedFormat('d F Y') }}</span>
                                <h3 class="mt-2 font-display text-base font-bold leading-snug text-ink-900 transition group-hover:text-brand-700">
                                    {{ \Illuminate\Support\Str::limit($r->title, 70) }}
                                </h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
