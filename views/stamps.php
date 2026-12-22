<?php
$badges = stamps(summary($db, $uid));
$count = count(array_filter($badges, fn($item) => $item['earned']));
?>
<div class="heading between">
  <h1><?= icon('stamp',28) ?>スタンプ帳</h1>
  <b><?= $count ?> / <?= count($badges) ?> 獲得</b>
</div>
<p>走った距離や時間帯にちなんだ旅のスタンプ。記録を編集、削除すると獲得状況も変わります。</p>
<div class="collection">
  <?php foreach ($badges as $item): ?>
    <article class="panel">
      <?php badge($item) ?>
      <h2><?= h($item['name']) ?></h2>
      <p><?= h($item['hint']) ?></p>
      <?php if ($item['earned']): ?>
        <strong><?= icon('circle-check',17) ?>獲得済み</strong>
      <?php else: ?>
        <progress aria-label="<?= h($item['name']) ?>" value="<?= $item['current'] ?>" max="<?= $item['target'] ?>"></progress>
        <small><?= km($item['current']) ?> / <?= km($item['target']) ?></small>
      <?php endif ?>
    </article>
  <?php endforeach ?>
</div>
