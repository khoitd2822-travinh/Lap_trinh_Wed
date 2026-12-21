<?php
require_once __DIR__ . '/../models/MenuItem.php';

class AdminMenuController
{
    /** Hiển thị trang quản lý và xử lý form. */
    public static function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16)); // chống gửi form giả

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');

            $name = trim($_POST['name'] ?? '');
            $price = (float) ($_POST['price'] ?? 0);
            // Bấm nút Nổi bật
            if (isset($_POST['featured'])) {
                MenuItem::toggleFeatured((int) $_POST['featured']);}
            if (isset($_POST['toggle'])) {
                MenuItem::toggle((int) $_POST['toggle']);
            } elseif ($name !== '' && $price > 0) {
                MenuItem::create($name, (int) $_POST['cat'], $price, trim($_POST['description'] ?? ''));
            }
            header('Location: index.php?page=admin_menu'); // tránh F5 thêm trùng
            exit;
        }

        $categories = MenuItem::categories();
        $items = MenuItem::allForAdmin();
        require __DIR__ . '/../views/admin/menu.php';
    }

        /** Trang sửa món và tải ảnh. */
    public static function edit(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $item = MenuItem::findForAdmin((int) ($_GET['id'] ?? 0));
        if (!$item) exit('Không tìm thấy món.');
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');
            $image = null;
            $file = $_FILES['image'] ?? null;

            // Chỉ kiểm tra khi có chọn ảnh
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $info = $file['error'] === UPLOAD_ERR_OK ? getimagesize($file['tmp_name']) : false;
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
                if ($ext) {
                    $image = bin2hex(random_bytes(8)) . '.' . $ext; // đặt tên mới cho an toàn
                    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../assets/images/' . $image)) {
                        $image = null;
                        $error = 'Không lưu được ảnh.';
                    }
                } else {
                    $error = 'Chỉ nhận ảnh JPG, PNG, WEBP dưới 2MB.';
                }
            }

            $name = trim($_POST['name'] ?? '');
            $price = (float) ($_POST['price'] ?? 0);
            if ($error === '' && $name !== '' && $price > 0) {
                MenuItem::update((int) $item['id'], $name, (int) $_POST['cat'], $price, trim($_POST['description'] ?? ''), $image);
                header('Location: index.php?page=admin_menu');
                exit;
            }
        }

        $categories = MenuItem::categories();
        require __DIR__ . '/../views/admin/menu_edit.php';
    }
}