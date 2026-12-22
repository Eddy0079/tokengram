<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
header_html('Wallet', $user);
echo '<div class="card"><h1>🪙 ' . (int)$user['tokens'] . ' tokens</h1>';
echo '<p><a class="btn" href="earn_ads.php">Watch ads to earn</a> <a class="btn" href="tasks.php">Do tasks</a></p>';
echo '<p class="muted">Tokens are used inside TokenGram (e.g. boosting your submitted URLs). They are not cash.</p></div>';
echo '<div class="card"><h2>History</h2><table><tr><th>Date</th><th>Amount</th><th>Type</th><th>Details</th></tr>';
$st = $pdo->prepare('SELECT * FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$st->execute([$user['id']]);
foreach ($st->fetchAll() as $t) {
    echo '<tr><td>' . e($t['created_at']) . '</td><td>' . ((int)$t['amount'] >= 0 ? '+' : '') . (int)$t['amount'] . '</td><td>' . e($t['type']) . '</td><td>' . e($t['description']) . '</td></tr>';
}
echo '</table></div>';
footer_html();
