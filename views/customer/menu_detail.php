<!-- Giao diện chi tiết món -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title><?= e($item['name']) ?></title></head>
<body>
    <a href="index.php?page=menu">← Quay lại thực đơn</a>
    <h1><?= e($item['name']) ?></h1>
    <p>Danh mục: <?= e($item['category_name']) ?></p>
    <p>Giá: <?= format_price($item['price']) ?></p>
    <p><?= e($item['description'] ?? '') ?></p>

    <!-- Thêm vào giỏ -->
    <form method="post" action="index.php?page=cart">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <button name="add" value="<?= (int) $item['id'] ?>">Thêm vào giỏ</button>
    </form>

    <!-- Gửi đánh giá -->
    <h2>Đánh giá (<?= (int) $item['rating_count'] ?>) - <?= number_format((float) $item['avg_rating'], 1) ?>/5 ⭐</h2>
    <form method="post" action="index.php?page=menu_detail&id=<?= (int) $item['id'] ?>">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <input name="reviewer" placeholder="Tên của bạn" maxlength="100" required>
        <select name="rating">
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>"><?= $i ?> sao</option>
            <?php endfor; ?>
        </select>
        <input name="comment" placeholder="Nhận xét">
        <button>Gửi đánh giá</button>
    </form>

    <!-- Danh sách đánh giá -->
    <?php foreach ($reviews as $r): ?>
        <p><strong><?= e($r['reviewer_name']) ?></strong> (<?= (int) $r['rating'] ?> sao): <?= e($r['comment']) ?></p>
    <?php endforeach; ?>
</body>
</html>