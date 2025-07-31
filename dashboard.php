<?php
session_start();
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["nickname"])) {
    header("Location: login.html");
    exit();
}
$nickname = $_SESSION["nickname"];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <title>ダッシュボード | Touring Record</title>
  <style>
    body {
      font-family: sans-serif;
      background: #fff;
      margin: 0;
      padding: 0;
      text-align: center;
    }
    .container {
      max-width: 480px;
      margin: 80px auto 0 auto;
      background: #fff;
      border-radius: 20px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.06);
      padding: 40px 24px 32px 24px;
    }
    h1 {
      color: #228B22;
      font-size: 2.3rem;
      margin-bottom: 22px;
      font-weight: bold;
    }
    p {
      color: #222;
      font-size: 1.1rem;
      margin-bottom: 34px;
    }
    .main-btn {
      display: block;
      width: 90%;
      margin: 18px auto;
      padding: 15px 0;
      background: #228B22;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 1.1rem;
      font-weight: bold;
      letter-spacing: 0.08em;
      cursor: pointer;
      transition: background 0.2s;
      text-decoration: none;
      box-shadow: 0 1px 4px rgba(0,0,0,0.10);
    }
    .main-btn:hover {
      background: #186b18;
    }
    .main-btn.logout {
      background: #888;
      margin-top: 30px;
    }
    .main-btn.logout:hover {
      background: #5a5a5a;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>ようこそ、<?= htmlspecialchars($nickname) ?> さん！</h1>
    <p>ログイン成功しました。</p>
    <a href="record_form.html" class="main-btn">＋ ツーリング記録を追加する</a>
    <a href="list.php" class="main-btn">記録の一覧を見る</a>
    <a href="logout.php" class="main-btn logout">ログアウト</a>
  </div>
</body>
</html>
