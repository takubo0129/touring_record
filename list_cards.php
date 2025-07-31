<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
  header('Location: login.html');
  exit();
}

$user_id = $_SESSION['user_id'];

// 記録一覧取得
$sql = 'SELECT * FROM tours WHERE user_id = :user_id ORDER BY tour_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$tours = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>記録一覧（カード表示）</title>
  <style>
    body {
      font-family: sans-serif;
      background: url('images/your_background_filename.png');
      background-size: cover;
      background-position: center;
      padding: 30px;
      color: #333;
    }

    h1 {
      text-align: center;
      color: #fff;
      text-shadow: 1px 1px 4px #000;
    }

    .container {
      max-width: 800px;
      margin: auto;
    }

    .card {
      background-color: #ffffffcc; /* 半透明白背景 */
      border-radius: 12px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
      padding: 20px;
      margin-bottom: 20px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }

    .card h3 {
      margin: 0 0 10px;
      font-size: 20px;
      color: #2c8f2c;
    }

    .card p {
      font-size: 14px;
      margin: 4px 0;
    }

    .card .actions {
      margin-top: 10px;
    }

    .card .actions a {
      color: #2c8f2c;
      margin-right: 12px;
      text-decoration: none;
      font-weight: bold;
    }

    .card .actions a:hover {
      text-decoration: underline;
    }

    .top-link {
      text-align: center;
      margin-top: 30px;
    }

    .top-link a {
      color: #fff;
      background-color: #2c8f2c;
      padding: 10px 20px;
      border-radius: 6px;
      text-decoration: none;
    }

    .top-link a:hover {
      background-color: #246e24;
    }
  </style>
</head>
<body>
  <h1>ツーリング記録</h1>
  <div class="container">
    <?php foreach ($tours as $tour): ?>
      <div class="card">
        <h3><?= htmlspecialchars($tour['tour_date']) ?> | <?= htmlspecialchars($tour['destination']) ?></h3>
        <p><strong>出発地：</strong><?= htmlspecialchars($tour['departure']) ?></p>
        <p><strong>経由地：</strong><?= htmlspecialchars($tour['via']) ?></p>
        <p><strong>満足度：</strong><?= str_repeat('★', $tour['satisfaction']) ?></p>
        <p><strong>費用：</strong><?= htmlspecialchars($tour['cost_range']) ?></p>
        <div class="actions">
          <a href="edit.php?id=<?= $tour['id'] ?>">編集</a>
          <a href="delete.php?id=<?= $tour['id'] ?>" onclick="return confirm('削除してもよろしいですか？')">削除</a>
          <a href="map.php?id=<?= $tour['id'] ?>">ルート表示</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="top-link">
    <a href="form.html">＋ 新規記録を追加</a>
  </div>
</body>
</html>
