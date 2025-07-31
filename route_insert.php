<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}
$user_id = $_SESSION['user_id'];

// 入力チェック
if (
  empty($_POST['date']) ||
  empty($_POST['departure']) ||
  empty($_POST['destination']) ||
  empty($_POST['cost'])
) {
  exit('必要なデータがありません');
}

// 各値の受け取り
$date         = $_POST['date'];
$departure    = $_POST['departure'];
$destination  = $_POST['destination'];
$cost         = $_POST['cost'];
$distance     = $_POST['distance'] ?? null;
$start_time   = $_POST['start_time'] ?? null;
$return_time  = $_POST['return_time'] ?? null;
$route        = $_POST['route'] ?? null;
$rating       = $_POST['rating'] ?? null;
$note         = $_POST['note'] ?? null;

// SQL文
$sql = "INSERT INTO tour_records 
(user_id, date, departure, destination, cost, distance, start_time, return_time, route, rating, note)
VALUES 
(:user_id, :date, :departure, :destination, :cost, :distance, :start_time, :return_time, :route, :rating, :note)";

$stmt = $pdo->prepare($sql);

// バインド
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':date', $date, PDO::PARAM_STR);
$stmt->bindValue(':departure', $departure, PDO::PARAM_STR);
$stmt->bindValue(':destination', $destination, PDO::PARAM_STR);
$stmt->bindValue(':cost', $cost, PDO::PARAM_STR);
$stmt->bindValue(':distance', $distance, PDO::PARAM_STR);
$stmt->bindValue(':start_time', $start_time, PDO::PARAM_STR);
$stmt->bindValue(':return_time', $return_time, PDO::PARAM_STR);
$stmt->bindValue(':route', $route, PDO::PARAM_STR);
$stmt->bindValue(':rating', $rating, PDO::PARAM_STR);
$stmt->bindValue(':note', $note, PDO::PARAM_STR);

try {
  $stmt->execute();
  // 完了後は一覧へ
  header("Location: list.php");
  exit;
} catch (PDOException $e) {
  echo 'DB登録エラー: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
  exit;
}
?>
