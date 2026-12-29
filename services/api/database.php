<?php
// โหลด .env ผ่าน Dotenv
require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->safeLoad();

/**
 * อ่านค่าจาก .env อย่างปลอดภัย
 */
function env($key, $default = null) {
    if (isset($_ENV[$key])) return $_ENV[$key];
    if (getenv($key) !== false) return getenv($key);
    return $default;
}

/**
 * สร้าง PDO connection พร้อม Timezone + Charset ครบถ้วน
 */
function getDbConnection() {
    $servername = env('DB_HOST', '127.0.0.1');
    $username   = env('DB_USER', 'root');
    $password   = env('DB_PASS', '');
    $dbname     = env('DB_NAME', 'scale_db');
    $charset    = env('DB_CHARSET', 'utf8mb4');
    $port       = env('DB_PORT', 3306);

    // Timezone ของระบบ (ค่า default = Asia/Bangkok)
    $app_timezone = env('APP_TIMEZONE', 'Asia/Bangkok');

    try {
        $dsn = "mysql:host={$servername};port={$port};dbname={$dbname};charset={$charset}";
        $conn = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // ตั้งค่า PHP runtime timezone
        date_default_timezone_set($app_timezone);

        // ตั้งค่า timezone ของ MySQL 
        $tz = new DateTimeZone($app_timezone);
        $dt = new DateTime("now", $tz);
        $offset = $tz->getOffset($dt);   // seconds
        $hours = floor($offset / 3600);
        $minutes = abs(($offset % 3600) / 60);
        $offset_formatted = sprintf('%+03d:%02d', $hours, $minutes);

        $conn->exec("SET time_zone = '{$offset_formatted}'");

        return $conn;

    } catch (PDOException $e) {
        error_log("DB connection failed: " . $e->getMessage());
        return null;
    }
}
