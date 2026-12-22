<?php
declare(strict_types=1);

require __DIR__.'/../app/database.php';
require __DIR__.'/../app/journal.php';
require __DIR__.'/../app/demo.php';
require __DIR__.'/../app/import.php';
require __DIR__.'/legacy.php';

function check(bool $ok, string $name): void
{
    if (!$ok) {
        throw new RuntimeException($name);
    }
    echo "PASS $name\n";
}

function rejects(callable $action, string $name): void
{
    try {
        $action();
    } catch (DomainException|OutOfBoundsException $ex) {
        check(true, $name);
        return;
    }
    check(false, $name);
}

// Use an independent database with the legacy table definitions.
$source = new PDO('sqlite::memory:');
fixture($source);
$db = database(':memory:');
$counts = importLegacy($source, $db);
check(array_sum($counts)===6 && summary($db,7)['trips']===3, '旧IDが重複しても3系統すべて移行');
check(ownRide($db,7,2)['points']==='[[35.5,139.5],[35.1,139.2]]' && ownRide($db,7,1)['points']==='[]', '旧ルートの所属と順序');
check(ownRide($db,7,2)['minutes']===120 && ownRide($db,7,3)['note']==='海辺', '旧時刻とメモ');
rejects(fn()=>importLegacy($source,$db), '移行先の上書き防止');
$other = database(':memory:');
$source->exec('UPDATE records SET user_id=NULL');
rejects(fn()=>importLegacy($source,$other), '所有者不明なら停止');
check(!$other->query('SELECT count(*) FROM users')->fetchColumn(), '移行失敗時は一括ロールバック');
$guest = createDemo($db);
rejects(fn()=>ownRide($db,$guest,2), '他のユーザーの記録は取得不可');
rejects(fn()=>storeRide($db,$guest,['destination'=>'別の場所'],2), '他のユーザーの記録は更新不可');
check(summary($db,$guest)['trips']===18 && count(array_filter(stamps(summary($db,$guest)),fn($item)=>$item['earned']))===6, 'デモの集計とスタンプ判定');
$input = ['date'=>'2024-02-29','departure'=>'駅','destination'=>'海','distance'=>'１２.５','start_time'=>'23:45','return_time'=>'00:15'];
$ride = rideFields($input,null);
check($ride['minutes']===30 && $ride['distance']===12.5, '日跨ぎ・うるう日・全角数字');
foreach (['date'=>'2026-02-29','rating'=>'50','distance'=>'-1','cost'=>'x','start_time'=>'60:30','cover'=>'unknown','points'=>'[[92,0]]'] as $key=>$bad) {
    rejects(fn()=>rideFields([$key=>$bad]+$input,null), "入力検証 $key");
}
