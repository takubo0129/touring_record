<?php
session_start();
session_unset(); // セッション変数を全て削除
session_destroy(); // セッションID破棄

// ログインページに戻す
header('Location: login.html');
exit();
?>
