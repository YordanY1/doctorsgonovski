{{--
    Superdoc reviews widget. The embed code is generated per doctor in the Superdoc admin
    (Още -> Инструменти -> Уиджет с ревюта) and pasted into
    resources/views/partials/superdoc/{doctor}.blade.php. Nothing renders until that file exists.
--}}
@props(['doctor'])

@php
    $widgetView = 'partials.superdoc.' . $doctor;
@endphp

@if (view()->exists($widgetView))
    <div {{ $attributes->class('superdoc-reviews') }} data-superdoc-reviews="{{ $doctor }}">
        <h3 class="font-display text-lg font-bold text-ink-900">
            <i class="fas fa-star text-brand-500"></i> Отзиви от пациенти
        </h3>
        <div class="mt-4">
            @include($widgetView)
        </div>
    </div>
@endif
