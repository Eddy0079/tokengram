<?php
require __DIR__ . '/inc/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bio = mb_substr(trim($_POST['bio'] ?? ''), 0, 300);
    $avatar = $user['avatar'];
    if (!empty($_FILES['avatar']['name'])) $avatar = handle_upload('avatar', 'avatars') ?: $avatar;
    $pdo->prepare('UPDATE users SET bio=?, avatar=? WHERE id=?')->execute([$bio, $avatar, $user['id']]);
    flash_redirect('Profile updated.', 'profile.php?u=' . urlencode($user['username']));
}
header_html('Edit profile', $user);
echo '<div class="card"><h1>Edit profile</h1><img class="avatar big" src="' . e(avatar_url($user)) . '" alt="">';
echo '<form method="post" enctype="multipart/form-data">' . csrf_field();
echo '<label>Bio<textarea name="bio" maxlength="300">' . e($user['bio']) . '</textarea></label>';
echo '<label>Avatar<input type="file" name="avatar" accept="image/*"></label>';
echo '<button>Save</button></form></div>';
footer_html();
