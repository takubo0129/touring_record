<?php
// DB接続
$host = 'mysql80.gs13takubo0129.sakura.ne.jp';
$dbname = 'gs13takubo0129_touring_record';
$user = 'gs13takubo0129';
$pass = 'anzu0818';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // データ取得（例：最新50件）
    $stmt = $pdo->query("SELECT * FROM records ORDER BY date DESC LIMIT 50");
    $records = $stmt->fetchAll();

    header('Content-Type: application/json');
    echo json_encode($records);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DBエラー: ' . $e->getMessage()]);
    exit;
}
?>
