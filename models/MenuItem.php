<?php
class MenuItem
{
    /** Các món nổi bật ở trang chủ. */
    public static function featured(int $limit = 6): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                WHERE m.is_available = 1 AND m.is_featured = 1
                ORDER BY m.id DESC
                LIMIT :lim';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}