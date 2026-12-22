<?php
declare(strict_types=1);

// Import from a restored copy. Read only known tables and never guess who owns a ride.
function importLegacy(PDO $source, PDO $target): array
{
    $list = $source->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
        ? 'SHOW TABLES' : "SELECT name FROM sqlite_master WHERE type='table'";
    $tables = $source->query($list)->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('users', $tables, true)) {
        throw new DomainException('users テーブルがありません。');
    }
    return transaction($target, function () use ($source, $target, $tables) {
        if ($target->query('SELECT count(*) FROM users')->fetchColumn()) {
            throw new DomainException('移行先には空のDBを指定してください。');
        }
        $counts = ['users'=>0, 'tour_records'=>0, 'tours'=>0, 'records'=>0, 'routes'=>0];
        $owners = [];
        foreach ($source->query('SELECT * FROM users', PDO::FETCH_ASSOC) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id < 1 || empty($row['email']) || !password_get_info($row['password'] ?? '')['algo']) {
                throw new DomainException("users #$id のID・メール・パスワードハッシュを確認してください。");
            }
            query($target, 'INSERT INTO users (id,email,password,nickname,gender,age,bike_history,bike_name,
                location_prefecture,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
                $id, $row['email'], $row['password'], $row['nickname'] ?? 'ライダー', $row['gender'] ?? null,
                $row['age'] ?? null, $row['bike_history'] ?? null, $row['bike_name'] ?? null,
                $row['location_prefecture'] ?? null, $row['created_at'] ?? null, $row['updated_at'] ?? null,
            ]);
            $owners[$id] = true;
            $counts['users']++;
        }

        // Only list_cards.php (tours) linked to the original routes table.
        $points = [];
        if (in_array('routes', $tables, true)) {
            foreach ($source->query('SELECT * FROM routes ORDER BY tour_id, waypoint_order', PDO::FETCH_ASSOC) as $pin) {
                $points[$pin['tour_id']][] = [$pin['latitude'], $pin['longitude']];
                $counts['routes']++;
            }
        }
        foreach (['tour_records', 'tours', 'records'] as $table) {
            if (!in_array($table, $tables, true)) {
                continue;
            }
            foreach ($source->query("SELECT * FROM $table", PDO::FETCH_ASSOC) as $row) {
                $id = (int) ($row['id'] ?? 0);
                $owner = (int) ($row['user_id'] ?? 0);
                $date = $row['date'] ?? $row['tour_date'] ?? '';
                if (!$id || !isset($owners[$owner]) || !validDate($date) || !isset($row['departure'],$row['destination'])) {
                    throw new DomainException("$table #$id のID・所有者・日付・出発地・目的地を確認してください。");
                }
                $start = substr($row['start_time'] ?? $row['departure_time'] ?? '', 0, 5) ?: null;
                $end = substr($row['return_time'] ?? '', 0, 5) ?: null;
                $distance = $row['distance'] ?? $row['total_distance'] ?? null;
                $rating = $row['rating'] ?? $row['satisfaction'] ?? null;
                $pins = [];
                if ($table === 'tours') {
                    $pins = $points[$id] ?? [];
                    unset($points[$id]);
                }
                storeRide($target, $owner, [
                    'date'=>$date, 'legacy_source'=>$table, 'legacy_id'=>$id,
                    'title'=>$row['title'] ?? '', 'departure'=>$row['departure'], 'destination'=>$row['destination'],
                    'distance'=>$distance === '' ? null : $distance, 'start_time'=>$start, 'return_time'=>$end,
                    'minutes'=>$row['total_time_minutes'] ?? duration($start,$end),
                    'cost'=>$row['cost'] ?? $row['cost_range'] ?? '', 'rating'=>$rating ?: null,
                    'route'=>$row['route'] ?? $row['via'] ?? $row['waypoints'] ?? '',
                    'note'=>$row['note'] ?? $row['notes'] ?? $row['memo'] ?? '',
                    'points'=>pointsJson(json_encode($pins, JSON_THROW_ON_ERROR)),
                ]);
                $counts[$table]++;
            }
        }
        if ($points) {
            throw new DomainException('対応する tours がないピンがあります。関連を確認してください。');
        }
        return $counts;
    });
}
