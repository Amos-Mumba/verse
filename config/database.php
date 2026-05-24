<?php
final class DB {
    private static ?PDO $pdo = null;
    public static function conn(): PDO {
        if (self::$pdo) return self::$pdo;
        $envFile = __DIR__ . '/../.env';
        $env = file_exists($envFile) ? parse_ini_file($envFile) : [];
        $host = $env['DB_HOST'] ?? '127.0.0.1';
        $name = $env['DB_NAME'] ?? 'verse';
        $user = $env['DB_USER'] ?? 'root';
        $pass = $env['DB_PASS'] ?? '';
        self::$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return self::$pdo;
    }
}
