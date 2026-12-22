<?php
$form = array_replace($ride ?? [], array_filter($_POST, 'is_string'));
$get = fn($key, $default='') => h($form[$key] ?? $default);
$date = validDate(value($_GET, 'date')) ? $_GET['date'] : date('Y-m-d');
$costs = costOptions();
if ($ride && !isset($costs[$ride['cost']])) {
    $costs[$ride['cost']] = $ride['cost'];
}
$points = $form['points'] ?? '[]';
try {
    $points = pointsJson($points);
} catch (DomainException) {
    $points = $ride['points'] ?? '[]';
}
?>
<div class="narrow">
  <div class="heading"><h1><?= icon('notebook-pen',27) ?><?= $pages['form'] ?></h1></div>
  <?php if ($demo): ?><p class="info">デモ利用中です。追加した記録は新規登録で引き継げます。ログインするとデモの記録は消えます。</p><?php endif ?>
  <form method="post" enctype="multipart/form-data" class="editor" data-editor>
    <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
    <section class="panel">
      <h2>旅の基本情報</h2>
      <div class="fields">
        <label>日付 <small>必須</small><input type="date" required name="date" value="<?= $get('date',$date) ?>"></label>
        <label>タイトル<input name="title" maxlength="80" placeholder="例　海沿いの朝ごはん" value="<?= $get('title') ?>"></label>
        <label>出発地 <small>必須</small><input name="departure" required maxlength="100" placeholder="例　藤沢" value="<?= $get('departure') ?>"></label>
        <label>目的地 <small>必須</small><input name="destination" required maxlength="100" placeholder="例　江ノ島" value="<?= $get('destination') ?>"></label>
        <label>走行距離（km）<input type="number" name="distance" placeholder="例　120.5" inputmode="decimal" step="0.01" min="0" max="999999.99" value="<?= $get('distance') ?>"></label>
        <label>費用<select name="cost">
          <?php foreach ($costs as $key=>$label): ?><option value="<?= h($key) ?>" <?= $key===($form['cost'] ?? '') ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach ?>
        </select></label>
        <label>出発時刻<input type="time" name="start_time" value="<?= $get('start_time') ?>"></label>
        <label>帰宅時刻<input type="time" name="return_time" value="<?= $get('return_time') ?>"></label>
      </div>
      <p class="hint">帰宅が出発より早い時刻の場合は、翌日の帰宅として計算します。</p>
      <label>コース・経由地<textarea name="route" rows="2" maxlength="1000" placeholder="例　鵠沼海岸 → 片瀬橋"><?= $get('route') ?></textarea></label>
      <details class="map-details" <?= $points!=='[]' ? 'open' : '' ?>>
        <summary><?= icon('map') ?> 地図にピンを置く</summary>
        <?php mapPanel($points, true) ?>
      </details>
    </section>
    <section class="panel">
      <h2>旅の思い出</h2>
      <fieldset><legend>満足度</legend>
        <div class="rating">
          <?php foreach ([1,2,3,4,5] as $star): ?>
            <label><input type="radio" name="rating" value="<?= $star ?>" aria-label="星<?= $star ?>" <?= $star==($form['rating'] ?? 0) ? 'checked' : '' ?>><?= icon('star',30) ?></label>
          <?php endforeach ?>
          <label><input type="radio" name="rating" value="" <?= empty($form['rating']) ? 'checked' : '' ?>>未評価</label>
        </div>
      </fieldset>
      <label>旅のメモ<textarea name="note" rows="4" maxlength="4000" placeholder="忘れたくない景色や、次に立ち寄りたい場所など"><?= $get('note') ?></textarea></label>
      <fieldset><legend>表紙を選ぶ</legend>
        <div class="covers">
          <?php foreach (($ride && $ride['cover']==='photo' ? ['photo'=>'現在の写真'] : []) + COVERS as $key=>$label): ?>
            <label>
              <input type="radio" name="cover" value="<?= $key ?>" <?= ($form['cover'] ?? 'fields')===$key ? 'checked' : '' ?>>
              <img src="<?= $key==='photo' ? cover($ride) : 'assets/art/'.$key.'.webp' ?>" width="160" height="80" alt="">
              <?= $label ?>
            </label>
          <?php endforeach ?>
        </div>
      </fieldset>
      <label>自分の写真を使う<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
      <p class="hint">JPEG・PNG・WebP、2 MBまで。選んだ写真はイラストより優先されます。表紙を変更して保存すると古い写真は削除されます。</p>
    </section>
    <div class="actions">
      <a class="btn light" href="<?= $id ? '?p=ride&amp;id='.$id : './' ?>">キャンセル</a>
      <button class="btn" name="action" value="save"><?= icon('check') ?>記録を保存</button>
    </div>
  </form>
</div>
