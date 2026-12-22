<?php
require __DIR__ . '/inc/functions.php';
if (current_user()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) $error = 'Username: 3-30 letters, numbers, _ or .';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Invalid email.';
    elseif (strlen($pass) < 8) $error = 'Password must be at least 8 characters.';
    else {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $isAdmin = ($count === 0 || ($CONFIG['admin_username'] !== '' && $username === $CONFIG['admin_username'])) ? 1 : 0;
        try {
            $st = $pdo->prepare('INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, ?)');
            $st->execute([$username, $email, password_hash($pass, PASSWORD_DEFAULT), $isAdmin]);
            $id = (int)$pdo->lastInsertId();
            $bonus = (int)setting('welcome_bonus', 50);
            if ($bonus > 0) add_tokens($id, $bonus, 'welcome', 'Welcome bonus');
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            flash_redirect('Welcome to TokenGram!', 'index.php');
        } catch (PDOException $ex) { $error = 'Username or email already taken.'; }
    }
}
header_html('Sign up');
echo '<div class="card"><h1>Sign up</h1>';
if ($error) echo '<p class="error">' . e($error) . '</p>';
echo '<form method="post">' . csrf_field();
echo '<label>Username<input name="username" required maxlength="30"></label>';
echo '<label>Email<input name="email" type="email" required></label>';
echo '<label>Password<input name="password" type="password" required minlength="8"></label>';
echo '<button>Create account</button></form><p>Already have an account? <a href="login.php">Login</a></p></div>';
footer_html();
