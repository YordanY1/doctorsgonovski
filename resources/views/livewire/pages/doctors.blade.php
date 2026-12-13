<div>
    {{-- ======================================================= INTRO --}}
    <section class="bg-white pt-16 pb-10 lg:pt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="eyebrow">Нашият екип</span>
                <h1 class="mt-4 font-display text-4xl md:text-5xl font-extrabold leading-tight text-ink-900">
                    Специалистите, на които <span class="gradient-text">можете да разчитате</span>
                </h1>
                <p class="mt-6 text-lg leading-relaxed text-ink-600">
                    Запознайте се с лекарите на Doctors Gonovski — професионализъм, опит и индивидуален подход
                    към всеки пациент.
                </p>
            </div>
        </div>
    </section>

    {{-- ==================================================== PROFILES --}}
    <section class="bg-ink-50 py-14 lg:py-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <x-doctor-profile name="Д-р Иванка Кулевска-Гоновска" title="Кардиолог" img="doctors/gonovskaa.jpg"
                accent="heart-pulse" phone="+359899152547" whatsapp="+359899152547"
                link="https://superdoc.bg/lekar/d-r-ivanka-kulevska-gonovska-9946" superdoc="kulevska-gonovska"
                education="Завършва Медицински университет София в 2011 г. Своята специалност Кардиология придобива през 2016 г. Успешно завършва магистратура по Социална медицина и здравен мениджмънт."
                :qualifications="[
                    'Член на Български лекарски съюз и Дружество на кардиолозите в България',
                    'Член на ESC (Европейско дружество на кардиолозите)',
                    'Участие в многобройни европейски и национални конгреси и семинари по специалността',
                ]" :biographyPoints="[]"
                biographyText="След своето дипломиране 2012 г. д-р Кулевска-Гоновска работи в УМБАЛ Царица Йоанна - ИСУЛ София, МЦ Димед и ДКЦ 6 Пловдив. Към момента приема пациенти в собствен кабинет в Пловдив и Асеновград и е част от екипа специалисти на ДКЦ Пълмед Пловдив. Владее английски и немски език." />

            <x-doctor-profile name="Д-р Кристиян Гоновски" title="Ортопед" img="doctors/gonovski.jpg"
                accent="bone" phone="+359899152547" whatsapp="+359899152547"
                link="https://superdoc.bg/lekar/d-r-kristian-gonovski-9873" superdoc="gonovski"
                education="Завършва Медицински университет Пловдив през 2009 г. Своята специалност Ортопедия и травматология придобива през 2015 г. През 2014 г. придобива ОКС магистър по Обществено здраве и здравен мениджмънт – професионална квалификация „Здравен мениджър”."
                :qualifications="[
                    'Курс по Артроскопия и Ендопротезиране на стави',
                    'Курс Колянна хирургия в Stolzalpe, Австрия',
                    'АО сертификат от Европейското дружество по травматология от Graz Австрия по хирургия на тазобедрена става и фрактури на таза',
                ]" :specializations="['Ехография на тазобедрените стави при деца', 'Хирургия на ръка']" :biographyPoints="[
                    'Член на Български лекарски съюз и Българска ортопедична и травматологична асоциация БОТА',
                    'Член на Българската асоциация по артроскопия и спортна травматология БААСТ',
                    'Участие в многобройни национални конгреси и семинари по специалността',
                ]"
                biographyText="След своето дипломиране през 2009 г. д-р Гоновски започва работа в УМБАЛ Пловдив. От 2016 г. до момента е част от екипа специалисти на МЦ 6 Пловдив. От 2017 г. практикува в УМБАЛ Еврохоспитал, Пловдив, а от 2019 г. работи като специалист ортопед-травматолог в УМБАЛ Пълмед Пловдив." />
        </div>
    </section>

    {{-- ========================================================= CTA --}}
    <section class="bg-ink-50 pb-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-4xl bg-gradient-to-br from-brand-500 to-brand-700 px-6 py-12 text-center sm:px-12">
                <h2 class="font-display text-2xl md:text-3xl font-extrabold text-white">Нуждаете се от преглед?</h2>
                <p class="mx-auto mt-3 max-w-xl text-white/90">Свържете се с нас за удобен час при подходящия специалист.</p>
                <div class="mt-7 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('contact') }}" wire:navigate data-track="book" class="btn bg-white text-brand-700 hover:-translate-y-0.5">
                        <i class="fas fa-calendar-check"></i> Запази час
                    </a>
                    <a href="tel:+359897707804" class="btn btn-outline-light">
                        <i class="fas fa-phone"></i> +359 897 70 7804
                    </a>
                    <a href="tel:+359899152547" class="btn btn-outline-light">
                        <i class="fas fa-phone"></i> +359 899 15 2547
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
