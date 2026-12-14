<?php
/** Kết nối PDO dùng chung. Cách dùng: db()->prepare('...') */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $c['host'], $c['port'], $c['name'], $c['charset']
        );
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            $detail = config('app.debug') ? ' (' . $ex->getMessage() . ')' : '';
            exit('Không kết nối được CSDL. Nếu vừa chạy Docker, hãy đợi MySQL khởi tạo xong khoảng 30 giây rồi F5.' . e($detail));
        }
    }
    return $pdo;
}