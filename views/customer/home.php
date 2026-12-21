<!-- Banner -->
<section class="hero text-white text-center">
    <div class="container py-5">
        <h1 class="display-5 fw-bold"><?= e(config('app.name')) ?></h1>
        <p class="lead mb-4">Hương vị truyền thống, không gian ấm cúng, phục vụ tận tâm.</p>
        <a href="#" class="btn btn-warning btn-lg me-2">Đặt bàn ngay</a>
        <a href="#featured" class="btn btn-outline-light btn-lg">Xem món nổi bật</a>
    </div>
</section>

<!-- Khuyến mãi -->
<section id="promotions" class="container mt-5">
    <h2 class="section-title">Khuyến mãi đang chạy</h2>
    <?php if (empty($promotions)): ?>
        <p class="text-muted">Hiện chưa có chương trình khuyến mãi.</p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($promotions as $p): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="promo-card h-100">
                        <span class="badge text-bg-danger mb-2">
                            <?= $p['discount_type'] === 'percent'
                                ? 'Giảm ' . (int) $p['discount_value'] . '%'
                                : 'Giảm ' . format_price($p['discount_value']) ?>
                        </span>
                        <h5>Ưu đãi <?= e($p['code']) ?></h5>
                        <p class="mb-1 small">Mã: <strong><?= e($p['code']) ?></strong></p>
                        <p class="mb-0 small text-muted">
                            <!-- ends_at để trống nghĩa là không giới hạn -->
                            <?= empty($p['ends_at'])
                                ? 'Không giới hạn thời gian'
                                : 'Đến hết ' . date('d/m/Y', strtotime($p['ends_at'])) ?>
                            <?php if ((float) $p['min_order_amount'] > 0): ?>
                                &middot; Đơn từ <?= format_price($p['min_order_amount']) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Món nổi bật -->
<section id="featured" class="container mt-5">
    <h2 class="section-title">Món nổi bật</h2>
    <?php if (empty($featured)): ?>
        <p class="text-muted">Chưa có món nổi bật.</p>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($featured as $item): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="card dish-card h-100">
                        <?php if (!empty($item['image']) && is_file(__DIR__ . '/../../assets/images/' . $item['image'])): ?>
                            <img src="assets/images/<?= e($item['image']) ?>" class="card-img-top dish-img" alt="<?= e($item['name']) ?>">
                        <?php else: ?>
                            <div class="dish-img dish-placeholder">🍽️</div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted"><?= e($item['category_name']) ?></small>
                            <h5 class="card-title">
                                <?= e($item['name']) ?>
                                <?php if (!empty($item['is_vegetarian'])): ?>
                                    <span class="badge text-bg-success ms-1">Chay</span>
                                <?php endif; ?>
                            </h5>
                            <p class="card-text small flex-grow-1"><?= e($item['description']) ?></p>
                            <p class="price mb-0"><?= format_price($item['price']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>