<?php
declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name, int $size = 20): string
{
    return '<svg class="icon" aria-hidden="true" width="'.$size.'" height="'.$size.'"><use href="assets/icons.svg#'.$name.'"></use></svg>';
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}

function redirect(string $target, string $message = ''): never
{
    if ($message !== '') {
        $_SESSION['message'] = $message;
    }
    header("Location: $target", true, 303);
    exit;
}

function km(mixed $value): string
{
    return $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
}

function elapsed(?int $minutes): string
{
    if ($minutes === null) {
        return '—';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    return ($hours ? $hours . '時間' : '') . ($mins || !$hours ? $mins . '分' : '');
}

function rideTitle(array $ride): string
{
    return $ride['title'] !== '' ? $ride['title'] : $ride['destination'] . 'への旅';
}

function cover(array $ride): string
{
    return $ride['cover'] === 'photo' ? '?p=photo&amp;id=' . (int) $ride['id'] : 'assets/art/' . h($ride['cover']) . '.webp';
}

function stars(?int $rating): string
{
    if (!$rating) {
        return '<span class="muted">未評価</span>';
    }
    $result = '<span class="stars" role="img" aria-label="満足度 '.$rating.' / 5">';
    for ($i = 1; $i <= 5; $i++) {
        $result .= '<span class="'.($i <= $rating ? 'lit' : '').'">'.icon('star', 15).'</span>';
    }
    return $result . '</span>';
}

function favoriteButton(array $ride): void
{
    ?>
    <form method="post" class="favorite">
      <?= csrf() ?><input type="hidden" name="id" value="<?= $ride['id'] ?>">
      <button name="action" value="favorite" aria-pressed="<?= $ride['favorite'] ? 'true' : 'false' ?>"
        aria-label="<?= h(rideTitle($ride)) ?>のお気に入り" title="お気に入り"><?= icon('heart', 19) ?></button>
    </form>
    <?php
}

function cards(array $rides, bool $compact = false): void
{
    ?>
    <div class="cards <?= $compact ? 'compact' : '' ?>">
      <?php foreach ($rides as $index => $ride): ?>
        <article class="card">
          <a href="?p=ride&amp;id=<?= $ride['id'] ?>" class="card-link">
            <img src="<?= cover($ride) ?>" width="716" height="354" <?= $index >= 3 ? 'loading="lazy"' : '' ?> alt="">
            <div class="card-body">
              <div class="between">
                <time datetime="<?= h($ride['date']) ?>"><?= h(str_replace('-', '.', $ride['date'])) ?></time>
                <?= stars($ride['rating']) ?>
              </div>
              <h3><?= h(rideTitle($ride)) ?></h3>
              <div class="places"><?= icon('map-pin',16) ?><span><?= h($ride['departure']) ?></span><?= icon('arrow-right',15) ?><span><?= h($ride['destination']) ?></span></div>
              <div class="metrics">
                <span><?= icon('route',17) ?><b><?= km($ride['distance']) ?></b> km</span>
                <span><?= icon('clock-3',16) ?><?= elapsed($ride['minutes']) ?></span>
                <?php if ($compact): ?><span><?= h(costOptions()[$ride['cost']] ?? $ride['cost']) ?></span><?php endif ?>
              </div>
            </div>
          </a>
          <?php favoriteButton($ride) ?>
        </article>
      <?php endforeach ?>
    </div>
    <?php
}

function badge(array $stamp): void
{
    ?>
    <div aria-hidden="true" class="badge <?= $stamp['earned'] ? $stamp['color'] : 'locked' ?>">
      <span>★ &nbsp;TR&nbsp; ★</span>
      <?= icon($stamp['earned'] ? $stamp['icon'] : 'lock', 35) ?>
      <span><?= h($stamp['label']) ?></span>
    </div>
    <?php
}

function mapPanel(string $points, bool $edit): void
{
    ?>
    <section class="map-panel" data-edit="<?= (int) $edit ?>" data-points="<?= h($points) ?>">
      <?php if ($edit): ?><input type="hidden" name="points" value="<?= h($points) ?>"><?php endif ?>
      <div class="map-invite">
        <button type="button" class="btn light open-map"><?= icon('map') ?>地図を表示</button>
        <p class="hint">表示時にOpenStreetMapから地図を読み込みます。</p>
      </div>
      <div class="map-controls" hidden>
        <div class="map" aria-label="ルート地図"></div>
        <p class="hint">ピンを順に直線で結んでいます。実際の走行経路とは異なります。</p>
        <?php if ($edit): ?>
          <p>地図をタップして出発地、経由地、目的地の順にピンを置けます。</p>
          <div class="actions">
            <button class="btn light pin" type="button"><?= icon('map-pin') ?>中心にピンを置く</button>
            <button class="btn light undo" type="button"><?= icon('undo-2') ?>1つ戻す</button>
          </div>
        <?php endif ?>
      </div>
      <p role="status" class="hint pin-count"></p>
    </section>
    <?php
}
