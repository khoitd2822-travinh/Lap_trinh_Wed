<?php
class Chat
{
    /** Lấy phiên chat hiện tại từ PHP session hoặc tạo mới trong CSDL. */
    public static function getOrCreateSession(?int $userId, string $lang = 'vi'): array
    {
        $lang = $lang === 'en' ? 'en' : 'vi';
        $token = $_SESSION['chat_token'] ?? '';

        if ($token !== '') {
            $stmt = db()->prepare('SELECT * FROM chat_sessions WHERE session_token = ? LIMIT 1');
            $stmt->execute([$token]);
            $session = $stmt->fetch();

            if ($session) {
                // Nếu khách vừa đăng nhập thì gắn user_id vào phiên chat
                if ($userId !== null && $session['user_id'] === null) {
                    db()->prepare('UPDATE chat_sessions SET user_id = ? WHERE id = ?')
                        ->execute([$userId, $session['id']]);
                    $session['user_id'] = $userId;
                }
                return $session;
            }
        }

        // Tạo phiên mới với token 32 ký tự hex (khớp CHAR(32))
        $token = bin2hex(random_bytes(16));
        $stmt = db()->prepare(
            'INSERT INTO chat_sessions (user_id, session_token, language) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $token, $lang]);
        $_SESSION['chat_token'] = $token;

        return [
            'id'              => (int) db()->lastInsertId(),
            'user_id'         => $userId,
            'session_token'   => $token,
            'language'        => $lang,
            'handed_to_staff' => 0,
            'status'          => 'open',
        ];
    }

    /** Cập nhật ngôn ngữ của phiên chat. */
    public static function setLanguage(int $sessionId, string $lang): void
    {
        $lang = $lang === 'en' ? 'en' : 'vi';
        db()->prepare('UPDATE chat_sessions SET language = ? WHERE id = ?')
            ->execute([$lang, $sessionId]);
    }

    /** Lưu 1 tin nhắn (customer | bot | staff). */
    public static function addMessage(int $sessionId, string $sender, string $content): void
    {
        $allowed = ['customer', 'bot', 'staff'];
        if (!in_array($sender, $allowed, true)) {
            $sender = 'customer';
        }
        db()->prepare(
            'INSERT INTO chat_messages (session_id, sender, content) VALUES (?, ?, ?)'
        )->execute([$sessionId, $sender, $content]);
    }

    /** Lấy lịch sử tin nhắn gần nhất theo thứ tự thời gian tăng dần. */
    public static function history(int $sessionId, int $limit = 30): array
    {
        $stmt = db()->prepare(
            'SELECT sender, content, created_at
             FROM (
                 SELECT id, sender, content, created_at
                 FROM chat_messages
                 WHERE session_id = :sid
                 ORDER BY id DESC
                 LIMIT :lim
             ) AS recent
             ORDER BY id ASC'
        );
        $stmt->bindValue(':sid', $sessionId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Đánh dấu phiên chat đã chuyển sang nhân viên. */
    public static function markHandedToStaff(int $sessionId): void
    {
        db()->prepare("UPDATE chat_sessions SET handed_to_staff = 1, status = 'open' WHERE id = ?")
            ->execute([$sessionId]);
    }

    /** Chuyển phiên chat về lại cho bot (đã hỗ trợ xong). */
    public static function resolveHandoff(int $sessionId): void
    {
        db()->prepare('UPDATE chat_sessions SET handed_to_staff = 0 WHERE id = ?')
            ->execute([$sessionId]);
    }

    /** Đóng phiên chat. */
    public static function closeSession(int $sessionId): void
    {
        db()->prepare("UPDATE chat_sessions SET status = 'closed', handed_to_staff = 0 WHERE id = ?")
            ->execute([$sessionId]);
    }

    /** Tìm 1 phiên chat theo ID. */
    public static function findSession(int $sessionId): ?array
    {
        $stmt = db()->prepare(
            'SELECT s.*, u.full_name AS user_name, u.email AS user_email
             FROM chat_sessions s
             LEFT JOIN users u ON u.id = s.user_id
             WHERE s.id = ?
             LIMIT 1'
        );
        $stmt->execute([$sessionId]);
        return $stmt->fetch() ?: null;
    }

    /** Danh sách phiên chat cho nhân viên / admin theo dõi. */
    public static function listSessionsForStaff(int $limit = 50): array
    {
        $sql = "SELECT s.*,
                       u.full_name AS user_name,
                       (SELECT COUNT(*) FROM chat_messages m WHERE m.session_id = s.id) AS msg_count,
                       (SELECT m2.content FROM chat_messages m2 WHERE m2.session_id = s.id ORDER BY m2.id DESC LIMIT 1) AS last_message,
                       (SELECT m3.created_at FROM chat_messages m3 WHERE m3.session_id = s.id ORDER BY m3.id DESC LIMIT 1) AS last_at
                FROM chat_sessions s
                LEFT JOIN users u ON u.id = s.user_id
                ORDER BY s.handed_to_staff DESC, COALESCE(last_at, s.started_at) DESC
                LIMIT :lim";
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
