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

require __DIR__.'/../app/sharing.php';
$legacy = new PDO('sqlite::memory:', null, null, [PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$legacy->exec(file_get_contents(__DIR__.'/../app/schema.sql'));
$legacy->exec("INSERT INTO users (id,nickname) VALUES (1,'既存アカウント')");
$legacyId = storeRide($legacy,1,['date'=>'2025-10-01','departure'=>'東京','destination'=>'静岡',
    'route'=>'厚木 → 箱根', 'points'=>'[[35,139]]']);
$legacy->exec(file_get_contents(__DIR__.'/../app/routes.sql'));
$old = ownRide($legacy,1,$legacyId);
check($old['route']==='厚木 → 箱根' && $old['points']==='[[35,139]]'
    && array_column(itinerary($old)['stops'],'name')===['東京','厚木','箱根','静岡'],'旧版の文字列・ピンと経由地の順序を保持');
check(!$old['is_plan'] && summary($legacy,1)['trips']===1,'既存の旅を計画に変換しない');
rejects(fn()=>rideFields(['via'=>array_fill(0,26,'駅')]+$input,null),'26か所の経由地を拒否');
rejects(fn()=>rideFields(['via'=>['駅|自宅']]+$input,null),'区切り文字を含む経由地を拒否');
rejects(fn()=>rideFields(['via'=>['']]+$input,null),'空の経由地を黙って省かない');
rejects(fn()=>rideFields(['avoid'=>['unknown']]+$input,null),'未知の回避オプションを拒否');
rejects(fn()=>rideFields(['via'=>['A'],'via_id'=>['#bad']]+$input,null),'不正な施設IDを拒否');

foreach ([0,3,4,9,10,25] as $n) {
    $via = $n ? array_map(fn($i)=>"峠 $i & 展望台",range(1,$n)) : [];
    $route = submittedRoute(['via'=>$via,'avoid'=>['ferries','tolls']]+$input);
    $segments = mapSections($route);
    $rebuilt = [];
    foreach ($segments as $segment) {
        parse_str(parse_url($segment['url'], PHP_URL_QUERY), $q);
        $middle = isset($q['waypoints']) ? explode('|',$q['waypoints']) : [];
        if (count($middle)>3 || $q['avoid']!=='tolls,ferries' || strlen($segment['url'])>2048) {
            throw new RuntimeException('Maps URL 制約');
        }
        if ($rebuilt && array_pop($rebuilt)!==$q['origin']) {
            throw new RuntimeException('区間がつながっていません');
        }
        array_push($rebuilt, $q['origin'], ...[...$middle,$q['destination']]);
    }
    check($rebuilt===['駅',...$via,'海'] && count(mapSections($route,9))===(int) ceil(($n+1)/10), "$n 経由地を全件保持");
}
$long = submittedRoute(['via'=>array_fill(0,3,str_repeat('海',100))]+$input);
check(count(mapSections($long))>1 && max(array_map(fn($s)=>strlen($s['url']),mapSections($long)))<=2048,'長い日本語URLを分割');
$mixed = submittedRoute(['via'=>['a','b','c'],'via_id'=>['','place_123','']]+$input);
$segments = mapSections($mixed);
check(count($segments)>1 && str_contains(implode('',array_column($segments,'url')),'place_123'),'施設IDと手入力の混在を保持');
$plan = rideFields(['plan'=>'1','via'=>['会場'],'via_id'=>['place_123']]+$input,null);
$planId = storeRide($db,$guest,$plan);
$revision = routeRevision(itinerary($plan));
$publish = ['include'=>['2','1'],'confirm'=>'1','revision'=>$revision];
rejects(fn()=>publishRoute($db,7,$planId,$publish),'他人のコースを公開不可');
rejects(fn()=>publishRoute($db,$guest,$planId,['revision'=>'old']+$publish),'変更前のフォームで公開不可');
rejects(fn()=>publishRoute($db,$guest,$planId,['include'=>['1']]+$publish),'1地点のみの共有を拒否');
publishRoute($db,$guest,$planId,$publish);
$token = shareFor($db,$guest,$planId)['token'];
$snapshot = publicRoute($db,$token);
check($snapshot['stops']===[stop('会場'),stop('海')],'公開は明示した地点名だけを保存順に限定');
rejects(fn()=>revokeShare($db,7,$planId),'他人のリンクを無効化不可');
query($db, 'UPDATE users SET demo_until=? WHERE id=?', [time()-1,$guest]);
rejects(fn()=>publicRoute($db,$token),'期限切れデモの公開を拒否');
query($db, 'UPDATE users SET demo_until=? WHERE id=?', [time()+3600,$guest]);
storeRide($db,$guest,['destination'=>'別の場所'],$planId);
rejects(fn()=>publicRoute($db,$token),'コース変更と同じトランザクションでリンクを無効化');
