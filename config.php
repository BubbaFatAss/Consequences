<?php
// Edit these values for your Dreamhost deployment
return [
    'db' => [
        'host' => 'localhost',
        'dbname' => 'consequences_db',
        'user' => 'consequences_user',
        'pass' => 'change_me',
        'charset' => 'utf8mb4',
    ],
    'base_url' => 'https://yourdomain.example/consequences',
    'kid_cookie_days' => 365,
    'upload_dir' => __DIR__ . '/uploads',
];
