<?php
declare(strict_types=1);

ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tokyo');
umask(0077);
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
$dbPath = getenv('TOURING_DB') ?: dirname(__DIR__) . '/var/journal.sqlite';
session_start([
    'name' => 'touring_' . substr(hash('sha256', $dbPath), 0, 12),
    'use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
]);
header('Cache-Control: private, no-store');

$root = dirname(__DIR__);
foreach (['database', 'journal', 'account', 'demo', 'photos', 'actions', 'view'] as $module) {
    require "$root/app/$module.php";
}

$pages = [
    'home'=>'ホーム', 'rides'=>'記録一覧', 'calendar'=>'カレンダー', 'stamps'=>'スタンプ帳',
    'ride'=>'旅の記録', 'form'=>'記録を追加', 'signup'=>'新規登録', 'login'=>'ログイン',
    'profile'=>'プロフィール', 'photo'=>'写真',
];
$page = value($_GET, 'p', 'home');
$id = (int) value($_GET, 'id');
$error = '';
$notice = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

try {
    // PHP's development server also forwards unknown paths to index.php.
    if (!empty($_SERVER['PATH_INFO']) || !isset($pages[$page])) {
        throw new OutOfBoundsException();
    }
    $db = database($dbPath);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], value($_POST, 'csrf'))) {
        http_response_code(403);
        throw new DomainException('画面の有効期限が切れました。開き直してから操作してください。');
    }
    $user = currentUser($db);
    $uid = (int) $user['id'];
    $demo = $user['demo_until'] !== null;
    if ((!$demo && in_array($page, ['login', 'signup'], true)) || ($demo && $page === 'profile')) {
        redirect('./');
    }
    if ($page === 'photo') {
        $image = query($db, 'SELECT image FROM photos JOIN rides ON rides.id = photos.ride_id WHERE user_id = ? AND ride_id = ?', [$uid,$id])->fetchColumn();
        if (!$image) {
            throw new OutOfBoundsException();
        }
        header('Content-Type: image/webp');
        echo $image;
        exit;
    }
    $ride = ($page === 'ride' || ($page === 'form' && $id)) ? ownRide($db, $uid, $id) : null;
    if ($page === 'form' && $ride) {
        $pages['form'] = '記録を編集';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            handlePost($db, $user, $page, $_POST);
        } catch (DomainException $invalid) {
            http_response_code(422);
            $error = $invalid->getMessage();
        }
    }
    session_write_close();
    ob_start();
    require "$root/views/layout.php";
    ob_end_flush();
} catch (Throwable $problem) {
    if (ob_get_level()) {
        ob_clean();
    }
    if ($problem instanceof OutOfBoundsException) {
        http_response_code(404);
        $message = 'ページまたは記録が見つかりません。';
    } elseif ($problem instanceof DomainException) {
        $message = $problem->getMessage();
    } else {
        http_response_code(500);
        error_log(get_class($problem).' in '.basename($problem->getFile()).' line '.$problem->getLine());
        $message = '処理に失敗しました。しばらくしてからやり直してください。';
    }
    echo '<!doctype html><html lang="ja"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Touring Record</title><link rel="stylesheet" href="assets/style.css"><main class="wrap panel"><h1>'.h($message).'</h1><a class="btn" href="./">ホームへ戻る</a></main></html>';
}
