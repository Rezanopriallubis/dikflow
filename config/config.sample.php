<?php
// Salin file ini menjadi config.php, lalu isi nilainya. JANGAN diunggah ke tempat publik.
return [
    'app_url'   => 'https://app.diklinko.com',   // alamat aplikasi Dikflow (tanpa garis miring di akhir)
    'timezone'  => 'Asia/Jakarta',
    'setup_key' => 'GANTI-DENGAN-KUNCI-ACAK-PANJANG', // dipakai sekali untuk membuat admin pertama

    // Database Dikflow (baca-tulis)
    'db' => [
        'host' => 'localhost',
        'name' => 'cpuser_dikflow',
        'user' => 'cpuser_dikflow',
        'pass' => 'ISI_PASSWORD',
    ],

    // Database OJS (user ini HANYA boleh SELECT)
    'ojs_db' => [
        'host'   => 'localhost',
        'name'   => 'cpuser_ojs',
        'user'   => 'cpuser_ojsro',
        'pass'   => 'ISI_PASSWORD',
        'prefix' => '',   // awalan tabel OJS bila ada, mis. 'ojs_'
    ],

    'ojs' => [
        // Kode keputusan editorial yang dianggap "diterima".
        // 1 = Accept, 17 = Accept & skip review (verifikasi lewat menu "Cek OJS" di dashboard).
        'accept_decisions' => [1, 17],
    ],

    'resend' => [
        'api_key'        => 're_XXXXXXXX',
        'from'           => 'Diklinko Billing <billing@diklinko.com>',
        'reply_to'       => 'editorial@diklinko.com',
        'webhook_secret' => '', // "whsec_..." dari Resend, opsional (untuk status terkirim/bounce)
    ],

    'org' => [
        'name'         => 'PT Diklinko Journals Publisher',
        'address'      => "Alamat lengkap perusahaan\nKota, Provinsi",
        'website'      => 'diklinko.id',
        'email'        => 'editorial@diklinko.com',
        'signer_name'  => 'Reza',
        'signer_title' => 'Direktur',
        'logo_file'    => '', // opsional: path file PNG/JPG logo, mis. __DIR__.'/logo.png'
    ],

    'billing' => [
        'default_fee' => 0,       // biaya publikasi bawaan (Rp), bisa diubah per invoice
        'due_days'    => 7,       // jatuh tempo (hari)
        'bank_info'   => "Bank ... a.n. PT Diklinko Journals Publisher\nNo. Rekening: ...",
    ],

    'sync' => [
        'interval_minutes' => 15, // sinkron otomatis saat dashboard dibuka bila lebih lama dari ini
    ],
];
