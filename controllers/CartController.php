<?php
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../models/Promotion.php';

class CartController
{
    /** Hiển thị giỏ hàng và xử lý thêm, sửa số lượng. */
    public static function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $_SESSION['cart'] ??= []; // dạng: [id món => số lượng]

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');

            if (isset($_POST['add'])) { // thêm 1 phần
                $id = (int) $_POST['add'];
                if (MenuItem::find($id)) {
                    $_SESSION['cart'][$id] = min(($_SESSION['cart'][$id] ?? 0) + 1, 99);
                }
            } elseif (isset($_POST['coupon'])) { // lưu mã khách nhập
                $_SESSION['coupon'] = strtoupper(trim((string) $_POST['coupon']));
            } elseif (isset($_POST['remove'])) { // bấm nút Xóa
                unset($_SESSION['cart'][(int) $_POST['remove']]);
            } else { // cập nhật số lượng
                foreach ((array) ($_POST['qty'] ?? []) as $id => $qty) {
                    if (!isset($_SESSION['cart'][$id])) continue;
                    $qty = min((int) $qty, 99);
                    if ($qty > 0) $_SESSION['cart'][$id] = $qty;
                    else unset($_SESSION['cart'][$id]);
                }
            }
            header('Location: index.php?page=cart');
            exit;
        }

        // Giá luôn lấy từ database
        $lines = [];
        $total = 0;
        foreach ($_SESSION['cart'] as $id => $qty) {
            $item = MenuItem::find((int) $id);
            if (!$item) continue; // món đã ẩn thì bỏ qua
            $sum = $item['price'] * $qty;
            $lines[] = ['item' => $item, 'qty' => $qty, 'sum' => $sum];
            $total += $sum;
        }
                // Tính tiền giảm, kiểm tra lại mỗi lần tải trang
        $code = $_SESSION['coupon'] ?? '';
        $discount = 0;
        $message = '';
        if ($code !== '') {
            $promo = Promotion::findValid($code);
            if (!$promo) {
                $message = 'Mã không đúng hoặc đã hết hạn.';
            } elseif ($total < $promo['min_order_amount']) {
                $message = 'Mã này cần đơn từ ' . format_price($promo['min_order_amount']);
            } else {
                $discount = $promo['discount_type'] === 'percent'
                    ? $total * $promo['discount_value'] / 100
                    : $promo['discount_value'];
                $discount = min($discount, $total); // không giảm quá tổng tiền
                $message = 'Đã áp dụng mã ' . $code;
            }
        }
        require __DIR__ . '/../views/customer/cart.php';
    }
}