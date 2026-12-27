<?php
class Reservation
{
    /** Danh sách bàn (để đưa sức chứa cho chatbot). */
    public static function tables(): array
    {
        return db()->query('SELECT id, name, area, capacity, status FROM dining_tables ORDER BY capacity ASC, name ASC')->fetchAll();
    }

    /** Web và chatbot dùng cùng quy tắc về sức chứa, bảo trì và lịch cách nhau dưới 120 phút. */
    private static function matchingTables(
        int $partySize, string $reservedAt, string $area, ?int $tableId,
        int $excludeReservationId, bool $firstOnly
    ): PDOStatement {
        $sql = "SELECT t.*
                FROM dining_tables t
                WHERE t.status <> 'maintenance'
                  AND t.capacity >= :party
                  AND NOT EXISTS (
                      SELECT 1
                      FROM reservations r
                      WHERE r.table_id = t.id
                        AND r.id <> :exclude_id
                        AND r.status IN ('pending', 'confirmed')
                        AND ABS(TIMESTAMPDIFF(MINUTE, r.reserved_at, :res_time)) < 120
                  )";
        if ($area !== '') $sql .= ' AND t.area = :area';
        if ($tableId !== null) $sql .= ' AND t.id = :table_id';
        $sql .= ' ORDER BY t.capacity ASC, t.name ASC';
        if ($firstOnly) $sql .= ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':party', $partySize, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_id', $excludeReservationId, PDO::PARAM_INT);
        $stmt->bindValue(':res_time', $reservedAt);
        if ($area !== '') $stmt->bindValue(':area', $area);
        if ($tableId !== null) $stmt->bindValue(':table_id', $tableId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    /** Chỉ xem lịch sau khi validateSlot, chưa giữ bàn. */
    public static function availableTables(int $partySize, string $reservedAt, string $area = ''): array
    {
        return self::matchingTables($partySize, $reservedAt, $area, null, 0, false)->fetchAll();
    }

    public static function findAvailableTable(
        int $partySize, string $reservedAt, int $excludeReservationId = 0,
        string $area = '', ?int $tableId = null
    ): ?array {
        return self::matchingTables($partySize, $reservedAt, $area, $tableId, $excludeReservationId, true)
            ->fetch() ?: null;
    }

    /** Đổi lịch / đổi số khách cho 1 đơn đặt bàn qua chatbot (cần khớp mã đơn + SĐT). */
    public static function rescheduleFromChatbot(
        int $reservationId,
        string $guestPhone,
        ?string $newReservedAt = null,
        ?int $newPartySize = null
    ): array {
        if ($reservationId <= 0) {
            return ['ok' => false, 'error' => 'Mã đặt bàn không hợp lệ.'];
        }

        $inputDigits = preg_replace('/\D+/', '', $guestPhone);
        if (strlen($inputDigits) < 8) {
            return ['ok' => false, 'error' => 'Vui lòng cung cấp đúng số điện thoại đã đặt bàn để xác minh.'];
        }

        $stmt = db()->prepare(
            'SELECT r.*, t.name AS table_name, t.area AS table_area
             FROM reservations r
             JOIN dining_tables t ON t.id = r.table_id
             WHERE r.id = ?
             LIMIT 1'
        );
        $stmt->execute([$reservationId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            return ['ok' => false, 'error' => "Không tìm thấy đơn đặt bàn #{$reservationId}."];
        }

        $storedDigits = preg_replace('/\D+/', '', (string) $existing['guest_phone']);
        if ($storedDigits !== $inputDigits) {
            return ['ok' => false, 'error' => 'Số điện thoại không khớp với đơn đặt bàn này.'];
        }

        if (!in_array($existing['status'], ['pending', 'confirmed'], true)) {
            return ['ok' => false, 'error' => "Đơn #{$reservationId} hiện ở trạng thái '{$existing['status']}' nên không thể đổi lịch."];
        }

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $oldDt = new DateTimeImmutable((string) $existing['reserved_at'], $tz);

        $targetTime = (string) $existing['reserved_at'];
        $newDt = $oldDt;
        if ($newReservedAt !== null && trim($newReservedAt) !== '') {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', trim($newReservedAt), $tz)
                ?: DateTimeImmutable::createFromFormat('Y-m-d H:i', trim($newReservedAt), $tz);
            if (!$parsed) {
                return ['ok' => false, 'error' => 'Thời gian mới không hợp lệ.'];
            }
            $now = new DateTimeImmutable('now', $tz);
            if ($parsed < $now->modify('-5 minutes')) {
                return ['ok' => false, 'error' => 'Thời gian mới phải ở trong tương lai.'];
            }
            $targetTime = $parsed->format('Y-m-d H:i:s');
            $newDt = $parsed;
        }

        $partySize = ($newPartySize !== null && $newPartySize > 0)
            ? $newPartySize
            : (int) $existing['party_size'];
        if ($partySize < 1 || $partySize > 20) {
            return ['ok' => false, 'error' => 'Số lượng khách phải từ 1 đến 20 người.'];
        }

        $table = self::findAvailableTable($partySize, $targetTime, $reservationId);
        if (!$table) {
            return ['ok' => false, 'error' => 'Hiện không còn bàn trống phù hợp vào khung giờ mới đó.'];
        }

        db()->prepare(
            "UPDATE reservations
             SET table_id = ?, party_size = ?, reserved_at = ?, status = 'pending'
             WHERE id = ?"
        )->execute([(int) $table['id'], $partySize, $targetTime, $reservationId]);

        return [
            'ok' => true,
            'old_reserved_at' => $oldDt->format('H:i d/m/Y'),
            'old_table_name'  => (string) $existing['table_name'],
            'guest_email'     => $existing['guest_email'] ?: null,
            'reservation' => [
                'id'          => $reservationId,
                'table_name'  => $table['name'],
                'table_area'  => $table['area'],
                'capacity'    => (int) $table['capacity'],
                'guest_name'  => (string) $existing['guest_name'],
                'guest_phone' => (string) $existing['guest_phone'],
                'party_size'  => $partySize,
                'reserved_at' => $newDt->format('H:i d/m/Y'),
                'status'      => 'pending',
            ],
        ];
    }

    /** Hủy 1 đơn đặt bàn qua chatbot (cần khớp mã đơn + SĐT). */
    public static function cancelFromChatbot(int $reservationId, string $guestPhone): array
    {
        if ($reservationId <= 0) {
            return ['ok' => false, 'error' => 'Mã đặt bàn không hợp lệ.'];
        }

        $inputDigits = preg_replace('/\D+/', '', $guestPhone);
        if (strlen($inputDigits) < 8) {
            return ['ok' => false, 'error' => 'Vui lòng cung cấp đúng số điện thoại đã đặt bàn để xác minh.'];
        }

        $stmt = db()->prepare(
            'SELECT r.*, t.name AS table_name, t.area AS table_area
             FROM reservations r
             JOIN dining_tables t ON t.id = r.table_id
             WHERE r.id = ?
             LIMIT 1'
        );
        $stmt->execute([$reservationId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            return ['ok' => false, 'error' => "Không tìm thấy đơn đặt bàn #{$reservationId}."];
        }

        $storedDigits = preg_replace('/\D+/', '', (string) $existing['guest_phone']);
        if ($storedDigits !== $inputDigits) {
            return ['ok' => false, 'error' => 'Số điện thoại không khớp với đơn đặt bàn này.'];
        }

        if ($existing['status'] === 'cancelled') {
            return ['ok' => false, 'error' => "Đơn đặt bàn #{$reservationId} đã được hủy trước đó rồi."];
        }

        if (!in_array($existing['status'], ['pending', 'confirmed'], true)) {
            return ['ok' => false, 'error' => "Đơn #{$reservationId} hiện ở trạng thái '{$existing['status']}' nên không thể hủy."];
        }

        db()->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")
            ->execute([$reservationId]);

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $dt = new DateTimeImmutable((string) $existing['reserved_at'], $tz);

        return [
            'ok' => true,
            'guest_email' => $existing['guest_email'] ?: null,
            'reservation' => [
                'id'          => $reservationId,
                'table_name'  => (string) $existing['table_name'],
                'table_area'  => (string) $existing['table_area'],
                'guest_name'  => (string) $existing['guest_name'],
                'guest_phone' => (string) $existing['guest_phone'],
                'party_size'  => (int) $existing['party_size'],
                'reserved_at' => $dt->format('H:i d/m/Y'),
                'status'      => 'cancelled',
            ],
        ];
    }

    /** Kiểm tra bản nháp và kiểm tra lại trước khi tạo đơn. */
    public static function validateBooking(string $guestName, string $guestPhone, ?string $guestEmail, int $partySize, string $reservedAt): array
    {
        $guestName = trim($guestName);
        $guestPhone = trim($guestPhone);
        $guestEmail = trim((string) $guestEmail);
        if ($guestName === '' || mb_strlen($guestName, 'UTF-8') > 100) {
            return ['ok' => false, 'code' => 'invalid_name', 'error' => 'Họ tên phải có từ 1 đến 100 ký tự.'];
        }
        if ($guestEmail === '' || strlen($guestEmail) > 120 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'code' => 'invalid_email', 'error' => 'Vui lòng cung cấp email hợp lệ để nhà hàng liên hệ.'];
        }
        $digits = preg_replace('/\D+/', '', $guestPhone);
        if (strlen($guestPhone) > 20 || strlen($digits) < 8 || strlen($digits) > 15
            || !preg_match('/^\+?[0-9 ().-]+$/D', $guestPhone)) {
            return ['ok' => false, 'code' => 'invalid_phone', 'error' => 'Số điện thoại không hợp lệ (cần 8–15 chữ số).'];
        }
        return self::validateSlot($partySize, $reservedAt);
    }

    /** Kiểm tra số khách, thời gian và giờ mở cửa mà không cần thông tin cá nhân. */
    public static function validateSlot(int $partySize, string $reservedAt): array
    {
        if ($partySize < 1 || $partySize > 20) {
            return ['ok' => false, 'code' => 'invalid_party', 'error' => 'Số lượng khách phải từ 1 đến 20 người.'];
        }
        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $reservedAt, $tz)
            ?: DateTimeImmutable::createFromFormat('!Y-m-d H:i', $reservedAt, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$dt || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return ['ok' => false, 'code' => 'invalid_time', 'error' => 'Thời gian đặt bàn không hợp lệ.'];
        }
        if ($dt <= new DateTimeImmutable('now', $tz)) {
            return ['ok' => false, 'code' => 'past_time', 'error' => 'Thời gian đặt bàn phải ở trong tương lai.'];
        }
        $hours = trim((string) config('contact.hours', ''));
        if (!preg_match('/^(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})(?:\s|$|\()/u', $hours, $m)
            || (int) $m[1] > 23 || (int) $m[3] > 23 || (int) $m[2] > 59 || (int) $m[4] > 59) {
            return ['ok' => false, 'code' => 'invalid_hours', 'error' => 'Chưa xác định được giờ mở cửa. Vui lòng liên hệ nhà hàng.'];
        }
        $open = (int) $m[1] * 60 + (int) $m[2];
        $close = (int) $m[3] * 60 + (int) $m[4];
        $minute = (int) $dt->format('G') * 60 + (int) $dt->format('i');
        $withinHours = $open < $close ? ($minute >= $open && $minute < $close)
            : ($open > $close && ($minute >= $open || $minute < $close));
        if (!$withinHours) {
            return ['ok' => false, 'code' => 'outside_hours', 'error' => "Nhà hàng mở cửa {$hours}. Vui lòng chọn giờ đến trong khoảng mở cửa (không tính giờ đóng cửa)."];
        }
        return ['ok' => true, 'datetime' => $dt];
    }

    /** Kiểm tra sức chứa và lịch tại thời điểm hỏi; chưa giữ bàn. */
    public static function availability(int $partySize, string $reservedAt): array
    {
        $slot = self::validateSlot($partySize, $reservedAt);
        if (!$slot['ok']) return $slot;
        $table = self::findAvailableTable($partySize, $slot['datetime']->format('Y-m-d H:i:s'));
        if ($table) return ['ok' => true, 'available' => true];
        $stmt = db()->prepare("SELECT COUNT(*) FROM dining_tables WHERE status <> 'maintenance' AND capacity >= ?");
        $stmt->execute([$partySize]);
        if ((int) $stmt->fetchColumn() === 0) {
            return ['ok' => true, 'available' => false, 'code' => 'no_suitable_capacity', 'error' => 'Hiện chưa có bàn đơn phù hợp cho số khách này. Bạn có thể bấm Gặp nhân viên để được hỗ trợ.'];
        }
        return ['ok' => true, 'available' => false, 'code' => 'time_conflict', 'error' => 'Hiện không còn bàn phù hợp vào thời gian này. Bạn vui lòng chọn giờ khác hoặc bấm Gặp nhân viên để được hỗ trợ.'];
    }

    /** Tạo đơn đặt bàn từ chatbot (source = 'chatbot'). */
    public static function createFromChatbot(
        ?int $userId,
        string $guestName,
        string $guestPhone,
        ?string $guestEmail,
        int $partySize,
        string $reservedAt,
        string $note = '',
        int $chatSessionId = 0
    ): array {
        return self::createBooking($userId, $guestName, $guestPhone, $guestEmail, $partySize, $reservedAt, $note, 'chatbot', $chatSessionId);
    }

    /** Tạo đơn từ web; kết quả có cùng cấu trúc reservation như chatbot. */
    public static function createFromWeb(
        ?int $userId,
        string $guestName,
        string $guestPhone,
        ?string $guestEmail,
        int $partySize,
        string $reservedAt,
        string $note = '',
        ?int $tableId = null,
        string $area = ''
    ): array {
        return self::createBooking($userId, $guestName, $guestPhone, $guestEmail, $partySize, $reservedAt, $note, 'web', null, $tableId, $area);
    }

    /** Lấy khóa theo cùng thứ tự khi tạo và duyệt, trước khi đọc lịch. */
    private static function lockTables(PDO $pdo): void
    {
        $pdo->query('SELECT id FROM dining_tables ORDER BY id FOR UPDATE')->fetchAll();
    }

    /** Kiểm tra và ghi đơn trong cùng giao dịch cho cả web lẫn chatbot. */
    private static function createBooking(
        ?int $userId,
        string $guestName,
        string $guestPhone,
        ?string $guestEmail,
        int $partySize,
        string $reservedAt,
        string $note,
        string $source,
        ?int $chatSessionId,
        ?int $tableId = null,
        string $area = ''
    ): array {
        $guestName = trim($guestName);
        $guestPhone = trim($guestPhone);
        $guestEmail = $guestEmail !== null && trim($guestEmail) !== '' ? trim($guestEmail) : null;
        $note = mb_substr(trim($note), 0, 255, 'UTF-8');

        $validation = self::validateBooking($guestName, $guestPhone, $guestEmail, $partySize, $reservedAt);
        if (!$validation['ok']) return $validation;
        $dt = $validation['datetime'];
        $digits = preg_replace('/\D+/', '', $guestPhone);
        $normalizedTime = $dt->format('Y-m-d H:i:s');
        if ($source === 'chatbot' && $chatSessionId <= 0) return ['ok' => false, 'error' => 'Phiên chat không hợp lệ.'];
        $pdo = db();
        $pdo->beginTransaction();
        try {
        self::lockTables($pdo);
        $rate = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND " . ($userId !== null ? 'user_id = ?' : "user_id IS NULL AND REGEXP_REPLACE(guest_phone, '[^0-9]', '') = ?"));
        $rate->execute([$userId ?? $digits]);
        if ((int) $rate->fetchColumn() >= 3) {
            $pdo->rollBack();
            return ['ok' => false, 'code' => 'rate_limited', 'error' => 'Bạn đã gửi nhiều yêu cầu gần đây. Vui lòng thử lại sau hoặc liên hệ nhân viên.'];
        }
        $overlap = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE status IN ('pending','confirmed') AND ABS(TIMESTAMPDIFF(MINUTE, reserved_at, ?)) < 120 AND " . ($userId !== null ? 'user_id = ?' : "user_id IS NULL AND REGEXP_REPLACE(guest_phone, '[^0-9]', '') = ?"));
        $overlap->execute([$normalizedTime, $userId ?? $digits]);
        $overlapCount = (int) $overlap->fetchColumn();
        $requiresReview = $userId === null || $overlapCount > 0;
        $status = $requiresReview ? 'pending' : 'confirmed';
        // Kiểm tra đúng bàn đã chọn sau khi lấy khóa. Không tự đổi sang bàn khác.
        $table = self::findAvailableTable($partySize, $normalizedTime, 0, $area, $tableId);
        if (!$table) {
            $pdo->rollBack();
            return ['ok' => false, 'code' => 'no_table', 'error' => 'Hiện không còn bàn trống phù hợp vào khung giờ đó.'];
        }
        $stmt = $pdo->prepare(
            "INSERT INTO reservations
                (user_id, table_id, guest_name, guest_phone, guest_email, party_size, reserved_at, note, status, source)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $userId,
            (int) $table['id'],
            mb_substr($guestName, 0, 100, 'UTF-8'),
            mb_substr($guestPhone, 0, 20, 'UTF-8'),
            $guestEmail !== null ? mb_substr($guestEmail, 0, 120, 'UTF-8') : null,
            $partySize,
            $normalizedTime,
            $note !== '' ? $note : null,
            $status,
            $source,
        ]);
        $reservationId = (int) $pdo->lastInsertId();
        $claimCode = $source === 'chatbot' && $userId === null ? bin2hex(random_bytes(24)) : null;
        if ($source === 'chatbot') {
            $pdo->prepare('INSERT INTO reservation_chat_workflow (reservation_id, chat_session_id, claim_hash) VALUES (?, ?, ?)')
                ->execute([$reservationId, $chatSessionId, $claimCode !== null ? hash('sha256', $claimCode) : null]);
        }
        $pdo->prepare('INSERT INTO reservation_action_log (reservation_id, actor_user_id, action_name, old_status, new_status) VALUES (?, NULL, ?, NULL, ?)')
            ->execute([$reservationId, $requiresReview ? 'submitted' : 'auto_confirmed', $status]);
        $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }

        return [
            'ok' => true,
            'reservation' => [
                'id'          => $reservationId,
                'table_name'  => $table['name'],
                'table_area'  => $table['area'],
                'capacity'    => (int) $table['capacity'],
                'guest_name'  => $guestName,
                'guest_phone' => $guestPhone,
                'party_size'  => $partySize,
                'reserved_at' => $dt->format('H:i d/m/Y'),
                'status'      => $status,
            ],
            'claim_code' => $claimCode,
            'overlap' => $overlapCount > 0,
        ];
    }

    /** Lấy dư một dòng để biết còn trang sau hay không. */
    public static function adminPage(string $date, string $status, int $page): array
    {
        $limit = 20;
        $where = [];
        $args = [];
        if ($date !== '') {
            $where[] = 'r.reserved_at >= ? AND r.reserved_at < ?';
            $args[] = $date . ' 00:00:00';
            $args[] = (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        if ($status !== '') {
            $where[] = 'r.status = ?';
            $args[] = $status;
        }
        $sql = 'SELECT r.*, t.name AS table_name, t.area AS table_area
                FROM reservations r JOIN dining_tables t ON t.id = r.table_id';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " ORDER BY (r.status = 'pending') DESC, r.id DESC LIMIT " . ($limit + 1)
              . ' OFFSET ' . ((max(1, $page) - 1) * $limit);
        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        $rows = $stmt->fetchAll();
        return ['rows' => array_slice($rows, 0, $limit), 'hasNext' => count($rows) > $limit];
    }

    /** Lấy danh sách đặt bàn gần nhất (cho trang quản lý chat). */
    public static function recent(int $limit = 15): array
    {
        $sql = 'SELECT r.*, t.name AS table_name, t.area AS table_area, w.reservation_id AS chatbot_workflow_id
                FROM reservations r
                JOIN dining_tables t ON t.id = r.table_id
                LEFT JOIN reservation_chat_workflow w ON w.reservation_id = r.id
                ORDER BY r.created_at DESC
                LIMIT :lim';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Nhân viên duyệt hoặc từ chối đơn đang chờ, đồng thời ghi nhật ký. */
    public static function review(int $reservationId, int $actorId, bool $approve, string $reason, bool $cancelConfirmed = false): array
    {
        $reason = mb_substr(trim($reason), 0, 255, 'UTF-8');
        if (!$approve && $reason === '') return ['ok' => false, 'error' => 'Vui lòng nhập lý do từ chối hoặc hủy.'];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($approve) self::lockTables($pdo);
            $stmt = $pdo->prepare('SELECT r.*, w.chat_session_id FROM reservations r LEFT JOIN reservation_chat_workflow w ON w.reservation_id=r.id WHERE r.id=? FOR UPDATE');
            $stmt->execute([$reservationId]);
            $row = $stmt->fetch();
            $expected = $cancelConfirmed ? 'confirmed' : 'pending';
            if (!$row || $row['status'] !== $expected) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Trạng thái đơn đã thay đổi; vui lòng tải lại.'];
            }
            if ($approve) {
                // Bàn có thể chuyển sang bảo trì hoặc giảm sức chứa trong lúc chờ.
                // Bỏ qua chính đơn này khi kiểm tra trùng lịch, không tự đổi bàn.
                $table = self::findAvailableTable(
                    (int) $row['party_size'], $row['reserved_at'], $reservationId, '', (int) $row['table_id']
                );
                if (!$table) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Chưa thể xác nhận. Bàn đang bảo trì, thiếu chỗ hoặc trùng lịch. Hãy kiểm tra lại bàn và liên hệ khách.'];
                }
            }
            $status = $approve ? 'confirmed' : 'cancelled';
            $pdo->prepare('UPDATE reservations SET status=? WHERE id=?')->execute([$status, $reservationId]);
            if (!$approve) $pdo->prepare('UPDATE reservation_chat_workflow SET rejection_reason=?, claim_hash=NULL WHERE reservation_id=?')->execute([$reason, $reservationId]);
            $pdo->prepare('INSERT INTO reservation_action_log (reservation_id,actor_user_id,action_name,old_status,new_status,reason) VALUES (?,?,?,?,?,?)')
                ->execute([$reservationId, $actorId, $approve ? 'approved' : ($cancelConfirmed ? 'cancelled' : 'rejected'), $expected, $status, $approve ? null : $reason]);
            $message = $approve ? "Đơn đặt bàn #{$reservationId} đã được nhân viên xác nhận." : ($cancelConfirmed ? "Đơn đặt bàn #{$reservationId} đã được nhân viên hủy. Lý do: {$reason}" : "Đơn đặt bàn #{$reservationId} đã bị từ chối. Lý do: {$reason}");
            if ($row['chat_session_id'] !== null) {
                $pdo->prepare("INSERT INTO chat_messages (session_id,sender,content) VALUES (?,'staff',?)")->execute([$row['chat_session_id'], $message]);
            }
            $pdo->commit();
            return ['ok' => true, 'message' => $message, 'email' => $row['guest_email']];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }

    public static function recentActions(int $limit = 30): array
    {
        $stmt = db()->prepare('SELECT l.*, u.full_name AS actor_name FROM reservation_action_log l LEFT JOIN users u ON u.id=l.actor_user_id ORDER BY l.id DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function forUser(int $userId): array
    {
        $stmt = db()->prepare('SELECT r.id,r.reserved_at,r.party_size,r.status,t.name AS table_name,w.rejection_reason FROM reservations r JOIN dining_tables t ON t.id=r.table_id LEFT JOIN reservation_chat_workflow w ON w.reservation_id=r.id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 50');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
