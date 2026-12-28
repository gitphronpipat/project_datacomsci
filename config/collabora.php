<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Collabora Online & WOPI Configuration
    |--------------------------------------------------------------------------
    | • อ่านค่าจาก .env ที่นี่จุดเดียว เพื่อให้ php artisan config:cache ทำงานได้สมบูรณ์บน Production
    | • ห้ามเรียก env() ใน Controller หรือ Blade View โดยตรง ให้ใช้ config('collabora.*') แทนเสมอ
    */
    'url' => rtrim((string) env('COLLABORA_URL', 'http://127.0.0.1:9980'), '/'),
    'wopi_host' => rtrim((string) env('WOPI_HOST', 'http://host.docker.internal:8000'), '/'),
    'internal_url' => rtrim((string) env('COLLABORA_INTERNAL_URL', 'http://127.0.0.1:9980'), '/'),
];
