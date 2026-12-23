<?php
require_once BASE_PATH . '/models/User.php';

class UserAdminController
{
    public function index(): void
    {
        $admin = require_role('admin');
        $roles = User::roles();
        $validRoles = array_column($roles, 'code');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $id     = (int) ($_POST['user_id'] ?? 0);
            $action = $_POST['action'] ?? '';
            $target = $id > 0 ? User::findById($id) : null;

            if (!$target) {
                flash('danger', 'Không tìm thấy người dùng.');
            } elseif ((int) $target['id'] === (int) $admin['id']) {
                // Không cho tự đổi quyền hoặc tự khóa mình, tránh hệ thống không còn ai quản lý
                flash('warning', 'Bạn không thể đổi vai trò hoặc khóa chính tài khoản của mình.');
            } elseif ($action === 'role') {
                $newRole = (string) ($_POST['new_role'] ?? '');
                if (in_array($newRole, $validRoles, true)) {
                    User::setRole($id, $newRole);
                    flash('success', 'Đã đổi vai trò của ' . $target['full_name'] . '.');
                } else {
                    flash('danger', 'Vai trò không hợp lệ.');
                }
            } elseif ($action === 'toggle') {
                $makeActive = !$target['is_active'];
                User::setActive($id, $makeActive);
                flash('success', ($makeActive ? 'Đã mở khóa tài khoản ' : 'Đã khóa tài khoản ') . $target['full_name'] . '.');
            }

            // Quay lại đúng bộ lọc đang xem
            $query = array_filter([
                'q'    => trim($_POST['filter_q'] ?? ''),
                'role' => $_POST['filter_role'] ?? '',
            ], fn($v) => $v !== '');
            redirect('admin/users.php' . ($query ? '?' . http_build_query($query) : ''));
        }

        $q = trim($_GET['q'] ?? '');
        $roleFilter = in_array($_GET['role'] ?? '', $validRoles, true) ? $_GET['role'] : '';

        render('admin/users', [
            'pageTitle'  => 'Quản lý người dùng - ' . config('app.name'),
            'admin'      => $admin,
            'roles'      => $roles,
            'users'      => User::search($q, $roleFilter),
            'q'          => $q,
            'roleFilter' => $roleFilter,
        ]);
    }
}