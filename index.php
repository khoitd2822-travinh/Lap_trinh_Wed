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
// Mọi trang bắt đầu bằng "admin_" chỉ dành cho tài khoản quản lý
if (str_starts_with($page, 'admin_')) {
    $user = current_user();
    if (!$user || $user['role_code'] !== 'admin') {
        http_response_code(403);
        exit('Bạn không có quyền vào trang này. <a href="login.php">Đăng nhập</a>');
    }
}
if ($page === 'menu_detail') {
    MenuController::detail();
    exit;
}
// Đàm Thái Trí: quản lý bàn và bản mô phỏng phục vụ
if ($page === 'admin_tables') {
    require_once BASE_PATH . '/controllers/TableController.php';
    TableController::index();
    exit;
}
if ($page === 'admin_tri_preview') {
    render('admin/preview-tri', ['pageTitle' => 'Mô phỏng phục vụ - ' . config('app.name')]);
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
                // Duyệt hoặc xóa tùy nút được bấm
        if (isset($_POST['approve'])) Review::approve((int) $_POST['approve']);
        else Review::delete((int) ($_POST['delete'] ?? 0));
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
// Trang admin quản lý kho
if ($page === 'admin_inventory') {
    require_once __DIR__ . '/controllers/InventoryController.php';
    InventoryController::index();
    exit;
}

(new HomeController())->index();