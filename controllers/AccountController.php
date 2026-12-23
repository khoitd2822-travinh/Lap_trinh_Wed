<?php
require_once BASE_PATH . '/models/User.php';

class AccountController
{
    public function profile(): void
    {
        $user = require_login();
        $profileErrors = [];
        $passwordErrors = [];
        $old = [
            'full_name' => $user['full_name'],
            'phone'     => $user['phone'] ?? '',
            'address'   => $user['address'] ?? '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = $_POST['action'] ?? '';

            if ($action === 'profile') {
                $old['full_name'] = trim($_POST['full_name'] ?? '');
                $old['phone']     = trim($_POST['phone'] ?? '');
                $old['address']   = trim($_POST['address'] ?? '');

                $len = mb_strlen($old['full_name']);
                if ($len < 2 || $len > 100) {
                    $profileErrors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
                }
                if ($old['phone'] !== '' && !preg_match('/^(0|\+84)[0-9]{9,10}$/', $old['phone'])) {
                    $profileErrors[] = 'Số điện thoại không hợp lệ.';
                }
                if (mb_strlen($old['address']) > 255) {
                    $profileErrors[] = 'Địa chỉ tối đa 255 ký tự.';
                }
                if (!$profileErrors) {
                    User::updateProfile((int) $user['id'], $old['full_name'], $old['phone'], $old['address']);
                    flash('success', 'Đã cập nhật hồ sơ.');
                    redirect('profile.php');
                }
            } elseif ($action === 'password') {
                $current = (string) ($_POST['current_password'] ?? '');
                $new     = (string) ($_POST['new_password'] ?? '');
                $new2    = (string) ($_POST['new_password_confirm'] ?? '');

                if (!password_verify($current, $user['password_hash'])) {
                    $passwordErrors[] = 'Mật khẩu hiện tại không đúng.';
                }
                if (strlen($new) < 6) {
                    $passwordErrors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
                }
                if ($new !== $new2) {
                    $passwordErrors[] = 'Mật khẩu nhập lại không khớp.';
                }
                if (!$passwordErrors && $new === $current) {
                    $passwordErrors[] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
                }
                if (!$passwordErrors) {
                    User::updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
                    User::consumeResets((int) $user['id']);   // vô hiệu hóa mọi link quên mật khẩu cũ
                    session_regenerate_id(true);
                    flash('success', 'Đã đổi mật khẩu.');
                    redirect('profile.php');
                }
            }
        }

        render('customer/profile', [
            'pageTitle'      => 'Hồ sơ cá nhân - ' . config('app.name'),
            'user'           => $user,
            'old'            => $old,
            'profileErrors'  => $profileErrors,
            'passwordErrors' => $passwordErrors,
        ]);
    }
}