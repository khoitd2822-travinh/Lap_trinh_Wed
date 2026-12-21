<?php
require_once __DIR__ . '/../models/Promotion.php';

class AdminPromoController
{
    /** Trang quản lý khuyến mãi. */
    public static function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');

            if (isset($_POST['toggle'])) {
                Promotion::toggle((int) $_POST['toggle']);
            } else {
                $code = strtoupper(trim($_POST['code'] ?? ''));
                $type = ($_POST['type'] ?? '') === 'percent' ? 'percent' : 'fixed';
                $value = (float) ($_POST['value'] ?? 0);

                // Kiểm tra dữ liệu trước khi lưu
                if ($code === '' || $value <= 0 || ($type === 'percent' && $value > 100)) {
                    $error = 'Mã hoặc mức giảm không hợp lệ.';
                } elseif (in_array($code, array_column(Promotion::all(), 'code'), true)) {
                    $error = 'Mã này đã có.';
                } else {
                    Promotion::create([
                        $code, $type, $value,
                        max(0, (float) ($_POST['min'] ?? 0)),
                        (int) ($_POST['max'] ?? 0) ?: null, // trống = không giới hạn
                        empty($_POST['end']) ? null : $_POST['end'] . ' 23:59:59',
                    ]);
                }
            }
            if ($error === '') {
                header('Location: index.php?page=admin_promo');
                exit;
            }
        }

        $promos = Promotion::all();
        require __DIR__ . '/../views/admin/promotions.php';
    }
}