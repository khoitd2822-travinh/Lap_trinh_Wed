<?php
require __DIR__ . '/config/init.php';
require BASE_PATH . '/controllers/HomeController.php';

// Điều hướng các trang thực đơn
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/controllers/MenuController.php';

$page = $_GET['page'] ?? '';
if ($page === 'menu') {
    MenuController::index();
    exit;
}
// Mọi trang bắt đầu bằng "admin_" chỉ dành cho tài khoản quản lý
if (str_starts_with($page, 'admin_')) {
    $user = current_user();
    if (!$user || $user['role_code'] !== 'admin') {
        http_response_code(403);
        exit('Bạn không có quyền vào trang này. <a href="login.php">Đăng nhập</a>');
    }
}
if ($page === 'menu_detail') {
    MenuController::detail();
    exit;
}
// Đàm Thái Trí: quản lý bàn và bản mô phỏng phục vụ
if ($page === 'admin_tables') {
    require_once BASE_PATH . '/controllers/TableController.php';
    TableController::index();
    exit;
}
if ($page === 'admin_tri_preview') {
    render('admin/preview-tri', ['pageTitle' => 'Mô phỏng phục vụ - ' . config('app.name')]);
    exit;
}
// Trang quản lý món
if ($page === 'admin_menu') {
    require_once __DIR__ . '/controllers/AdminMenuController.php';
    AdminMenuController::index();
    exit;
}
// Trang sửa món
if ($page === 'admin_edit') {
    require_once __DIR__ . '/controllers/AdminMenuController.php';
    AdminMenuController::edit();
    exit;
}
// Trang giỏ hàng
if ($page === 'cart') {
    require_once __DIR__ . '/controllers/CartController.php';
    CartController::index();
    exit;
}
// Trang admin xem và xóa đánh giá
if ($page === 'admin_reviews') {
    require_once __DIR__ . '/config/init.php';
    require_once __DIR__ . '/models/Review.php';
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $_SESSION['token'] ??= bin2hex(random_bytes(16));

    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
                // Duyệt hoặc xóa tùy nút được bấm
        if (isset($_POST['approve'])) Review::approve((int) $_POST['approve']);
        else Review::delete((int) ($_POST['delete'] ?? 0));
        header('Location: index.php?page=admin_reviews');
        exit;
    }

    $reviews = Review::all();
    require __DIR__ . '/views/admin/reviews.php';
    exit;
}
// Trang admin quản lý khuyến mãi
if ($page === 'admin_promo') {
    require_once __DIR__ . '/controllers/AdminPromoController.php';
    AdminPromoController::index();
    exit;
}
// Trang admin quản lý kho
if ($page === 'admin_inventory') {
    require_once __DIR__ . '/controllers/InventoryController.php';
    InventoryController::index();
    exit;
}
// Trang admin hỗ trợ chat & xem đặt bàn từ chatbot
if ($page === 'admin_chat') {
    require_once __DIR__ . '/models/Chat.php';
    require_once __DIR__ . '/models/Reservation.php';

    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if (in_array($_POST['action'] ?? '', ['approve_booking', 'reject_booking', 'cancel_booking'], true)) {
            require_once __DIR__ . '/config/mailer.php';
            $result = Reservation::review((int) ($_POST['reservation_id'] ?? 0), (int) $user['id'], $_POST['action'] === 'approve_booking', (string) ($_POST['reason'] ?? ''), $_POST['action'] === 'cancel_booking');
            $emailNotice = ' Khách chưa có email; vui lòng liên hệ qua số điện thoại trên đơn.';
            if ($result['ok'] && !empty($result['email'])) {
                $mailResult = send_email($result['email'], 'Kết quả yêu cầu đặt bàn', '<p>' . e($result['message']) . '</p>');
                $emailNotice = $mailResult['ok'] && ($mailResult['mode'] ?? '') !== 'log'
                    ? ' Đã gửi email thông báo.'
                    : ' Không gửi được email; vui lòng liên hệ khách theo số điện thoại trên đơn.';
            }
            $_SESSION['chat_admin_notice'] = $result['ok'] ? 'Đã xử lý đơn và lưu kết quả trong cuộc trò chuyện.' . $emailNotice : $result['error'];
            header('Location: index.php?page=admin_chat');
            exit;
        }
        $sid = (int) ($_POST['session_id'] ?? 0);
        $act = (string) ($_POST['action'] ?? '');
        if ($sid > 0 && Chat::findSession($sid)) {
            if ($act === 'reply') {
                $content = trim((string) ($_POST['content'] ?? ''));
                if ($content !== '') {
                    Chat::markHandedToStaff($sid);
                    Chat::addMessage($sid, 'staff', mb_substr($content, 0, 1000, 'UTF-8'));
                    $notice = 'Đã gửi phản hồi tới khách hàng.';
                }
            } elseif ($act === 'resolve') {
                Chat::resolveHandoff($sid);
                $notice = 'Đã chuyển phiên chat về lại cho Bot.';
            } elseif ($act === 'takeover') {
                Chat::markHandedToStaff($sid);
                $notice = 'Đã tiếp nhận phiên chat thủ công.';
            }
        }
        header('Location: index.php?page=admin_chat&session=' . $sid . ($notice !== '' ? '&ok=1' : ''));
        exit;
    }

    if (isset($_GET['ok'])) {
        $notice = 'Đã cập nhật phiên chat.';
    }
    if (!empty($_SESSION['chat_admin_notice'])) {
        $notice = $_SESSION['chat_admin_notice'];
        unset($_SESSION['chat_admin_notice']);
    }

    $sessions = Chat::listSessionsForStaff(50);
    $selectedId = (int) ($_GET['session'] ?? ($sessions[0]['id'] ?? 0));
    $selectedSession = $selectedId > 0 ? Chat::findSession($selectedId) : null;
    $messages = $selectedSession ? Chat::history((int) $selectedSession['id'], 100) : [];
    $reservations = Reservation::recent(20);
    $reservationActions = Reservation::recentActions(30);
    require __DIR__ . '/views/admin/chat.php';
    exit;
}

(new HomeController())->index();
