<?php
class Review
{
    /** Đánh giá đã duyệt của một món. */
    public static function forItem(int $itemId): array
    {
        $stmt = db()->prepare("SELECT r.*, u.full_name FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.menu_item_id = ? AND r.status = 'approved' ORDER BY r.id DESC");
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    /** Gửi đánh giá, mặc định là chờ duyệt. */
    public static function add(int $userId, int $itemId, int $rating, string $comment): void
    {
        db()->prepare('INSERT INTO reviews (user_id, menu_item_id, rating, comment) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $itemId, $rating, $comment]);
    }

    /** Tất cả đánh giá (cho admin). */
    public static function all(): array
    {
        return db()->query('SELECT r.*, u.full_name, m.name AS item_name FROM reviews r
            JOIN users u ON u.id = r.user_id
            LEFT JOIN menu_items m ON m.id = r.menu_item_id ORDER BY r.id DESC')->fetchAll();
    }

    /** Duyệt đánh giá. */
    public static function approve(int $id): void
    {
        db()->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?")->execute([$id]);
        self::recount();
    }

    /** Xóa đánh giá. */
    public static function delete(int $id): void
    {
        db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        self::recount();
    }

    /** Tính lại điểm món, chỉ tính đánh giá đã duyệt. */
    private static function recount(): void
    {
        db()->query("UPDATE menu_items m SET
            avg_rating = COALESCE((SELECT AVG(rating) FROM reviews WHERE menu_item_id = m.id AND status = 'approved'), 0),
            rating_count = (SELECT COUNT(*) FROM reviews WHERE menu_item_id = m.id AND status = 'approved')");
    }
}