<section class="bg-white py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
            <div class="max-w-2xl">
                <span class="eyebrow">Екипът</span>
                <h2 class="mt-4 font-display text-3xl md:text-4xl font-extrabold text-ink-900">
                    Лекарите зад <span class="gradient-text">Doctors Gonovski</span>
                </h2>
                <p class="mt-4 text-lg text-ink-500">
                    Семеен екип от специалисти с дългогодишен опит в водещи болници в България и обучения в Европа.
                </p>
            </div>
            <a href="{{ route('doctors') }}" wire:navigate class="btn btn-ghost shrink-0">
                Виж профилите <i class="fas fa-arrow-right text-sm"></i>
            </a>
        </div>

        <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:max-w-3xl lg:mx-auto">
            <x-doctor-card name="Д-р Иванка Кулевска-Гоновска" title="Кардиолог" img="images/doctors/gonovskaa.jpg"
                phone="+359899152547" whatsapp="+359899152547" accent="heart-pulse"
                link="https://superdoc.bg/lekar/d-r-ivanka-kulevska-gonovska-9946" />

            <x-doctor-card name="Д-р Кристиян Гоновски" title="Ортопед" img="images/doctors/gonovski.jpg"
                phone="+359899152547" whatsapp="+359899152547" accent="bone"
                link="https://superdoc.bg/lekar/d-r-kristian-gonovski-9873" />
        </div>
    </div>
</section>
