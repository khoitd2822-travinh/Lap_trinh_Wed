<?php
// docker compose exec -T web php tests/booking_web_test.php
// Kiểm thử trong CSDL mới chỉ sao chép cấu trúc, không sao chép dữ liệu của nhóm.
if (PHP_SAPI !== 'cli') exit;
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/helpers.php';
require BASE_PATH . '/config/database.php';
require BASE_PATH . '/models/Reservation.php';

$pdo = db();
$name = 'tri_booking_test_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
try {
    foreach (['dining_tables', 'reservations', 'reservation_chat_workflow', 'reservation_action_log', 'chat_messages'] as $table) {
        $pdo->exec("CREATE TABLE $name.$table LIKE $table");
    }
    $pdo->exec("USE $name");
    if ($pdo->query("SELECT DATABASE()")->fetchColumn() !== $name) {
        throw new RuntimeException('Chưa chọn được CSDL kiểm thử.');
    }
    $pdo->exec("INSERT INTO dining_tables (id,name,area,capacity,status) VALUES
        (1,'B01','Sân vườn',2,'available'),(2,'B02','Sân vườn',4,'available'),
        (3,'B03','Sân vườn',4,'maintenance'),(4,'B04','Tầng 1',4,'available'),
        (5,'B05','Tầng 1',8,'available')");

    function expectBooking(bool $ok, string $test): void
    {
        if (!$ok) throw new RuntimeException($test);
        echo "OK  $test\n";
    }

    $day = (new DateTimeImmutable('+7 days', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    $at = "$day 18:00:00";
    $web = static fn(int $id, string $area, int $size = 4) => Reservation::createFromWeb(
        null, 'Khách web', '0900000001', 'web@example.test', $size, $at, '', $id, $area
    );
    $bot = static fn(string $time) => Reservation::createFromChatbot(
        null, 'Khách chat', '0900000002', 'bot@example.test', 8, $time, '', 1
    );
    $garden = Reservation::availableTables(4, $at, 'Sân vườn');
    expectBooking(array_column($garden, 'name') === ['B02'], 'Lọc theo khu vực, sức chứa và trạng thái bảo trì');
    expectBooking(!Reservation::validateBooking('An', 'abc0901234567', 'a@example.test', 4, $at)['ok'],
        'Từ chối số điện thoại lẫn chữ');
    expectBooking(Reservation::validateBooking('An', '+84 901 234 567', 'a@example.test', 4, $at)['ok'],
        'Chấp nhận số điện thoại có mã vùng');
    expectBooking(!$web(4, 'Sân vườn')['ok'] && !$web(1, 'Sân vườn')['ok'], 'Chặn sai khu vực và bàn quá nhỏ');
    $first = $web(4, 'Tầng 1');
    expectBooking($first['ok'] && $first['reservation']['table_name'] === 'B04', 'Ghi đúng bàn khách chọn');
    $id = $first['reservation']['id'];
    expectBooking(!$web(4, 'Tầng 1')['ok'], 'Không tự chuyển sang bàn khác khi lịch đã thay đổi');
    $pending = Reservation::adminPage($day, 'pending', 1)['rows'];
    expectBooking(count($pending) === 1 && $pending[0]['source'] === 'web', 'Admin tìm được đơn web chờ duyệt');
    $pdo->exec("UPDATE dining_tables SET status='maintenance' WHERE id=4");
    expectBooking(!Reservation::review($id, 1, true, '')['ok'], 'Chặn duyệt khi bàn chuyển sang bảo trì');
    $pdo->exec("UPDATE dining_tables SET status='available', capacity=2 WHERE id=4");
    expectBooking(!Reservation::review($id, 1, true, '')['ok'], 'Chặn duyệt khi bàn giảm sức chứa');
    $pdo->exec("UPDATE dining_tables SET capacity=4 WHERE id=4");
    $pdo->prepare("INSERT INTO reservations (table_id, guest_name, guest_phone, party_size, reserved_at, status, source)
                   VALUES (4,'Nhân viên','0900000008',4,?,'confirmed','staff')")->execute(["$day 18:30:00"]);
    expectBooking(!Reservation::review($id, 1, true, '')['ok'], 'Không duyệt nếu có đơn khác trùng giờ');
    expectBooking(count(Reservation::adminPage($day, 'pending', 1)['rows']) === 1
        && (int) $pdo->query('SELECT COUNT(*) FROM reservation_action_log')->fetchColumn() === 1,
        'Đơn vẫn chờ và không ghi nhật ký duyệt khi kiểm tra thất bại');
    $pdo->exec("UPDATE reservations SET status='cancelled' WHERE source='staff'");
    expectBooking(Reservation::review($id, 1, true, '')['ok'], 'Xác nhận đơn chờ');
    expectBooking(!Reservation::review($id, 1, false, 'Yêu cầu cũ')['ok'], 'Từ chối thao tác cũ sau khi đổi trạng thái');
    expectBooking(Reservation::review($id, 1, false, 'Khách báo hủy', true)['ok'], 'Hủy đơn đã xác nhận');
    expectBooking(Reservation::availableTables(4, $at, 'Tầng 1')[0]['name'] === 'B04', 'Bàn đã hủy có thể đặt lại');
    expectBooking($web(5, 'Tầng 1', 8)['ok'], 'Web giữ bàn 8 chỗ');
    expectBooking(($bot("$day 19:59:00")['code'] ?? '') === 'no_table', 'Chatbot không đặt trùng sau 119 phút');
    $chat = $bot("$day 20:00:00");
    expectBooking($chat['ok'], 'Cho phép đặt cách đúng 120 phút');
    $retry = Reservation::createFromWeb(null, 'Khách khác', '0900000003', 'new@example.test', 8, "$day 20:00:00", '', 5, 'Tầng 1');
    expectBooking(($retry['code'] ?? '') === 'no_table', 'Web không đặt trùng với chatbot');
    expectBooking(Reservation::review($chat['reservation']['id'], 1, false, 'Khách đổi lịch')['ok']
        && (int) $pdo->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn() === 1,
        'Duyệt đơn chatbot có phản hồi trong hội thoại');
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $pdo->exec("DROP DATABASE $name");
}
