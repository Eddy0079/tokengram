<?php
require __DIR__ . '/db.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Invalid CSRF token.');
}
function current_user() {
    global $pdo;
    if (empty($_SESSION['user_id'])) return null;
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}
function require_login() {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function is_admin($u) {
    global $CONFIG;
    return $u && (!empty($u['is_admin']) || ($CONFIG['admin_username'] !== '' && $u['username'] === $CONFIG['admin_username']));
}
function setting($key, $default) {
    global $pdo;
    $st = $pdo->prepare('SELECT value FROM settings WHERE name = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : $v;
}
function set_setting($key, $value) {
    global $pdo;
    $st = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    $st->execute([$key, (string)$value]);
}
function add_tokens($userId, $amount, $type, $desc) {
    global $pdo;
    $st = $pdo->prepare('UPDATE users SET tokens = tokens + ? WHERE id = ?');
    $st->execute([$amount, $userId]);
    $st = $pdo->prepare('INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, ?, ?)');
    $st->execute([$userId, $amount, $type, $desc]);
}
function handle_upload($field, $subdir) {
    global $CONFIG;
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $f = $_FILES[$field];
    if ($f['size'] > $CONFIG['max_upload_bytes']) die('File too large (max 5 MB).');
    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) die('Only JPG, PNG, GIF or WebP images allowed.');
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];
    $dest = __DIR__ . '/../uploads/' . $subdir . '/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) die('Upload failed.');
    return 'uploads/' . $subdir . '/' . $name;
}
function avatar_url($u) { return !empty($u['avatar']) ? $u['avatar'] : 'assets/default-avatar.svg'; }
function header_html($title, $user = null) {
    global $CONFIG;
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . e($CONFIG['site_name']) . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header class="top"><a class="logo" href="index.php">' . e($CONFIG['site_name']) . '</a>';
    if ($user) {
        echo '<nav><a href="index.php">Feed</a><a href="search.php">Search</a><a href="earn_ads.php">Earn</a><a href="tasks.php">Tasks</a><a href="wallet.php">🪙 ' . (int)$user['tokens'] . '</a><a href="profile.php?u=' . e($user['username']) . '">Profile</a>';
        if (is_admin($user)) echo '<a href="admin.php">Admin</a>';
        echo '<a href="logout.php">Logout</a></nav>';
    }
    echo '</header><main>';
    if (!empty($_SESSION['flash'])) { echo '<p class="flash">' . e($_SESSION['flash']) . '</p>'; unset($_SESSION['flash']); }
}
function footer_html() { echo '</main><footer>TokenGram — tokens are for use inside this site only.</footer></body></html>'; }
function flash_redirect($msg, $url) { $_SESSION['flash'] = $msg; header('Location: ' . $url); exit; }
