<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$q = trim($_GET['q'] ?? '');
header_html('Search', $user);
echo '<div class="card"><h1>Search users</h1><form method="get"><input name="q" value="' . e($q) . '" placeholder="Username…"><button>Search</button></form></div>';
if ($q !== '') {
    $st = $pdo->prepare('SELECT username, avatar, bio FROM users WHERE username LIKE ? ORDER BY username LIMIT 50');
    $st->execute(['%' . $q . '%']);
    foreach ($st->fetchAll() as $r) {
        echo '<div class="card user-row"><img class="avatar" src="' . e(avatar_url($r)) . '" alt=""><a href="profile.php?u=' . e($r['username']) . '"><strong>' . e($r['username']) . '</strong></a><span class="muted">' . e($r['bio']) . '</span></div>';
    }
}
footer_html();
