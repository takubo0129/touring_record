<?php
declare(strict_types=1);

function uploadedPhoto(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new DomainException('写真は2 MB以内の画像を選んでください。');
    }
    $path = $file['tmp_name'];
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || $info[0] * $info[1] > 16000000 || max($info[0], $info[1]) > 9000) {
        throw new DomainException('JPEG・PNG・WebP形式で1,600万画素以内の写真を選んでください。');
    }
    $source = @imagecreatefromstring(file_get_contents($path));
    if (!$source) {
        throw new DomainException('画像を読み込めませんでした。別の写真を選んでください。');
    }
    $scale = min(1, 1600 / max($info[0], $info[1]));
    $result = imagescale($source, max(1, (int) ($info[0]*$scale)), max(1, (int) ($info[1]*$scale)));
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $rotation = [3=>180,6=>-90,8=>90][@exif_read_data($path)['Orientation'] ?? 1] ?? 0;
        if ($rotation) {
            $result = imagerotate($result, $rotation, 0);
        }
    }
    ob_start();
    imagewebp($result, null, 82);
    $bytes = ob_get_clean();
    if (!$bytes) {
        throw new DomainException('写真を変換できませんでした。');
    }
    return $bytes;
}

function saveRide(PDO $db, int $userId, array $fields, ?int $id, ?string $photo): int
{
    return transaction($db, function () use ($db, $userId, $fields, $id, $photo) {
        if ($photo !== null) {
            $fields['cover'] = 'photo';
        }
        $id = storeRide($db, $userId, $fields, $id);
        if ($photo !== null || $fields['cover'] !== 'photo') {
            query($db, 'DELETE FROM photos WHERE ride_id = ?', [$id]);
        }
        if ($photo !== null) {
            $insert = $db->prepare('INSERT INTO photos (ride_id, image) VALUES (?, ?)');
            $insert->bindValue(1, $id, PDO::PARAM_INT);
            $insert->bindValue(2, $photo, PDO::PARAM_LOB);
            $insert->execute();
        }
        return $id;
    });
}
