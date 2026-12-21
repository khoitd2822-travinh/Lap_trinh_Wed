<?php
require_once BASE_PATH . '/models/User.php';

class AuthController
{
    private function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /* ---------- Đăng nhập ---------- */
    public function login(): void
    {
        if (is_logged_in()) {
            redirect(role_home(current_user()['role_code']));
        }

        $errors = [];
        $old = ['email' => ''];

        if ($this->isPost()) {
            csrf_verify();
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $old['email'] = $email;

            if (($_SESSION['login_lock_until'] ?? 0) > time()) {
                $errors[] = 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau vài phút.';
            } else {
                $user = User::findByEmail($email);
                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
                    if ($_SESSION['login_fails'] >= 5) {          // sai 5 lần thì khóa 5 phút
                        $_SESSION['login_lock_until'] = time() + 300;
                        $_SESSION['login_fails'] = 0;
                    }
                    $errors[] = 'Email hoặc mật khẩu không đúng.';
                } elseif (!$user['is_active']) {
                    $errors[] = 'Tài khoản đã bị khóa. Vui lòng liên hệ nhà hàng.';
                } else {
                    unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
                    $back = $_SESSION['redirect_after_login'] ?? null;
                    login_user($user);                             // session_regenerate_id nằm trong này
                    flash('success', 'Đăng nhập thành công. Xin chào ' . $user['full_name'] . '!');

                    // Chỉ chấp nhận đường dẫn nội bộ, tránh chuyển hướng sang trang lạ
                    if (is_string($back) && preg_match('#^/(?![/\\\\])#', $back)) {
                        unset($_SESSION['redirect_after_login']);
                        header('Location: ' . $back);
                        exit;
                    }
                    redirect(role_home($user['role_code']));
                }
            }
        }

        render('customer/login', [
            'pageTitle' => 'Đăng nhập - ' . config('app.name'),
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /* ---------- Đăng ký (chỉ tạo tài khoản khách hàng) ---------- */
    public function register(): void
    {
        if (is_logged_in()) {
            redirect('/');
        }

        $errors = [];
        $old = ['full_name' => '', 'email' => '', 'phone' => ''];

        if ($this->isPost()) {
            csrf_verify();
            $old['full_name'] = trim($_POST['full_name'] ?? '');
            $old['email']     = strtolower(trim($_POST['email'] ?? ''));
            $old['phone']     = trim($_POST['phone'] ?? '');
            $password  = (string) ($_POST['password'] ?? '');
            $password2 = (string) ($_POST['password_confirm'] ?? '');

            $nameLen = mb_strlen($old['full_name']);
            if ($nameLen < 2 || $nameLen > 100) {
                $errors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 120) {
                $errors[] = 'Email không hợp lệ.';
            }
            if ($old['phone'] !== '' && !preg_match('/^(0|\+84)[0-9]{9,10}$/', $old['phone'])) {
                $errors[] = 'Số điện thoại không hợp lệ.';
            }
            if (strlen($password) < 6) {
                $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            }
            if ($password !== $password2) {
                $errors[] = 'Mật khẩu nhập lại không khớp.';
            }
            if (!$errors && User::emailExists($old['email'])) {
                $errors[] = 'Email này đã được đăng ký.';
            }

            if (!$errors) {
                try {
                    $id = User::create($old['full_name'], $old['email'], $password, $old['phone']);
                    login_user(User::findById($id));
                    flash('success', 'Đăng ký thành công. Chào mừng bạn đến với ' . config('app.name') . '!');
                    redirect('/');
                } catch (PDOException $ex) {
                    if ($ex->getCode() === '23000') {      // trùng email do 2 người đăng ký cùng lúc
                        $errors[] = 'Email này đã được đăng ký.';
                    } else {
                        throw $ex;
                    }
                }
            }
        }

        render('customer/register', [
            'pageTitle' => 'Đăng ký - ' . config('app.name'),
            'errors'    => $errors,
            'old'       => $old,
        ]);
    }

    /* ---------- Đăng xuất (chỉ nhận POST) ---------- */
    public function logout(): void
    {
        if (!$this->isPost()) {
            redirect('/');
        }
        csrf_verify();
        logout_user();
        flash('info', 'Bạn đã đăng xuất.');
        redirect('/');
    }

    /* ---------- Quên mật khẩu ---------- */
    public function forgot(): void
    {
        $errors = [];
        $email = '';
        $debugLink = null;

        if ($this->isPost()) {
            csrf_verify();
            $email = strtolower(trim($_POST['email'] ?? ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email không hợp lệ.';
            } else {
                $user = User::findByEmail($email);
                if ($user && $user['is_active']) {
                    $token = User::createResetToken((int) $user['id']);
                    // Chưa có gửi email (tuần 7, bạn D làm). Tạm hiện link khi đang debug.
                    if (config('app.debug')) {
                        $scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
                        $debugLink = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('reset.php?token=' . $token);
                    }
                }
                // Luôn báo giống nhau, không để lộ email nào có trong hệ thống
                flash('info', 'Nếu email tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu sẽ được gửi tới email đó.');
                if (!$debugLink) {
                    redirect('forgot.php');
                }
            }
        }

        render('customer/forgot', [
            'pageTitle' => 'Quên mật khẩu - ' . config('app.name'),
            'errors'    => $errors,
            'email'     => $email,
            'debugLink' => $debugLink,
        ]);
    }

    /* ---------- Đặt lại mật khẩu ---------- */
    public function reset(): void
    {
        $token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
        $record = preg_match('/^[a-f0-9]{64}$/', $token) ? User::findValidReset($token) : null;
        $errors = [];

        if ($record && $this->isPost()) {
            csrf_verify();
            $password  = (string) ($_POST['password'] ?? '');
            $password2 = (string) ($_POST['password_confirm'] ?? '');

            if (strlen($password) < 6) {
                $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            }
            if ($password !== $password2) {
                $errors[] = 'Mật khẩu nhập lại không khớp.';
            }

            if (!$errors) {
                $uid = (int) $record['user_id'];
                User::updatePassword($uid, password_hash($password, PASSWORD_DEFAULT));
                User::consumeResets($uid);
                flash('success', 'Đã đặt lại mật khẩu. Hãy đăng nhập bằng mật khẩu mới.');
                redirect('login.php');
            }
        }

        render('customer/reset', [
            'pageTitle' => 'Đặt lại mật khẩu - ' . config('app.name'),
            'valid'     => (bool) $record,
            'token'     => $token,
            'errors'    => $errors,
        ]);
    }
}