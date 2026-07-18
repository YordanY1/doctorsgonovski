<div class="bg-white">
    {{-- Header --}}
    <section class="border-b border-ink-100 bg-ink-50 py-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="eyebrow">Правна информация</span>
            <h1 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                Общи условия и защита на личните данни
            </h1>
            <p class="mt-4 text-ink-600">Регламент (ЕС) 2016/679 (GDPR) · Последна актуализация: 10 февруари 2025 г.</p>
        </div>
    </section>

    <section class="py-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @php
                $sections = [
                    ['scale-balanced', 'Регламент (ЕС) 2016/679', '<p>От 25 май 2018 г. за всички граждани на Европейския съюз влиза в сила новият регламент за защита на личните данни – Регламент (ЕС) 2016/679.</p>'],
                    ['shield-halved', 'Политика за защита на личните данни', '<p>Настоящата политика описва как съхраняваме, обработваме и защитаваме Вашата лична информация.</p><ul><li>Ако не сте съгласни с обработката на личните Ви данни, не ни ги предоставяйте.</li><li>В определени случаи Вашето съгласие може да не е необходимо.</li><li>Контролният орган е Комисията за защита на личните данни.</li></ul>'],
                    ['book', 'Понятия', '<p><strong>Лични данни:</strong> Всяка информация, която може да идентифицира дадено лице.</p><p><strong>Обработване на лични данни:</strong> Всяко действие, свързано с личните данни.</p>'],
                    ['user-check', 'Вашите права', '<ul><li>Право на достъп</li><li>Право на поправка</li><li>Право на изтриване</li><li>Право на ограничаване на обработването</li><li>Право на възражение</li><li>Право на преносимост</li><li>Право на подаване на жалба</li></ul>'],
                    ['lock', 'Сигурност на данните', '<p>Вашите лични данни се съхраняват защитено и се обработват криптирано чрез HTTPS.</p>'],
                    ['cookie-bite', 'Политика за бисквитките', '<p>На сайта използваме бисквитки, за да гарантираме правилното функциониране, да анализираме поведението и да предоставяме персонализирано съдържание. Имате възможност да управлявате бисквитките чрез настройките на браузъра.</p>'],
                ];
            @endphp

            @foreach ($sections as [$icon, $title, $body])
                <div class="card p-7">
                    <div class="flex items-center gap-4">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                            <i class="fas fa-{{ $icon }}"></i>
                        </span>
                        <h2 class="font-display text-xl font-bold text-ink-900">{{ $title }}</h2>
                    </div>
                    <div class="article-body mt-4 text-base">{!! $body !!}</div>
                </div>
            @endforeach

            {{-- Contacts --}}
            <div class="rounded-4xl bg-ink-950 p-8 text-white">
                <h2 class="font-display text-xl font-bold">Контакти</h2>
                <p class="mt-2 text-ink-300">За въпроси относно обработката на личните Ви данни:</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="mailto:g.kristijan@yahoo.com" class="btn btn-primary">
                        <i class="fas fa-envelope"></i> g.kristijan@yahoo.com
                    </a>
                    <a href="tel:+359897707804" class="btn btn-outline-light">
                        <i class="fas fa-phone"></i> +359 897 70 7804
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
