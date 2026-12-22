<?php
declare(strict_types=1);

function handlePost(PDO $db, array $user, string $page, array $input): never
{
    $uid = (int) $user['id'];
    $id = (int) value($input, 'id');
    $action = value($input, 'action');
    $demo = $user['demo_until'] !== null;
    if (in_array($action, ['save','delete','publish','revoke'], true) && $id !== (int) value($_GET, 'id')) {
        throw new OutOfBoundsException();
    }
    if (in_array($action, ['login', 'signup'], true) && $demo && $page === $action) {
        $newId = $action === 'login' ? login($db, $input) : signup($db, $input, $uid);
        query($db, 'DELETE FROM users WHERE id = ? AND demo_until IS NOT NULL', [$uid]);
        switchAccount($newId);
        redirect('./', $action === 'login' ? 'ログインしました' : '登録しました。旅の記録を始めましょう！');
    }
    if ($action === 'logout') {
        if ($demo) {
            query($db, 'DELETE FROM users WHERE id = ? AND demo_until IS NOT NULL', [$uid]);
        }
        switchAccount(0);
        redirect($demo ? './' : '?p=login', $demo ? 'デモをリセットしました' : 'ログアウトしました');
    }
    if ($action === 'profile' && !$demo && $page === 'profile') {
        updateProfile($db, $uid, $input);
        redirect('?p=profile', 'プロフィールを更新しました');
    }
    if ($action === 'favorite') {
        $updated = query($db, 'UPDATE rides SET favorite = 1 - favorite WHERE user_id = ? AND id = ?', [$uid, $id]);
        if (!$updated->rowCount()) {
            throw new OutOfBoundsException();
        }
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            header('Content-Type: application/json');
            echo json_encode(['favorite' => (bool) ownRide($db, $uid, $id)['favorite']]);
            exit;
        }
        redirect('?p=rides');
    }
    if (in_array($action, ['publish', 'revoke'], true) && $page === 'share') {
        ownRide($db, $uid, $id);
        if ($action === 'publish') {
            publishRoute($db, $uid, $id, $input);
            redirect('?p=share&id='.$id, '共有リンクを作成しました');
        }
        revokeShare($db, $uid, $id);
        redirect('?p=share&id='.$id, '共有リンクを無効にしました');
    }
    if ($action === 'delete' && $page === 'ride') {
        $plan = ownRide($db, $uid, $id)['is_plan'];
        $deleted = query($db, 'DELETE FROM rides WHERE user_id = ? AND id = ?', [$uid, $id]);
        if (!$deleted->rowCount()) {
            throw new OutOfBoundsException();
        }
        redirect($plan ? '?p=plans' : '?p=rides', $plan ? 'コースを削除しました' : '記録を削除しました');
    }
    if ($action === 'save' && $page === 'form') {
        $existing = $id ? ownRide($db, $uid, $id) : null;
        $fields = rideFields($input, $existing);
        $shared = $id && shareFor($db, $uid, $id);
        $before = $fields['is_plan'] ? [] : stamps(summary($db, $uid));
        $id = saveRide($db, $uid, $fields, $id ?: null, uploadedPhoto($_FILES['photo'] ?? []));
        if ($shared && !shareFor($db, $uid, $id)) {
            redirect('?p=ride&id='.$id, '保存しました。以前の共有リンクは無効になりました');
        }
        if ($fields['is_plan']) {
            redirect('?p=ride&id='.$id, 'コースを保存しました');
        }
        $message = $existing ? '記録を更新しました' : '新しい旅を記録しました';
        foreach (stamps(summary($db, $uid)) as $key => $stamp) {
            if ($stamp['earned'] && !$before[$key]['earned']) {
                $message .= '　「' . $stamp['name'] . '」スタンプ獲得！';
                break;
            }
        }
        redirect('?p=ride&id=' . $id, $message);
    }
    throw new OutOfBoundsException();
}
