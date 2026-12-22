<?php
$filter = ['plan'=>true, 'q'=>mb_substr(value($_GET, 'q'),0,100), 'rating'=>0, 'favorite'=>0,
    'sort'=>'latest', 'date'=>'', 'page'=>(int) value($_GET, 'page','1')];
$result = searchRides($db, $uid, $filter);
?>
<div class="heading between">
  <h1><?= icon('route',26) ?>マイコース</h1>
  <a class="btn" href="?p=form&amp;plan=1"><?= icon('plus') ?>コースを作成</a>
</div>
<p class="muted">これから走りたい道を保存。走ったらコースを使って旅の記録を残せます。</p>
<form role="search" class="filters">
  <input type="hidden" name="p" value="plans">
  <label class="keyword"><?= icon('search') ?><input type="search" name="q" aria-label="コースを検索" maxlength="100" placeholder="地名・タイトル・メモで検索" value="<?= h($filter['q']) ?>"></label>
  <button class="btn">検索</button>
  <a class="more" href="?p=plans">クリア</a>
</form>
<?php if (!$result['total']): ?>
  <div class="panel empty"><?= icon('signpost',44) ?><h2><?= $filter['q'] ? '該当するコースがありません' : '次はどこを走ろう？' ?></h2>
    <p>記録を開いて「コースとして複製」を選ぶこともできます。</p>
    <a href="?p=rides" class="btn light">記録一覧へ</a>
  </div>
<?php else: ?>
  <div class="cards">
    <?php foreach ($result['rides'] as $item): $course = itinerary($item); ?>
      <article class="card">
        <a href="?p=ride&amp;id=<?= $item['id'] ?>" class="card-link">
          <img width="716" height="354" src="<?= cover($item) ?>" alt="">
          <div class="card-body">
            <div class="between"><span class="tag"><?= icon('route',15) ?><?= count($course['stops']) ?>地点</span>
              <span class="hint"><?= h(avoidText($course)) ?></span></div>
            <h2><?= h(rideTitle($item)) ?></h2>
            <div class="places"><?= icon('map-pin',16) ?><span><?= h($item['departure']) ?></span><?= icon('arrow-right',16) ?><span><?= h($item['destination']) ?></span></div>
          </div>
        </a>
      </article>
    <?php endforeach ?>
  </div>
  <nav class="pagination actions" aria-label="コースのページ">
    <?php foreach ([-1=>'前へ',1=>'次へ'] as $delta=>$caption):
        $n=$result['page']+$delta;
        if ($n>0 && $n<=$result['pages']): ?>
          <a href="?p=plans&amp;q=<?= urlencode($filter['q']) ?>&amp;page=<?= $n ?>" class="btn light"><?= $caption ?></a>
        <?php endif ?>
    <?php endforeach ?>
  </nav>
<?php endif ?>
