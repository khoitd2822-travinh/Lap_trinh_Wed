<div class="container py-5">
    <h2 class="section-title">Quản lý người dùng</h2>

    <form method="get" class="row g-2 mb-4">
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên hoặc email" value="<?= e($q) ?>">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">Tất cả vai trò</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= e($r['code']) ?>" <?= $roleFilter === $r['code'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <button class="btn btn-warning">Lọc</button>
            <a href="<?= url('admin/users.php') ?>" class="btn btn-outline-secondary">Xóa lọc</a>
        </div>
    </form>

    <p class="text-muted small">Tìm thấy <?= count($users) ?> người dùng.</p>

    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white">
            <thead class="table-light">
                <tr>
                    <th>#</th><th>Họ tên</th><th>Email</th><th>Điện thoại</th>
                    <th>Trạng thái</th><th style="min-width: 230px;">Vai trò</th><th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $isSelf = (int) $u['id'] === (int) $admin['id']; ?>
                <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><?= e($u['full_name']) ?><?= $isSelf ? ' <span class="badge text-bg-secondary">Bạn</span>' : '' ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['phone'] ?? '') ?></td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span class="badge text-bg-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge text-bg-danger">Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="filter_q" value="<?= e($q) ?>">
                            <input type="hidden" name="filter_role" value="<?= e($roleFilter) ?>">
                            <select name="new_role" class="form-select form-select-sm" <?= $isSelf ? 'disabled' : '' ?>>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= e($r['code']) ?>" <?= $u['role_code'] === $r['code'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" <?= $isSelf ? 'disabled' : '' ?>>Lưu</button>
                        </form>
                    </td>
                    <td>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="filter_q" value="<?= e($q) ?>">
                            <input type="hidden" name="filter_role" value="<?= e($roleFilter) ?>">
                            <button class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                    <?= $isSelf ? 'disabled' : '' ?>>
                                <?= $u['is_active'] ? 'Khóa' : 'Mở khóa' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="7" class="text-center text-muted">Không có người dùng phù hợp.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>