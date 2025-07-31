<?php
ini_set('mysql.connect_timeout', 60);
ini_set('default_socket_timeout', 60);

// DB接続情報
$host = 'mysql3109.db.sakura.ne.jp';
$dbname = 'gs13takubo0129_touring_record';
$user = 'gs13takubo0129';
$pass = 'anzu0818';
$charset = 'utf8mb4';

// DSN（データソース名）設定
$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // エラーを例外として扱う
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // 配列で取り出す
    PDO::ATTR_EMULATE_PREPARES => false, // プリペアドステートメントを使う
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('DB接続エラー: ' . $e->getMessage());
}
?>
