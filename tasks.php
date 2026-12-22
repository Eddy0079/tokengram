<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $taskId = (int)$_POST['task_id'];
    $st = $pdo->prepare('SELECT * FROM tasks WHERE id=? AND active=1');
    $st->execute([$taskId]);
    $task = $st->fetch();
    if (!$task) flash_redirect('Task not found.', 'tasks.php');
    try {
        // Primary key (task_id,user_id) prevents claiming the same task twice.
        $pdo->prepare('INSERT INTO task_claims (task_id, user_id) VALUES (?, ?)')->execute([$taskId, $user['id']]);
    } catch (PDOException $ex) {
        flash_redirect('You already claimed this task.', 'tasks.php');
    }
    add_tokens($user['id'], (int)$task['reward'], 'task', 'Task: ' . $task['title']);
    flash_redirect('+' . (int)$task['reward'] . ' tokens earned!', 'wallet.php');
}
header_html('Tasks', $user);
echo '<h1>Tasks</h1>';
$st = $pdo->prepare('SELECT t.*, (SELECT COUNT(*) FROM task_claims WHERE task_id=t.id AND user_id=?) claimed FROM tasks t WHERE t.active=1 ORDER BY t.created_at DESC');
$st->execute([$user['id']]);
$tasks = $st->fetchAll();
if (!$tasks) echo '<p class="card">No tasks right now. Check back later.</p>';
foreach ($tasks as $t) {
    echo '<div class="card"><h3>' . e($t['title']) . ' <span class="badge">+' . (int)$t['reward'] . ' 🪙</span></h3>';
    echo '<p>' . e($t['description']) . '</p>';
    if (!empty($t['link'])) echo '<p><a href="' . e($t['link']) . '" target="_blank" rel="noopener noreferrer">Open task link ↗</a></p>';
    if ($t['claimed']) echo '<p class="muted">✅ Claimed</p>';
    else echo '<form method="post">' . csrf_field() . '<input type="hidden" name="task_id" value="' . (int)$t['id'] . '"><button>I did it — claim ' . (int)$t['reward'] . ' tokens</button></form>';
    echo '</div>';
}
footer_html();
