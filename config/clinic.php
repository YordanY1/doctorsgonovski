<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Contact form
    |--------------------------------------------------------------------------
    |
    | Where the contact form sends patient inquiries. Every inquiry is also
    | kept in the admin panel ("Запитвания"), so nothing is lost when the
    | e-mail does not arrive.
    |
    */

    'contact_email' => env('CONTACT_EMAIL', 'g.kristijan@yahoo.com'),

    /*
    |--------------------------------------------------------------------------
    | Doctors
    |--------------------------------------------------------------------------
    |
    | The single source for names, photos and phone numbers: the "Запази час"
    | window, the contact form, the doctor cards and the phone buttons read
    | it. Online booking (Superdoc) is offered only where `superdoc_url` is
    | set: д-р Гоновски's booking button was removed on purpose in 2025.
    |
    */

    'doctors' => [
        'kulevska-gonovska' => [
            'name' => 'Д-р Иванка Кулевска-Гоновска',
            'specialty' => 'Кардиология',
            'role' => 'Кардиолог',
            'icon' => 'heart-pulse',
            'photo' => 'images/doctors/gonovskaa.jpg',
            'phone' => '+359897707804',
            'phone_display' => '+359 897 70 7804',
            'superdoc_url' => 'https://superdoc.bg/lekar/d-r-ivanka-kulevska-gonovska-9946',
        ],
        'gonovski' => [
            'name' => 'Д-р Кристиян Гоновски',
            'specialty' => 'Ортопедия и травматология',
            'role' => 'Ортопед',
            'icon' => 'bone',
            'photo' => 'images/doctors/gonovski.jpg',
            'phone' => '+359899152547',
            'phone_display' => '+359 899 15 2547',
            'superdoc_url' => null,
        ],
    ],

];
