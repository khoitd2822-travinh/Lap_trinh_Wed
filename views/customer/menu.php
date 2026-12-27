<?php
// Dùng chung thanh menu của nhóm
$pageTitle = 'Thực đơn';
require __DIR__ . '/../layouts/header.php';
?>
<div class="container mt-4">
    <h1 class="section-title">Thực đơn</h1>
    <a href="index.php?page=cart">🛒 Xem giỏ hàng</a>

    <!-- Thanh tìm kiếm và bộ lọc -->
    <div class="row g-2 my-3 align-items-center">
        <div class="col-md-4">
            <input id="q" class="form-control" placeholder="Tìm tên món">
        </div>
        <div class="col-md-3">
            <select id="cat" class="form-select">
                <option value="0">Tất cả danh mục</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto form-check ms-2">
            <input type="checkbox" id="veg" class="form-check-input">
            <label for="veg" class="form-check-label">Món chay</label>
        </div>
        <div class="col-auto form-check">
            <input type="checkbox" id="onlyAvail" class="form-check-input">
            <label for="onlyAvail" class="form-check-label">Chỉ món còn</label>
        </div>
    </div>

    <p id="empty" class="text-muted" hidden>Không tìm thấy món nào.</p>

    <!-- Danh sách món, mỗi thẻ mang dữ liệu để JavaScript lọc -->
    <div class="row g-4">
        <?php foreach ($items as $item): ?>
            <?php $soldOut = !$item['is_available']; ?>
            <div class="col-sm-6 col-lg-4 item"
                 data-name="<?= e($item['name']) ?>"
                 data-cat="<?= (int) $item['category_id'] ?>"
                 data-veg="<?= (int) $item['is_vegetarian'] ?>"
                 data-avail="<?= (int) $item['is_available'] ?>">
                <div class="card dish-card h-100 <?= $soldOut ? 'opacity-50' : '' ?>">
                    <!-- Ảnh món, chưa có ảnh thì hiện khung trống -->
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= e($item['image_url']) ?>" class="card-img-top dish-img" alt="<?= e($item['name']) ?>">
                    <?php else: ?>
                        <div class="dish-img dish-placeholder">🍽️</div>
                    <?php endif; ?>

                    <div class="card-body">
                        <small class="text-muted"><?= e($item['category_name']) ?></small>
                        <h5 class="card-title">
                            <!-- Món hết thì không cho bấm vào -->
                            <?php if ($soldOut): ?>
                                <?= e($item['name']) ?>
                            <?php else: ?>
                                <a href="index.php?page=menu_detail&id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a>
                            <?php endif; ?>
                            <?php if ($item['is_vegetarian']): ?>
                                <span class="badge text-bg-success ms-1">Chay</span>
                            <?php endif; ?>
                            <?php if ($soldOut): ?>
                                <span class="badge text-bg-secondary ms-1">Hết món</span>
                            <?php endif; ?>
                        </h5>
                        <p class="price mb-0"><?= format_price($item['price']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="assets/js/menu.js"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>