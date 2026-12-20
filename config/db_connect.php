<?php
require_once __DIR__ . '/env.php';
loadEnv(dirname(__DIR__) . '/.env');

$host    = env('DB_HOST', 'localhost');
$db      = env('DB_NAME', 'ql_cuahang_sach');
$user    = env('DB_USER', 'root');
$pass    = env('DB_PASS', '');
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = null;
$dbConnectionError = null;

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    $dbConnectionError = $e->getMessage();
}

if ($pdo === null) {
    $isApiRequest = (isset($_GET['action']) && $_GET['action'] === 'ai-chat');
    if ($isApiRequest) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        echo json_encode([
            'status' => 'error',
            'reply'  => 'Hệ thống chưa kết nối được cơ sở dữ liệu MySQL. Vui lòng khởi động MySQL trong XAMPP.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    http_response_code(503);
    $safeHost = htmlspecialchars($host, ENT_QUOTES, 'UTF-8');
    $safeDb   = htmlspecialchars($db, ENT_QUOTES, 'UTF-8');
    $safeErr  = htmlspecialchars((string)$dbConnectionError, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lỗi kết nối Cơ sở dữ liệu - Smart Bookstore</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { max-width: 560px; width: 100%; background: #fff; border-radius: 14px; padding: 32px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1); border-top: 5px solid #dc2626; }
        h1 { margin: 0 0 12px; color: #0f172a; font-size: 22px; }
        p, li { color: #334155; font-size: 14.5px; line-height: 1.6; }
        code { background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-size: 13px; color: #0f172a; }
        .detail { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 12px; border-radius: 8px; font-size: 13px; margin-top: 16px; word-break: break-word; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Không thể kết nối Cơ sở dữ liệu MySQL</h1>
        <p>Hệ thống <strong>Smart Bookstore</strong> không kết nối được tới CSDL <code>{$safeDb}</code> tại <code>{$safeHost}</code>. Vui lòng kiểm tra:</p>
        <ol>
            <li>Mở <strong>XAMPP Control Panel</strong> và bấm <strong>Start</strong> cho cả <strong>Apache</strong> và <strong>MySQL</strong>.</li>
            <li>Mở <strong>phpMyAdmin</strong> và import file <code>database/Dữ liệu SQL.sql</code>.</li>
            <li>Kiểm tra thông số kết nối trong file <code>.env</code>.</li>
        </ol>
        <div class="detail"><strong>Chi tiết kỹ thuật:</strong> {$safeErr}</div>
    </div>
</body>
</html>
HTML;
    exit();
}
