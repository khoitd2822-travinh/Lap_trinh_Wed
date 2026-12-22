<?php
final class DiningTable
{
    public const STATES = [
        'available'     => 'Trống',
        'reserved' => 'Đã đặt',
        'occupied'     => 'Đang phục vụ',
        'maintenance'   => 'Bảo trì',
    ];

    public static function areas(): array
    {
        return db()->query('SELECT DISTINCT area FROM dining_tables ORDER BY area')
                   ->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function all(string $area = ''): array
    {
        $sql = 'SELECT id, name, area, capacity, status FROM dining_tables';
        if ($area !== '') {
            $sql .= ' WHERE area = ?';
        }
        $stmt = db()->prepare($sql . ' ORDER BY area, name');
        $stmt->execute($area === '' ? [] : [$area]);
        return $stmt->fetchAll();
    }

    public static function create(string $name, string $area, int $capacity, string $status): void
    {
        $stmt = db()->prepare('INSERT INTO dining_tables (name, area, capacity, status) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $area, $capacity, $status]);
    }

    // So sánh dữ liệu cũ, không cần thêm cột version vào bảng của nhóm.
    public static function snapshot(array $row): string
    {
        return hash('sha256', json_encode([
            (int) $row['id'], $row['name'], $row['area'], (int) $row['capacity'], $row['status']
        ], JSON_THROW_ON_ERROR));
    }

    public static function update(int $id, string $original, string $name, string $area, int $capacity, string $status): void
    {
        self::write($id, $original,
            'UPDATE dining_tables SET name=?, area=?, capacity=?, status=? WHERE id=?',
            [$name, $area, $capacity, $status, $id]);
    }

    public static function setStatus(int $id, string $original, string $status): void
    {
        self::write($id, $original, 'UPDATE dining_tables SET status=? WHERE id=?', [$status, $id]);
    }

    public static function delete(int $id, string $original): void
    {
        self::write($id, $original,
            "DELETE FROM dining_tables WHERE id=? AND status IN ('available','maintenance')
             AND NOT EXISTS (SELECT 1 FROM reservations WHERE table_id=?)
             AND NOT EXISTS (SELECT 1 FROM orders WHERE table_id=?)", [$id, $id, $id], true);
    }

    private static function write(int $id, string $original, string $sql, array $args, bool $deleting = false): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, name, area, capacity, status FROM dining_tables WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current || self::snapshot($current) !== $original) {
                throw new DomainException('Bàn đã thay đổi hoặc đã bị xóa. Hãy kiểm tra danh sách mới.');
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($args);
            if ($deleting && !$stmt->rowCount()) {
                throw new DomainException('Không thể xóa bàn đang sử dụng, đã đặt hoặc có dữ liệu liên quan.');
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }
}
