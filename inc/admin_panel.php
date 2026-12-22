<?php
// Admin panel logic. Not directly accessible (inc/ is blocked); only the
// generated secret entry file in the site root includes this.
require __DIR__ . '/functions.php';

function admin_logged_in() { return !empty($_SESSION['admin_logged_in']); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'admin_setup') {
        if (setting('admin_password_hash', '') !== '') die('Admin password already set.');
        $p1 = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? '';
        if (strlen($p1) < 8) flash_redirect('Admin password must be at least 8 characters.', $_SERVER['SCRIPT_NAME']);
        if ($p1 !== $p2) flash_redirect('Passwords do not match.', $_SERVER['SCRIPT_NAME']);
        set_setting('admin_password_hash', password_hash($p1, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = 1;
        flash_redirect('Admin password set. You are logged in as admin.', $_SERVER['SCRIPT_NAME']);
    }
    if ($a === 'admin_login') {
        $lockUntil = (int)setting('admin_lock_until', 0);
        if (time() < $lockUntil) flash_redirect('Too many failed attempts. Try again after ' . date('H:i:s', $lockUntil) . '.', $_SERVER['SCRIPT_NAME']);
        $hash = setting('admin_password_hash', '');
        if ($hash !== '' && password_verify($_POST['password'] ?? '', $hash)) {
            set_setting('admin_failed_count', 0);
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = 1;
            flash_redirect('Admin logged in.', $_SERVER['SCRIPT_NAME']);
        }
        $fails = (int)setting('admin_failed_count', 0) + 1;
        set_setting('admin_failed_count', $fails);
        if ($fails >= 5) { set_setting('admin_lock_until', time() + 900); set_setting('admin_failed_count', 0); }
        flash_redirect('Wrong admin password.', $_SERVER['SCRIPT_NAME']);
    }
    if ($a === 'admin_logout') {
        unset($_SESSION['admin_logged_in']);
        flash_redirect('Admin logged out.', $_SERVER['SCRIPT_NAME']);
    }
    if (!admin_logged_in()) die('Admin login required.');

    if ($a === 'review_submission') {
        $id = (int)$_POST['submission_id'];
        $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
        $st = $pdo->prepare('SELECT * FROM submissions WHERE id=?'); $st->execute([$id]);
        $sub = $st->fetch();
        if (!$sub) flash_redirect('Submission not found.', $_SERVER['SCRIPT_NAME']);
        if ($sub['status'] !== $decision) {
            $pdo->beginTransaction();
            try {
                if ($decision === 'rejected' && $sub['status'] !== 'rejected' && (int)$sub['tokens_spent'] > 0) {
                    add_tokens((int)$sub['user_id'], (int)$sub['tokens_spent'], 'refund', 'Refund: submission #' . $id . ' rejected');
                }
                if ($decision === 'approved' && $sub['status'] === 'rejected' && (int)$sub['tokens_spent'] > 0) {
                    $upd = $pdo->prepare('UPDATE users SET tokens=tokens-? WHERE id=? AND tokens>=?');
                    $upd->execute([(int)$sub['tokens_spent'], (int)$sub['user_id'], (int)$sub['tokens_spent']]);
                    if ($upd->rowCount() === 0) { $pdo->rollBack(); flash_redirect('User does not have enough tokens to re-approve (refund was already given).', $_SERVER['SCRIPT_NAME']); }
                    $pdo->prepare('INSERT INTO transactions (user_id,amount,type,description) VALUES (?,?,?,?)')
                        ->execute([(int)$sub['user_id'], -(int)$sub['tokens_spent'], 'submission', 'Re-approved submission #' . $id]);
                }
                $pdo->prepare('UPDATE submissions SET status=?, reviewed_at=NOW() WHERE id=?')->execute([$decision, $id]);
                $pdo->commit();
            } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
        }
        flash_redirect('Submission ' . $decision . ($decision === 'rejected' ? ' (tokens refunded)' : '') . '.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'review_purchase') {
        $id = (int)$_POST['purchase_id'];
        $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
        $st = $pdo->prepare('SELECT * FROM purchases WHERE id=?'); $st->execute([$id]);
        $pur = $st->fetch();
        if (!$pur) flash_redirect('Purchase not found.', $_SERVER['SCRIPT_NAME']);
        if ($pur['status'] !== 'pending') flash_redirect('Purchase already ' . $pur['status'] . '.', $_SERVER['SCRIPT_NAME']);
        $pdo->beginTransaction();
        $upd = $pdo->prepare("UPDATE purchases SET status=?, reviewed_at=NOW() WHERE id=? AND status='pending'");
        $upd->execute([$decision, $id]);
        if ($upd->rowCount() === 1 && $decision === 'approved') {
            add_tokens((int)$pur['user_id'], (int)$pur['tokens'], 'purchase', 'Bought tokens, UTR ' . $pur['utr']);
        }
        $pdo->commit();
        flash_redirect('Purchase ' . $decision . ($decision === 'approved' ? ' — tokens credited.' : '.'), $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'rate_settings') {
        set_setting('views_per_token', max(1, (int)$_POST['views_per_token']));
        set_setting('upi_id', trim($_POST['upi_id'] ?? ''));
        flash_redirect('Rate and UPI ID saved.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'create_package') {
        $pdo->prepare('INSERT INTO token_packages (tokens, price_inr) VALUES (?,?)')
            ->execute([max(1,(int)$_POST['tokens']), max(1,(int)$_POST['price_inr'])]);
        flash_redirect('Token package created.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'delete_package') {
        $pdo->prepare('UPDATE token_packages SET active=0 WHERE id=?')->execute([(int)$_POST['package_id']]);
        flash_redirect('Token package removed.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'create_task') {
        $title = trim($_POST['title'] ?? ''); $link = trim($_POST['link'] ?? '');
        if ($title !== '' && ($link === '' || preg_match('#^https?://#i', $link))) {
            $pdo->prepare('INSERT INTO tasks (title, description, link, reward) VALUES (?,?,?,?)')
                ->execute([mb_substr($title,0,150), mb_substr(trim($_POST['description'] ?? ''),0,500), $link, max(1,(int)$_POST['reward'])]);
            flash_redirect('Task created.', $_SERVER['SCRIPT_NAME']);
        }
        flash_redirect('Check title/link.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'delete_task') {
        $pdo->prepare('DELETE FROM tasks WHERE id=?')->execute([(int)$_POST['task_id']]);
        flash_redirect('Task deleted.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'settings') {
        foreach (['ad_reward','ad_daily_cap','ad_cooldown_sec','welcome_bonus'] as $k) set_setting($k, max(0,(int)$_POST[$k]));
        flash_redirect('Settings saved.', $_SERVER['SCRIPT_NAME']);
    } elseif ($a === 'adjust_tokens') {
        $amount = (int)$_POST['amount'];
        if ($amount !== 0) add_tokens((int)$_POST['user_id'], $amount, 'admin', 'Admin adjustment');
        flash_redirect('Tokens adjusted.', $_SERVER['SCRIPT_NAME']);
    }
}

header_html('Admin');
if (setting('admin_password_hash', '') === '') {
    echo '<div class="card"><h1>Set admin password</h1><p class="muted">First visit: create the admin password. Keep it secret — it is stored hashed, never in plain text.</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_setup">';
    echo '<label>Admin password<input name="password" type="password" required minlength="8"></label>';
    echo '<label>Confirm password<input name="password2" type="password" required minlength="8"></label>';
    echo '<button>Set admin password</button></form></div>';
    footer_html(); exit;
}
if (!admin_logged_in()) {
    echo '<div class="card"><h1>Admin login</h1>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_login">';
    echo '<label>Admin password<input name="password" type="password" required></label><button>Login</button></form></div>';
    footer_html(); exit;
}

echo '<div class="card"><h1>Admin</h1><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="admin_logout"><button class="small">Admin logout</button></form></div>';

$pending = (int)$pdo->query("SELECT COUNT(*) FROM submissions WHERE status='pending'")->fetchColumn();
echo '<div class="card"><h2>URL submissions (' . $pending . ' pending)</h2>';
$subs = $pdo->query('SELECT s.*, u.username, u.email FROM submissions s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC LIMIT 200')->fetchAll();
if (!$subs) echo '<p class="muted">No submissions yet.</p>';
foreach ($subs as $s) {
    echo '<p>' . status_badge($s['status']) . ' <strong>' . e($s['username']) . '</strong> (' . e($s['email']) . ')<br>';
    echo '<a target="_blank" rel="noopener" href="' . e($s['url']) . '">' . e($s['url']) . '</a>';
    echo '<br><strong>' . (int)$s['tokens_spent'] . ' tokens spent · ' . (int)$s['views_promised'] . ' views to deliver</strong>';
    if (!empty($s['note'])) echo '<br><span class="muted">' . e($s['note']) . '</span>';
    echo '<br><span class="muted">' . e($s['created_at']) . '</span><br>';
    echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="review_submission"><input type="hidden" name="submission_id" value="' . (int)$s['id'] . '"><button class="small" name="decision" value="approve">Approve</button> <button class="small danger" name="decision" value="reject">Reject (refund)</button></form></p>';
}
echo '</div>';

$ppending = (int)$pdo->query("SELECT COUNT(*) FROM purchases WHERE status='pending'")->fetchColumn();
echo '<div class="card"><h2>Token purchases (' . $ppending . ' pending)</h2>';
$purs = $pdo->query('SELECT p.*, u.username, u.email FROM purchases p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 200')->fetchAll();
if (!$purs) echo '<p class="muted">No purchases yet.</p>';
foreach ($purs as $p) {
    echo '<p>' . status_badge($p['status']) . ' <strong>' . e($p['username']) . '</strong> · ' . (int)$p['tokens'] . ' tokens · ₹' . (int)$p['price_inr'] . ' · UTR <strong>' . e($p['utr']) . '</strong> <span class="muted">' . e($p['created_at']) . '</span><br>';
    if ($p['status'] === 'pending') {
        echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="review_purchase"><input type="hidden" name="purchase_id" value="' . (int)$p['id'] . '"><button class="small" name="decision" value="approve">Approve (credit tokens)</button> <button class="small danger" name="decision" value="reject">Reject</button></form>';
    }
    echo '</p>';
}
echo '</div>';

echo '<div class="card"><h2>Views rate &amp; UPI</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="rate_settings">';
echo '<label>Views per token (1 token = ? views)<input name="views_per_token" type="number" min="1" value="' . views_per_token() . '"></label>';
echo '<label>UPI ID for token purchases<input name="upi_id" value="' . e(setting('upi_id','')) . '" placeholder="yourname@upi"></label>';
echo '<button>Save</button></form></div>';

echo '<div class="card"><h2>Token packages</h2>';
foreach ($pdo->query('SELECT * FROM token_packages WHERE active=1 ORDER BY price_inr ASC')->fetchAll() as $p) {
    echo '<p><strong>' . (int)$p['tokens'] . ' tokens — ₹' . (int)$p['price_inr'] . '</strong> ';
    echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="delete_package"><input type="hidden" name="package_id" value="' . (int)$p['id'] . '"><button class="small danger">Delete</button></form></p>';
}
echo '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="create_package">';
echo '<label>Tokens<input name="tokens" type="number" min="1" required></label><label>Price ₹<input name="price_inr" type="number" min="1" required></label><button>Add package</button></form></div>';

echo '<div class="card"><h2>Create task</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="create_task">';
echo '<label>Title<input name="title" required maxlength="150"></label><label>Description<textarea name="description" maxlength="500"></textarea></label>';
echo '<label>Link<input name="link" placeholder="https://…"></label><label>Reward tokens<input name="reward" type="number" value="10" min="1"></label><button>Create task</button></form></div>';

echo '<div class="card"><h2>Tasks</h2>';
foreach ($pdo->query('SELECT * FROM tasks ORDER BY created_at DESC')->fetchAll() as $t) {
    echo '<p><strong>' . e($t['title']) . '</strong> (+' . (int)$t['reward'] . ' 🪙) ';
    echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="delete_task"><input type="hidden" name="task_id" value="' . (int)$t['id'] . '"><button class="small danger">Delete</button></form></p>';
}
echo '</div>';

echo '<div class="card"><h2>Token rewards</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="settings">';
foreach (['ad_reward'=>'Tokens per ad','ad_daily_cap'=>'Ads per day cap','ad_cooldown_sec'=>'Ad cooldown (seconds)','welcome_bonus'=>'Welcome bonus'] as $k=>$label) {
    echo '<label>' . e($label) . '<input name="' . $k . '" type="number" min="0" value="' . e(setting($k,0)) . '"></label>';
}
echo '<button>Save settings</button></form></div>';

echo '<div class="card"><h2>Users</h2><table><tr><th>User</th><th>Email</th><th>Tokens</th><th>Adjust</th></tr>';
foreach ($pdo->query('SELECT * FROM users ORDER BY created_at ASC LIMIT 200')->fetchAll() as $u) {
    echo '<tr><td>' . e($u['username']) . '</td><td>' . e($u['email']) . '</td><td>' . (int)$u['tokens'] . '</td>';
    echo '<td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="adjust_tokens"><input type="hidden" name="user_id" value="' . (int)$u['id'] . '"><input name="amount" type="number" placeholder="+/-" style="width:70px"><button class="small">Apply</button></form></td></tr>';
}
echo '</table></div>';
footer_html();
