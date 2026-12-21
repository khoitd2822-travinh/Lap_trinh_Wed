<?php
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../models/Promotion.php';
require_once __DIR__ . '/../models/Order.php';

class CartController
{
    /** Hiển thị giỏ hàng và xử lý thêm, sửa số lượng. */
    public static function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $_SESSION['cart'] ??= []; // dạng: [id món => số lượng]

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['order'])) {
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
            } elseif ($total < $promo['min_order']) {
                $message = 'Mã này cần đơn từ ' . format_price($promo['min_order']);
            } else {
                $discount = $promo['discount_type'] === 'percent'
                    ? $total * $promo['discount_value'] / 100
                    : $promo['discount_value'];
                $discount = min($discount, $total); // không giảm quá tổng tiền
                $message = 'Đã áp dụng mã ' . $code;
            }
        }
        // Danh sách bàn để khách chọn
        $tables = db()->query("SELECT id, name, area, capacity FROM dining_tables
            WHERE status <> 'maintenance' ORDER BY name")->fetchAll();
        // Khách bấm Đặt hàng
        $error = '';
        if (isset($_POST['order']) && $lines) {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $type = in_array($_POST['type'] ?? '', ['dine_in', 'delivery'], true) ? $_POST['type'] : 'takeaway';
            // Chỉ nhận bàn có trong danh sách
            $tableId = (int) ($_POST['table_id'] ?? 0);
            $tableId = $type === 'dine_in' && in_array($tableId, array_column($tables, 'id')) ? $tableId : null;
            $address = trim($_POST['address'] ?? '');

            if ($name === '' || $phone === '' || ($type === 'delivery' && $address === '')
                || ($type === 'dine_in' && !$tableId)) {
                $error = 'Vui lòng nhập đủ thông tin, chọn bàn hoặc địa chỉ.';
            } else {
                $id = Order::create(
                    [current_user()['id'] ?? null, $discount > 0 ? $promo['id'] : null, $type,
                     $name, $phone, $address, $total, $discount, $total - $discount, $tableId],
                    $lines,
                    $discount > 0 ? (int) $promo['id'] : null
                );
                unset($_SESSION['cart'], $_SESSION['coupon']); // đặt xong thì làm trống giỏ
                header('Location: index.php?page=cart&ordered=' . $id);
                exit;
            }
        }
        require __DIR__ . '/../views/customer/cart.php';
    }
}