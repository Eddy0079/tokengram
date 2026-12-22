<?php
require __DIR__ . '/inc/functions.php';
if (current_user()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = trim($_POST['identifier'] ?? '');
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
    $st->execute([$id, $id]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        header('Location: index.php'); exit;
    }
    $error = 'Wrong username/email or password.';
}
header_html('Login');
echo '<div class="card"><h1>Login</h1>';
if ($error) echo '<p class="error">' . e($error) . '</p>';
echo '<form method="post">' . csrf_field();
echo '<label>Username or email<input name="identifier" required></label>';
echo '<label>Password<input name="password" type="password" required></label>';
echo '<button>Login</button></form><p>New here? <a href="signup.php">Sign up</a></p></div>';
footer_html();
