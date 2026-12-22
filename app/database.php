<?php
declare(strict_types=1);

function database(string $file): PDO
{
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0700, true);
    }
    $db = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
    // SQLite versions without the JSON1 extension (including shared hosting)
    // can still search ordered stop names without changing the stored itinerary.
    $db->sqliteCreateFunction('touring_stop_matches', static function (?string $itinerary, string $term): int {
        $route = $itinerary === null ? null : json_decode($itinerary, true);
        $stops = is_array($route) ? ($route['stops'] ?? []) : [];
        if (!is_array($stops)) {
            return 0;
        }
        foreach ($stops as $stop) {
            if (is_array($stop) && is_string($stop['name'] ?? null)
                && str_contains(strtolower($stop['name']), strtolower($term))) {
                return 1;
            }
        }
        return 0;
    }, 2, PDO::SQLITE_DETERMINISTIC);

    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 2) {
        $db->exec('BEGIN IMMEDIATE');
        try {
            // Re-read inside the write lock in case another request finished setup.
            if (!$db->query('PRAGMA user_version')->fetchColumn()) {
                $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
            }
            if ((int) $db->query('PRAGMA user_version')->fetchColumn() === 1) {
                $db->exec(file_get_contents(__DIR__ . '/routes.sql'));
            }
            $db->exec('COMMIT');
        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }
    return $db;
}

function query(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function transaction(PDO $db, callable $operation): mixed
{
    $db->beginTransaction();
    try {
        $result = $operation();
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function ownRide(PDO $db, int $userId, int $id): array
{
    $ride = query($db, 'SELECT * FROM rides WHERE user_id = ? AND id = ?', [$userId, $id])->fetch();
    if (!$ride) {
        throw new OutOfBoundsException();
    }
    return $ride;
}

// Keys come from the validated form or the explicit importer mapping.
function storeRide(PDO $db, int $userId, array $fields, ?int $id = null): int
{
    $keys = array_keys($fields);
    $values = array_values($fields);
    if ($id === null) {
        $cols = implode(', ', $keys);
        $marks = implode(', ', array_fill(0, count($keys), '?'));
        query($db, "INSERT INTO rides (user_id, $cols) VALUES (?, $marks)", [$userId, ...$values]);
        return (int) $db->lastInsertId();
    }
    $set = implode(', ', array_map(fn($key) => "$key = ?", $keys));
    $result = query($db, "UPDATE rides SET $set WHERE user_id = ? AND id = ?", [...$values, $userId, $id]);
    if (!$result->rowCount()) {
        throw new OutOfBoundsException();
    }
    return $id;
}

function summary(PDO $db, int $userId): array
{
    return query($db, "SELECT COUNT(*) AS trips, COALESCE(ROUND(SUM(distance), 2), 0) AS km,
        COALESCE(SUM(minutes), 0) AS minutes, COALESCE(MAX(distance), 0) AS longest,
        COUNT(DISTINCT substr(date, 1, 7)) AS months, COUNT(DISTINCT destination) AS places,
        COUNT(CASE WHEN start_time < '06:00' AND start_time != '' THEN 1 END) AS dawn,
        COUNT(CASE WHEN start_time >= '18:00' THEN 1 END) AS night,
        COUNT(CASE WHEN rating = 5 THEN 1 END) AS perfect
        FROM rides WHERE user_id = ? AND is_plan = 0", [$userId])->fetch();
}

function searchRides(PDO $db, int $userId, array $filter, int $limit = 12): array
{
    $where = 'user_id = ? AND is_plan = ?';
    $params = [$userId, (int) ($filter['plan'] ?? false)];
    if ($filter['q'] !== '') {
        $where .= " AND (instr(lower(title || ' ' || departure || ' ' || destination || ' ' || note), lower(?)) > 0
            OR (itinerary IS NULL AND instr(lower(route), lower(?)) > 0)
            OR touring_stop_matches(itinerary, ?) = 1)";
        array_push($params, $filter['q'], $filter['q'], $filter['q']);
    }
    if ($filter['rating']) {
        $where .= ' AND rating >= ?';
        $params[] = $filter['rating'];
    }
    if ($filter['favorite']) {
        $where .= ' AND favorite = 1';
    }
    if ($filter['date'] !== '') {
        $where .= ' AND date = ?';
        $params[] = $filter['date'];
    }
    $order = match ($filter['sort']) {
        'oldest' => 'date, id',
        'distance' => 'distance DESC, date DESC, id DESC',
        'rating' => 'rating DESC, date DESC, id DESC',
        default => 'date DESC, id DESC',
    };
    $total = (int) query($db, "SELECT count(*) FROM rides WHERE $where", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / $limit));
    $page = min($pages, max(1, $filter['page']));
    $offset = ($page - 1) * $limit;
    $rides = query($db, "SELECT * FROM rides WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset", $params)->fetchAll();
    return compact('rides', 'total', 'pages', 'page');
}
