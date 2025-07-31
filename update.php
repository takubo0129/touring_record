<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
  header('Location: login.html');
  exit();
}

// POSTされたデータを受け取る
$id = $_POST['id'] ?? '';
$tour_date = $_POST['tour_date'] ?? '';
$departure = $_POST['departure'] ?? '';
$destination = $_POST['destination'] ?? '';
$via = $_POST['via'] ?? '';
$departure_time = $_POST['departure_time'] ?? null;
$return_time = $_POST['return_time'] ?? null;
$cost_range = $_POST['cost_range'] ?? '';
$satisfaction = $_POST['satisfaction'] ?? 3;
$notes = $_POST['notes'] ?? '';

// 総時間を計算
$total_time_minutes = null;
if ($departure_time && $return_time) {
  $start = strtotime($departure_time);
  $end = strtotime($return_time);
  $total_time_minutes = ($end - $start) / 60;
  if ($total_time_minutes < 0) $total_time_minutes = null;
}

// 自分の記録のみを更新する
$sql = 'UPDATE tours SET
  tour_date = :tour_date,
  departure = :departure,
  destination = :destination,
  via = :via,
  departure_time = :departure_time,
  return_time = :return_time,
  total_time_minutes = :total_time_minutes,
  cost_range = :cost_range,
  satisfaction = :satisfaction,
  notes = :notes,
  updated_at = NOW()
  WHERE id = :id AND user_id = :user_id';

$stmt = $pdo->prepare($sql);

try {
  $stmt->execute([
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
    ':id' => $id,
    ':user_id' => $_SESSION['user_id'],
  ]);
  header('Location: list.php');
  exit();
} catch (PDOException $e) {
  exit('更新エラー: ' . $e->getMessage());
}
?>
