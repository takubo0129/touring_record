<?php
$stats = summary($db, $uid);
$badges = stamps($stats);
$earned = array_filter($badges, fn($badge) => $badge['earned']);
$recent = query($db, 'SELECT * FROM rides WHERE user_id=? AND is_plan=0 ORDER BY date DESC, id DESC LIMIT 3', [$uid])->fetchAll();
?>
<section class="hero" aria-labelledby="odometer">
  <img src="assets/art/ride.webp" width="2172" height="724" fetchpriority="high" alt="">
  <div class="hero-copy">
    <h1 id="odometer"><?= icon('route',24) ?>総走行距離</h1>
    <div class="odometer <?= strlen(km($stats['km']))>8 ? 'wide' : '' ?>"><b><?= km($stats['km']) ?></b> km</div>
    <div class="counters">
      <div>
        <span><?= icon('motorbike',21) ?>ツーリング回数</span>
        <b><?= number_format($stats['trips']) ?></b> 回
      </div>
      <div>
        <span><?= icon('clock-3',18) ?>総所要時間</span>
        <b><?= intdiv($stats['minutes'],60) ?></b> 時間
        <b><?= $stats['minutes']%60 ?></b> 分
      </div>
    </div>
  </div>
</section>
<section class="block">
  <div class="between heading">
    <h2><?= icon('book-open-text',25) ?>最近のツーリング</h2>
    <a class="more" href="?p=rides">すべて見る <?= icon('arrow-right',17) ?></a>
  </div>
  <?php if ($recent): ?>
    <?php cards($recent) ?>
  <?php else: ?>
    <div class="empty panel"><?= icon('motorbike',44) ?><h3>最初の旅を残そう</h3>
      <p>日付、出発地、目的地だけで始められます。</p>
      <a class="btn" href="?p=form"><?= icon('plus') ?>記録を追加</a>
    </div>
  <?php endif ?>
</section>
<section class="block">
  <div class="between heading">
    <h2><?= icon('stamp',25) ?>旅のスタンプ <small><?= count($earned) ?> / <?= count($badges) ?></small></h2>
    <a href="?p=stamps" class="more">スタンプ帳へ <?= icon('arrow-right',17) ?></a>
  </div>
  <a class="stamp-strip panel" href="?p=stamps">
    <?php foreach ($badges as $item): ?>
      <div><?php badge($item) ?><span class="sr"><?= h($item['name']) ?> <?= $item['earned'] ? '獲得' : '未獲得' ?></span></div>
    <?php endforeach ?>
  </a>
</section>
<?php if ($demo): ?>
  <aside class="join panel between"><div><h2>自分だけのツーリング記録を始めよう</h2>
    <p>デモで追加した旅は、新規登録で引き継げます。</p></div>
    <div class="actions"><a class="btn light" href="?p=login">ログイン</a><a class="btn" href="?p=signup">新規登録</a></div>
  </aside>
<?php endif ?>
