<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$username = $_GET['u'] ?? $user['username'];
$st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
$st->execute([$username]);
$profile = $st->fetch();
if (!$profile) { header_html('Not found', $user); echo '<p class="card">User not found.</p>'; footer_html(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'follow' && (int)$profile['id'] !== (int)$user['id']) {
        $q = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id=? AND following_id=?');
        $q->execute([$user['id'], $profile['id']]);
        if ($q->fetchColumn()) $pdo->prepare('DELETE FROM follows WHERE follower_id=? AND following_id=?')->execute([$user['id'], $profile['id']]);
        else $pdo->prepare('INSERT IGNORE INTO follows (follower_id,following_id) VALUES (?,?)')->execute([$user['id'], $profile['id']]);
    }
    header('Location: profile.php?u=' . urlencode($profile['username'])); exit;
}
$counts = $pdo->prepare('SELECT (SELECT COUNT(*) FROM posts WHERE user_id=?) posts, (SELECT COUNT(*) FROM follows WHERE following_id=?) followers, (SELECT COUNT(*) FROM follows WHERE follower_id=?) following, (SELECT COUNT(*) FROM follows WHERE follower_id=? AND following_id=?) is_following');
$counts->execute([$profile['id'], $profile['id'], $profile['id'], $user['id'], $profile['id']]);
$c = $counts->fetch();

header_html($profile['username'], $user);
echo '<div class="card profile-head"><img class="avatar big" src="' . e(avatar_url($profile)) . '" alt="">';
echo '<h1>' . e($profile['username']) . '</h1><p>' . e($profile['bio']) . '</p>';
echo '<p class="muted">' . (int)$c['posts'] . ' posts · ' . (int)$c['followers'] . ' followers · ' . (int)$c['following'] . ' following</p>';
if ((int)$profile['id'] === (int)$user['id']) echo '<a class="btn" href="edit_profile.php">Edit profile</a>';
else echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="follow"><button>' . ($c['is_following'] ? 'Unfollow' : 'Follow') . '</button></form>';
echo '</div><div class="grid">';
$st = $pdo->prepare('SELECT * FROM posts WHERE user_id=? ORDER BY created_at DESC');
$st->execute([$profile['id']]);
foreach ($st->fetchAll() as $p) {
    echo '<figure><img src="' . e($p['image']) . '" alt=""><figcaption>👁 ' . (int)$p['views'] . ($p['boost_remaining'] > 0 ? ' · Boosted' : '') . '</figcaption></figure>';
}
echo '</div>';
footer_html();
