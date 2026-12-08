# Deploying LankaBus Finder

## A. Local demo / submission (XAMPP) - already covered in README.md
Import `backend/sql/schema.sql` then `backend/sql/seed.sql`, open `http://localhost/lankabus-finder/`.

## B. Shared hosting (cPanel) - the "live site" in the proposal
1. **Database:** cPanel > MySQL Databases: create a database, a user, and give the user ALL PRIVILEGES.
2. **Import:** phpMyAdmin > select your new database > Import `backend/sql/hosting/schema.sql`, then `backend/sql/hosting/seed.sql`
   (these files have no `CREATE DATABASE` / `USE` lines and no demo accounts).
3. **Upload** the whole project folder to `public_html/lankabus-finder/` (File Manager or FTP).
4. **Settings:** create `backend/config/config.local.php` on the server:
   ```php
   <?php return [
     'db' => ['host' => 'localhost', 'name' => 'cpuser_lankabus', 'user' => 'cpuser_lb', 'pass' => 'STRONG-PASSWORD'],
     'base_url' => '/lankabus-finder',      // '' if the site is the domain root
     'debug' => false,
   ];
   ```
5. **First admin:** open the site, Register, then in phpMyAdmin run
   `UPDATE users SET role='admin' WHERE email='you@example.com';`
   (or with SSH: `php backend/tools/create_admin.php you@example.com "Your Name"`).
6. **SSL:** cPanel > SSL/TLS Status > run AutoSSL (Let's Encrypt, free). Then visit the site with `https://`.
   Cookies automatically become "secure" over HTTPS.
7. **Backups:** cPanel > Cron Jobs, weekly: see the comment at the bottom of `backend/tools/backup.sh`.
8. **Check:** `https://yoursite/lankabus-finder/backend/config/config.php` and `.../backend/sql/schema.sql` must show *403 Forbidden*.

## C. Pre-launch checklist
- [ ] `debug` is false (automatic on a real domain; only localhost shows errors)
- [ ] No demo accounts (`admin@lankabus.local`, `demo@lankabus.local`) exist: `DELETE FROM users WHERE email LIKE '%@lankabus.local';`
- [ ] Database user is NOT root and has a strong password
- [ ] HTTPS works; backup cron created and one restore tested
- [ ] Stops/times reviewed - sample data is approximate until verified (admin > Routes > "Mark verified today")
