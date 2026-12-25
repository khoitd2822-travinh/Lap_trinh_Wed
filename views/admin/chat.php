<?php
$pageTitle = 'Hỗ trợ Chat & Đặt bàn';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - <?= e(config('app.name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
</head>
<body>
<?php require BASE_PATH . '/views/layouts/admin_nav.php'; ?>

<div class="container pb-5">
    <h3 class="section-title">Hỗ trợ Chatbot &amp; Yêu cầu đặt bàn</h3>

    <?php if (!empty($notice)): ?>
        <div class="alert alert-success"><?= e($notice) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Cột trái: Danh sách phiên chat -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold text-white" style="background:#6b3410;">
                    Phiên chat khách hàng
                </div>
                <div class="list-group list-group-flush" style="max-height:460px; overflow-y:auto;">
                    <?php if (empty($sessions)): ?>
                        <div class="p-3 text-muted small">Chưa có phiên chat nào.</div>
                    <?php endif; ?>
                    <?php foreach ($sessions as $s): ?>
                        <?php $isActive = $selectedSession && (int) $selectedSession['id'] === (int) $s['id']; ?>
                        <a href="index.php?page=admin_chat&amp;session=<?= (int) $s['id'] ?>"
                           class="list-group-item list-group-item-action <?= $isActive ? 'active' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>#<?= (int) $s['id'] ?> <?= e($s['user_name'] ?: 'Khách vãng lai') ?></strong>
                                <?php if ((int) $s['handed_to_staff'] === 1): ?>
                                    <span class="badge bg-warning text-dark">Cần hỗ trợ</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-truncate <?= $isActive ? 'text-white-50' : 'text-muted' ?>">
                                <?= e($s['last_message'] ?: '(chưa có tin nhắn)') ?>
                            </div>
                            <div class="small <?= $isActive ? 'text-white-50' : 'text-muted' ?>">
                                <?= strtoupper(e($s['language'])) ?> · <?= (int) $s['msg_count'] ?> tin
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Cột phải: Nội dung hội thoại -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <?php if ($selectedSession): ?>
                        <div>
                            <strong>Phiên #<?= (int) $selectedSession['id'] ?></strong>
                            — <?= e($selectedSession['user_name'] ?: 'Khách vãng lai') ?>
                            <?php if ((int) $selectedSession['handed_to_staff'] === 1): ?>
                                <span class="badge bg-warning text-dark ms-1">Đang chờ nhân viên</span>
                            <?php endif; ?>
                        </div>
                        <form method="post" action="index.php?page=admin_chat&amp;session=<?= (int) $selectedSession['id'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="session_id" value="<?= (int) $selectedSession['id'] ?>">
                            <?php if ((int) $selectedSession['handed_to_staff'] === 1): ?>
                                <button type="submit" name="action" value="resolve" class="btn btn-sm btn-outline-success">
                                    Trả lại cho Bot
                                </button>
                            <?php else: ?>
                                <button type="submit" name="action" value="takeover" class="btn btn-sm btn-outline-warning">
                                    Tiếp nhận thủ công
                                </button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <span>Chọn một phiên chat bên trái để xem nội dung</span>
                    <?php endif; ?>
                </div>

                <div class="card-body" style="height:360px; overflow-y:auto; background:#fbf7f2;">
                    <?php if (!$selectedSession): ?>
                        <p class="text-muted">Chưa chọn phiên chat nào.</p>
                    <?php elseif (empty($messages)): ?>
                        <p class="text-muted">Phiên chat này chưa có tin nhắn.</p>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <?php
                                $sender = $m['sender'];
                                $align = $sender === 'customer' ? 'text-start' : 'text-end';
                                $bg = $sender === 'customer'
                                    ? 'bg-white border'
                                    : ($sender === 'staff' ? 'bg-warning-subtle border border-warning' : 'bg-light border');
                                $label = $sender === 'customer' ? 'Khách' : ($sender === 'staff' ? 'Nhân viên' : 'Bot');
                            ?>
                            <div class="mb-2 <?= $align ?>">
                                <div class="d-inline-block text-start rounded-3 px-3 py-2 <?= $bg ?>" style="max-width:80%;">
                                    <div class="small fw-semibold text-muted mb-1">
                                        <?= $label ?> · <?= e($m['created_at']) ?>
                                    </div>
                                    <div style="white-space:pre-line;"><?= e($m['content']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($selectedSession): ?>
                    <form method="post" action="index.php?page=admin_chat&amp;session=<?= (int) $selectedSession['id'] ?>" class="card-footer d-flex gap-2 bg-white">
                        <?= csrf_field() ?>
                        <input type="hidden" name="session_id" value="<?= (int) $selectedSession['id'] ?>">
                        <input type="hidden" name="action" value="reply">
                        <input type="text" name="content" class="form-control" placeholder="Nhập phản hồi cho khách hàng..." required>
                        <button type="submit" class="btn btn-warning fw-semibold">Gửi</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Danh sách đặt bàn gần đây -->
    <div class="card shadow-sm mt-4">
        <div class="card-header fw-semibold text-white" style="background:#6b3410;">
            Đơn đặt bàn gần đây
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Khách</th>
                        <th>SĐT</th>
                        <th>Bàn</th>
                        <th>Số khách</th>
                        <th>Thời gian</th>
                        <th>Nguồn</th>
                        <th>Trạng thái</th>
                        <th>Xử lý</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr><td colspan="9" class="text-muted text-center py-3">Chưa có đơn đặt bàn nào.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td>#<?= (int) $r['id'] ?></td>
                            <td><?= e($r['guest_name']) ?></td>
                            <td><?= e($r['guest_phone']) ?></td>
                            <td><?= e($r['table_name']) ?> (<?= e($r['table_area']) ?>)</td>
                            <td><?= (int) $r['party_size'] ?></td>
                            <td><?= e($r['reserved_at']) ?></td>
                            <td><span class="badge bg-info text-dark"><?= e($r['source']) ?></span></td>
                            <td><span class="badge bg-secondary"><?= e($r['status']) ?></span></td>
                            <td>
                                <?php if (in_array($r['status'], ['pending', 'confirmed'], true) && $r['chatbot_workflow_id']): ?>
                                <form method="post" action="index.php?page=admin_chat" class="d-flex gap-1 flex-wrap">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>">
                                    <input type="text" name="reason" maxlength="255" placeholder="Lý do từ chối/hủy" aria-label="Lý do từ chối hoặc hủy">
                                    <?php if ($r['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" name="action" value="approve_booking">Duyệt</button>
                                    <button class="btn btn-sm btn-danger" name="action" value="reject_booking">Từ chối</button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-danger" name="action" value="cancel_booking" onclick="return confirm('Chỉ hủy sau khi đã xác minh khách. Bạn xác nhận hủy đơn này?')">Hủy đơn</button>
                                    <?php endif; ?>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header fw-semibold">Lịch sử xử lý đặt bàn</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Đơn</th><th>Thao tác</th><th>Người thực hiện</th><th>Thời gian</th><th>Lý do</th></tr></thead>
            <tbody>
            <?php foreach ($reservationActions as $action): ?>
                <tr><td>#<?= (int) $action['reservation_id'] ?></td><td><?= e($action['action_name']) ?></td>
                    <td><?= e($action['actor_name'] ?: 'Hệ thống') ?></td><td><?= e($action['created_at']) ?></td><td><?= e($action['reason'] ?? '') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <!-- Nhật ký thông báo Email gần đây -->
    <?php
        $mailLogPath = BASE_PATH . '/logs/mail.log';
        $mailLogContent = file_exists($mailLogPath) ? trim((string) file_get_contents($mailLogPath)) : '';
        if (mb_strlen($mailLogContent, 'UTF-8') > 4000) {
            $mailLogContent = "...\n" . mb_substr($mailLogContent, -4000, null, 'UTF-8');
        }
    ?>
    <div class="card shadow-sm mt-4">
        <div class="card-header fw-semibold text-white" style="background:#6b3410;">
            Nhật ký Email thông báo (logs/mail.log)
        </div>
        <div class="card-body">
            <?php if ($mailLogContent === ''): ?>
                <p class="text-muted small mb-0">Chưa có email thông báo nào được gửi/ghi log.</p>
            <?php else: ?>
                <pre class="small mb-0 bg-light p-3 rounded border" style="max-height:240px; overflow-y:auto;"><?= e($mailLogContent) ?></pre>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
