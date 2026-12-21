<!-- Giao diện quản lý món -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Quản lý món</title></head>
<body>
        <!-- Thanh menu admin -->
    <?php require __DIR__ . '/../layouts/admin_nav.php'; ?>
    <h1>Quản lý món</h1>

    <!-- Thêm món mới -->
    <form method="post" action="index.php?page=admin_menu">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <input name="name" placeholder="Tên món" required>
        <select name="cat">
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="price" placeholder="Giá" min="1000" step="1000" required>
        <input name="description" placeholder="Mô tả">
        <button>Thêm món</button>
    </form>

    <!-- Danh sách món -->
    <form method="post" action="index.php?page=admin_menu">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <?php foreach ($items as $item): ?>
            <p>
                <?= e($item['name']) ?> - <?= e($item['category_name']) ?> -
                <?= number_format((float) $item['price'], 0, ',', '.') ?> đ

                <a href="index.php?page=admin_edit&id=<?= (int) $item['id'] ?>">Sửa</a>
                <!-- Ẩn/hiện món -->
                <button name="toggle" value="<?= (int) $item['id'] ?>">
                    <?= $item['is_available'] ? 'Ẩn' : 'Hiện' ?>
                </button>

                <!-- Bật/tắt món nổi bật ở trang chủ -->
                <button name="featured" value="<?= (int) $item['id'] ?>">
                    <?= $item['is_featured'] ? 'Bỏ nổi bật' : 'Đặt nổi bật' ?>
                </button>
            </p>
        <?php endforeach; ?>
    </form>
</body>
</html>