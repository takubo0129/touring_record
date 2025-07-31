<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
  header('Location: login.html');
  exit();
}

// 入力値の取得
$user_id = $_SESSION['user_id'];
$tour_date = $_POST['tour_date'] ?? '';
$departure = $_POST['departure'] ?? '';
$destination = $_POST['destination'] ?? '';
$via = $_POST['via'] ?? '';
$departure_time = $_POST['departure_time'] ?? null;
$return_time = $_POST['return_time'] ?? null;
$cost_range = $_POST['cost_range'] ?? '';
$satisfaction = $_POST['satisfaction'] ?? 3;
$notes = $_POST['notes'] ?? '';

// 総時間（分）を計算（両方あれば）
$total_time_minutes = null;
if ($departure_time && $return_time) {
  $start = strtotime($departure_time);
  $end = strtotime($return_time);
  $total_time_minutes = ($end - $start) / 60;
  if ($total_time_minutes < 0) $total_time_minutes = null; // 日付またぐ場合は無視
}

// SQL準備
$sql = 'INSERT INTO tours (
  user_id, tour_date, departure, destination, via,
  departure_time, return_time, total_time_minutes,
  cost_range, satisfaction, notes
) VALUES (
  :user_id, :tour_date, :departure, :destination, :via,
  :departure_time, :return_time, :total_time_minutes,
  :cost_range, :satisfaction, :notes
)';

$stmt = $pdo->prepare($sql);

// 実行
try {
  $stmt->execute([
    ':user_id' => $user_id,
    ':tour_date' => $tour_date,
    ':departure' => $departure,
    ':destination' => $destination,
    ':via' => $via,
    ':departure_time' => $departure_time,
    ':return_time' => $return_time,
    ':total_time_minutes' => $total_time_minutes,
    ':cost_range' => $cost_range,
    ':satisfaction' => $satisfaction,
    ':notes' => $notes,
  ]);
  echo 'ツーリング記録が登録されました！<br>';
  echo '<a href="form.html">もう一度登録する</a><br>';
  echo '<a href="dashboard.php">ダッシュボードに戻る</a>';
} catch (PDOException $e) {
  exit('登録エラー: ' . $e->getMessage());
}
?>
