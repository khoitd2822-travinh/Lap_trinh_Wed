<?php
class Ingredient
{
    /** Danh sách nguyên liệu trong kho. */
    public static function all(): array
    {
        return db()->query('SELECT * FROM ingredients ORDER BY name')->fetchAll();
    }

    /** Thêm nguyên liệu mới (tồn kho ban đầu là 0). */
    public static function create(string $name, string $unit, float $min): void
    {
        db()->prepare('INSERT INTO ingredients (name, unit, min_qty) VALUES (?, ?, ?)')
            ->execute([$name, $unit, $min]);
    }

    /** Nhập (in), xuất (out) hoặc kiểm kê (adjust). Trả về false nếu không đủ hàng. */
    public static function move(int $id, string $type, float $qty): bool
    {
        if ($type === 'out') {
            $stmt = db()->prepare('UPDATE ingredients SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?');
            $stmt->execute([$qty, $id, $qty]);
            if ($stmt->rowCount() === 0) return false;
        } else {
            $value = $type === 'in' ? 'stock_qty + ?' : '?'; // kiểm kê thì ghi đè số mới
            db()->prepare("UPDATE ingredients SET stock_qty = $value WHERE id = ?")->execute([$qty, $id]);
        }

        // Ghi lại lịch sử
        db()->prepare('INSERT INTO inventory_transactions (ingredient_id, type, qty) VALUES (?, ?, ?)')
            ->execute([$id, $type, $qty]);
        return true;
    }
}