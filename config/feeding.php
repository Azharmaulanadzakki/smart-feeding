<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feeding Device Driver
    |--------------------------------------------------------------------------
    | "simulator" dipakai selama perangkat ESP32 belum tersedia. Ketika
    | integrasi MQTT diaktifkan, cukup tambahkan driver "mqtt" pada
    | FeedingDeviceManager tanpa mengubah FeedingService.
    */
    'driver' => env('FEEDING_DRIVER', 'simulator'),

    'simulator' => [
        // Probabilitas kegagalan simulasi (0 - 1) agar alur gagal juga teruji.
        'failure_rate' => (float) env('FEEDING_SIMULATOR_FAILURE_RATE', 0.05),
        'latency_ms' => (int) env('FEEDING_SIMULATOR_LATENCY_MS', 850),
    ],

    'queue' => [
        // Batas perintah yang diproses dalam satu kali eksekusi antrean.
        'batch_size' => (int) env('FEEDING_QUEUE_BATCH_SIZE', 25),
    ],

    /*
    | Konfigurasi masa depan (belum dipakai pada tahap simulasi).
    */
    'mqtt' => [
        'host' => env('MQTT_HOST'),
        'port' => env('MQTT_PORT', 1883),
        'username' => env('MQTT_USERNAME'),
        'password' => env('MQTT_PASSWORD'),
        'command_topic' => env('MQTT_COMMAND_TOPIC', 'smartfeeding/command'),
        'status_topic' => env('MQTT_STATUS_TOPIC', 'smartfeeding/status'),
    ],
];
