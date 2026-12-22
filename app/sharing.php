<?php
declare(strict_types=1);

function shareFor(PDO $db, int $uid, int $id): ?array
{
    return query($db, 'SELECT token, snapshot FROM route_shares s JOIN rides r ON r.id = s.ride_id
        WHERE r.user_id = ? AND r.id = ?', [$uid, $id])->fetch() ?: null;
}

function publicRoute(PDO $db, string $token): array
{
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new OutOfBoundsException();
    }
    $snapshot = query($db, 'SELECT s.snapshot FROM route_shares s JOIN rides r ON r.id = s.ride_id
        JOIN users u ON r.user_id = u.id WHERE s.token = ? AND (u.demo_until IS NULL OR u.demo_until >= ?)',
        [$token, time()])->fetchColumn();
    if (!$snapshot) {
        throw new OutOfBoundsException();
    }
    return json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
}

function routeRevision(array $route): string
{
    return hash('sha256', routeJson($route));
}

function publishRoute(PDO $db, int $uid, int $id, array $input): void
{
    transaction($db, function () use ($db, $uid, $id, $input) {
        $ride = ownRide($db, $uid, $id);
        if (needsRouteReview($ride)) {
            throw new DomainException('旧版の経由地を確認してから共有してください。');
        }
        $route = itinerary($ride);
        if (!hash_equals(routeRevision($route), value($input, 'revision'))) {
            throw new DomainException('コースが更新されました。画面を開き直して共有範囲を確認してください。');
        }
        $selected = $input['include'] ?? [];
        if (!is_array($selected) || value($input, 'confirm') !== '1') {
            throw new DomainException('公開する地点と確認欄をチェックしてください。');
        }
        // Rebuild from the owner's record in saved order. No coordinates, Place IDs or private fields.
        $public = [];
        foreach ($route['stops'] as $index=>$item) {
            if (in_array((string) $index, $selected, true)) {
                $public[] = stop($item['name']);
            }
        }
        if (count($public) < 2 || count($public) !== count($selected)) {
            throw new DomainException('公開する地点を2か所以上選択してください。');
        }
        $snapshot = ['stops'=>$public, 'avoid'=>$route['avoid']];
        validateRoute($snapshot);
        $created = query($db, 'INSERT INTO route_shares(ride_id, token, snapshot) VALUES(?,?,?)
            ON CONFLICT(ride_id) DO NOTHING', [$id, bin2hex(random_bytes(32)), routeJson($snapshot)]);
        if (!$created->rowCount()) {
            throw new DomainException('すでに共有中です。範囲を変える場合はリンクを無効にしてください。');
        }
    });
}

function revokeShare(PDO $db, int $uid, int $id): void
{
    $removed = query($db, 'DELETE FROM route_shares WHERE ride_id = ? AND ride_id IN
        (SELECT id FROM rides WHERE user_id = ?)', [$id, $uid]);
    if (!$removed->rowCount()) {
        throw new OutOfBoundsException();
    }
}
