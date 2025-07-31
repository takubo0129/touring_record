<?php
session_start();
require_once('db_connect.php');

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? '';
    $password = $_POST["password"] ?? '';

    if (empty($email) || empty($password)) {
        // エラー時はログイン画面にエラーメッセージ付きで戻す
        header("Location: login.html?error=" . urlencode("メールアドレスとパスワードを入力してください。"));
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {
        // ログイン成功：セッションセット
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["nickname"] = $user["nickname"];
        header("Location: dashboard.php");
        exit;
    } else {
        // ログイン失敗時もエラーメッセージ付きで戻す
        header("Location: login.html?error=" . urlencode("メールアドレスまたはパスワードが間違っています。"));
        exit;
    }
} else {
    header("Location: login.html");
    exit;
}
?>