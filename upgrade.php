<?php
// One-time upgrade for an already-installed TokenGram. Visit once after
// uploading the update, then DELETE upgrade.php. Safe to run again.
require __DIR__ . '/inc/db.php';
$pdo->exec("CREATE TABLE IF NOT EXISTS submissions (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, url VARCHAR(500) NOT NULL, note VARCHAR(300) DEFAULT '', status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', tokens_spent INT NOT NULL DEFAULT 0, views_promised INT NOT NULL DEFAULT 0, boosted_views INT NOT NULL DEFAULT 0, boosted_tokens INT NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at TIMESTAMP NULL DEFAULT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS purchases (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, package_id INT NULL, tokens INT NOT NULL, price_inr INT NOT NULL, utr VARCHAR(40) NOT NULL UNIQUE, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at TIMESTAMP NULL DEFAULT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS token_packages (id INT AUTO_INCREMENT PRIMARY KEY, tokens INT NOT NULL, price_inr INT NOT NULL, active TINYINT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// Add new columns if an older submissions table exists without them.
$cols = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'submissions'")->fetchAll(PDO::FETCH_COLUMN);
foreach (['tokens_spent' => 'INT NOT NULL DEFAULT 0', 'views_promised' => 'INT NOT NULL DEFAULT 0', 'boosted_views' => 'INT NOT NULL DEFAULT 0', 'boosted_tokens' => 'INT NOT NULL DEFAULT 0', 'reviewed_at' => 'TIMESTAMP NULL DEFAULT NULL'] as $col => $def) {
    if (!in_array($col, $cols, true)) $pdo->exec("ALTER TABLE submissions ADD COLUMN $col $def");
}
$pdo->exec("INSERT IGNORE INTO settings (name, value) VALUES ('views_per_token','2'),('upi_id','')");
if ((int)$pdo->query('SELECT COUNT(*) FROM token_packages')->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO token_packages (tokens, price_inr) VALUES (100,49),(500,199),(1000,349)");
}
// Normal users are never admin anymore.
$pdo->exec("UPDATE users SET is_admin = 0");
echo '<h1>Upgraded ✅</h1><p>Submissions, purchases and token packages are ready; admin flags removed from normal users.</p>'
   . '<p><strong>Now delete upgrade.php</strong>, add <code>admin_email</code>, <code>admin_whatsapp</code> and <code>admin_path</code> to config.php (see config.example.php), '
   . 'then open the site and tap <strong>Terms and Conditions</strong> in the footer to set your admin password.</p><p><a href="index.php">Go to dashboard</a></p>';
