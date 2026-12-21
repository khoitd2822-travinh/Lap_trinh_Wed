<?php
require __DIR__ . '/config/init.php';
require BASE_PATH . '/controllers/HomeController.php';

// Điều hướng các trang thực đơn
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/controllers/MenuController.php';

$page = $_GET['page'] ?? '';
if ($page === 'menu') {
    MenuController::index();
    exit;
}
if ($page === 'menu_detail') {
    MenuController::detail();
    exit;
}
// Trang quản lý món
if ($page === 'admin_menu') {
    require_once __DIR__ . '/controllers/AdminMenuController.php';
    AdminMenuController::index();
    exit;
}
// Trang sửa món
if ($page === 'admin_edit') {
    require_once __DIR__ . '/controllers/AdminMenuController.php';
    AdminMenuController::edit();
    exit;
}
// Trang giỏ hàng
if ($page === 'cart') {
    require_once __DIR__ . '/controllers/CartController.php';
    CartController::index();
    exit;
}
// Trang admin xem và xóa đánh giá
if ($page === 'admin_reviews') {
    require_once __DIR__ . '/config/init.php';
    require_once __DIR__ . '/models/Review.php';
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['token'] ??= bin2hex(random_bytes(16));

    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
        Review::delete((int) ($_POST['delete'] ?? 0));
        header('Location: index.php?page=admin_reviews');
        exit;
    }

    $reviews = Review::all();
    require __DIR__ . '/views/admin/reviews.php';
    exit;
}
// Trang admin quản lý khuyến mãi
if ($page === 'admin_promo') {
    require_once __DIR__ . '/controllers/AdminPromoController.php';
    AdminPromoController::index();
    exit;
}

(new HomeController())->index();