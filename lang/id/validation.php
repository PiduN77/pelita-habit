<?php

return [
    'after_or_equal' => ':Attribute harus :date atau setelahnya.',
    'before_or_equal' => ':Attribute harus :date atau sebelumnya.',
    'between' => [
        'numeric' => ':Attribute harus antara :min dan :max.',
        'string' => ':Attribute harus :min sampai :max karakter.',
    ],
    'boolean' => ':Attribute harus ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'date_format' => 'Format :attribute tidak valid.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute tidak ditemukan.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'max' => [
        'array' => ':Attribute maksimal :max item.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus mengandung huruf.',
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus mengandung angka.',
        'symbols' => ':Attribute harus mengandung simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Pilih yang lain.',
    ],
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'timezone' => ':Attribute harus berupa zona waktu yang valid.',
    'unique' => ':Attribute sudah dipakai.',

    'attributes' => [
        'activity_date' => 'tanggal',
        'activity_time' => 'jam',
        'color' => 'warna',
        'current_password' => 'kata sandi saat ini',
        'date' => 'tanggal',
        'description' => 'deskripsi',
        'email' => 'email',
        'frequency_type' => 'frekuensi',
        'icon' => 'ikon',
        'name' => 'nama',
        'note' => 'catatan',
        'password' => 'kata sandi',
        'start_date' => 'tanggal mulai',
        'target_per_week' => 'target per minggu',
        'timezone' => 'zona waktu',
        'title' => 'judul',
        'username' => 'username',
        'week_starts_on' => 'awal minggu',
    ],

    'custom' => [
        'username' => [
            'regex' => 'Username hanya boleh berisi huruf, angka, titik, dan garis bawah.',
        ],
    ],
];
