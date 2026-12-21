<?php
// Dùng chung thanh menu của nhóm
$pageTitle = 'Thực đơn';
require __DIR__ . '/../layouts/header.php';
?>
<div class="container mt-4">
    <h1 class="section-title">Thực đơn</h1>
    <a href="index.php?page=cart">🛒 Xem giỏ hàng</a>

    <!-- Tìm và lọc món -->
    <div class="my-3">
        <input id="q" placeholder="Tìm tên món">
        <select id="cat">
            <option value="0">Tất cả</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <p id="empty" hidden>Không tìm thấy món nào.</p>

    <!-- Danh sách món -->
    <?php foreach ($items as $item): ?>
        <div class="item" data-name="<?= e($item['name']) ?>" data-cat="<?= (int) $item['category_id'] ?>">
            <h5><a href="index.php?page=menu_detail&id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a></h5>
            <p><?= e($item['category_name']) ?> - <?= format_price($item['price']) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<script src="assets/js/menu.js"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>