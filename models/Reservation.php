<?php
class Reservation
{
    /** Danh sách bàn (để đưa sức chứa cho chatbot). */
    public static function tables(): array
    {
        return db()->query('SELECT id, name, area, capacity, status FROM dining_tables ORDER BY capacity ASC, name ASC')->fetchAll();
    }

    /** Tìm 1 bàn trống phù hợp (không trùng lịch trong vòng ±2 giờ, có thể bỏ qua 1 đơn cũ khi đổi lịch). */
    public static function findAvailableTable(int $partySize, string $reservedAt, int $excludeReservationId = 0): ?array
    {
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
                  )
                ORDER BY t.capacity ASC, t.name ASC
                LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':party', $partySize, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_id', $excludeReservationId, PDO::PARAM_INT);
        $stmt->bindValue(':res_time', $reservedAt);
        $stmt->execute();
        return $stmt->fetch() ?: null;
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

    /** Tạo đơn đặt bàn từ chatbot (source = 'chatbot'). */
    public static function createFromChatbot(
        ?int $userId,
        string $guestName,
        string $guestPhone,
        ?string $guestEmail,
        int $partySize,
        string $reservedAt,
        string $note = ''
    ): array {
        $guestName = trim($guestName);
        $guestPhone = trim($guestPhone);
        $guestEmail = $guestEmail !== null && trim($guestEmail) !== '' ? trim($guestEmail) : null;
        $note = mb_substr(trim($note), 0, 255, 'UTF-8');

        if ($guestName === '') {
            return ['ok' => false, 'code' => 'invalid_name', 'error' => 'Thiếu họ tên khách đặt bàn.'];
        }

        $digits = preg_replace('/\D+/', '', $guestPhone);
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return ['ok' => false, 'code' => 'invalid_phone', 'error' => 'Số điện thoại không hợp lệ (cần 8–15 chữ số).'];
        }

        if ($partySize < 1 || $partySize > 20) {
            return ['ok' => false, 'code' => 'invalid_party', 'error' => 'Số lượng khách phải từ 1 đến 20 người.'];
        }

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $reservedAt, $tz)
            ?: DateTimeImmutable::createFromFormat('Y-m-d H:i', $reservedAt, $tz);
        if (!$dt) {
            return ['ok' => false, 'code' => 'invalid_time', 'error' => 'Thời gian đặt bàn không hợp lệ.'];
        }

        $now = new DateTimeImmutable('now', $tz);
        if ($dt < $now->modify('-5 minutes')) {
            return ['ok' => false, 'code' => 'past_time', 'error' => 'Thời gian đặt bàn phải ở trong tương lai.'];
        }

        $normalizedTime = $dt->format('Y-m-d H:i:s');
        $table = self::findAvailableTable($partySize, $normalizedTime);
        if (!$table) {
            return ['ok' => false, 'code' => 'no_table', 'error' => 'Hiện không còn bàn trống phù hợp vào khung giờ đó.'];
        }

        $stmt = db()->prepare(
            "INSERT INTO reservations
                (user_id, table_id, guest_name, guest_phone, guest_email, party_size, reserved_at, note, status, source)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'chatbot')"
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
        ]);

        return [
            'ok' => true,
            'reservation' => [
                'id'          => (int) db()->lastInsertId(),
                'table_name'  => $table['name'],
                'table_area'  => $table['area'],
                'capacity'    => (int) $table['capacity'],
                'guest_name'  => $guestName,
                'guest_phone' => $guestPhone,
                'party_size'  => $partySize,
                'reserved_at' => $dt->format('H:i d/m/Y'),
                'status'      => 'pending',
            ],
        ];
    }

    /** Lấy danh sách đặt bàn gần nhất (cho trang quản lý chat). */
    public static function recent(int $limit = 15): array
    {
        $sql = 'SELECT r.*, t.name AS table_name, t.area AS table_area
                FROM reservations r
                JOIN dining_tables t ON t.id = r.table_id
                ORDER BY r.created_at DESC
                LIMIT :lim';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
