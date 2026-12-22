<?php
$route = itinerary($ride ?? $source ?? []);
if ($error) {
    try {
        $route = submittedRoute($_POST);
    } catch (DomainException) {
        // Leave the last known route intact when the submitted structure is invalid.
    }
}
$stops = $route['stops'];
?>
<section class="panel waypoints">
  <div class="between"><h2><?= icon('route',22) ?> 走る順番</h2>
    <button class="more" type="button" data-reverse><?= icon('arrow-down-up',16) ?>逆順にする</button>
  </div>
  <p class="hint">経由地は左のつまみをドラッグするか、矢印で移動できます。</p>
  <?php if ($mapsKey): ?><p class="hint">地点名を入力して虫眼鏡を押すとGoogleの施設・住所候補から場所を指定できます。</p><?php endif ?>
  <div class="stop-stack">
    <?php stopInput($stops[0], 'departure', (bool) $mapsKey) ?>
    <div data-vias>
      <?php foreach (array_slice($stops,1,-1) as $i=>$item) stopInput($item, 'via', (bool) $mapsKey, $i+1) ?>
    </div>
    <button class="add-via" type="button"><?= icon('plus',17) ?>経由地を追加 <small data-count></small></button>
    <?php stopInput(end($stops), 'destination', (bool) $mapsKey) ?>
  </div>
  <template id="via-template"><?php stopInput(stop(''), 'via', (bool) $mapsKey) ?></template>
  <div class="sr" role="status" data-moved></div>
  <fieldset>
    <legend>なるべく避けるルート</legend>
    <div class="avoid-options">
      <?php foreach (AVOID as $key=>$caption): ?>
        <label class="check"><input type="checkbox" name="avoid[]" value="<?= $key ?>" <?= in_array($key,$route['avoid']) ? 'checked' : '' ?>><?= $caption ?></label>
      <?php endforeach ?>
    </div>
  </fieldset>
  <?php if ($ride && $ride['route'] !== ''): ?>
    <details class="previous"><summary>旧版のコース原文（非公開）</summary><p class="prose"><?= h($ride['route']) ?></p></details>
    <?php if (needsRouteReview($ride)): ?>
      <p class="info">原文を自動変換できませんでした。上の原文から必要な地点を追加してください。</p>
      <label class="check"><input type="checkbox" name="review" value="1" required>原文と経由地を照合しました</label>
    <?php endif ?>
  <?php endif ?>
</section>
<?php if ($mapsKey): ?>
  <dialog id="place-search" aria-labelledby="place-title">
    <h2 id="place-title">Googleで施設・住所を検索</h2>
    <p class="hint">選択した場所のIDだけを入力した地点名に関連付けます。検索候補の情報は保存しません。</p>
    <div data-widget></div>
    <button type="button" class="more" data-close>閉じる</button>
  </dialog>
<?php endif ?>
