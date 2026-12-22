<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$rate = views_per_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $url = trim($_POST['url'] ?? '');
    $note = mb_substr(trim($_POST['note'] ?? ''), 0, 300);
    $spend = (int)($_POST['tokens_spent'] ?? 0);
    if (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL) || strlen($url) > 500) {
        flash_redirect('Please enter a valid URL starting with http:// or https://', 'index.php');
    }
    if ($spend < 1) flash_redirect('Choose at least 1 token to spend. Buy tokens or do tasks to earn.', 'index.php');
    $st = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id=? AND url=? AND status='pending'");
    $st->execute([$user['id'], $url]);
    if ($st->fetchColumn()) flash_redirect('You already submitted this URL — it is Pending.', 'index.php');
    $views = $spend * $rate;
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare('UPDATE users SET tokens = tokens - ? WHERE id=? AND tokens >= ?');
        $upd->execute([$spend, $user['id'], $spend]);
        if ($upd->rowCount() === 0) { $pdo->rollBack(); flash_redirect('Not enough tokens. Buy tokens or do tasks to earn more.', 'buy.php'); }
        $pdo->prepare('INSERT INTO submissions (user_id, url, note, tokens_spent, views_promised) VALUES (?,?,?,?,?)')
            ->execute([$user['id'], $url, $note, $spend, $views]);
        $pdo->prepare('INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, ?, ?)')
            ->execute([$user['id'], -$spend, 'submission', 'Submit URL (' . $views . ' views promised)']);
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
    notify_admin_submission($user['username'], $url, $note, $spend, $views);
    $_SESSION['last_submission_url'] = $url;
    flash_redirect('Submitted! Status: Pending. ' . $views . ' views promised for ' . $spend . ' tokens.', 'index.php');
}

header_html('Dashboard', $user);
echo '<div class="card"><h1>Hi, ' . e($user['username']) . '</h1>';
echo '<p>Token balance: <strong>🪙 ' . (int)$user['tokens'] . ' tokens</strong></p>';
echo '<p><a class="btn" href="buy.php">Buy tokens</a> <a class="btn" href="tasks.php">Do tasks to earn</a> <a class="btn" href="earn_ads.php">Watch ads</a> <a class="btn" href="wallet.php">Wallet</a></p></div>';

echo '<div class="card"><h2>Submit your URL</h2>';
echo '<p class="muted">Paste your Instagram post/reel link (or any URL), choose how many tokens to spend, and submit. It shows as <strong>Pending</strong> until the admin approves. Rate: <strong>1 token = ' . $rate . ' views</strong>.</p>';
echo '<form method="post">' . csrf_field();
echo '<label>URL<input name="url" type="url" placeholder="https://www.instagram.com/reel/…" required maxlength="500"></label>';
echo '<label>Note (optional)<input name="note" maxlength="300"></label>';
$bal = (int)$user['tokens'];
echo '<label>Tokens to spend (balance: ' . $bal . ')<input id="spendNum" name="tokens_spent" type="number" min="1" max="' . max(1,$bal) . '" value="' . min(10, max(1,$bal)) . '" required></label>';
echo '<input id="spendRange" type="range" min="1" max="' . max(1,$bal) . '" value="' . min(10, max(1,$bal)) . '">';
echo '<p><strong id="viewsOut"></strong></p>';
echo '<button ' . ($bal < 1 ? 'disabled' : '') . '>Submit URL</button></form>';
if ($bal < 1) echo '<p class="muted">You need tokens first — <a href="buy.php">buy tokens</a> or <a href="tasks.php">do tasks</a>.</p>';
echo '<script>var rate=' . $rate . ',n=document.getElementById("spendNum"),r=document.getElementById("spendRange"),o=document.getElementById("viewsOut");'
   . 'function upd(v){v=Math.max(1,parseInt(v)||1);n.value=v;r.value=v;o.textContent="You get "+(v*rate)+" views for "+v+" tokens";}'
   . 'n.addEventListener("input",function(){upd(n.value)});r.addEventListener("input",function(){upd(r.value)});upd(n.value);</script>';
if (!empty($_SESSION['last_submission_url'])) {
    $wa = admin_whatsapp_link($user['username'], $_SESSION['last_submission_url']);
    if ($wa !== '') {
        echo '<p><a class="btn whatsapp" target="_blank" rel="noopener" href="' . e($wa) . '">Notify admin on WhatsApp</a></p>';
    }
    unset($_SESSION['last_submission_url']);
}
echo '</div>';

echo '<div class="card"><h2>My submissions</h2>';
$st = $pdo->prepare('SELECT * FROM submissions WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$st->execute([$user['id']]);
$subs = $st->fetchAll();
if (!$subs) echo '<p class="muted">No submissions yet.</p>';
foreach ($subs as $s) {
    echo '<p>' . status_badge($s['status']) . ' <a target="_blank" rel="noopener" href="' . e($s['url']) . '">' . e($s['url']) . '</a>';
    echo '<br><span class="muted">' . (int)$s['tokens_spent'] . ' tokens spent · ' . (int)$s['views_promised'] . ' views promised · ' . e($s['created_at']) . '</span>';
    if (!empty($s['note'])) echo '<br><span class="muted">' . e($s['note']) . '</span>';
    echo '</p>';
}
echo '</div>';
footer_html();
