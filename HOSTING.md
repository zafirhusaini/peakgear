# InfinityFree deployment

The [provider](https://www.infinityfree.com/) advertises PHP 8.4 and MySQL 8.0. Confirm your account's PHP version and extensions against Composer's requirements before uploading. Build on a computer with PHP 8.3+ and Composer.

1. From the release checkout run `composer install --no-dev --optimize-autoloader`, `composer check-platform-reqs --no-dev`, `python tools/package.py local.zip` and `python tools/hosting_package.py local.zip hosting.zip`.
2. Extract hosting.zip locally. Upload the contents of htdocs into your domain's htdocs by FTP, including hidden files. The public index, assets and uploads belong directly there. Keep private/.htaccess, app, vendor and writable inside htdocs/private. Keep offline/ on your computer.
3. Create an empty database in the hosting control panel. In its phpMyAdmin import offline/database/peakgear.sql once, then offline/database/catalogue.sql. The latter skips existing item codes. Never import the schema over a populated database.
4. Copy private/.env.hosting.example to private/.env. Set the HTTPS domain with trailing slash and the exact SQL hostname, database, username and password from the panel. Ensure private/writable and uploads/equipment are writable by PHP. Enable HTTPS before signing in.
5. Check that /private/.env, /private/vendor/autoload.php and /.git/config return 403 or 404 and never expose contents. Verify the homepage, a catalogue detail, registration, checkout, administration and logout. Pause launch if any protection or runtime check fails.
6. Before updates back up the current files, uploads, private configuration and database outside htdocs. To roll back, restore the prior application and its matching configuration. Restore a database backup only after reconciling bookings created since the backup.

Live payments require outbound HTTPS, signed webhook delivery and a scheduled CLI job. The static hosting package omits spark. Use a full server checkout with a public/ document root and follow [payment deployment](docs/PAYMENTS.md) before enabling payments. Package limits are checked by the builder; the provider's current account quotas and per-file rules still apply.
