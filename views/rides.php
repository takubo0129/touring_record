<?php
$filter = [
    'q' => mb_substr(value($_GET,'q'),0,100),
    'rating' => max(0, min(5, (int) value($_GET, 'rating'))),
    'favorite' => (int) (value($_GET,'favorite') === '1'),
    'sort' => value($_GET, 'sort', 'latest'),
    'date' => validDate(value($_GET, 'date')) ? $_GET['date'] : '',
    'page' => (int) value($_GET, 'page', '1'),
    'view' => value($_GET, 'view') === 'list' ? 'list' : 'grid',
];
$result = searchRides($db, $uid, $filter);
$url = fn($changes) => '?' . h(http_build_query($changes + ['p'=>'rides'] + $filter));
?>
<div class="heading between">
  <h1><?= icon('book-open-text',28) ?>記録一覧 <small><?= $result['total'] ?> 件</small></h1>
  <div class="switch">
    <?php foreach (['grid'=>['grid-2x2','カード表示'], 'list'=>['list','リスト表示']] as $type=>[$symbol,$label]): ?>
      <a aria-label="<?= $label ?>" href="<?= $url(['view'=>$type]) ?>" <?= $filter['view']===$type ? 'aria-current="true"' : '' ?>><?= icon($symbol) ?></a>
    <?php endforeach ?>
  </div>
</div>
<form class="filters" role="search">
  <input type="hidden" name="p" value="rides">
  <input type="hidden" name="view" value="<?= $filter['view'] ?>">
  <?php if ($filter['date']): ?>
    <input type="hidden" name="date" value="<?= h($filter['date']) ?>">
    <a class="btn light" href="<?= $url(['date'=>'','page'=>1]) ?>"><?= h($filter['date']) ?> <?= icon('x',15) ?></a>
  <?php endif ?>
  <label class="keyword"><?= icon('search') ?><input type="search" name="q" aria-label="記録を検索" maxlength="100" placeholder="地名・タイトル・メモで検索" value="<?= h($filter['q']) ?>"></label>
  <select name="rating" aria-label="満足度">
    <option value="">満足度すべて</option>
    <?php foreach ([5,4,3,2,1] as $r): ?>
      <option value="<?= $r ?>" <?= $filter['rating']===$r ? 'selected' : '' ?>>★ <?= $r ?><?= $r===5 ? '' : '以上' ?></option>
    <?php endforeach ?>
  </select>
  <select name="sort" aria-label="並び順">
    <?php foreach (['latest'=>'新しい順','oldest'=>'古い順','distance'=>'距離が長い順','rating'=>'満足度が高い順'] as $sort=>$label): ?>
      <option value="<?= $sort ?>" <?= $filter['sort']===$sort ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach ?>
  </select>
  <label class="check"><input name="favorite" type="checkbox" value="1" <?= $filter['favorite'] ? 'checked' : '' ?>>お気に入り</label>
  <button class="btn">検索</button>
  <a href="?p=rides" class="more">クリア</a>
</form>
<?php if (!$result['total']): ?>
  <div class="panel empty">
    <?= icon('search',36) ?><h2>該当する記録がありません</h2>
    <a class="more" href="?p=rides">検索条件をクリア</a>　<a class="btn" href="?p=form">記録を追加</a>
  </div>
<?php else: ?>
  <?php cards($result['rides'], $filter['view']==='list') ?>
  <?php if ($result['pages']>1): ?>
    <nav class="pagination actions" aria-label="記録のページ">
      <?php if ($result['page']>1): ?><a class="btn light" href="<?= $url(['page'=>$result['page']-1]) ?>">前へ</a><?php endif ?>
      <?= $result['page'] ?> / <?= $result['pages'] ?>
      <?php if ($result['page']<$result['pages']): ?><a class="btn light" href="<?= $url(['page'=>$result['page']+1]) ?>">次へ</a><?php endif ?>
    </nav>
  <?php endif ?>
<?php endif ?>
