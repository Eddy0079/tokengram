# TokenGram

A personal social app: signup/login, photo feed, like/comment/follow, search,
token wallet, earn tokens by watching ads and doing tasks, spend tokens to
boost your own posts inside the site. PHP + MySQL, no CDN dependencies,
mobile-first. Built for free InfinityFree hosting.

## Deploy on InfinityFree (free)

1. Log in at infinityfree.com → open your hosting account → **Control Panel**.
2. **MySQL Databases** → create a database (e.g. `tokengram`). Note the
   MySQL hostname, database name, username and password shown there.
3. Copy `config.example.php` to `config.php` and fill in those 4 values.
   Optionally set `admin_username` to your username.
4. Upload all files in this folder into your site's `htdocs/` folder
   (File Manager → Upload, or unzip `token-social-app.zip` there).
   Make sure `uploads/` and its subfolders are writable (755/777 if uploads fail).
5. Visit `https://your-site/install.php` once — it creates the tables.
6. **Delete `install.php`** from the server right after.
7. Sign up first — **the first registered user becomes admin** automatically.
   Admin panel: `admin.php` (create/delete tasks, set token rewards, view/adjust users).

## Token rates (defaults, editable in Admin → Token rewards)

- Welcome bonus: 50 tokens
- Watch ad: 5 tokens, 15-second timer, max 20 ads/day, 60s cooldown
  (timer, cap and cooldown are enforced on the server)
- Tasks: reward set per task by admin, claimable once per user
- Boost (buy views): 50 tokens = 100 views, 120 = 300, 300 = 1000
  (edit `boost_packages` in config.php). Boosted posts are pinned and
  labelled in the feed; the counter drops as other users view the post.
  Views are real views inside this site only.

## Real ads

The Watch Ads page shows a placeholder until you paste a real ad network's
code (e.g. Adsterra) into `ad_network_code` in `config.php`. Token payouts
are not cash — only pay out real money if ad income actually covers it.

## Security notes

Prepared statements everywhere, `password_hash`, CSRF tokens on all forms,
HttpOnly session cookie, image type/size checks on uploads, and
`uploads/.htaccess` blocks PHP execution in the uploads folder.
Keep `config.php` private and delete `install.php` after setup.
