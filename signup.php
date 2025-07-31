<?php
require_once('db_connect.php');

try {
  $stmt = $pdo->prepare("INSERT INTO users (
    email, password, nickname, gender, age, bike_history, bike_name, location_prefecture, created_at, updated_at
  ) VALUES (
    :email, :password, :nickname, :gender, :age, :bike_history, :bike_name, :location_prefecture, NOW(), NOW()
  )");

  $stmt->execute([
    ':email' => $_POST['email'],
    ':password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
    ':nickname' => $_POST['nickname'],
    ':gender' => $_POST['gender'],
    ':age' => $_POST['age'],
    ':bike_history' => $_POST['bike_history'],
    ':bike_name' => $_POST['bike_name'],
    ':location_prefecture' => $_POST['location_prefecture'],
  ]);

  header('Location: login.html');
  exit;
} catch (PDOException $e) {
  exit('DB登録エラー: ' . $e->getMessage());
}
