<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/journal.php';
require __DIR__ . '/../app/import.php';

umask(0077);
$port = (int) (getenv('LEGACY_PORT') ?: 3306);
$name = getenv('LEGACY_DATABASE') ?: '';
$output = $argv[1] ?? '';
if (!preg_match('/^[A-Za-z0-9_]+$/D', $name) || !getenv('LEGACY_USER') || !$output || file_exists($output)) {
    fwrite(STDERR, "LEGACY_DATABASE と LEGACY_USER を設定し、未使用の出力先を指定してください。\n");
    exit(1);
}

try {
    $source = new PDO("mysql:host=127.0.0.1;port=$port;dbname=$name;charset=utf8mb4",
        getenv('LEGACY_USER'), getenv('LEGACY_PASSWORD') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $source->exec('START TRANSACTION READ ONLY');
    $counts = importLegacy($source, database($output));
    $source->rollBack();
    echo json_encode($counts), PHP_EOL;
} catch (Throwable $failure) {
    $reason = $failure instanceof DomainException ? $failure->getMessage() : '列定義・接続設定・重複を確認してください。';
    fwrite(STDERR, "移行を中止しました。$reason\n");
    exit(1);
}
