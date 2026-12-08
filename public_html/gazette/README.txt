SecurityGuardTesting CMS — install on hosting.com (cPanel)

1. In cPanel > Select PHP Version, choose PHP 8.1 or newer and make sure
   "pdo_sqlite" is ticked.
2. Deploy with cPanel Git Version Control (see .cpanel.yml at the repo root),
   or upload this folder to public_html/gazette. Keep the .htaccess files: they
   protect the data and uploads folders and give articles clean addresses.
3. Make sure the "data" and "uploads" folders are writable (permissions 755).
4. Visit https://securityguardtesting.com/gazette/setup.php, create your admin account.
   Then delete setup.php (it also locks itself after first use).
5. Sign in any time at https://securityguardtesting.com/gazette/admin/login.php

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

SEO built in: clean article addresses (/gazette/article-name/), automatic
sitemap (/gazette/sitemap.xml), RSS feed (/gazette/feed.xml), AI summary
(/gazette/llms.txt), link-preview tags, and structured data (BlogPosting,
BreadcrumbList, FAQPage). For best results fill in each article's
Summary (the "Quick answer"), Author, Author's title and Reviewed by, and end
articles with a few "Q: / A:" pairs.

After the first deploy, delete the old static Gazette files on the server
that the CMS replaces: public_html/gazette/index.html, index.txt, the
__next.* files, and the old article and category folders. Also delete
public_html/PRODUCTION-site.zip.
