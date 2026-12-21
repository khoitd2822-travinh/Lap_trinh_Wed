<?php
// Chạy: docker compose exec web php database/create_user.php <email> <mật_khẩu> <vai_trò> "<Họ tên>"
// Vai trò: admin | cashier | waiter | kitchen | customer
if (PHP_SAPI !== 'cli') {
    exit('Chỉ chạy bằng dòng lệnh.');
}
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/helpers.php';
require BASE_PATH . '/config/database.php';
require BASE_PATH . '/models/User.php';

[, $email, $password, $role, $name] = $argv + [null, null, null, null, null];
$roles = ['admin', 'cashier', 'waiter', 'kitchen', 'customer'];

if (!$email || !$password || !in_array($role, $roles, true) || !$name) {
    exit("Cách dùng: php database/create_user.php <email> <mật_khẩu> <vai_trò> \"<Họ tên>\"\n");
}
if (User::emailExists(strtolower($email))) {
    exit("Email đã tồn tại.\n");
}
$id = User::create($name, strtolower($email), $password, null, $role);
echo "Đã tạo tài khoản #$id ($role): $email\n";