<?php
declare(strict_types=1);

function avoidText(array $route): string
{
    return $route['avoid'] ? implode('・', array_map(fn($key) => AVOID[$key], $route['avoid'])) . 'を回避' : '回避指定なし';
}

function timeline(array $route): void
{
    ?>
    <ol class="timeline">
      <?php foreach ($route['stops'] as $i=>$item): ?>
        <li><span class="dot"><?= $i === 0 ? 'S' : ($i === count($route['stops'])-1 ? 'G' : $i) ?></span>
          <span><?= h($item['name']) ?><?php if ($item['placeId']): ?> <small>施設指定済み</small><?php endif ?></span></li>
      <?php endforeach ?>
    </ol>
    <div class="avoid-summary"><?= icon('settings',16) ?> <?= h(avoidText($route)) ?></div>
    <?php
}

function mapLinks(array $route): void
{
    try {
        validateRoute($route);
        $legs = mapSections($route);
    } catch (DomainException) {
        echo '<p class="info">地点名を確認してから開いてください。</p>';
        return;
    }
    ?>
    <div class="map-links no-print">
      <?php if (count($legs) === 1): ?>
        <a href="<?= h($legs[0]['url']) ?>" class="btn" target="_blank" rel="noopener noreferrer"><?= icon('navigation',18) ?>Google マップでルートを開く <?= icon('external-link',15) ?></a>
      <?php else: ?>
        <h3>Google マップでルートを開く</h3>
        <p class="hint">全<?= count($route['stops']) ?>地点を<?= count($legs) ?>区間に分けました。順番に開いてください。</p>
        <?php foreach ($legs as $i=>$leg): ?>
          <a href="<?= h($leg['url']) ?>" class="leg" target="_blank" rel="noopener noreferrer">
            <b><?= $i+1 ?></b><span><?= h($leg['from']) ?> → <?= h($leg['to']) ?></span><?= icon('external-link',16) ?>
          </a>
        <?php endforeach ?>
        <?php $desktop = mapSections($route, 9); if (count($desktop) === 1): ?>
          <a class="more" href="<?= h($desktop[0]['url']) ?>" target="_blank" rel="noopener noreferrer">PC向けに全区間をまとめて開く <?= icon('external-link',15) ?></a>
        <?php endif ?>
      <?php endif ?>
      <p class="hint">Google マップで再計算されます。モバイルブラウザの経由地は最大3か所、その他は最大9か所です。経由地非対応の環境もあるため、出発前に順序と回避設定をご確認ください。</p>
    </div>
    <?php
}

function roadMap(string $mapsKey, ?array $route = null): void
{
    if (!$mapsKey) {
        return;
    }
    ?>
    <section class="roads" data-key="<?= h($mapsKey) ?>" data-route="<?= $route ? h(routeJson($route)) : '' ?>">
      <button class="btn light" type="button" data-calculate><?= icon('map') ?>道路ルートを表示</button>
      <p class="hint">表示すると地点をGoogleに送信します。<?= !$route ? '以降の変更時には自動で再計算します。' : '' ?></p>
      <div class="road-map" aria-label="Google マップの道路ルート" hidden></div>
      <div class="estimate" role="status"></div>
      <p class="warnings hint"></p>
    </section>
    <?php
}

function stopInput(array $item, string $kind, bool $places, int $i = 1): void
{
    $via = $kind === 'via';
    $label = match ($kind) {
        'departure'=>'出発地', 'destination'=>'目的地', default=>'経由地 '.$i,
    };
    ?>
    <div class="stop-row <?= $kind ?>">
      <?php if ($via): ?>
        <span class="grip" aria-hidden="true" title="ドラッグで移動"><?= icon('grip-vertical',19) ?></span>
      <?php endif ?>
      <div class="stop-main">
        <label><span class="stop-label"><?= $label ?></span>
          <input name="<?= $kind . ($via ? '[]' : '') ?>" value="<?= h($item['name']) ?>" maxlength="100"
            type="text" placeholder="施設名・住所を入力" autocomplete="off" required pattern="[^|]+">
        </label>
        <input type="hidden" name="<?= $kind . '_id' . ($via ? '[]' : '') ?>" value="<?= h($item['placeId']) ?>">
        <?php if ($places): ?>
          <button type="button" class="lookup" aria-label="<?= $label ?>の施設を検索"><?= icon('search',18) ?></button>
        <?php endif ?>
        <button type="button" class="unbind" <?= $item['placeId'] ? '' : 'hidden' ?>>施設指定を解除 <?= icon('x',13) ?></button>
      </div>
      <?php if ($via): ?>
        <div class="move">
          <?php foreach (['up'=>['arrow-up','上へ'], 'down'=>['arrow-down','下へ'], 'remove'=>['x','削除']] as $action=>[$symbol,$title]): ?>
            <button type="button" data-move="<?= $action ?>" title="<?= $title ?>" aria-label="<?= $label.' '.$title ?>"><?= icon($symbol,17) ?></button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>
    <?php
}
