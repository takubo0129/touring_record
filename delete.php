<?php
session_start();
require_once('db_connect.php');

// ログインチェック
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

$user_id = $_SESSION['user_id'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // ユーザー本人の記録のみ削除
    $sql = "DELETE FROM tour_records WHERE id = :id AND user_id = :user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
}

// 一覧へリダイレクト
header("Location: list.php");
exit();
?>
