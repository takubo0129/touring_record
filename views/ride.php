<?php
$pins = json_decode($ride['points'],true);
$directions = ['api'=>1,'origin'=>$ride['departure'],'destination'=>$ride['destination'],'travelmode'=>'driving'];
if (count($pins)>=2) {
    $coords = array_map(fn($p)=>implode(',',$p), $pins);
    $directions['origin'] = array_shift($coords);
    $directions['destination'] = array_pop($coords);
    if ($coords) {
        $directions['waypoints'] = implode('|',$coords);
    }
}
?>
<div class="narrow">
  <div class="between heading no-print">
    <a class="more" href="?p=rides"><?= icon('arrow-left',17) ?>記録一覧</a>
    <div class="actions">
      <button type="button" class="btn light print"><?= icon('printer',17) ?>印刷</button>
      <a href="?p=form&amp;id=<?= $id ?>" class="btn"><?= icon('pencil',17) ?>編集</a>
    </div>
  </div>
  <article class="detail panel">
    <img class="landscape" src="<?= cover($ride) ?>" alt="">
    <?php favoriteButton($ride) ?>
    <div class="story">
      <div class="between"><time><?= h(str_replace('-', '.', $ride['date'])) ?></time><?= stars($ride['rating']) ?></div>
      <h1><?= h(rideTitle($ride)) ?></h1>
      <div class="places"><?= icon('map-pin') ?><span><?= h($ride['departure']) ?></span><?= icon('arrow-right') ?><span><?= h($ride['destination']) ?></span></div>
      <dl>
        <div><dt>走行距離</dt><dd><?= km($ride['distance']) ?> km</dd></div>
        <div><dt>所要時間</dt><dd><?= elapsed($ride['minutes']) ?></dd></div>
        <div><dt>費用</dt><dd><?= h(costOptions()[$ride['cost']] ?? $ride['cost']) ?></dd></div>
      </dl>
      <?php if ($ride['start_time'] || $ride['return_time']): ?>
        <p>出発　<?= h($ride['start_time'] ?: '—') ?>　/　帰宅　<?= $ride['return_time'] && $ride['return_time'] < $ride['start_time'] ? '翌 ' : '' ?><?= h($ride['return_time'] ?: '—') ?></p>
      <?php endif ?>
      <?php if ($ride['note'] !== ''): ?><h2>旅のメモ</h2><p class="prose"><?= h($ride['note']) ?></p><?php endif ?>
      <h2>コース・経由地</h2>
      <p class="prose"><?= h($ride['route'] ?: '未記録') ?></p>
      <?php if ($pins): mapPanel($ride['points'], false); endif ?>
      <a target="_blank" rel="noopener noreferrer" class="more no-print" href="https://www.google.com/maps/dir/?<?= h(http_build_query($directions)) ?>">Google マップで経路を検索 <?= icon('external-link',15) ?></a>
    </div>
  </article>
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
  <div class="between bottom no-print">
    <a class="more" href="?p=calendar&amp;month=<?= h(substr($ride['date'],0,7)) ?>"><?= icon('calendar-days',18) ?>この月を振り返る</a>
    <button type="button" data-dialog="delete" class="remove"><?= icon('trash-2',16) ?>削除</button>
  </div>
  <dialog id="delete" aria-labelledby="delete-title">
    <h2 id="delete-title">この記録を削除しますか？</h2>
    <p>「<?= h(rideTitle($ride)) ?>」を削除すると元に戻せません。</p>
    <form class="actions" method="post">
      <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
      <button class="btn light" type="button" data-close>キャンセル</button>
      <button class="btn danger" name="action" value="delete">削除する</button>
    </form>
  </dialog>
</div>
