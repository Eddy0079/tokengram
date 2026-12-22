<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$subId = (int)($_GET['submission'] ?? $_POST['submission_id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM submissions WHERE id=? AND user_id=?');
$st->execute([$subId, $user['id']]);
$sub = $st->fetch();
if (!$sub) flash_redirect('Submission not found.', 'index.php');
$rate = views_per_token();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $spend = max(1, (int)$_POST['tokens_spent']);
    $views = $spend * $rate;
    $pdo->beginTransaction();
    $upd = $pdo->prepare('UPDATE users SET tokens=tokens-? WHERE id=? AND tokens>=?');
    $upd->execute([$spend, $user['id'], $spend]);
    if ($upd->rowCount() === 0) { $pdo->rollBack(); flash_redirect('Not enough tokens.', 'buy.php'); }
    $pdo->prepare('UPDATE submissions SET tokens_spent=tokens_spent+?, views_promised=views_promised+? WHERE id=?')->execute([$spend,$views,$subId]);
    $pdo->prepare('INSERT INTO transactions (user_id,amount,type,description) VALUES (?,?,?,?)')->execute([$user['id'],-$spend,'boost','Extra views for submission #'.$subId]);
    $pdo->commit();
    flash_redirect('Added ' . $views . ' views for ' . $spend . ' tokens.', 'index.php');
}
header_html('Add views', $user);
echo '<div class="card"><h1>Add more views</h1><p>' . e($sub['url']) . '</p>';
echo '<p class="muted">Rate: 1 token = ' . $rate . ' views · Balance: 🪙 ' . (int)$user['tokens'] . '</p>';
echo '<form method="post">' . csrf_field() . '<input type="hidden" name="submission_id" value="' . $subId . '">';
echo '<label>Tokens to spend<input name="tokens_spent" type="number" min="1" max="' . max(1,(int)$user['tokens']) . '" value="10" required></label><button>Add views</button></form></div>';
footer_html();
