<?php
$form = array_replace($ride ?? [], array_filter($_POST, 'is_string'));
if ($source) {
    $form += ['title'=>$source['title'], 'cover'=>$source['cover']==='photo' ? 'fields' : $source['cover']];
}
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
<div class="heading between">
  <h1><?= icon($plan ? 'route' : 'notebook-pen',27) ?><?= $pages['form'] ?></h1>
  <span class="muted privacy-label"><?= icon('lock',15) ?> <?= $ride && shareFor($db,$uid,$id) ? 'リンク共有中' : '非公開で保存' ?></span>
  <a class="more jump" href="#preview">プレビュー・保存 <?= icon('arrow-down',16) ?></a>
</div>
<?php if ($demo): ?><p class="info">デモ利用中です。追加した内容は新規登録で引き継げます。ログインするとデモの内容は消えます。</p><?php endif ?>
<?php if ($source): ?><p class="info">「<?= h(rideTitle($source)) ?>」の地点と回避設定を引き継ぎました。元の内容は変わりません。</p><?php endif ?>
<?php if ($ride && shareFor($db,$uid,$id)): ?><p class="info">地点や回避設定を変えると、今の共有リンクは無効になります。</p><?php endif ?>
<form method="post" enctype="multipart/form-data" class="editor planner" data-editor>
  <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="plan" value="<?= (int) $plan ?>">
  <div class="form-main">
    <section class="panel">
      <div class="<?= $plan ? '' : 'fields' ?>">
        <?php if (!$plan): ?><label>日付 <small>必須</small><input type="date" required name="date" value="<?= $get('date',$date) ?>"></label><?php endif ?>
        <label>タイトル<input name="title" maxlength="80" placeholder="例　海沿いの朝ごはん" value="<?= $get('title') ?>"></label>
      </div>
    </section>
    <?php require __DIR__.'/editor.php' ?>
    <?php if (!$plan): ?>
    <section class="panel">
      <h2>走行記録</h2>
      <div class="fields">
        <label>走行距離（km）<input type="number" name="distance" placeholder="例　120.5" inputmode="decimal" step="0.01" min="0" max="999999.99" value="<?= $get('distance') ?>"></label>
        <label>費用<select name="cost">
          <?php foreach ($costs as $key=>$label): ?><option value="<?= h($key) ?>" <?= $key===($form['cost'] ?? '') ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach ?>
        </select></label>
        <label>出発時刻<input type="time" name="start_time" value="<?= $get('start_time') ?>"></label>
        <label>帰宅時刻<input type="time" name="return_time" value="<?= $get('return_time') ?>"></label>
      </div>
      <p class="hint">帰宅が出発より早い時刻の場合は、翌日の帰宅として計算します。</p>
      <details class="map-details" <?= $points!=='[]' ? 'open' : '' ?>>
        <summary><?= icon('map') ?> 非公開のピンを残す</summary>
        <p>手動ピンは自分だけの地図メモです。上のルートと共有内容には反映されません。</p>
        <?php mapPanel($points, true) ?>
      </details>
    </section>
    <?php endif ?>
    <section class="panel">
      <h2><?= $plan ? 'コースの詳細' : '旅の思い出' ?></h2>
      <?php if (!$plan): ?>
      <fieldset><legend>満足度</legend>
        <div class="rating">
          <?php foreach ([1,2,3,4,5] as $star): ?>
            <label><input type="radio" name="rating" value="<?= $star ?>" aria-label="星<?= $star ?>" <?= $star==($form['rating'] ?? 0) ? 'checked' : '' ?>><?= icon('star',30) ?></label>
          <?php endforeach ?>
          <label><input type="radio" name="rating" value="" <?= empty($form['rating']) ? 'checked' : '' ?>>未評価</label>
        </div>
      </fieldset>
      <?php endif ?>
      <label>非公開メモ<textarea name="note" rows="4" maxlength="4000" placeholder="忘れたくない景色や、次に立ち寄りたい場所など"><?= $get('note') ?></textarea></label>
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
      <?php if (!$plan): ?>
      <label>自分の写真を使う<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
      <p class="hint">JPEG・PNG・WebP、2 MBまで。選んだ写真はイラストより優先されます。表紙を変更して保存すると古い写真は削除されます。</p>
      <?php endif ?>
    </section>
  </div>
  <aside class="panel preview" id="preview">
    <img class="preview-art" src="<?= ($ride && $ride['cover']==='photo') ? cover($ride) : 'assets/art/'.(isset(COVERS[$form['cover'] ?? '']) ? h($form['cover']) : 'fields').'.webp' ?>" alt="">
    <div class="preview-body">
      <div class="between"><h2>ルートプレビュー</h2><b class="tag" data-total></b></div>
      <ol class="timeline" data-preview></ol>
      <p class="avoid-summary" data-avoid></p>
      <?php roadMap($mapsKey) ?>
      <?php if (!$mapsKey): ?><p class="hint">保存後にGoogle マップで道路に沿った経路・距離・所要時間を確認できます。</p><?php endif ?>
      <div class="actions">
        <button class="btn" name="action" value="save"><?= icon('check') ?><?= $plan ? 'コースを保存' : '記録を保存' ?></button>
        <a class="more" href="<?= $id ? '?p=ride&amp;id='.$id : ($plan ? '?p=plans' : './') ?>">キャンセル</a>
      </div>
    </div>
  </aside>
</form>
