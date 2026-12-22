# TokenGram

Simple token app — no feed/social features. A user signs up, logs in, and can:

1. **Buy tokens** — admin-set packages (tokens + price in ₹), paid by UPI to
   the admin's UPI ID; user submits the payment reference/UTR, admin approves
   in the dashboard, tokens are credited. Duplicate UTRs are blocked.
2. **Do tasks to earn tokens** (plus watch-ads earning).
3. **See token balance** in the account/wallet.
4. **Submit a URL** (e.g. an Instagram post/reel link) and choose how many
   tokens to spend — the form live-shows how many views that buys at the
   admin-set rate (views per token). Tokens are deducted on submit; the
   submission shows **Pending** with views promised; admin approves/rejects
   in the dashboard (reject refunds the tokens).

PHP + MySQL, no CDN, mobile-first. Built for free InfinityFree hosting.

## Admin (secret page)

- Normal users are **never** admin; the first signup is not admin, and
  `/admin.php` does not exist (404).
- The admin page is a generated unguessable file (e.g. `a-<random>.php`).
  Tapping **"Terms and Conditions"** in the site footer opens it.
- First visit sets the admin password; after that, admin login is required
  every session, with lockout after 5 failed attempts (15 minutes).
- Admin can: approve/reject URL submissions (sees username, URL, tokens
  spent, views to deliver), approve/reject token purchases, set the
  views-per-token rate, set the UPI ID, create/delete token packages,
  create/delete tasks, set token rewards, adjust user balances.
- The secret filename lives only in the live `config.php` (`admin_path`)
  and the generated entry file — **never commit either to GitHub**.

## Admin notifications (set in config.php)

- `admin_email` — new URL submissions are emailed here via PHP `mail()`
  (username, URL, tokens spent, views to deliver). Leave empty to skip.
  InfinityFree mail can be limited/unreliable; the admin dashboard is the
  source of truth.
- `admin_whatsapp` — country code + number, digits only (e.g.
  `'919876543210'`). Automatic WhatsApp sending needs the WhatsApp Business
  API, so after submitting, the user gets a **"Notify admin on WhatsApp"**
  button (wa.me link with pre-filled username + URL). Leave empty to hide.
- `admin_path` — the generated secret admin filename (see above).
- `site_url` (optional) — full site URL for admin emails; auto-detected
  if empty.

## Security / passwords

Usernames and passwords are stored in the hosting MySQL database.
Passwords (user and admin) are stored **hashed with PHP `password_hash()`**,
never in plain text. Prepared statements everywhere, CSRF tokens on all
forms, HttpOnly session cookie, URL validation, atomic token deduction,
duplicate pending-URL and duplicate-UTR prevention. Keep `config.php`
private; delete `install.php`/`upgrade.php` after use.

## Deploy on InfinityFree (free)

1. InfinityFree → hosting account → **Control Panel** → **MySQL Databases**:
   create a database; note hostname, database name, username, password.
2. Copy `config.example.php` to `config.php`; fill in DB values plus
   `admin_email`, `admin_whatsapp`, and `admin_path` (the generated secret
   admin filename included in the deploy zip).
3. Upload all files into `htdocs/` (or unzip `token-social-app.zip` there).
4. Visit `https://your-site/install.php` once, then **delete `install.php`**.
5. Open the site, tap **Terms and Conditions** in the footer, set the admin
   password, then set your UPI ID, views-per-token rate and token packages.

## Updating an already-live site

1. Upload `token-social-update.zip` into `htdocs/` and extract over the
   existing files. It contains only changed/new files (including the
   generated secret admin entry) and does **not** touch `config.php` or
   `uploads/`.
2. Visit `https://your-site/upgrade.php` once (creates submissions,
   purchases, token packages; removes admin flags from normal users), then
   **delete `upgrade.php`**.
3. Add `admin_email`, `admin_whatsapp`, `admin_path` to `config.php`.
4. Tap **Terms and Conditions** in the footer and set the admin password.

## Token defaults (admin-editable)

- Welcome bonus 50; watch ad 5 tokens (15s timer, 20/day cap, 60s cooldown,
  server-enforced; placeholder until real ad code is pasted into
  `ad_network_code` in config.php); tasks reward set per task.
- Views rate default: 1 token = 2 views (admin panel).
- Default buy packages: 100 tokens ₹49, 500 ₹199, 1000 ₹349 (admin panel).
  Tokens are not cash.
