<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();

// Actions: like / comment / follow
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'like') {
        $pid = (int)$_POST['post_id'];
        $st = $pdo->prepare('SELECT COUNT(*) FROM likes WHERE post_id=? AND user_id=?');
        $st->execute([$pid, $user['id']]);
        if ($st->fetchColumn()) { $pdo->prepare('DELETE FROM likes WHERE post_id=? AND user_id=?')->execute([$pid, $user['id']]); }
        else { $pdo->prepare('INSERT IGNORE INTO likes (post_id,user_id) VALUES (?,?)')->execute([$pid, $user['id']]); }
    } elseif ($action === 'comment') {
        $body = trim($_POST['body'] ?? '');
        if ($body !== '') $pdo->prepare('INSERT INTO comments (post_id,user_id,body) VALUES (?,?,?)')->execute([(int)$_POST['post_id'], $user['id'], mb_substr($body, 0, 500)]);
    } elseif ($action === 'follow') {
        $target = (int)$_POST['user_id'];
        if ($target !== (int)$user['id']) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id=? AND following_id=?');
            $st->execute([$user['id'], $target]);
            if ($st->fetchColumn()) $pdo->prepare('DELETE FROM follows WHERE follower_id=? AND following_id=?')->execute([$user['id'], $target]);
            else $pdo->prepare('INSERT IGNORE INTO follows (follower_id,following_id) VALUES (?,?)')->execute([$user['id'], $target]);
        }
    }
    header('Location: index.php'); exit;
}

header_html('Feed', $user);
echo '<div class="card"><h2>New post</h2><form method="post" action="post_create.php" enctype="multipart/form-data">' . csrf_field();
echo '<label>Photo<input type="file" name="image" accept="image/*" required></label>';
echo '<label>Caption<input name="caption" maxlength="500"></label><button>Post</button></form></div>';

$st = $pdo->prepare(
 'SELECT p.*, u.username, u.avatar,
   (SELECT COUNT(*) FROM likes WHERE post_id=p.id) AS like_count,
   (SELECT COUNT(*) FROM likes WHERE post_id=p.id AND user_id=?) AS liked,
   (SELECT COUNT(*) FROM follows WHERE follower_id=? AND following_id=p.user_id) AS following
  FROM posts p JOIN users u ON u.id=p.user_id
  ORDER BY (p.boost_remaining > 0) DESC, p.created_at DESC LIMIT 50');
$st->execute([$user['id'], $user['id']]);
$posts = $st->fetchAll();

$_SESSION['viewed'] = $_SESSION['viewed'] ?? [];
foreach ($posts as $p) {
    // Count a view once per session for other people's posts; consume boost.
    if ((int)$p['user_id'] !== (int)$user['id'] && empty($_SESSION['viewed'][$p['id']])) {
        $_SESSION['viewed'][$p['id']] = 1;
        $pdo->prepare('UPDATE posts SET views = views + 1, boost_remaining = GREATEST(boost_remaining - 1, 0) WHERE id=?')->execute([$p['id']]);
        $p['views']++;
    }
    echo '<article class="card post">';
    echo '<div class="post-head"><img class="avatar" src="' . e(avatar_url($p)) . '" alt="">';
    echo '<a href="profile.php?u=' . e($p['username']) . '"><strong>' . e($p['username']) . '</strong></a>';
    if ($p['boost_remaining'] > 0) echo ' <span class="badge">Boosted</span>';
    if ((int)$p['user_id'] !== (int)$user['id']) {
        echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="follow"><input type="hidden" name="user_id" value="' . (int)$p['user_id'] . '"><button class="small">' . ($p['following'] ? 'Unfollow' : 'Follow') . '</button></form>';
    }
    echo '</div>';
    echo '<img class="post-img" src="' . e($p['image']) . '" alt="">';
    echo '<p>' . e($p['caption']) . '</p><p class="muted">👁 ' . (int)$p['views'] . ' views · ❤ ' . (int)$p['like_count'] . ' likes</p>';
    echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="like"><input type="hidden" name="post_id" value="' . (int)$p['id'] . '"><button class="small">' . ($p['liked'] ? '❤ Liked' : '🤍 Like') . '</button></form>';
    if ((int)$p['user_id'] === (int)$user['id']) echo ' <a class="btn small" href="boost.php?post=' . (int)$p['id'] . '">Boost with tokens</a>';
    $cs = $pdo->prepare('SELECT c.body, u.username FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.created_at ASC LIMIT 20');
    $cs->execute([$p['id']]);
    foreach ($cs->fetchAll() as $c) echo '<p class="comment"><strong>' . e($c['username']) . '</strong> ' . e($c['body']) . '</p>';
    echo '<form method="post" class="comment-form">' . csrf_field() . '<input type="hidden" name="action" value="comment"><input type="hidden" name="post_id" value="' . (int)$p['id'] . '"><input name="body" placeholder="Add a comment…" maxlength="500" required><button class="small">Comment</button></form>';
    echo '</article>';
}
if (!$posts) echo '<p class="card">No posts yet. Post the first photo!</p>';
footer_html();
