<?php
$share = shareFor($db, $uid, $id);
$route = itinerary($ride);
?>
<div class="narrow">
  <a class="more" href="?p=ride&amp;id=<?= $id ?>"><?= icon('arrow-left',16) ?>詳細に戻る</a>
  <div class="heading between"><h1><?= icon('share-2',24) ?>コースを共有</h1>
    <b class="tag"><?= $share ? 'リンク共有中' : '非公開' ?></b>
  </div>
  <?php if ($demo): ?><p class="info">デモの共有は最長24時間です。デモのリセット、登録やログインでリンクは無効になります。</p><?php endif ?>
  <?php if (!$share): ?>
    <form method="post" class="panel publish">
      <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="revision" value="<?= routeRevision($route) ?>">
      <h2>公開する地点を選ぶ</h2>
      <p>リンクを知っている人は誰でも閲覧できます。自宅や職場を外し、駅や道の駅を集合場所に選んでください。</p>
      <fieldset>
        <legend>公開する地点（2か所以上）</legend>
        <?php foreach ($route['stops'] as $index=>$item): ?>
          <label class="check">
            <input type="checkbox" name="include[]" value="<?= $index ?>">
            <span><?= $index===0 ? '出発地' : ($index===count($route['stops'])-1 ? '目的地' : '経由地 '.$index) ?></span>
            <b><?= h($item['name']) ?></b>
          </label>
        <?php endforeach ?>
      </fieldset>
      <div class="selected">
        <h3>相手に見える内容</h3>
        <p data-selection aria-live="polite">地点は選択されていません</p>
        <small><?= h(avoidText($route)) ?></small>
      </div>
      <p class="hint">選んだ地点名と回避設定だけを共有します。地点名からGoogle マップで再検索するため、同名の施設にご注意ください。写真・メモ・タイトル・日付・手動ピン・施設IDは共有されません。</p>
      <label class="check"><input type="checkbox" name="confirm" value="1" required>公開する地点に自宅や個人情報が含まれていないことを確認しました</label>
      <button class="btn" name="action" value="publish"><?= icon('link-2') ?>共有リンクを作成</button>
    </form>
  <?php else: ?>
    <section class="panel share-live">
      <h2>共有中のルート</h2>
      <?php timeline(json_decode($share['snapshot'],true)) ?>
      <a class="more" data-share-link href="?p=shared&amp;key=<?= h($share['token']) ?>" target="_blank" rel="noopener noreferrer">相手の画面を確認 <?= icon('external-link',16) ?></a>
      <div class="share-row"><input type="url" aria-label="共有URL" readonly>
        <button class="btn light" type="button" data-copy><?= icon('copy',16) ?>URLをコピー</button></div>
      <p class="info" data-local hidden>ローカル確認用のURLです。別の端末から開くには、相手もアクセスできる環境が必要です。</p>
      <div class="actions">
        <a class="btn line" data-line target="_blank" rel="noopener noreferrer">LINEで送る</a>
        <a class="btn x-post" data-x target="_blank" rel="noopener noreferrer">Xに投稿</a>
        <button type="button" class="btn light" data-native hidden><?= icon('share-2',17) ?>その他のアプリ</button>
      </div>
      <p class="hint">経由地や回避設定を変更するとリンクは無効になります。外部サービスにすでにコピーされた内容は削除できません。</p>
      <form method="post">
        <?= csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
        <button class="remove" name="action" value="revoke"><?= icon('unlink',17) ?>共有リンクを無効にする</button>
      </form>
    </section>
  <?php endif ?>
</div>
