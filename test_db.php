<?php
$host = 'mysql3109.db.sakura.ne.jp';
$dbname = 'gs13takubo0129_touring_record';
$user = 'gs13takubo0129';
$pass = 'anzu0818';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

try {
  $pdo = new PDO($dsn, $user, $pass);
  echo "✅ DB接続成功";
} catch (PDOException $e) {
  echo "❌ DB接続失敗: " . $e->getMessage();
}
