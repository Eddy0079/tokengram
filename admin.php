<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
if (!is_admin($user)) die('Admins only.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'create_task') {
        $title = trim($_POST['title'] ?? '');
        $link = trim($_POST['link'] ?? '');
        if ($title !== '' && ($link === '' || preg_match('#^https?://#i', $link))) {
            $pdo->prepare('INSERT INTO tasks (title, description, link, reward) VALUES (?,?,?,?)')
                ->execute([mb_substr($title,0,150), mb_substr(trim($_POST['description'] ?? ''),0,500), $link, max(1,(int)$_POST['reward'])]);
            flash_redirect('Task created.', 'admin.php');
        }
        flash_redirect('Check title/link.', 'admin.php');
    } elseif ($a === 'delete_task') {
        $pdo->prepare('DELETE FROM tasks WHERE id=?')->execute([(int)$_POST['task_id']]);
        flash_redirect('Task deleted.', 'admin.php');
    } elseif ($a === 'settings') {
        foreach (['ad_reward','ad_daily_cap','ad_cooldown_sec','welcome_bonus'] as $k) {
            set_setting($k, max(0, (int)$_POST[$k]));
        }
        flash_redirect('Settings saved.', 'admin.php');
    } elseif ($a === 'adjust_tokens') {
        $amount = (int)$_POST['amount'];
        if ($amount !== 0) add_tokens((int)$_POST['user_id'], $amount, 'admin', 'Admin adjustment');
        flash_redirect('Tokens adjusted.', 'admin.php');
    }
}
header_html('Admin', $user);
echo '<div class="card"><h1>Admin</h1><h2>Create task</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="create_task">';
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
    echo '<label>' . e($label) . '<input name="' . $k . '" type="number" min="0" value="' . e(setting($k, 0)) . '"></label>';
}
echo '<button>Save settings</button></form></div>';

echo '<div class="card"><h2>Users</h2><table><tr><th>User</th><th>Email</th><th>Tokens</th><th>Admin</th><th>Adjust</th></tr>';
foreach ($pdo->query('SELECT * FROM users ORDER BY created_at ASC LIMIT 200')->fetchAll() as $u) {
    echo '<tr><td><a href="profile.php?u=' . e($u['username']) . '">' . e($u['username']) . '</a></td><td>' . e($u['email']) . '</td><td>' . (int)$u['tokens'] . '</td><td>' . ($u['is_admin'] ? 'Yes' : '') . '</td>';
    echo '<td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="adjust_tokens"><input type="hidden" name="user_id" value="' . (int)$u['id'] . '"><input name="amount" type="number" placeholder="+/-" style="width:70px"><button class="small">Apply</button></form></td></tr>';
}
echo '</table></div>';
footer_html();
