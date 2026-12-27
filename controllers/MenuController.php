<?php
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../models/Review.php';

class MenuController
{
        /** Trang danh sách món: lấy đủ món, việc lọc do JavaScript làm. */
    public static function index(): void
    {
        $categories = MenuItem::categories();
        $items = MenuItem::allForCustomer();
        require __DIR__ . '/../views/customer/menu.php';
    }

    /** Trang chi tiết món và nhận đánh giá. */
    public static function detail(): void
    {
        $item = MenuItem::find((int) ($_GET['id'] ?? 0));
        if (!$item) {
            http_response_code(404);
            exit('Không tìm thấy món.');
        }

        // Mã bảo vệ form
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));

                // Chỉ người đã đăng nhập mới gửi được đánh giá
        $user = current_user();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');
            $rating = (int) ($_POST['rating'] ?? 0);
            if ($user && $rating >= 1 && $rating <= 5) {
                Review::add((int) $user['id'], (int) $item['id'], $rating, trim($_POST['comment'] ?? ''));
            }
            header('Location: index.php?page=menu_detail&id=' . (int) $item['id'] . '&sent=1');
            exit;
        }

        $reviews = Review::forItem((int) $item['id']);
        require __DIR__ . '/../views/customer/menu_detail.php';
    }
}