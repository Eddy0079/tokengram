<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$postId = (int)($_GET['post'] ?? $_POST['post_id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM posts WHERE id=? AND user_id=?');
$st->execute([$postId, $user['id']]);
$post = $st->fetch();
if (!$post) flash_redirect('Post not found (you can only boost your own posts).', 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tokens = (int)$_POST['package'];
    $packages = $CONFIG['boost_packages'];
    if (!isset($packages[$tokens])) flash_redirect('Invalid package.', 'boost.php?post=' . $postId);
    // Atomic spend: only succeeds if balance is enough.
    $upd = $pdo->prepare('UPDATE users SET tokens = tokens - ? WHERE id=? AND tokens >= ?');
    $upd->execute([$tokens, $user['id'], $tokens]);
    if ($upd->rowCount() === 0) flash_redirect('Not enough tokens. Earn more from ads/tasks.', 'earn_ads.php');
    $views = (int)$packages[$tokens];
    $pdo->prepare('UPDATE posts SET boost_remaining = boost_remaining + ? WHERE id=?')->execute([$views, $postId]);
    $pdo->prepare('INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, ?, ?)')->execute([$user['id'], -$tokens, 'boost', 'Boost post #' . $postId . ' (+' . $views . ' views)']);
    flash_redirect('Boosted! Your post is pinned at the top of the feed until ' . $views . ' people view it.', 'index.php');
}
header_html('Boost post', $user);
echo '<div class="card"><h1>Buy views (boost)</h1><img class="post-img" src="' . e($post['image']) . '" alt="">';
echo '<p>' . e($post['caption']) . '</p><p class="muted">👁 ' . (int)$post['views'] . ' views · boost remaining: ' . (int)$post['boost_remaining'] . ' · your balance: 🪙 ' . (int)$user['tokens'] . '</p>';
echo '<p class="muted">Boosted posts are pinned and labelled in the TokenGram feed. Views are real views inside this site only.</p>';
foreach ($CONFIG['boost_packages'] as $tokens => $views) {
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="post_id" value="' . $postId . '"><input type="hidden" name="package" value="' . (int)$tokens . '"><button ' . ((int)$user['tokens'] < $tokens ? 'disabled' : '') . '>' . (int)$views . ' views — ' . (int)$tokens . ' tokens</button></form>';
}
echo '</div>';
footer_html();
