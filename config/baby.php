<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pengingat Pembaruan Data Bayi
    |--------------------------------------------------------------------------
    |
    | Jumlah hari maksimal sebelum sistem mengingatkan orang tua untuk
    | memperbarui berat dan tinggi badan bayi agar rekomendasi ukuran akurat.
    |
    */
    'reminder_days' => (int) env('BABY_REMINDER_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Durasi Tunda Pengingat ("Ingatkan Nanti")
    |--------------------------------------------------------------------------
    */
    'snooze_days' => (int) env('BABY_REMINDER_SNOOZE_DAYS', 7),
];
