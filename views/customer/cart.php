<!-- Giao diện giỏ hàng -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Giỏ hàng</title></head>
<body>
    <a href="index.php?page=menu">← Tiếp tục chọn món</a>
    <h1>Giỏ hàng</h1>

    <?php if (!$lines): ?>
        <p>Giỏ hàng đang trống.</p>
    <?php else: ?>
                <form method="post" action="index.php?page=cart">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">

            <!-- Nút ẩn: để nhấn Enter trong ô số lượng không bị xóa nhầm món -->
            <button style="display:none"></button>

            <?php foreach ($lines as $line): ?>
                <p>
                    <?= e($line['item']['name']) ?> x
                    <input type="number" name="qty[<?= (int) $line['item']['id'] ?>]" value="<?= (int) $line['qty'] ?>"
                           min="1" max="99" onchange="this.form.submit()">
                    <?= format_price($line['item']['price']) ?>

                    <!-- Xóa riêng món này -->
                    <button name="remove" value="<?= (int) $line['item']['id'] ?>">Xóa</button>
                </p>
            <?php endforeach; ?>

            <p><strong>Tổng: <?= format_price($total) ?></strong></p>
        </form>
                <!-- Nhập mã giảm giá -->
        <form method="post" action="index.php?page=cart">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input name="coupon" placeholder="Mã giảm giá" value="<?= e($code) ?>">
            <button>Áp dụng</button>
        </form>
        <p><?= e($message) ?></p>

        <p>Giảm: <?= format_price($discount) ?></p>
        <p><strong>Thanh toán: <?= format_price($total - $discount) ?></strong></p>
    <?php endif; ?>
</body>
</html>