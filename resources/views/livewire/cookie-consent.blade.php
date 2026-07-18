<div>
    @if ($show)
        <div class="fixed inset-x-4 bottom-4 z-[60] md:inset-x-0 md:bottom-6">
            <div class="mx-auto flex max-w-3xl flex-col items-center gap-4 rounded-3xl border border-ink-100 bg-white/95 p-5 shadow-glow backdrop-blur md:flex-row md:p-6">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                    <i class="fas fa-cookie-bite text-lg"></i>
                </span>
                <p class="flex-1 text-center text-sm text-ink-600 md:text-left">
                    Използваме бисквитки, за да подобрим вашето изживяване. С използването на сайта се съгласявате с
                    нашата
                    <a href="{{ route('terms-of-use') }}" wire:navigate class="font-semibold text-brand-600 underline underline-offset-2">
                        Политика за бисквитки</a>.
                </p>
                <div class="flex w-full gap-2 md:w-auto">
                    <button wire:click="decline"
                        class="flex-1 rounded-full bg-ink-100 px-5 py-2.5 text-sm font-semibold text-ink-700 transition hover:bg-ink-200 md:flex-none">
                        Отказвам
                    </button>
                    <button wire:click="accept" class="btn btn-primary flex-1 px-5 py-2.5 text-sm md:flex-none">
                        Приемам
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
