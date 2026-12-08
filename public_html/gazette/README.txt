SecurityGuardTesting CMS — install on hosting.com (cPanel)

1. In cPanel > Select PHP Version, choose PHP 7.4 or newer (8.2+ recommended) and make sure
   "pdo_sqlite" is ticked.
2. Upload the contents of this folder into public_html (File Manager > Upload,
   then Extract the zip). Keep the .htaccess files — they protect the data and
   uploads folders.
3. Make sure the "data" and "uploads" folders are writable (permissions 755).
4. Visit https://yourdomain.com/setup.php, create your admin account.
   Then delete setup.php (it also locks itself after first use).
5. Sign in any time at https://yourdomain.com/admin/login.php

Writing articles: Admin > New article. Pick a section (Security Guard Articles or
Human Interest), category, add a photo, set Status to Published. A future
publish date schedules it. Tick "Lead story" to put it at the top of the home page.

Settings (site name, categories, time zone, upload size): inc/bootstrap.php
Backups: download data/site.db and the uploads folder.
Turn on SSL (cPanel > SSL/TLS Status > AutoSSL) before signing in.

Ads: Admin > Ads. Paste ad code (Google AdSense, or a sponsor's banner HTML)
into any of the 4 slots: top banner, sidebar, inside articles, between home
sections. Empty slots are hidden from visitors. For AdSense, also upload the
ads.txt file AdSense gives you to public_html.

Branding (name, tagline, main-site link): top of inc/bootstrap.php.
Logos: assets/logo-mark.png and assets/logo-white.png.

Sponsors (ads you sell): Admin > Sponsors > New sponsor. Upload the banner,
pick the spot, add the link and start/end dates. Several sponsors in one spot
take turns. Views and clicks are counted (staff and bots excluded); download a
per-day CSV report for each sponsor. When a spot has no live sponsor, the
AdSense code from Admin > Ad codes shows instead.
