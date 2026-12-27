<?php
defined('BASE_PATH') && isset($rows) or exit;
require BASE_PATH . '/views/layouts/admin_nav.php';
$sources = ['web' => 'Website', 'chatbot' => 'Chatbot', 'staff' => 'Nhân viên'];
?>
<section class="hv-booking" aria-labelledby="reservations-title">
    <header class="hv-heading">
        <div>
            <p class="hv-kicker">Quản lý nhà hàng</p>
            <h1 id="reservations-title">Duyệt đặt bàn</h1>
        </div>
        <p>Đơn chờ duyệt hiển thị trước</p>
    </header>
    <form action="<?= e(url('admin/reservations.php')) ?>" method="get" class="hv-box hv-search hv-filter">
        <label>Ngày đến
            <input type="date" name="date" value="<?= e($date) ?>">
        </label>
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="hv-btn">Lọc đơn</button>
        <a class="hv-link" href="<?= e(url('admin/reservations.php')) ?>">Xóa bộ lọc</a>
    </form>
    <?php if (!$rows): ?>
        <p class="hv-box hv-empty">Không có đơn đặt bàn phù hợp.</p>
    <?php endif; ?>
    <?php foreach ($rows as $r):
        $id = (int) $r['id'];
        $pending = $r['status'] === 'pending';
        $when = new DateTimeImmutable($r['reserved_at'], new DateTimeZone('Asia/Ho_Chi_Minh'));
    ?>
        <article class="hv-box hv-order">
            <header>
                <h2>Đơn #<?= $id ?></h2>
                <span><?= e($sources[$r['source']] ?? $r['source']) ?></span>
                <strong class="hv-tag hv-<?= e($r['status']) ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></strong>
            </header>
            <div class="hv-info">
                <div>
                    <strong><?= e($when->format('H:i · d/m/Y')) ?></strong>
                    <span>Bàn <?= e($r['table_name']) ?> · <?= e($r['table_area']) ?></span>
                    <span><?= (int) $r['party_size'] ?> khách</span>
                </div>
                <div>
                    <strong><?= e($r['guest_name']) ?></strong>
                    <span><?= e($r['guest_phone']) ?></span>
                    <span><?= e($r['guest_email'] ?: 'Chưa có email') ?></span>
                </div>
                <div>
                    <strong>Ghi chú</strong>
                    <span><?= e($r['note'] ?: 'Không có') ?></span>
                </div>
            </div>
            <?php if ($pending || $r['status'] === 'confirmed'): ?>
                <div class="hv-actions">
                    <?php if ($pending): ?>
                        <form method="post" action="<?= e(url($path . '&p=' . $page)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="reservation_id" value="<?= $id ?>">
                            <button class="hv-btn" name="action" value="approve">Xác nhận</button>
                        </form>
                    <?php endif; ?>
                    <details>
                        <summary>Hủy đơn</summary>
                        <form method="post" action="<?= e(url($path . '&p=' . $page)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="reservation_id" value="<?= $id ?>">
                            <label>Lý do hủy đơn #<?= $id ?>
                                <input name="reason" maxlength="255" required>
                            </label>
                            <?php if (!$pending): ?>
                                <label class="hv-check"><input type="checkbox" name="verified" value="1" required> Đã xác minh với khách</label>
                            <?php endif; ?>
                            <button class="hv-btn hv-cancel" name="action" value="<?= $pending ? 'reject' : 'cancel' ?>">Xác nhận hủy</button>
                        </form>
                    </details>
                </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($page > 1 || $hasNext): ?>
        <nav class="hv-pages" aria-label="Phân trang đơn đặt bàn">
            <?php if ($page > 1): ?><a href="<?= e(url($path . '&p=' . ($page - 1))) ?>">Trang trước</a><?php endif; ?>
            <span>Trang <?= (int) $page ?></span>
            <?php if ($hasNext): ?><a href="<?= e(url($path . '&p=' . ($page + 1))) ?>">Trang sau</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
