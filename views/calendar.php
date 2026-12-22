<?php
$latest = query($db, 'SELECT MAX(date) FROM rides WHERE user_id=? AND is_plan=0', [$uid])->fetchColumn();
$month = value($_GET, 'month', substr($latest ?: date('Y-m-d'), 0, 7));
if (!validDate($month . '-01')) {
    $month = date('Y-m');
}
$first = new DateTimeImmutable($month . '-01');
$prev = $first->modify('-1 month')->format('Y-m');
$next = $first->modify('+1 month')->format('Y-m');
$rides = query($db, 'SELECT id, title, destination, date, distance FROM rides
    WHERE user_id=? AND is_plan=0 AND date>=? AND date<? ORDER BY date, id', [$uid,$month.'-01',$next.'-01'])->fetchAll();
$byDay = [];
foreach ($rides as $item) {
    $byDay[$item['date']][] = $item;
}
?>
<div class="heading between">
  <h1><?= icon('calendar-days',28) ?>カレンダー</h1>
  <a class="btn light" href="?p=calendar&amp;month=<?= date('Y-m') ?>">今月</a>
</div>
<div class="panel calendar">
  <div class="between month">
    <a href="?p=calendar&amp;month=<?= $prev ?>" aria-label="前の月"><?= icon('chevron-left') ?></a>
    <h2><?= $first->format('Y年n月') ?></h2>
    <a href="?p=calendar&amp;month=<?= $next ?>" aria-label="次の月"><?= icon('chevron-right') ?></a>
  </div>
  <p><?= count($rides) ?> 回のツーリング　/　<?= km(array_sum(array_column($rides, 'distance'))) ?> km</p>
  <div class="days">
    <?php foreach (['日','月','火','水','木','金','土'] as $day): ?><b><?= $day ?></b><?php endforeach ?>
    <?php for ($i=0; $i<(int)$first->format('w'); $i++): ?><div></div><?php endfor ?>
    <?php for ($i=1; $i<=(int)$first->format('t'); $i++):
        $day = sprintf('%s-%02d', $month, $i);
        $items = $byDay[$day] ?? [];
        $link = match (count($items)) {
            0 => '?p=form&date='.$day,
            1 => '?p=ride&id='.$items[0]['id'],
            default => '?p=rides&date='.$day,
        };
        ?>
      <a class="<?= $items ? 'recorded' : '' ?>" href="<?= h($link) ?>"
        <?= $day===date('Y-m-d') ? 'aria-current="date"' : '' ?>
        <?= $items ? '' : 'aria-label="'.$i.'日 記録を追加"' ?>>
        <span><?= $i ?><span class="sr">日</span></span>
        <?php if ($items): ?>
          <small><?= h(rideTitle($items[0])) ?></small>
          <em><?= count($items) ?>件</em>
        <?php endif ?>
      </a>
    <?php endfor ?>
  </div>
  <p class="hint">緑の日は記録を開けます。空いている日を選ぶと、その日の記録を追加できます。</p>
</div>
