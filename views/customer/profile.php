<div class="container py-5" style="max-width: 720px;">
    <h2 class="section-title">Hồ sơ cá nhân</h2>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Thông tin cá nhân</h5>

            <?php if ($profileErrors): ?>
                <div class="alert alert-danger"><ul class="mb-0">
                    <?php foreach ($profileErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="mb-3">
                    <label class="form-label">Email (không đổi được)</label>
                    <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label">Vai trò</label>
                    <input type="text" class="form-control" value="<?= e($user['role_name']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="full_name">Họ và tên</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Số điện thoại</label>
                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="address">Địa chỉ giao hàng</label>
                    <input type="text" class="form-control" id="address" name="address" value="<?= e($old['address']) ?>">
                </div>
                <button class="btn btn-warning">Lưu thay đổi</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Đổi mật khẩu</h5>

            <?php if ($passwordErrors): ?>
                <div class="alert alert-danger"><ul class="mb-0">
                    <?php foreach ($passwordErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="mb-3">
                    <label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password">Mật khẩu mới (từ 6 ký tự)</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password_confirm">Nhập lại mật khẩu mới</label>
                    <input type="password" class="form-control" id="new_password_confirm" name="new_password_confirm" required>
                </div>
                <button class="btn btn-warning">Đổi mật khẩu</button>
            </form>
        </div>
    </div>
</div>