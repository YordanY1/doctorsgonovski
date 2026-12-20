@component('layouts.app', [
    'metaTitle' => 'Страницата не е намерена | Doctors Gonovski',
    'metaDescription' => 'Страницата, която търсите, не съществува или е преместена.',
])
    <section class="flex flex-1 items-center bg-white py-24 lg:py-32">
        <div class="mx-auto max-w-2xl px-4 text-center sm:px-6">
            <div class="relative mx-auto h-24 w-full max-w-sm text-brand-500" aria-hidden="true">
                <svg class="ecg h-full w-full" viewBox="0 0 400 100" preserveAspectRatio="none">
                    <path d="M0 50 L150 50 L165 50 L175 20 L188 85 L200 50 L400 50" fill="none" stroke="currentColor" stroke-width="3" />
                </svg>
            </div>
            <p class="mt-6 font-display text-6xl font-extrabold text-ink-900">404</p>
            <h1 class="mt-4 font-display text-2xl font-bold text-ink-900 sm:text-3xl">Страницата не е намерена</h1>
            <p class="mt-4 text-lg text-ink-500">
                Може адресът да е сгрешен или статията да е преместена. Ето откъде да продължите:
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('home') }}" class="btn btn-primary"><i class="fas fa-house"></i> Начало</a>
                <a href="{{ route('blog') }}" class="btn btn-ghost"><i class="fas fa-newspaper"></i> Блог</a>
                <a href="{{ route('contact') }}" data-booking class="btn btn-ghost"><i class="fas fa-calendar-check"></i> Запази час</a>
            </div>
        </div>
    </section>
@endcomponent
