<?php
declare(strict_types=1);

const MAX_VIAS = 25;
const AVOID = ['highways'=>'高速道路', 'tolls'=>'有料道路', 'ferries'=>'フェリー'];

function stop(string $name, string $placeId = ''): array
{
    return ['name' => trim($name), 'placeId' => $placeId];
}

function validStop(array $stop): bool
{
    $name = $stop['name'];
    return $name !== '' && mb_check_encoding($name, 'UTF-8') && mb_strlen($name) <= 100
        && !preg_match('/[|\x00-\x1f\x7f]/', $name)
        && preg_match('/^[a-zA-Z0-9_-]{0,255}$/D', $stop['placeId']);
}

// Pre-v2 rows retain the unmodified free text and hand-placed pins.
function itinerary(array $ride): array
{
    if (!empty($ride['itinerary'])) {
        return json_decode($ride['itinerary'], true, flags: JSON_THROW_ON_ERROR);
    }
    $via = [];
    if (trim($ride['route'] ?? '') !== '') {
        $names = preg_split('/\s*(?:→|->|\R)\s*/u', trim($ride['route']));
        if (count($names) <= MAX_VIAS && !in_array(false, array_map(fn($n) => validStop(stop($n)), $names), true)) {
            $via = array_map(fn($n) => stop($n), $names);
        }
    }
    return [
        'stops'=>[stop($ride['departure'] ?? ''), ...$via, stop($ride['destination'] ?? '')],
        'avoid'=>[],
    ];
}

function needsRouteReview(array $ride): bool
{
    return empty($ride['itinerary']) && trim($ride['route'] ?? '') !== ''
        && count(itinerary($ride)['stops']) === 2;
}

function submittedRoute(array $input): array
{
    $names = $input['via'] ?? [];
    $ids = $input['via_id'] ?? array_fill(0, is_array($names) ? count($names) : 0, '');
    $avoid = $input['avoid'] ?? [];
    if (!is_array($names) || !array_is_list($names) || count($names) > MAX_VIAS
        || !is_array($ids) || array_keys($ids) !== array_keys($names) || !is_array($avoid)
        || array_filter($avoid, fn($v) => !is_string($v) || !isset(AVOID[$v]))) {
        throw new DomainException('経由地は25か所までです。地点と回避設定を確認してください。');
    }
    foreach (['departure_id','destination_id'] as $field) {
        if (isset($input[$field]) && !is_string($input[$field])) {
            throw new DomainException('施設指定を確認してください。');
        }
    }
    $stops = [stop(value($input, 'departure'), value($input, 'departure_id'))];
    foreach ($names as $index=>$name) {
        if (!is_string($name) || !is_string($ids[$index])) {
            throw new DomainException('経由地の入力を確認してください。');
        }
        $stops[] = stop($name, $ids[$index]);
    }
    $stops[] = stop(value($input, 'destination'), value($input, 'destination_id'));
    return ['stops'=>$stops, 'avoid'=>array_values(array_intersect(array_keys(AVOID), $avoid))];
}

function validateRoute(array $route): void
{
    foreach ($route['stops'] as $item) {
        if (!validStop($item)) {
            throw new DomainException('各地点は100文字以内で入力してください。空の経由地や「|」は使えません。');
        }
    }
    mapSections($route);
}

function routeJson(array $route): string
{
    return json_encode($route, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

// Maps URLs require a matching Place ID for every intermediate when using waypoint_place_ids.
// Split mixed sets at the boundary to retain both unbound text and exact selections.
function mapsUrl(array $stops, array $avoid): ?string
{
    $first = array_shift($stops);
    $last = array_pop($stops);
    $query = ['api'=>1, 'origin'=>$first['name'], 'destination'=>$last['name'], 'travelmode'=>'driving'];
    if ($first['placeId'] !== '') {
        $query['origin_place_id'] = $first['placeId'];
    }
    if ($last['placeId'] !== '') {
        $query['destination_place_id'] = $last['placeId'];
    }
    if ($stops) {
        $query['waypoints'] = implode('|', array_column($stops, 'name'));
        $ids = array_filter(array_column($stops, 'placeId'), fn($id) => $id !== '');
        if ($ids && count($ids) !== count($stops)) {
            return null;
        }
        if ($ids) {
            $query['waypoint_place_ids'] = implode('|', $ids);
        }
    }
    if ($avoid) {
        $query['avoid'] = implode(',', $avoid);
    }
    $url = 'https://www.google.com/maps/dir/?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return strlen($url) <= 2048 ? $url : null;
}

function mapSections(array $route, int $maxVia = 3): array
{
    $stops = $route['stops'];
    $sections = [];
    $last = count($stops) - 1;
    for ($start = 0; $start < $last; $start = $end) {
        for ($end = min($last, $start + $maxVia + 1); $end > $start; --$end) {
            $url = mapsUrl(array_slice($stops, $start, $end - $start + 1), $route['avoid']);
            if ($url !== null) {
                $sections[] = ['url'=>$url, 'from'=>$stops[$start]['name'], 'to'=>$stops[$end]['name']];
                break;
            }
        }
        if ($start === $end) {
            throw new DomainException('Google マップのURL上限を超えました。地点名を短くしてください。');
        }
    }
    return $sections;
}
