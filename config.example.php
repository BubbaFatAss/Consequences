<?php
// Example config - copy this to config.php and fill in real values.
return [
    'db' => [
        'host' => 'YOUR_DB_HOST',
        'dbname' => 'YOUR_DB_NAME',
        'user' => 'YOUR_DB_USER',
        'pass' => 'YOUR_DB_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'base_url' => 'https://yourdomain.example/consequences',
    'kid_cookie_days' => 365,
    'upload_dir' => __DIR__ . '/uploads',
    // Optional SMTP configuration for sending emails (password resets, invites)
    'smtp' => [
        'host' => '',
        'port' => 587,
        'user' => '',
        'pass' => '',
        'secure' => 'tls', // or 'ssl' or ''
        'from_email' => 'no-reply@yourdomain.com',
        'from_name' => 'Consequences App',
    ],
    // Debug/testing options
    'debug' => [
        // if true, API will return password reset tokens in responses for testing only
        'return_reset_token' => false,
    ],
];
