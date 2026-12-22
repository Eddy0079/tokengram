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
    // Secret admin page filename (generated, unguessable). The footer
    // "Terms and Conditions" link points here. Put the real generated
    // filename ONLY in your live config.php — never commit it to GitHub.
    'admin_path' => '',
    // Admin notifications for new URL submissions.
    // admin_email: new submissions are emailed here via PHP mail() (leave empty to skip).
    'admin_email' => '',
    // admin_whatsapp: country code + number, digits only (e.g. '919876543210').
    // After submitting, users get a "Notify admin on WhatsApp" button (wa.me link).
    // Leave empty to hide the button.
    'admin_whatsapp' => '',
    // Optional: full site URL with trailing slash, used in admin emails.
    // Leave empty to auto-detect from the request.
    'site_url' => '',
    // Paste your real ad network code (e.g. Adsterra banner/social bar) here.
    // Leave empty to show the placeholder box on the Watch Ads page.
    'ad_network_code' => '',
    'max_upload_bytes' => 5 * 1024 * 1024,
];
