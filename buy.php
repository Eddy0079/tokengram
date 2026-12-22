<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$upi = trim(setting('upi_id', ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pkgId = (int)$_POST['package_id'];
    $utr = strtoupper(trim($_POST['utr'] ?? ''));
    $st = $pdo->prepare('SELECT * FROM token_packages WHERE id=? AND active=1');
    $st->execute([$pkgId]);
    $pkg = $st->fetch();
    if (!$pkg) flash_redirect('Package not found.', 'buy.php');
    if (!preg_match('/^[A-Za-z0-9]{6,40}$/', $utr)) flash_redirect('Enter a valid payment reference / UTR (6-40 letters/numbers).', 'buy.php');
    try {
        $pdo->prepare('INSERT INTO purchases (user_id, package_id, tokens, price_inr, utr) VALUES (?,?,?,?,?)')
            ->execute([$user['id'], $pkgId, (int)$pkg['tokens'], (int)$pkg['price_inr'], $utr]);
    } catch (PDOException $ex) {
        flash_redirect('This UTR was already submitted. Duplicate UTR is not allowed.', 'buy.php');
    }
    flash_redirect('Purchase request submitted! Status: Pending. Tokens are credited after admin approval.', 'buy.php');
}

header_html('Buy tokens', $user);
echo '<div class="card"><h1>Buy tokens</h1><p>Balance: <strong>🪙 ' . (int)$user['tokens'] . '</strong></p>';
if ($upi !== '') echo '<p>Pay by UPI to: <strong>' . e($upi) . '</strong></p><p class="muted">Pay the package amount, then enter your payment reference / UTR below. Admin approves and tokens are credited.</p>';
else echo '<p class="error">UPI ID is not set yet. Admin must set it in the admin panel.</p>';
foreach ($pdo->query('SELECT * FROM token_packages WHERE active=1 ORDER BY price_inr ASC')->fetchAll() as $p) {
    echo '<div class="card"><strong>' . (int)$p['tokens'] . ' tokens — ₹' . (int)$p['price_inr'] . '</strong>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="package_id" value="' . (int)$p['id'] . '">';
    echo '<label>Payment reference / UTR<input name="utr" required maxlength="40" placeholder="UTR after UPI payment"></label>';
    echo '<button>I paid ₹' . (int)$p['price_inr'] . ' — submit UTR</button></form></div>';
}
echo '</div><div class="card"><h2>My purchases</h2>';
$st = $pdo->prepare('SELECT * FROM purchases WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$st->execute([$user['id']]);
$rows = $st->fetchAll();
if (!$rows) echo '<p class="muted">No purchases yet.</p>';
foreach ($rows as $r) {
    echo '<p>' . status_badge($r['status']) . ' ' . (int)$r['tokens'] . ' tokens · ₹' . (int)$r['price_inr'] . ' · UTR ' . e($r['utr']) . ' <span class="muted">' . e($r['created_at']) . '</span></p>';
}
echo '</div>';
footer_html();
