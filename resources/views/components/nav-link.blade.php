@props(['route', 'label'])

@php
    $isActive = Route::currentRouteName() === $route;
@endphp

<a href="{{ route($route) }}" wire:navigate
    @class([
        'relative whitespace-nowrap px-3 py-2 text-[0.95rem] font-semibold rounded-full transition-colors duration-200 group',
        'text-brand-700' => $isActive,
        'text-ink-600 hover:text-brand-600' => ! $isActive,
    ])>
    {{ $label }}
    <span @class([
        'absolute left-1/2 -translate-x-1/2 bottom-1 h-0.5 rounded-full bg-brand-500 transition-all duration-300',
        'w-5' => $isActive,
        'w-0 group-hover:w-5' => ! $isActive,
    ])></span>
</a>
