<?php
$profile = $page==='profile';
$signup = $page==='signup';
$values = array_filter($_POST, 'is_string') + ($profile ? $user : []);
$field = fn($name) => h($values[$name] ?? '');
?>
<section class="auth panel">
  <div class="heading"><h1><?= icon('user-round',26) ?><?= $pages[$page] ?></h1></div>
  <form method="post">
    <?= csrf() ?>
    <?php if (!$profile): ?>
      <label>メールアドレス<input type="email" name="email" value="<?= $field('email') ?>" required autocomplete="username" maxlength="254"></label>
      <label>パスワード<input type="password" name="password" required autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>" <?= $signup ? 'minlength="10"' : '' ?>></label>
      <?php if ($signup): ?><p class="hint">10文字以上、72バイト以内</p><?php endif ?>
    <?php endif ?>
    <?php if ($signup || $profile): ?>
      <label>ニックネーム<input name="nickname" autocomplete="nickname" required maxlength="40" value="<?= $field('nickname') ?>"></label>
    <?php endif ?>
    <?php if ($profile): ?>
      <label>愛車名<input name="bike_name" maxlength="80" value="<?= $field('bike_name') ?>"></label>
      <label>活動拠点（都道府県）<input name="location_prefecture" maxlength="30" value="<?= $field('location_prefecture') ?>"></label>
      <label>バイク歴<textarea name="bike_history" maxlength="1000"><?= $field('bike_history') ?></textarea></label>
      <label>年齢<input name="age" type="number" min="1" max="120" value="<?= $field('age') ?>"></label>
      <label>性別<select name="gender">
        <?php foreach (['未回答','男性','女性','その他'] as $gender): ?><option <?= $gender===$field('gender') ? 'selected' : '' ?>><?= $gender ?></option><?php endforeach ?>
      </select></label>
    <?php elseif ($signup): ?>
      <label class="check"><input type="checkbox" name="transfer" checked>デモで自分が追加した記録とコースを引き継ぐ</label>
    <?php else: ?>
      <p class="hint">ログインすると、デモで追加した記録は消えます。</p>
    <?php endif ?>
    <button class="btn" name="action" value="<?= $page ?>"><?= $profile ? '変更を保存' : $pages[$page] ?></button>
  </form>
  <?php if (!$profile): ?>
    <a class="more" href="?p=<?= $signup ? 'login' : 'signup' ?>"><?= $signup ? '登録済みの方はログイン' : '初めての方は新規登録' ?> <?= icon('arrow-right',16) ?></a>
  <?php endif ?>
</section>
