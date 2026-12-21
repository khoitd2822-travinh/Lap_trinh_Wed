<?php
// Dùng chung header của nhóm
$pageTitle = 'Giỏ hàng';
require __DIR__ . '/../layouts/header.php';
?>
<div class="container mt-4" style="max-width:720px">
    <h1 class="section-title">Giỏ hàng</h1>
    <?php if (isset($_GET['ordered'])): ?>
        <div class="alert alert-success">Đặt hàng thành công, mã đơn #<?= (int) $_GET['ordered'] ?></div>
    <?php endif; ?>
    <a href="index.php?page=menu">← Tiếp tục chọn món</a>

    <?php if (!$lines): ?>
        <p class="mt-3">Giỏ hàng đang trống.</p>
    <?php else: ?>
        <!-- Danh sách món -->
        <form method="post" action="index.php?page=cart" class="mt-3">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <button style="display:none"></button> <!-- để phím Enter không xóa nhầm -->
            <?php foreach ($lines as $line): ?>
                <div class="d-flex align-items-center gap-3 border-bottom py-2">
                    <span class="flex-grow-1"><?= e($line['item']['name']) ?></span>
                    <input type="number" class="form-control" style="width:80px"
                           name="qty[<?= (int) $line['item']['id'] ?>]" value="<?= (int) $line['qty'] ?>"
                           min="1" max="99" onchange="this.form.submit()">
                    <span><?= format_price($line['item']['price']) ?></span>
                    <button class="btn btn-sm btn-outline-danger" name="remove" value="<?= (int) $line['item']['id'] ?>">Xóa</button>
                </div>
            <?php endforeach; ?>
        </form>

        <!-- Mã giảm giá -->
        <form method="post" action="index.php?page=cart" class="d-flex gap-2 mt-3">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <input class="form-control" name="coupon" placeholder="Mã giảm giá" value="<?= e($code) ?>">
            <button class="btn btn-warning text-nowrap">Áp dụng</button>
        </form>
        <p class="small mt-1"><?= e($message) ?></p>

        <!-- Tổng tiền -->
        <div class="text-end">
            <p class="mb-1">Tổng: <?= format_price($total) ?></p>
            <p class="mb-1">Giảm: <?= format_price($discount) ?></p>
            <h4>Thanh toán: <?= format_price($total - $discount) ?></h4>
        </div>
                <!-- Thông tin đặt hàng -->
        <form method="post" action="index.php?page=cart" class="mt-4 mb-4">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <p class="text-danger"><?= e($error) ?></p>
            <input class="form-control mb-2" name="name" placeholder="Họ tên" required>
            <input class="form-control mb-2" name="phone" placeholder="Số điện thoại" required>
                        <select class="form-select mb-2" name="type" id="type">
                <option value="dine_in">Ăn tại chỗ</option>
                <option value="takeaway">Đến lấy</option>
                <option value="delivery">Giao hàng</option>
            </select>
            <!-- Chỉ hiện khi ăn tại chỗ -->
            <select class="form-select mb-2" name="table_id" id="table">
                <?php foreach ($tables as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?> - <?= e($t['area']) ?> (<?= (int) $t['capacity'] ?> chỗ)</option>
                <?php endforeach; ?>
            </select>
            <!-- Chỉ hiện khi giao hàng -->
            <input class="form-control mb-2" name="address" id="address" placeholder="Địa chỉ giao hàng">
            <script>
                const loai = document.getElementById('type');
                function doiO() {
                    document.getElementById('table').hidden = loai.value !== 'dine_in';
                    document.getElementById('address').hidden = loai.value !== 'delivery';
                }
                loai.addEventListener('change', doiO);
                doiO();
            </script>
            <button class="btn btn-success w-100" name="order" value="1">Đặt hàng</button>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>