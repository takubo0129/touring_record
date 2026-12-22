<?php
declare(strict_types=1);

ini_set('display_errors', '0');
date_default_timezone_set('Asia/Tokyo');
umask(0077);
$mapsKey = getenv('GOOGLE_MAPS_BROWSER_KEY') ?: '';
$mapsPolicy = $mapsKey ? " https://*.googleapis.com https://*.gstatic.com https://*.google.com" : '';
$policy = "default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'; "
    . "img-src 'self' data: https://tile.openstreetmap.org$mapsPolicy; style-src 'self' 'unsafe-inline'";
if ($mapsKey) {
    $policy .= " https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "script-src 'self' https://maps.googleapis.com https://maps.gstatic.com; "
        . "connect-src 'self' data: blob:$mapsPolicy; frame-src 'self' https://*.google.com; worker-src 'self' blob:";
}
header('Content-Security-Policy: '.$policy);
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
foreach (['database', 'journal', 'account', 'demo', 'photos', 'sharing', 'actions', 'view', 'route-view'] as $module) {
    require "$root/app/$module.php";
}

$pages = [
    'home'=>'ホーム', 'rides'=>'記録一覧', 'calendar'=>'カレンダー', 'stamps'=>'スタンプ帳',
    'ride'=>'旅の記録', 'form'=>'記録を追加', 'signup'=>'新規登録', 'login'=>'ログイン',
    'profile'=>'プロフィール', 'photo'=>'写真', 'plans'=>'コース', 'share'=>'コースを共有',
    'shared'=>'共有コース', 'policy'=>'利用規約・プライバシー',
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
    if (in_array($page, ['shared', 'policy'], true)) {
        session_write_close();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
        if ($page === 'shared') {
            $route = publicRoute(database($dbPath), value($_GET, 'key'));
        }
        require "$root/views/public.php";
        exit;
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
    $ride = (in_array($page, ['ride','share']) || ($page === 'form' && $id)) ? ownRide($db, $uid, $id) : null;
    $plan = $ride ? (bool) $ride['is_plan'] : ($page === 'plans' || ($page === 'form' && value($_GET, 'plan') === '1'));
    $copyId = (int) value($_GET, 'from');
    $source = $page === 'form' && !$ride && $copyId ? ownRide($db, $uid, $copyId) : null;
    if (($source && needsRouteReview($source)) || ($page === 'share' && needsRouteReview($ride))) {
        redirect('?p=form&id='.($source['id'] ?? $id), '先に旧版の経由地を確認してください');
    }
    if ($page === 'form') {
        $pages['form'] = $plan ? ($ride ? 'コースを編集' : 'コースを作成') : ($ride ? '記録を編集' : '記録を追加');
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
