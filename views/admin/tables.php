<?php
defined('BASE_PATH') && isset($tables) or exit;
$tablesUrl = static function (string $area = '', ?int $edit = null): string {
    $params = ['page' => 'admin_tables'];
    if ($area !== '') $params['area'] = $area;
    if ($edit !== null) $params['edit'] = $edit;
    return url('index.php?' . http_build_query($params));
};
$currentUrl = $tablesUrl($area);
$colors = ['available' => 'success', 'occupied' => 'primary', 'reserved' => 'warning', 'maintenance' => 'secondary'];
require BASE_PATH . '/views/layouts/admin_nav.php';
$counts = array_count_values(array_column($tables, 'status'));
?>
<section class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="section-title h2 mb-2">Quản lý bàn</h1>
            <p class="text-muted mb-0"><?= count($tables) ?> bàn &middot; <?= (int) array_sum(array_column($tables, 'capacity')) ?> chỗ ngồi &middot; <?= e($area === '' ? 'Toàn nhà hàng' : $area) ?></p>
        </div>
        <a href="<?= e(url('index.php?page=admin_tri_preview')) ?>" class="btn btn-outline-secondary btn-sm">Xem mô phỏng tuần 1</a>
    </div>
    <div class="row g-2 mb-4">
        <?php foreach (DiningTable::STATES as $key => $label): ?>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <span class="small"><?= e($label) ?></span>
                    <strong class="fs-3"><?= (int) ($counts[$key] ?? 0) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card border-0 shadow-sm p-3 p-lg-4 mb-4" id="table-form">
        <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Sửa thông tin bàn' : 'Thêm bàn mới' ?></h2>
        <form method="post" action="<?= e($currentUrl) ?>" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'create' ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
                <input type="hidden" name="original" value="<?= e(DiningTable::snapshot($edit)) ?>">
            <?php endif; ?>
            <label class="col-12 col-md-3">Tên bàn
                <input required name="name" maxlength="30" class="form-control" placeholder="Bàn 01" value="<?= e($edit['name'] ?? '') ?>">
            </label>
            <label class="col-12 col-md-3">Khu vực
                <input required name="area" list="table-areas" maxlength="50" class="form-control" placeholder="Sân vườn" value="<?= e($edit['area'] ?? $area) ?>">
            </label>
            <datalist id="table-areas">
                <?php foreach ($areas as $a): ?><option value="<?= e($a) ?>"></option><?php endforeach; ?>
            </datalist>
            <label class="col-5 col-md-2">Số ghế
                <input required type="number" min="1" max="255" name="capacity" class="form-control" value="<?= (int) ($edit['capacity'] ?? 4) ?>">
            </label>
            <label class="col-7 col-md-2">Trạng thái
                <select class="form-select" name="status">
                    <?php foreach (DiningTable::STATES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($edit['status'] ?? 'available') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="col-12 col-md-2">
                <button class="btn btn-warning w-100"><?= $edit ? 'Lưu thay đổi' : '+ Thêm bàn' ?></button>
            </div>
            <?php if ($edit): ?><a href="<?= e($currentUrl) ?>">Hủy sửa</a><?php endif; ?>
        </form>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Lọc theo khu vực">
        <?php foreach (array_merge([''], $areas) as $a): ?>
            <a class="btn rounded-pill text-break <?= $area === $a ? 'btn-dark' : 'btn-outline-dark' ?>" href="<?= e($tablesUrl($a)) ?>"><?= e($a === '' ? 'Tất cả khu vực' : $a) ?></a>
        <?php endforeach; ?>
    </div>
    <p class="small text-muted">Chỉ xóa bàn trống hoặc bảo trì chưa có lịch đặt và đơn hàng.</p>
    <div class="row g-3">
        <?php if (!$tables): ?><p>Chưa có bàn. Hãy thêm bàn đầu tiên ở biểu mẫu phía trên.</p><?php endif; ?>
        <?php foreach ($tables as $row): ?>
            <article class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 p-3">
                    <div class="d-flex gap-2 justify-content-between align-items-start">
                        <h3 class="h5 fw-bold text-break"><?= e($row['name']) ?></h3>
                        <span class="badge text-bg-<?= e($colors[$row['status']]) ?>"><?= e(DiningTable::STATES[$row['status']]) ?></span>
                    </div>
                    <p class="text-muted text-break"><?= e($row['area']) ?> &middot; <?= (int) $row['capacity'] ?> ghế</p>
                    <form action="<?= e($currentUrl) ?>" method="post" class="mt-auto">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="original" value="<?= e(DiningTable::snapshot($row)) ?>">
                        <div class="input-group mb-3">
                            <select class="form-select" name="status" aria-label="Trạng thái <?= e($row['name']) ?>">
                                <?php foreach (DiningTable::STATES as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button name="action" value="status" class="btn btn-dark">Lưu trạng thái</button>
                        </div>
                        <a class="btn btn-outline-dark btn-sm" href="<?= e($tablesUrl($area, (int) $row['id'])) ?>#table-form">Sửa</a>
                        <button name="action" value="delete" class="btn btn-outline-danger btn-sm float-end"
                                onclick="return confirm('Xóa bàn này khỏi danh sách?')"
                                <?= in_array($row['status'], ['occupied','reserved'], true) ? 'disabled' : '' ?>>Xóa</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
