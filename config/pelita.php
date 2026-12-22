<?php

return [

    // Kosong: terbuka di lokal, ditutup di production.
    'registration_code' => env('REGISTRATION_CODE'),

    // Dibuat dengan `php artisan reminders:key`.
    'vapid_private_key' => env('VAPID_PRIVATE_KEY'),

];
