<div class="bg-white">
    <section class="pt-16 pb-20 lg:pt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="max-w-2xl">
                <span class="eyebrow">Блог</span>
                <h1 class="mt-4 font-display text-4xl md:text-5xl font-extrabold leading-tight text-ink-900">
                    Здравни съвети и <span class="gradient-text">новини</span>
                </h1>
                <p class="mt-5 text-lg text-ink-600">
                    Полезни статии, интервюта и новини от д-р Гоновски и д-р Кулевска-Гоновска.
                </p>
            </div>

            @if ($posts->isNotEmpty())
                @php $featured = $posts->first(); $rest = $posts->slice(1); @endphp

                {{-- Featured --}}
                <a href="/blog/{{ $featured->slug }}" wire:navigate
                    class="group mt-12 grid overflow-hidden rounded-4xl border border-ink-100 bg-white shadow-soft transition hover:-translate-y-1 hover:shadow-glow lg:grid-cols-2">
                    <div class="relative min-h-[260px] overflow-hidden bg-gradient-to-br from-brand-500 to-brand-700 lg:min-h-[420px]">
                        <i class="fas fa-heart-pulse absolute inset-0 grid place-items-center text-6xl text-white/30"></i>
                        <img src="{{ asset('storage/' . $featured->image) }}" alt="{{ $featured->title }}"
                            onerror="this.remove()"
                            class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                    </div>
                    <div class="flex flex-col justify-center p-8 lg:p-12">
                        <div class="flex items-center gap-3 text-sm">
                            <span class="pill">{{ $featured->excerpt }}</span>
                            <span class="text-ink-400">{{ $featured->created_at?->translatedFormat('d F Y') }}</span>
                        </div>
                        <h2 class="mt-4 font-display text-2xl font-bold leading-snug text-ink-900 group-hover:text-brand-700 transition lg:text-3xl">
                            {{ $featured->title }}
                        </h2>
                        <p class="mt-4 line-clamp-3 text-ink-600">
                            {{ \Illuminate\Support\Str::of(strip_tags($featured->content))->squish()->limit(180) }}
                        </p>
                        <span class="mt-6 inline-flex items-center gap-2 font-semibold text-brand-700">
                            Прочети статията <i class="fas fa-arrow-right text-sm transition group-hover:translate-x-1"></i>
                        </span>
                    </div>
                </a>

                {{-- Grid --}}
                @if ($rest->isNotEmpty())
                    <div class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($rest as $post)
                            @php $mins = max(1, (int) ceil(str_word_count(strip_tags($post->content)) / 180)); @endphp
                            <article wire:key="post-{{ $post->id }}"
                                class="group flex flex-col overflow-hidden rounded-3xl border border-ink-100 bg-white shadow-soft transition hover:-translate-y-1 hover:shadow-glow">
                                <a href="/blog/{{ $post->slug }}" wire:navigate
                                    class="relative block aspect-[16/10] overflow-hidden bg-gradient-to-br from-brand-500 to-brand-700">
                                    <i class="fas fa-heart-pulse absolute inset-0 grid place-items-center text-4xl text-white/30"></i>
                                    <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}"
                                        onerror="this.remove()"
                                        class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                    <span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm">
                                        {{ $post->excerpt }}
                                    </span>
                                </a>
                                <div class="flex flex-1 flex-col p-6">
                                    <div class="flex items-center gap-3 text-xs text-ink-400">
                                        <span>{{ $post->created_at?->translatedFormat('d F Y') }}</span>
                                        <span class="h-1 w-1 rounded-full bg-ink-300"></span>
                                        <span>{{ $mins }} мин четене</span>
                                    </div>
                                    <h3 class="mt-3 font-display text-lg font-bold leading-snug text-ink-900 transition group-hover:text-brand-700">
                                        <a href="/blog/{{ $post->slug }}" wire:navigate>{{ $post->title }}</a>
                                    </h3>
                                    <div class="mt-5 flex items-center justify-between border-t border-ink-100 pt-4">
                                        <a href="/blog/{{ $post->slug }}" wire:navigate
                                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                                            Прочети <i class="fas fa-arrow-right text-xs"></i>
                                        </a>
                                        @if ($post->external_url)
                                            <a href="{{ $post->external_url }}" target="_blank" rel="noopener"
                                                class="text-sm text-ink-400 hover:text-brand-600 transition" aria-label="Външен източник">
                                                <i class="fas fa-arrow-up-right-from-square"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="mt-16 rounded-4xl border border-dashed border-ink-200 bg-ink-50 py-20 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-white text-2xl text-brand-500 shadow-soft">
                        <i class="fas fa-newspaper"></i>
                    </span>
                    <p class="mt-5 font-display text-xl font-bold text-ink-900">Няма публикувани статии</p>
                    <p class="mt-2 text-ink-500">Очаквайте скоро полезно съдържание от нашия екип.</p>
                </div>
            @endif
        </div>
    </section>
</div>
