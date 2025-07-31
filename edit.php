<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

$user_id = $_SESSION['user_id'];

// ID指定チェック
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    exit('不正なアクセスです。');
}

// データ取得（自分の記録のみ取得可能）
$sql = "SELECT * FROM tour_records WHERE id = :id AND user_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$tour = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tour) {
    exit('データが見つかりません。');
}

// 更新処理
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $date = $_POST['date'] ?? '';
    $departure = $_POST['departure'] ?? '';
    $destination = $_POST['destination'] ?? '';
    $distance = $_POST['distance'] ?? null;
    $start_time = $_POST['start_time'] ?? null;
    $return_time = $_POST['return_time'] ?? null;
    $cost = $_POST['cost'] ?? '';
    $route = $_POST['route'] ?? '';
    $rating = $_POST['rating'] ?? null;
    $note = $_POST['note'] ?? '';

    $sql = "UPDATE tour_records SET date=:date, departure=:departure, destination=:destination, distance=:distance, start_time=:start_time, return_time=:return_time, cost=:cost, route=:route, rating=:rating, note=:note WHERE id=:id AND user_id=:user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':date', $date);
    $stmt->bindValue(':departure', $departure);
    $stmt->bindValue(':destination', $destination);
    $stmt->bindValue(':distance', $distance);
    $stmt->bindValue(':start_time', $start_time);
    $stmt->bindValue(':return_time', $return_time);
    $stmt->bindValue(':cost', $cost);
    $stmt->bindValue(':route', $route);
    $stmt->bindValue(':rating', $rating);
    $stmt->bindValue(':note', $note);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

    $stmt->execute();
    header("Location: list.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>記録編集</title>
    <style>
        body { font-family: sans-serif; background: #f2f2f2; padding: 32px;}
        form { background: #fff; padding: 2rem; border-radius: 8px; max-width: 520px; margin: auto; }
        h2 { text-align: center; }
        label { display: block; margin-top: 1rem; font-weight: bold; }
        input, textarea, select { width: 100%; padding: 0.5rem; margin-top: 0.5rem; border-radius: 4px; border: 1px solid #ccc; }
        button { background: #2e7d32; color: #fff; border: none; padding: 0.75rem; width: 100%; font-size: 1rem; margin-top: 1.5rem; border-radius: 4px; cursor: pointer;}
        button:hover { background: #1b5e20;}
    </style>
</head>
<body>
    <form action="" method="post">
        <h2>記録を編集</h2>
        <label>日付
            <input type="date" name="date" value="<?= htmlspecialchars($tour['date']) ?>" required>
        </label>
        <label>出発地
            <input type="text" name="departure" value="<?= htmlspecialchars($tour['departure']) ?>" required>
        </label>
        <label>目的地
            <input type="text" name="destination" value="<?= htmlspecialchars($tour['destination']) ?>" required>
        </label>
        <label>総距離 (km)
            <input type="number" name="distance" value="<?= htmlspecialchars($tour['distance']) ?>" step="0.1">
        </label>
        <label>出発時刻
            <input type="time" name="start_time" value="<?= htmlspecialchars($tour['start_time']) ?>">
        </label>
        <label>帰宅時刻
            <input type="time" name="return_time" value="<?= htmlspecialchars($tour['return_time']) ?>">
        </label>
        <label>費用
            <select name="cost" required>
                <?php
                $cost_options = [
                    '1000未満'=>'1000円未満','1000-2000'=>'1000〜2000円','2000-3000'=>'2000〜3000円',
                    '3000-4000'=>'3000〜4000円','4000-5000'=>'4000〜5000円','5000-6000'=>'5000〜6000円',
                    '6000-7000'=>'6000〜7000円','7000-8000'=>'7000〜8000円','8000-9000'=>'8000〜9000円',
                    '9000-10000'=>'9000〜10000円','10000-20000'=>'10000〜20000円','20000-30000'=>'20000〜30000円',
                    '30000-40000'=>'30000〜40000円','40000-50000'=>'40000〜50000円','50000以上'=>'50000円以上'
                ];
                foreach ($cost_options as $value => $label) {
                    $selected = ($tour['cost'] === $value || $tour['cost'] === $label) ? 'selected' : '';
                    echo "<option value='$value' $selected>$label</option>";
                }
                ?>
            </select>
        </label>
        <label>コース
            <textarea name="route" rows="2"><?= htmlspecialchars($tour['route']) ?></textarea>
        </label>
        <label>満足度
            <select name="rating">
                <option value="5" <?= $tour['rating']==5?'selected':''; ?>>★★★★★（最高）</option>
                <option value="4" <?= $tour['rating']==4?'selected':''; ?>>★★★★☆</option>
                <option value="3" <?= $tour['rating']==3?'selected':''; ?>>★★★☆☆</option>
                <option value="2" <?= $tour['rating']==2?'selected':''; ?>>★★☆☆☆</option>
                <option value="1" <?= $tour['rating']==1?'selected':''; ?>>★☆☆☆☆</option>
            </select>
        </label>
        <label>備考
            <textarea name="note" rows="2"><?= htmlspecialchars($tour['note']) ?></textarea>
        </label>
        <button type="submit">保存する</button>
    </form>
    <p style="text-align:center;"><a href="list.php">一覧に戻る</a></p>
</body>
</html>
