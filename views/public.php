<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $pages[$page] ?> | Touring Record</title>
  <link rel="icon" href="assets/mark.svg">
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/routes.css">
</head>
<body class="standalone">
<header class="top"><div class="wrap bar"><a class="brand" href="./"><img src="assets/mark.svg" width="54" height="38" alt="">Touring Record</a></div></header>
<main class="wrap">
  <?php if ($page==='shared'): ?>
    <article class="panel narrow public-route">
      <img src="assets/art/ride.webp" alt="">
      <div>
        <span class="tag"><?= icon('route',17) ?>共有コース　<?= count($route['stops']) ?>地点</span>
        <h1><?= h($route['stops'][0]['name']) ?> から <?= h($route['stops'][count($route['stops'])-1]['name']) ?> へ</h1>
        <?php timeline($route); mapLinks($route) ?>
      </div>
    </article>
  <?php else: ?>
    <article class="narrow panel policy">
      <h1>利用規約・プライバシー</h1>
      <h2>利用条件</h2>
      <p>自分の旅の計画・記録・共有に利用できます。第三者の個人情報や権利を侵害する内容は掲載できません。操作は停車中に行い、現地の規制・標識を優先してください。距離や時間、回避指定は目安で、通行の可否は保証されません。</p>
      <p>Google マップの機能を使う際は、<a href="https://policies.google.com/terms">Google 利用規約</a>と<a href="https://maps.google.com/help/terms_maps/">Google マップ追加利用規約</a>が適用されます。</p>
      <h2>保存と共有</h2>
      <p>このアプリはログイン用Cookieを使用します。登録情報・地点名・写真・手動ピン・記録はサービスを実行するサーバーのDBに保存します。デモは最長24時間利用でき、期限切れデータは次のデモ作成時に削除されます。記録とコースは詳細画面で削除できます。</p>
      <p>リンクを発行すると、選択した地点名と回避設定はリンクを知る人全員が閲覧できます。共有を無効にすると閲覧できなくなります。共有先のSNSが保持する投稿やプレビューには反映されない場合があります。</p>
      <h2>外部サービスへの送信</h2>
      <p>Googleの検索・経路表示時は入力や選択した地点、経路条件、IPアドレス等がGoogleに送信されます。候補からは施設IDだけを保存します。道路の形状や予測値はその都度取得します。データの取扱いは<a href="https://policies.google.com/privacy">Google プライバシーポリシー</a>に従います。</p>
      <p>手動ピンの地図を表示すると表示範囲のタイルをOpenStreetMapから取得します。SNSを選択すると共有URLをそのサービスに渡します。</p>
    </article>
  <?php endif ?>
</main>
<footer class="wrap"><a href="?p=policy">利用規約・プライバシー</a></footer>
</body>
</html>
