<x-filament-panels::page>
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <x-filament::section>
            <x-slot name="heading">Какво прави тази страница?</x-slot>
            <x-slot name="description">
                Генерира <code>sitemap.xml</code> с всички страници и статии от блога, за да улесни индексирането от търсачките.
            </x-slot>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div @class([
                        'flex h-11 w-11 items-center justify-center rounded-xl',
                        'bg-primary-50 text-primary-600 dark:bg-primary-500/10' => $exists,
                        'bg-gray-100 text-gray-400 dark:bg-white/5' => ! $exists,
                    ])>
                        <x-filament::icon icon="heroicon-o-map" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="font-semibold text-gray-950 dark:text-white">
                            @if ($exists)
                                Sitemap е наличен
                            @else
                                Все още не е генериран
                            @endif
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if ($lastGenerated)
                                Последно обновен {{ $lastGenerated->diffForHumans() }}
                                ({{ $lastGenerated->translatedFormat('d F Y, H:i') }})
                            @else
                                Натиснете бутона горе вдясно, за да го създадете.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($exists)
                    <x-filament::button tag="a" href="{{ $sitemapUrl }}" target="_blank" color="gray"
                        icon="heroicon-m-arrow-top-right-on-square">
                        Отвори sitemap.xml
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Съвет</x-slot>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Генерирайте sitemap отново, след като публикувате или премахнете статия, за да е винаги актуален.
            </p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
