<?php
session_start();
require_once('db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM tour_records WHERE user_id = :user_id ORDER BY date DESC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>ツーリング記録一覧</title>
  <style>
    body { font-family: sans-serif; padding: 24px; }
    table { width: 100%; border-collapse: collapse; margin-top: 32px; }
    th, td { border: 1px solid #aaa; padding: 8px; text-align: left; }
    th { background: #e6f4ea; }
    a.btn-edit, a.btn-delete {
      display: inline-block; padding: 4px 12px; border-radius: 6px; text-decoration: none;
      font-weight: bold; margin-right: 6px;
    }
    a.btn-edit { background: #2eaf7d; color: #fff; }
    a.btn-delete { background: #e05757; color: #fff; }
  </style>
</head>
<body>
  <h1>あなたのツーリング記録一覧</h1>
  <table>
    <tr>
      <th>日付</th>
      <th>出発地</th>
      <th>目的地</th>
      <th>距離(km)</th>
      <th>費用</th>
      <th>満足度</th>
      <th>操作</th>
    </tr>
    <?php foreach ($tours as $tour): ?>
    <tr>
      <td><?= htmlspecialchars($tour['date']) ?></td>
      <td><?= htmlspecialchars($tour['departure']) ?></td>
      <td><?= htmlspecialchars($tour['destination']) ?></td>
      <td><?= htmlspecialchars($tour['distance']) ?></td>
      <td><?= htmlspecialchars($tour['cost']) ?></td>
      <td><?= isset($tour['rating']) ? str_repeat('★', intval($tour['rating'])) : '' ?></td>
      <td>
        <a href="edit.php?id=<?= $tour['id'] ?>" class="btn-edit">編集</a>
        <a href="delete.php?id=<?= $tour['id'] ?>" class="btn-delete" onclick="return confirm('本当に削除しますか？');">削除</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <p><a href="dashboard.php">ダッシュボードに戻る</a></p>
</body>
</html>
