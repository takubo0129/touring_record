<?php
declare(strict_types=1);

require_once __DIR__ . '/routes.php';

const COVERS = [
    'izu' => '高原', 'fuji' => '富士山', 'shonan' => '夕暮れ', 'hakone' => '紅葉',
    'city' => '夜景', 'cape' => '海辺', 'fields' => '草原',
];

function costOptions(): array
{
    $costs = ['' => '未記録', '1000未満' => '1,000円未満'];
    for ($from = 1000; $from < 50000; $from = $to) {
        $to = $from + ($from < 10000 ? 1000 : 10000);
        $costs["$from-$to"] = number_format($from) . '〜' . number_format($to) . '円';
    }
    return $costs + ['50000以上' => '50,000円以上'];
}

function value(array $source, string $key, string $default = ''): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : $default;
}

function validDate(string $date): bool
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
        && checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) $date);
}

function duration(?string $start, ?string $end): ?int
{
    if (!$start || !$end) {
        return null;
    }
    $minutes = fn($time) => (int) $time * 60 + (int) substr($time, 3, 2);
    return ($minutes($end) - $minutes($start) + 1440) % 1440;
}

function pointsJson(string $json): string
{
    $points = json_decode($json, true, 4);
    if (!is_array($points) || !array_is_list($points) || count($points) > 25) {
        throw new DomainException('地図のピンは25地点まで登録できます。');
    }
    foreach ($points as $point) {
        if (!is_array($point) || count($point) !== 2 || !is_numeric($point[0] ?? null)
            || !is_numeric($point[1] ?? null) || abs($point[0]) > 90 || abs($point[1]) > 180) {
            throw new DomainException('地図のピンを確認してください。');
        }
    }
    return json_encode(array_map(fn($p) => [round((float) $p[0], 6), round((float) $p[1], 6)], $points));
}

function rideFields(array $input, ?array $existing): array
{
    $ride = [];
    foreach (['title' => 80, 'departure' => 100, 'destination' => 100, 'note' => 4000] as $key => $limit) {
        $ride[$key] = value($input, $key);
        if (!mb_check_encoding($ride[$key], 'UTF-8') || mb_strlen($ride[$key]) > $limit) {
            throw new DomainException("入力内容が長すぎます。上限は{$limit}文字です。");
        }
    }
    $plan = $existing ? (bool) $existing['is_plan'] : value($input, 'plan') === '1';
    $ride['is_plan'] = (int) $plan;
    $ride['date'] = $plan ? ($existing['date'] ?? date('Y-m-d')) : value($input, 'date');
    if ($existing && needsRouteReview($existing) && value($input, 'review') !== '1') {
        throw new DomainException('以前のコース原文と経由地を照合してください。');
    }
    $route = submittedRoute($input);
    validateRoute($route);
    if (!$existing || $existing['itinerary'] !== null || itinerary($existing) !== $route || needsRouteReview($existing)) {
        $ride['itinerary'] = routeJson($route);
    }
    if ($plan) {
        $input = array_intersect_key($input, ['cover'=>true]);
    }
    if (!validDate($ride['date']) || $ride['departure'] === '' || $ride['destination'] === '') {
        throw new DomainException('日付、出発地、目的地を入力してください。');
    }
    foreach (['start_time', 'return_time'] as $key) {
        $time = value($input, $key);
        if ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time)) {
            throw new DomainException('時刻を確認してください。');
        }
        $ride[$key] = $time ?: null;
    }
    $ride['minutes'] = duration($ride['start_time'], $ride['return_time']);
    $distance = mb_convert_kana(value($input, 'distance'), 'n');
    if ($distance !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $distance)) {
        throw new DomainException('走行距離は0〜999999.99 kmで入力してください。');
    }
    $ride['distance'] = $distance === '' ? null : (float) $distance;
    $rating = value($input, 'rating');
    if ($rating !== '' && !in_array($rating, ['1','2','3','4','5'], true)) {
        throw new DomainException('満足度は1〜5で選んでください。');
    }
    $ride['rating'] = $rating ?: null;
    $ride['cost'] = value($input, 'cost');
    if (!isset(costOptions()[$ride['cost']]) && $ride['cost'] !== ($existing['cost'] ?? null)) {
        throw new DomainException('費用を選び直してください。');
    }
    $ride['points'] = pointsJson(value($input, 'points', '[]'));
    $ride['cover'] = value($input, 'cover', 'fields');
    if (!isset(COVERS[$ride['cover']]) && !($ride['cover'] === 'photo' && ($existing['cover'] ?? '') === 'photo')) {
        throw new DomainException('表紙を選んでください。');
    }
    return $ride;
}

function stamps(array $stats): array
{
    $goals = [
        ['はじめの一歩', '初めての記録', 'trips', 1, 'flag', 'FIRST RIDE', 'green'],
        ['朝焼けハンター', '朝6時より前に出発', 'dawn', 1, 'sunrise', 'EARLY BIRD', 'orange'],
        ['峠を越えて', '1回で200 km走行', 'longest', 200, 'mountain', 'LONG RIDE', 'blue'],
        ['夜の散歩道', '18時以降に出発', 'night', 1, 'moon', 'NIGHT RUN', 'indigo'],
        ['千キロの旅人', '累計1,000 km走行', 'km', 1000, 'motorbike', '1000 KM', 'green'],
        ['最高の休日', '星5つの旅を5回', 'perfect', 5, 'star', 'FIVE STARS', 'orange'],
        ['旅の常連', '20回の旅を記録', 'trips', 20, 'compass', '20 TRIPS', 'blue'],
        ['道の探検家', '異なる目的地を25か所記録', 'places', 25, 'map', 'EXPLORER', 'green'],
        ['季節を追って', '12の異なる年月に記録', 'months', 12, 'tree-pine', '12 MONTHS', 'indigo'],
        ['道は続く', '累計5,000 km走行', 'km', 5000, 'route', '5000 KM', 'orange'],
    ];
    $results = [];
    foreach ($goals as [$name, $hint, $field, $target, $icon, $label, $color]) {
        $current = min($target, $stats[$field]);
        $earned = $current >= $target;
        $results[] = compact('name','hint','target','current','earned','icon','label','color');
    }
    return $results;
}
