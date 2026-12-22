<?php
// Copy this file to config.php and fill in your InfinityFree MySQL details.
// InfinityFree control panel > MySQL Databases: create a database, then copy
// the hostname (e.g. sql123.infinityfree.com), database name, username, password.
return [
    'db_host' => 'sqlXXX.infinityfree.com',
    'db_name' => 'if0_XXXXXXXX_tokengram',
    'db_user' => 'if0_XXXXXXXX',
    'db_pass' => 'YOUR_DB_PASSWORD',
    'site_name' => 'TokenGram',
    // Username that is always admin (in addition to the first registered user).
    'admin_username' => '',
    // Paste your real ad network code (e.g. Adsterra banner/social bar) here.
    // Leave empty to show the placeholder box on the Watch Ads page.
    'ad_network_code' => '',
    // Boost packages: tokens => boosted views inside this site only.
    'boost_packages' => [50 => 100, 120 => 300, 300 => 1000],
    'max_upload_bytes' => 5 * 1024 * 1024,
];
