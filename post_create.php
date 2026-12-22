<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
csrf_check();
$path = handle_upload('image', 'posts');
if (!$path) flash_redirect('Please choose an image.', 'index.php');
$caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 500);
$pdo->prepare('INSERT INTO posts (user_id, image, caption) VALUES (?, ?, ?)')->execute([$user['id'], $path, $caption]);
flash_redirect('Posted!', 'index.php');
