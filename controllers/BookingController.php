<?php
require_once BASE_PATH . '/models/Reservation.php';
require_once BASE_PATH . '/models/DiningTable.php';

final class BookingController
{
    private const STATUSES = [
        'pending' => 'Chờ duyệt', 'confirmed' => 'Đã xác nhận', 'cancelled' => 'Đã hủy',
        'completed' => 'Đã phục vụ', 'no_show' => 'Không đến',
    ];

    private static function field(array $input, string $name, string $default = ''): string
    {
        if (!isset($input[$name])) return $default;
        return is_string($input[$name]) ? trim($input[$name]) : '';
    }

    private static function validDate(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function customer(): void
    {
        $posting = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($posting) csrf_verify();
        $tablesOnly = !$posting && ($_GET['refresh'] ?? '') === '1';
        $user = $tablesOnly ? null : current_user();
        $areas = DiningTable::areas();
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $today = $now->format('Y-m-d');
        $defaultDay = $now->format('H:i') < '18:30' ? $today : $now->modify('+1 day')->format('Y-m-d');
        $input = $posting ? $_POST : $_GET;
        $date = self::field($input, 'date', $posting ? '' : $defaultDay);
        $time = self::field($input, 'time', $posting ? '' : '18:30');
        $party = (int) filter_var(self::field($input, 'party_size', $posting ? '' : '2'), FILTER_VALIDATE_INT);
        $area = self::field($input, 'area');
        $tableId = (int) filter_var(self::field($_POST, 'table_id'), FILTER_VALIDATE_INT);
        $contact = [];
        foreach (['guest_name' => 'full_name', 'guest_phone' => 'phone', 'guest_email' => 'email'] as $key => $column) {
            $contact[$key] = $posting ? self::field($_POST, $key) : ($user[$column] ?? '');
        }
        $contact['note'] = self::field($_POST, 'note');
        $error = '';
        $tables = [];
        $slot = null;
        if (!self::validDate($date) || !preg_match('/^\d{2}:\d{2}$/D', $time)) {
            $error = 'Vui lòng chọn ngày và giờ đến hợp lệ.';
        } elseif (!is_string($input['area'] ?? '') || ($area !== '' && !in_array($area, $areas, true))) {
            $error = 'Khu vực này không còn trong danh sách. Vui lòng chọn lại.';
        } else {
            $validation = Reservation::validateSlot($party, "$date $time");
            if ($validation['ok']) $slot = $validation['datetime'];
            else $error = $validation['error'];
        }

        if ($slot) {
            $at = $slot->format('Y-m-d H:i:s');
            if ($posting) {
                if ($tableId < 1) {
                    $error = 'Bạn cần chọn một bàn trống.';
                } elseif (mb_strlen($contact['note'], 'UTF-8') > 255) {
                    $error = 'Ghi chú tối đa 255 ký tự.';
                } else {
                    try {
                        $result = Reservation::createFromWeb(
                            $user ? (int) $user['id'] : null, $contact['guest_name'], $contact['guest_phone'],
                            $contact['guest_email'], $party, $at, $contact['note'], $tableId, $area
                        );
                        if ($result['ok']) {
                            $r = $result['reservation'];
                            $state = self::STATUSES[$r['status']];
                            flash('success', "Đơn #{$r['id']} · {$state} — Bàn {$r['table_name']} ({$r['table_area']}), "
                                . "{$r['party_size']} khách, lúc {$r['reserved_at']}. Bạn nhớ lưu mã đơn để liên hệ nhà hàng.");
                            // Quay lại đúng giờ vừa đặt. Không đưa thông tin khách vào URL.
                            redirect('booking.php?' . http_build_query([
                                'date' => $date, 'time' => $time, 'party_size' => $party, 'area' => $area,
                            ]));
                        }
                        $error = ($result['code'] ?? '') === 'no_table'
                            ? 'Bàn bạn chọn không còn trống hoặc không phù hợp. Vui lòng chọn bàn hoặc giờ khác.'
                            : $result['error'];
                    } catch (PDOException $ex) {
                        error_log('Booking create: ' . $ex->getCode());
                        $error = 'Chưa thể ghi nhận đơn. Vui lòng liên hệ nhà hàng để kiểm tra.';
                    }
                }
            }
            $tables = Reservation::availableTables($party, $at, $area);
        }
        if ($tablesOnly) {
            header('Cache-Control: no-store');
            if (!$slot) {
                http_response_code(422);
                header('Content-Type: text/plain; charset=UTF-8');
                echo $error;
                return;
            }
            require BASE_PATH . '/views/customer/booking.php';
            return;
        }
        render('customer/booking', compact(
            'today', 'date', 'time', 'party', 'area', 'areas', 'slot', 'tables', 'tableId', 'contact', 'error'
        ) + ['pageTitle' => 'Đặt bàn · ' . config('app.name'), 'bookingStyles' => true]);
    }

    public static function admin(): void
    {
        $admin = require_role('admin');
        $date = self::field($_GET, 'date');
        if (!self::validDate($date)) $date = '';
        $status = self::field($_GET, 'status');
        if (!isset(self::STATUSES[$status])) $status = '';
        $page = max(1, min(1000000, (int) self::field($_GET, 'p', '1')));
        $path = 'admin/reservations.php?' . http_build_query(compact('date', 'status'));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            try {
                self::review((int) $admin['id']);
            } catch (PDOException $ex) {
                error_log('Booking review: ' . $ex->getCode());
                flash('danger', 'Chưa thể xử lý đơn. Hãy kiểm tra kết nối và hai bản cập nhật CSDL đặt bàn của nhóm.');
            }
            redirect($path . '&p=' . $page);
        }
        render('admin/reservations', Reservation::adminPage($date, $status, $page)
            + compact('date', 'status', 'page', 'path')
            + ['statuses' => self::STATUSES, 'pageTitle' => 'Duyệt đặt bàn', 'bookingStyles' => true]);
    }

    private static function review(int $actor): void
    {
        $action = self::field($_POST, 'action');
        $id = (int) filter_var(self::field($_POST, 'reservation_id'), FILTER_VALIDATE_INT);
        if ($id < 1 || !in_array($action, ['approve', 'reject', 'cancel'], true)) {
            flash('danger', 'Thao tác không hợp lệ.');
            return;
        }
        if ($action === 'cancel' && self::field($_POST, 'verified') !== '1') {
            flash('warning', 'Vui lòng xác minh với khách trước khi hủy đơn đã xác nhận.');
            return;
        }
        $result = Reservation::review($id, $actor, $action === 'approve', self::field($_POST, 'reason'), $action === 'cancel');
        if (!$result['ok']) {
            flash('warning', $result['error']);
            return;
        }
        flash('success', $result['message']);
        // Đơn đã cập nhật. Gửi thư sau khi commit để lỗi email không làm mất kết quả duyệt.
        if (!empty($result['email'])) {
            require_once BASE_PATH . '/config/mailer.php';
            try {
                $sent = send_email($result['email'], 'Kết quả yêu cầu đặt bàn', '<p>' . e($result['message']) . '</p>');
                if (($sent['mode'] ?? '') === 'log') {
                    flash('info', 'Chế độ thử nghiệm chỉ lưu email vào nhật ký.');
                    return;
                }
                if ($sent['ok']) return;
            } catch (Throwable $ex) {
                error_log('Booking email: ' . $ex->getCode());
            }
        }
        flash('warning', 'Chưa gửi được email. Vui lòng liên hệ khách qua điện thoại.');
    }
}
