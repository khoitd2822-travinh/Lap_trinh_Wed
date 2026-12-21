<?php
class Review
{
    /** Các đánh giá của một món, mới nhất trước. */
    public static function forItem(int $itemId): array
    {
        $stmt = db()->prepare('SELECT * FROM reviews WHERE menu_item_id = ? ORDER BY id DESC');
        $stmt->execute([$itemId]);
        return $stmt->fetchAll();
    }

    /** Lưu đánh giá rồi tính lại điểm trung bình của món. */
    public static function add(int $itemId, string $name, int $rating, string $comment): void
    {
        db()->prepare('INSERT INTO reviews (menu_item_id, reviewer_name, rating, comment) VALUES (?, ?, ?, ?)')
            ->execute([$itemId, $name, $rating, $comment]);

        db()->prepare('UPDATE menu_items SET
                avg_rating = (SELECT AVG(rating) FROM reviews WHERE menu_item_id = ?),
                rating_count = (SELECT COUNT(*) FROM reviews WHERE menu_item_id = ?)
            WHERE id = ?')->execute([$itemId, $itemId, $itemId]);
    }
        /** Tất cả đánh giá kèm tên món (cho admin). */
    public static function all(): array
    {
        return db()->query('SELECT r.*, m.name AS item_name FROM reviews r
            JOIN menu_items m ON m.id = r.menu_item_id ORDER BY r.id DESC')->fetchAll();
    }

    /** Xóa đánh giá rồi tính lại điểm các món. */
    public static function delete(int $id): void
    {
        db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        db()->query('UPDATE menu_items m SET
            avg_rating = COALESCE((SELECT AVG(rating) FROM reviews WHERE menu_item_id = m.id), 0),
            rating_count = (SELECT COUNT(*) FROM reviews WHERE menu_item_id = m.id)');
    }
}