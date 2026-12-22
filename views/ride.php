<?php
$pins = json_decode($ride['points'],true);
$route = itinerary($ride);
$review = needsRouteReview($ride);
$shared = shareFor($db, $uid, $id);
?>
<div class="route-detail">
  <div class="between heading no-print">
    <a class="more" href="?p=<?= $plan ? 'plans' : 'rides' ?>"><?= icon('arrow-left',17) ?><?= $plan ? 'マイコース' : '記録一覧' ?></a>
    <div class="actions">
      <button type="button" class="btn light print"><?= icon('printer',17) ?>印刷</button>
      <a href="?p=form&amp;id=<?= $id ?>" class="btn"><?= icon('pencil',17) ?>編集</a>
    </div>
  </div>
  <div class="route-grid">
  <div>
  <article class="detail panel">
    <img class="landscape" src="<?= cover($ride) ?>" alt="">
    <?php if (!$plan) favoriteButton($ride) ?>
    <div class="story">
      <?php if ($plan): ?><span class="tag"><?= icon('route',16) ?>保存したコース</span><?php else: ?>
      <div class="between"><time><?= h(str_replace('-', '.', $ride['date'])) ?></time><?= stars($ride['rating']) ?></div>
      <?php endif ?>
      <h1><?= h(rideTitle($ride)) ?></h1>
      <div class="places"><?= icon('map-pin') ?><span><?= h($ride['departure']) ?></span><?= icon('arrow-right') ?><span><?= h($ride['destination']) ?></span></div>
      <?php if (!$plan): ?>
      <dl>
        <div><dt>走行距離</dt><dd><?= km($ride['distance']) ?> km</dd></div>
        <div><dt>所要時間</dt><dd><?= elapsed($ride['minutes']) ?></dd></div>
        <div><dt>費用</dt><dd><?= h(costOptions()[$ride['cost']] ?? $ride['cost']) ?></dd></div>
      </dl>
      <?php if ($ride['start_time'] || $ride['return_time']): ?>
        <p>出発　<?= h($ride['start_time'] ?: '—') ?>　/　帰宅　<?= $ride['return_time'] && $ride['return_time'] < $ride['start_time'] ? '翌 ' : '' ?><?= h($ride['return_time'] ?: '—') ?></p>
      <?php endif ?>
      <?php endif ?>
      <?php if ($ride['note'] !== ''): ?><h2>非公開メモ</h2><p class="prose"><?= h($ride['note']) ?></p><?php endif ?>
      <?php if ($ride['route'] !== '' && count($route['stops'])===2): ?>
        <details class="previous"><summary>旧版のコース原文（非公開）</summary><p class="prose"><?= h($ride['route']) ?></p></details>
      <?php endif ?>
      <?php if ($pins): ?>
        <h2>非公開の地図メモ</h2>
        <?php mapPanel($ride['points'], false) ?>
        <?php if (count($pins)>=2): ?>
          <details><summary>手動ピンだけで経路を検索</summary>
            <?php mapLinks(['stops'=>array_map(fn($p)=>stop(implode(',', $p)), $pins), 'avoid'=>[]]) ?>
          </details>
        <?php endif ?>
      <?php endif ?>
    </div>
  </article>
  <?php if (!$review): ?>
  <div class="route-actions no-print">
    <a href="?p=form&amp;from=<?= $id ?>" class="btn"><?= icon('motorbike') ?>このコースで記録</a>
    <a href="?p=share&amp;id=<?= $id ?>" class="btn light"><?= icon('share-2',17) ?><?= $shared ? '共有を管理' : 'コースを共有' ?></a>
    <a href="?p=form&amp;plan=1&amp;from=<?= $id ?>" class="more"><?= icon('copy',16) ?>コースとして複製</a>
  </div>
  <?php endif ?>
  </div>
  <aside class="panel route-panel">
    <div class="heading between"><h2><?= icon('signpost',23) ?>走行ルート</h2><span class="tag"><?= count($route['stops']) ?>地点</span></div>
    <?php if ($review): ?>
      <p class="info">旧版の経由地を読み取れませんでした。原文を確認して地点を登録すると、経路検索や共有ができます。</p>
      <a class="btn" href="?p=form&amp;id=<?= $id ?>">経由地を確認する</a>
    <?php else: ?>
      <?php timeline($route); roadMap($mapsKey, $route); mapLinks($route) ?>
    <?php endif ?>
  </aside>
  </div>
  <?php if (!$plan): ?>
  <div class="souvenir panel between no-print">
    <div><h2>旅の絵はがき</h2>
      <p class="hint">表紙に日付と旅の数字を添えて、あの日の一枚に。</p></div>
    <button type="button" class="btn" data-postcard><?= icon('image',18) ?>絵はがきを作る</button>
  </div>
  <dialog id="postcard" aria-labelledby="postcard-title">
    <h2 id="postcard-title">旅の絵はがき</h2>
    <canvas width="1500" height="1000" role="img" aria-label="<?= h(rideTitle($ride)) ?>の絵はがき"></canvas>
    <p class="hint">写真やタイトルに個人情報が含まれていないかご確認ください。経路やメモは載りません。</p>
    <div class="actions">
      <button type="button" class="btn light" data-close>閉じる</button>
      <a class="btn" download="touring-<?= h($ride['date']) ?>.png"><?= icon('download',17) ?>PNGを保存</a>
    </div>
  </dialog>
  <?php endif ?>
  <div class="between bottom no-print">
    <?php if (!$plan): ?><a class="more" href="?p=calendar&amp;month=<?= h(substr($ride['date'],0,7)) ?>"><?= icon('calendar-days',18) ?>この月を振り返る</a><?php else: ?><span></span><?php endif ?>
    <button type="button" data-dialog="delete" class="remove"><?= icon('trash-2',16) ?>削除</button>
  </div>
  <dialog id="delete" aria-labelledby="delete-title">
    <h2 id="delete-title">この<?= $plan ? 'コース' : '記録' ?>を削除しますか？</h2>
    <p>「<?= h(rideTitle($ride)) ?>」を削除すると元に戻せません。</p>
    <form class="actions" method="post">
      <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
      <button class="btn light" type="button" data-close>キャンセル</button>
      <button class="btn danger" name="action" value="delete">削除する</button>
    </form>
  </dialog>
</div>
