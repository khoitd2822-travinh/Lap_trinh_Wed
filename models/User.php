<?php
class User
{
    private const SELECT = 'SELECT u.*, r.code AS role_code, r.name AS role_name
                            FROM users u JOIN roles r ON r.id = u.role_id';

    public static function findById(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE u.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE u.email = :email');
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public static function emailExists(string $email): bool
    {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /** Tạo người dùng, mặc định là khách hàng. Trả về id mới. */
    public static function create(string $name, string $email, string $password, ?string $phone, string $roleCode = 'customer'): int
    {
        $sql = 'INSERT INTO users (role_id, full_name, email, phone, password_hash)
                VALUES ((SELECT id FROM roles WHERE code = :role), :name, :email, :phone, :hash)';
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':role'  => $roleCode,
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ]);
        return (int) db()->lastInsertId();
    }

    public static function updatePassword(int $id, string $hash): void
    {
        $stmt = db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $stmt->execute([':h' => $hash, ':id' => $id]);
    }

    /* ---------- Quên mật khẩu ---------- */

    /** Tạo mã đặt lại (hiệu lực 30 phút). Chỉ lưu bản băm, trả về mã gốc. */
    public static function createResetToken(int $userId): string
    {
        db()->prepare('DELETE FROM password_resets WHERE user_id = :u AND used_at IS NULL')
            ->execute([':u' => $userId]);

        $token = bin2hex(random_bytes(32));
        $stmt = db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at)
                               VALUES (:u, :h, DATE_ADD(NOW(), INTERVAL 30 MINUTE))');
        $stmt->execute([':u' => $userId, ':h' => hash('sha256', $token)]);
        return $token;
    }

    public static function findValidReset(string $token): ?array
    {
        $stmt = db()->prepare('SELECT * FROM password_resets
                               WHERE token_hash = :h AND used_at IS NULL AND expires_at > NOW()');
        $stmt->execute([':h' => hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public static function consumeResets(int $userId): void
    {
        db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :u AND used_at IS NULL')
            ->execute([':u' => $userId]);
    }

        /* ---------- Hồ sơ ---------- */
    public static function updateProfile(int $id, string $name, ?string $phone, ?string $address): void
    {
        $stmt = db()->prepare('UPDATE users SET full_name = :n, phone = :p, address = :a WHERE id = :id');
        $stmt->execute([
            ':n'  => $name,
            ':p'  => ($phone !== null && $phone !== '') ? $phone : null,
            ':a'  => ($address !== null && $address !== '') ? $address : null,
            ':id' => $id,
        ]);
    }

    /* ---------- Quản lý người dùng (admin) ---------- */
    public static function roles(): array
    {
        return db()->query('SELECT code, name FROM roles ORDER BY id')->fetchAll();
    }

    public static function search(string $q = '', string $roleCode = ''): array
    {
        $sql = 'SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
                       r.code AS role_code, r.name AS role_name
                FROM users u JOIN roles r ON r.id = u.role_id
                WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (u.full_name LIKE :q1 OR u.email LIKE :q2)';
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
        }
        if ($roleCode !== '') {
            $sql .= ' AND r.code = :role';
            $params[':role'] = $roleCode;
        }
        $sql .= ' ORDER BY u.id ASC LIMIT 200';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function setRole(int $id, string $roleCode): void
    {
        $stmt = db()->prepare('UPDATE users SET role_id = (SELECT id FROM roles WHERE code = :c) WHERE id = :id');
        $stmt->execute([':c' => $roleCode, ':id' => $id]);
    }

    public static function setActive(int $id, bool $active): void
    {
        $stmt = db()->prepare('UPDATE users SET is_active = :a WHERE id = :id');
        $stmt->execute([':a' => $active ? 1 : 0, ':id' => $id]);
    }
}