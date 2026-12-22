<?php
declare(strict_types=1);

function currentUser(PDO $db): array
{
    $user = query($db, 'SELECT * FROM users WHERE id = ? AND (demo_until IS NULL OR demo_until >= ?)',
        [$_SESSION['user'] ?? 0, time()])->fetch();
    if (!$user) {
        $_SESSION['user'] = createDemo($db);
        $user = query($db, 'SELECT * FROM users WHERE id = ?', [$_SESSION['user']])->fetch();
    }
    return $user;
}

function switchAccount(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION = ['user' => $userId];
}

function login(PDO $db, array $input): int
{
    $email = value($input, 'email');
    $key = hash('sha256', strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    query($db, 'DELETE FROM login_failures WHERE expires <= ?', [time()]);
    if (query($db, 'SELECT attempts FROM login_failures WHERE id = ?', [$key])->fetchColumn() >= 8) {
        throw new DomainException('ログインの試行回数が多すぎます。10分後に再度お試しください。');
    }
    $user = query($db, 'SELECT id, password FROM users WHERE email = ? AND demo_until IS NULL', [$email])->fetch();
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    if (!$user || !password_verify($password, $user['password'])) {
        query($db, 'INSERT INTO login_failures VALUES (?, 1, ?) ON CONFLICT(id) DO UPDATE SET attempts = attempts + 1',
            [$key, time() + 600]);
        throw new DomainException('メールアドレスまたはパスワードが違います。');
    }
    query($db, 'DELETE FROM login_failures WHERE id = ?', [$key]);
    return (int) $user['id'];
}

function signup(PDO $db, array $input, int $demoId): int
{
    $email = value($input, 'email');
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    $name = value($input, 'nickname');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || $name === '' || mb_strlen($name) > 40) {
        throw new DomainException('メールアドレスとニックネームを確認してください。');
    }
    if (mb_strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('パスワードは10文字以上、72バイト以内で入力してください。');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    return transaction($db, function () use ($db, $name, $email, $hash, $input, $demoId) {
        $created = query($db, 'INSERT INTO users (email, password, nickname) VALUES (?, ?, ?) ON CONFLICT(email) DO NOTHING',
            [$email, $hash, $name]);
        if (!$created->rowCount()) {
            throw new DomainException('登録できませんでした。登録済みの場合はログインしてください。');
        }
        $id = (int) $db->lastInsertId();
        if (isset($input['transfer'])) {
            query($db, 'UPDATE rides SET user_id = ? WHERE user_id = ? AND sample = 0', [$id, $demoId]);
        }
        return $id;
    });
}

function updateProfile(PDO $db, int $id, array $input): void
{
    $values = [];
    foreach (['nickname' => 40, 'bike_name' => 80, 'location_prefecture' => 30, 'bike_history' => 1000] as $key => $limit) {
        $values[] = $text = value($input, $key);
        if (mb_strlen($text) > $limit || ($key === 'nickname' && $text === '')) {
            throw new DomainException('ニックネームやプロフィールの文字数を確認してください。');
        }
    }
    $age = value($input, 'age');
    $gender = value($input, 'gender');
    if (($age !== '' && !filter_var($age, FILTER_VALIDATE_INT, ['options' => ['min_range'=>1,'max_range'=>120]]))
        || !in_array($gender, ['未回答','男性','女性','その他'], true)) {
        throw new DomainException('年齢と性別の入力を確認してください。');
    }
    query($db, 'UPDATE users SET nickname=?, bike_name=?, location_prefecture=?, bike_history=?, age=?, gender=?,
        updated_at=CURRENT_TIMESTAMP WHERE id=?', [...$values, $age ?: null, $gender, $id]);
}
