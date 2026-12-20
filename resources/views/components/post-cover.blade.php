@props(['post', 'iconSize' => 'text-4xl', 'loading' => 'lazy'])

{{-- Fills a positioned, fixed-size box. The cover is always shown in full (Facebook visuals are
     often portrait or square) over a blurred copy of itself, like the gallery on /about. --}}
<i class="fas fa-heart-pulse absolute inset-0 grid place-items-center {{ $iconSize }} text-white/30"></i>

@if ($post->image)
    <div class="absolute inset-0 bg-ink-950">
        <img src="{{ asset('storage/' . $post->image) }}" alt="" aria-hidden="true" loading="{{ $loading }}" decoding="async"
            onerror="this.parentElement.remove()"
            class="h-full w-full scale-110 object-cover opacity-40 blur-2xl">
    </div>
    <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" loading="{{ $loading }}" decoding="async"
        onerror="this.remove()"
        class="absolute inset-0 h-full w-full object-contain">
@endif

@if ($post->video)
    <span class="absolute inset-0 grid place-items-center" aria-hidden="true">
        <span class="grid h-14 w-14 place-items-center rounded-full bg-white/90 text-lg text-brand-700 shadow-soft transition group-hover:scale-110">
            <i class="fas fa-play ml-0.5"></i>
        </span>
    </span>
@endif
