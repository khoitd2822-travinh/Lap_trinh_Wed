<?php
/** Xác minh quyền nhận đơn vãng lai; mã bí mật không đi vào lịch sử chat hay log email. */
class ReservationClaim
{
    public static function start(string $code, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $code)) return ['ok' => false, 'error' => 'Mã không hợp lệ hoặc không còn sử dụng được.'];
        $throttled = ($_SESSION['claim_request_at'] ?? 0) > time() - 60;
        if ($throttled && empty($_SESSION['claim_reservation_id'])) return ['ok' => false, 'error' => 'Vui lòng chờ một phút trước khi yêu cầu lại.'];
        $stmt = db()->prepare("SELECT w.*, r.guest_email, r.user_id, r.status, s.user_id AS chat_owner FROM reservation_chat_workflow w JOIN reservations r ON r.id=w.reservation_id JOIN chat_sessions s ON s.id=w.chat_session_id WHERE w.claim_hash=? LIMIT 1");
        $stmt->execute([hash('sha256', $code)]);
        $row = $stmt->fetch();
        if (!$row || $row['user_id'] !== null || ($row['chat_owner'] !== null && (int) $row['chat_owner'] !== $userId) || $row['claim_used_at'] !== null || !in_array($row['status'], ['pending', 'confirmed'], true) || !filter_var($row['guest_email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['claim_request_at'] = time();
            return ['ok' => false, 'error' => 'Mã không hợp lệ hoặc không còn sử dụng được. Vui lòng liên hệ nhân viên.'];
        }
        if ($row['verification_sent_at'] && strtotime($row['verification_sent_at']) > time() - 600) {
            if ((int) ($_SESSION['claim_reservation_id'] ?? 0) === (int) $row['reservation_id']
                && (int) $row['verification_user_id'] === $userId && $row['verification_hash']
                && strtotime((string) $row['verification_expires_at']) > time() && (int) $row['verification_attempts'] < 5) {
                [$local, $domain] = explode('@', $row['guest_email'], 2);
                return ['ok' => true, 'email' => mb_substr($local, 0, 1) . '***@' . $domain, 'reused' => true];
            }
            return ['ok' => false, 'error' => 'Mã cũ còn hiệu lực. Vui lòng dùng mã đó hoặc chờ 10 phút để yêu cầu mã mới.'];
        }
        if ($throttled) return ['ok' => false, 'error' => 'Vui lòng chờ một phút trước khi yêu cầu lại.'];
        $_SESSION['claim_request_at'] = time();
        $cfg = config('mail', []);
        if (($cfg['mode'] ?? '') !== 'smtp' || empty($cfg['host']) || empty($cfg['username']) || empty($cfg['password'])) {
            return ['ok' => false, 'error' => 'Chưa thể gửi mã qua email. Vui lòng liên hệ nhân viên.'];
        }
        $otp = (string) random_int(100000, 999999);
        $result = mail_send_smtp($cfg, $row['guest_email'], 'Mã xác minh nhận đơn đặt bàn', '<p>Mã xác minh của bạn: <strong>' . e($otp) . '</strong></p><p>Mã có hiệu lực 10 phút. Không chia sẻ mã này.</p>');
        if (!$result['ok']) return ['ok' => false, 'error' => 'Không gửi được email xác minh. Vui lòng thử lại sau.'];
        $stmt = db()->prepare('UPDATE reservation_chat_workflow SET verification_hash=?, verification_expires_at=DATE_ADD(NOW(), INTERVAL 10 MINUTE), verification_attempts=0, verification_sent_at=NOW(), verification_user_id=? WHERE reservation_id=? AND claim_used_at IS NULL');
        $stmt->execute([password_hash($otp, PASSWORD_DEFAULT), $userId, $row['reservation_id']]);
        if ($stmt->rowCount() !== 1) return ['ok' => false, 'error' => 'Đơn không còn khả dụng.'];
        $_SESSION['claim_reservation_id'] = (int) $row['reservation_id'];
        [$local, $domain] = explode('@', $row['guest_email'], 2);
        return ['ok' => true, 'email' => mb_substr($local, 0, 1) . '***@' . $domain];
    }

    public static function verify(string $otp, int $userId): array
    {
        $reservationId = (int) ($_SESSION['claim_reservation_id'] ?? 0);
        if (!$reservationId || !preg_match('/^[0-9]{6}$/', $otp)) return ['ok' => false, 'error' => 'Mã xác minh không hợp lệ.'];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT w.*, r.user_id, r.status, s.user_id AS chat_owner, s.session_token AS chat_token FROM reservation_chat_workflow w JOIN reservations r ON r.id=w.reservation_id JOIN chat_sessions s ON s.id=w.chat_session_id WHERE w.reservation_id=? FOR UPDATE");
            $stmt->execute([$reservationId]);
            $row = $stmt->fetch();
            if (!$row || $row['user_id'] !== null || ($row['chat_owner'] !== null && (int) $row['chat_owner'] !== $userId) || $row['claim_used_at'] !== null || (int) $row['verification_user_id'] !== $userId || !in_array($row['status'], ['pending', 'confirmed'], true) || !$row['verification_hash'] || strtotime($row['verification_expires_at']) < time() || (int) $row['verification_attempts'] >= 5) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Mã đã hết hạn hoặc đơn không còn khả dụng.'];
            }
            if (!password_verify($otp, $row['verification_hash'])) {
                $pdo->prepare('UPDATE reservation_chat_workflow SET verification_attempts=verification_attempts+1 WHERE reservation_id=?')->execute([$reservationId]);
                $pdo->commit();
                return ['ok' => false, 'error' => 'Mã xác minh không đúng.'];
            }
            $pdo->prepare('UPDATE reservations SET user_id=? WHERE id=? AND user_id IS NULL')->execute([$userId, $reservationId]);
            $pdo->prepare('UPDATE chat_sessions SET user_id=? WHERE id=? AND user_id IS NULL')->execute([$userId, $row['chat_session_id']]);
            $pdo->prepare('UPDATE reservation_chat_workflow SET claim_used_at=NOW(), claim_hash=NULL, verification_hash=NULL, verification_user_id=NULL WHERE reservation_id=?')->execute([$reservationId]);
            $pdo->prepare("INSERT INTO reservation_action_log (reservation_id,actor_user_id,action_name,new_status) VALUES (?,?,'claimed',?)")->execute([$reservationId, $userId, $row['status']]);
            $pdo->commit();
            unset($_SESSION['claim_reservation_id']);
            $_SESSION['chat_token'] = $row['chat_token'];
            return ['ok' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }
}
