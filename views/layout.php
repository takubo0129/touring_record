<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f9f9f4">
  <title><?= h($pages[$page]) ?> | Touring Record</title>
  <link rel="icon" href="assets/mark.svg">
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/routes.css">
  <script type="module" src="assets/app.js"></script>
  <?php if ($page === 'form' || $page === 'ride'): ?>
    <script type="module" src="assets/planner.js"></script>
  <?php endif ?>
  <?php if ($page === 'share'): ?><script type="module" src="assets/share.js"></script><?php endif ?>
  <?php if (in_array($page, ['ride','form'])): ?>
    <link rel="stylesheet" href="assets/vendor/leaflet.css">
    <script defer src="assets/vendor/leaflet.js"></script>
    <script defer src="assets/map.js"></script>
  <?php endif ?>
</head>
<body>
<a class="skip" href="#main">本文へ移動</a>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="./"><img src="assets/mark.svg" width="54" height="38" alt="">Touring Record</a>
    <nav aria-label="メイン">
      <?php foreach (['home'=>'house','plans'=>'route','rides'=>'book-open-text','calendar'=>'calendar-days','stamps'=>'stamp'] as $key=>$symbol): ?>
        <a href="?p=<?= $key ?>" <?= ($page === $key || ($key === ($plan ? 'plans' : 'rides') && in_array($page, ['form','ride','share']))) ? 'aria-current="page"' : '' ?>>
          <?= icon($symbol) ?><?= $pages[$key] ?>
        </a>
      <?php endforeach ?>
    </nav>
    <div class="tools">
      <a class="btn add" href="?p=form"><?= icon('plus',21) ?>記録を追加</a>
      <details class="account">
        <summary aria-label="アカウントメニュー"><img src="assets/helmet.svg" alt="" width="40" height="40"><?= icon('chevron-down',16) ?></summary>
        <div class="menu">
          <strong><?= h($user['nickname']) ?> さん</strong>
          <?php if ($demo): ?>
            <small>デモ利用中です。記録を残すには、このセッション中に新規登録してください。</small>
            <a href="?p=signup"><?= icon('user-round-plus') ?>新規登録</a>
            <a href="?p=login"><?= icon('log-in') ?>ログイン</a>
            <button type="button" data-dialog="reset"><?= icon('rotate-ccw') ?>デモをリセット</button>
          <?php else: ?>
            <a href="?p=profile"><?= icon('user-round') ?>プロフィール</a>
            <form method="post"><?= csrf() ?><button name="action" value="logout"><?= icon('log-out') ?>ログアウト</button></form>
          <?php endif ?>
        </div>
      </details>
    </div>
  </div>
</header>
<?php if ($demo): ?>
  <dialog id="reset" aria-labelledby="reset-title">
    <h2 id="reset-title">デモをリセットしますか？</h2>
    <p>追加や変更をすべて取り消し、最初の状態に戻します。</p>
    <form class="actions" method="post"><?= csrf() ?>
      <button class="btn light" type="button" data-close>キャンセル</button>
      <button class="btn danger" name="action" value="logout">リセットする</button>
    </form>
  </dialog>
<?php endif ?>
<main id="main" class="wrap">
  <div role="status" class="toast" <?= $notice ? '' : 'hidden' ?>><?= h($notice) ?></div>
  <?php if ($error): ?><p role="alert" class="error"><?= h($error) ?></p><?php endif ?>
  <?php require __DIR__ . '/' . (in_array($page, ['login','signup','profile']) ? 'account' : $page) . '.php' ?>
</main>
<footer class="wrap between">
  <span>© Touring Record　<a href="?p=policy">利用規約・プライバシー</a></span>
  <?php if ($demo): ?>
    <div>デモ利用中　<a href="?p=login">ログイン</a>　<a href="?p=signup">新規登録</a></div>
  <?php else: ?>
    <a href="?p=profile"><?= h($user['nickname']) ?> さん</a>
  <?php endif ?>
</footer>
</body>
</html>
