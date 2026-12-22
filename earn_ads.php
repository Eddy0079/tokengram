<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
$reward = (int)setting('ad_reward', 5);
$cap = (int)setting('ad_daily_cap', 20);
$cooldown = (int)setting('ad_cooldown_sec', 60);
$watchSeconds = 15;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'start') {
        $_SESSION['ad_started_at'] = time();
        header('Location: earn_ads.php?watching=1'); exit;
    }
    if (($_POST['action'] ?? '') === 'claim') {
        $started = $_SESSION['ad_started_at'] ?? 0;
        unset($_SESSION['ad_started_at']);
        if (time() - $started < $watchSeconds) flash_redirect('Please watch the full ad first.', 'earn_ads.php');
        $st = $pdo->prepare('SELECT COUNT(*) FROM ad_claims WHERE user_id=? AND DATE(claimed_at)=CURDATE()');
        $st->execute([$user['id']]);
        if ((int)$st->fetchColumn() >= $cap) flash_redirect('Daily ad limit reached. Come back tomorrow.', 'earn_ads.php');
        $st = $pdo->prepare('SELECT UNIX_TIMESTAMP(MAX(claimed_at)) FROM ad_claims WHERE user_id=?');
        $st->execute([$user['id']]);
        $last = (int)$st->fetchColumn();
        if ($last && time() - $last < $cooldown) flash_redirect('Wait ' . ($cooldown - (time() - $last)) . 's before the next ad.', 'earn_ads.php');
        $pdo->prepare('INSERT INTO ad_claims (user_id) VALUES (?)')->execute([$user['id']]);
        add_tokens($user['id'], $reward, 'ad', 'Watched an ad');
        flash_redirect('+' . $reward . ' tokens earned!', 'wallet.php');
    }
}
$st = $pdo->prepare('SELECT COUNT(*) FROM ad_claims WHERE user_id=? AND DATE(claimed_at)=CURDATE()');
$st->execute([$user['id']]);
$today = (int)$st->fetchColumn();

header_html('Watch ads & earn', $user);
echo '<div class="card"><h1>Watch ads &amp; earn</h1>';
echo '<p>Earn <strong>' . $reward . ' tokens</strong> per ad · ' . $today . '/' . $cap . ' today · ' . $cooldown . 's cooldown</p>';
echo '<div class="ad-slot">';
if (!empty($CONFIG['ad_network_code'])) echo $CONFIG['ad_network_code']; // Real ad network code from config.php
else echo '<p>📺 Ad placeholder<br><span class="muted">Put your Adsterra/ad-network code in config.php → ad_network_code</span></p>';
echo '</div>';
if (!empty($_GET['watching'])) {
    echo '<p id="timer">Watching… <span id="count">' . $watchSeconds . '</span>s</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="claim"><button id="claim" disabled>Claim ' . $reward . ' tokens</button></form>';
    echo '<script>var n=' . $watchSeconds . ';var i=setInterval(function(){n--;document.getElementById("count").textContent=Math.max(n,0);if(n<=0){clearInterval(i);document.getElementById("claim").disabled=false;document.getElementById("timer").textContent="Done! Claim your tokens.";}},1000);</script>';
} else {
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="start"><button ' . ($today >= $cap ? 'disabled' : '') . '>▶ Watch ad (' . $watchSeconds . 's)</button></form>';
}
echo '</div>';
footer_html();
