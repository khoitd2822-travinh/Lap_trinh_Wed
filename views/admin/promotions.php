    <!-- Quản lý khuyến mãi -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Khuyến mãi</title></head>
<body>
    <h1>Khuyến mãi</h1>
    <p><?= e($error) ?></p>

    <!-- Thêm mã -->
    <form method="post">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <input name="code" placeholder="Mã" maxlength="40" required>
        <select name="type">
            <option value="percent">Giảm %</option>
            <option value="fixed">Giảm tiền</option>
        </select>
        <input type="number" name="value" placeholder="Mức giảm" min="1" required>
        <input type="number" name="min" placeholder="Đơn tối thiểu" min="0">
        <input type="number" name="max" placeholder="Số lượt" min="1">
        Hết hạn: <input type="date" name="end">
        <button>Thêm mã</button>
    </form>

    <!-- Danh sách mã -->
    <form method="post">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <?php foreach ($promos as $p): ?>
            <p>
                <strong><?= e($p['code']) ?></strong> - giảm
                <?= $p['discount_type'] === 'percent' ? (int) $p['discount_value'] . '%' : format_price($p['discount_value']) ?>
                <button name="toggle" value="<?= (int) $p['id'] ?>"><?= $p['is_active'] ? 'Tắt' : 'Bật' ?></button>
            </p>
        <?php endforeach; ?>
    </form>
</body>
</html>