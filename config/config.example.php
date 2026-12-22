<?php
// config.php nằm trong .gitignore, KHÔNG đẩy lên GitHub.
return [
    'db' => [
        'host'    => 'db',
        'port'    => 3306,
        'name'    => 'restaurant_db',
        'user'    => 'root',
        'pass'    => 'root',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'Nhà hàng Hương Việt',
        'base_url' => '',
        'debug'    => true,
    ],
    'contact' => [
        'address' => '123 Đường ABC, TP. Hồ Chí Minh',
        'phone'   => '0900 000 000',
        'email'   => 'lienhe@example.com',
        'hours'   => '10:00 - 22:00 (mỗi ngày)',
    ],
    'chatbot' => [
        'api_key' => '',
        'model'   => 'gemini-3.5-flash-lite',
    ],
    'mail' => [
        // 'log' = ghi ra logs/mail.log để test/demo | 'smtp' = gửi email thật qua Gmail/SMTP
        'mode'        => 'log',
        'host'        => 'smtp.gmail.com',
        'port'        => 587,
        'encryption'  => 'tls',
        'username'    => '',
        'password'    => '', // Gmail App Password (16 ký tự)
        'from_email'  => '',
        'from_name'   => 'Nhà hàng Hương Việt',
        'admin_email' => 'lienhe@example.com',
    ],
];