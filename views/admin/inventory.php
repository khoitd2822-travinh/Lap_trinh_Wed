<!-- Quản lý kho nguyên liệu -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Kho nguyên liệu</title></head>
<body>
        <!-- Thanh menu admin -->
    <?php require __DIR__ . '/../layouts/admin_nav.php'; ?>
    <h1>Kho nguyên liệu</h1>
    <p><?= e($error) ?></p>

    <!-- Thêm nguyên liệu -->
    <form method="post">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <input name="new_name" placeholder="Tên nguyên liệu" required>
        <input name="unit" placeholder="Đơn vị (kg, lít...)" required>
        <input type="number" name="min" placeholder="Mức tối thiểu" min="0" step="0.001">
        <button>Thêm</button>
    </form>

    <!-- Mỗi nguyên liệu một form nhập/xuất -->
    <?php foreach ($ingredients as $i): ?>
        <form method="post">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
            <p>
                <strong><?= e($i['name']) ?></strong>: <?= (float) $i['stock_qty'] ?> <?= e($i['unit']) ?>
                <?php if ($i['stock_qty'] <= $i['min_qty']): ?>
                    <span style="color:red">⚠ Sắp hết</span>
                <?php endif; ?>
                <select name="type">
                    <option value="in">Nhập</option>
                    <option value="out">Xuất</option>
                    <option value="adjust">Kiểm kê</option>
                </select>
                <input type="number" name="qty" min="0" step="0.001" required>
                <button>Lưu</button>
            </p>
        </form>
    <?php endforeach; ?>
</body>
</html>