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
        'model'   => '',
    ],
];