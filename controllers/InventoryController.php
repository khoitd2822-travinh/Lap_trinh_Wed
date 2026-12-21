<?php
require_once __DIR__ . '/../models/Ingredient.php';

class InventoryController
{
    /** Trang quản lý kho. */
    public static function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) exit('Phiên không hợp lệ.');

            if (isset($_POST['new_name'])) { // thêm nguyên liệu
                $name = trim($_POST['new_name']);
                $unit = trim($_POST['unit'] ?? '');
                if ($name !== '' && $unit !== '') {
                    Ingredient::create($name, $unit, max(0, (float) ($_POST['min'] ?? 0)));
                }
            } else { // nhập, xuất, kiểm kê
                $type = (string) ($_POST['type'] ?? '');
                $qty = (float) ($_POST['qty'] ?? -1);
                $valid = in_array($type, ['in', 'out', 'adjust'], true)
                    && ($qty > 0 || ($type === 'adjust' && $qty == 0));
                if (!$valid) $error = 'Số lượng không hợp lệ.';
                elseif (!Ingredient::move((int) $_POST['id'], $type, $qty)) $error = 'Kho không đủ để xuất.';
            }
            if ($error === '') {
                header('Location: index.php?page=admin_inventory');
                exit;
            }
        }

        $ingredients = Ingredient::all();
        require __DIR__ . '/../views/admin/inventory.php';
    }
}