<!-- Quản lý đánh giá -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Đánh giá của khách</title></head>
<body>
    <!-- Thanh menu admin -->
    <?php require __DIR__ . '/../layouts/admin_nav.php'; ?>
    <h1>Đánh giá của khách</h1>
    <form method="post">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <?php foreach ($reviews as $r): ?>
            <p>
                <strong><?= e($r['item_name'] ?? '') ?></strong> - <?= e($r['full_name']) ?>
                (<?= (int) $r['rating'] ?> sao): <?= e($r['comment'] ?? '') ?>
                <?php if ($r['status'] !== 'approved'): ?>
                    <button name="approve" value="<?= (int) $r['id'] ?>">Duyệt</button>
                <?php endif; ?>
                <button name="delete" value="<?= (int) $r['id'] ?>">Xóa</button>
            </p>
        <?php endforeach; ?>
    </form>
</body>
</html>