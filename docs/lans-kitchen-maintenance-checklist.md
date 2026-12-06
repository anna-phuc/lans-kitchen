# Lan's Kitchen – monthly maintenance checklist

For the owner or the person who looks after the site. One pass per month takes about one hour. Write the date, what was
done and anything unusual in a short log (the "Update log" table in `docs/lans-kitchen-audit.md` is the model).
Lan's Kitchen is a portfolio demo; the steps are the ones a real small-business WordPress site needs.

## 1. Backup first

- [ ] Run a full backup before any change: UpdraftPlus → **Backup Now** (database + files, local storage, then copy the set
      off the server), or `bash sites/lans-kitchen/seed/backup.sh --zip` on the local copy.
- [ ] Check the backup: the database copy passes `PRAGMA integrity_check` (SQLite) or opens in a database tool; the
      file count of `uploads/` matches.
- [ ] Every three months: restore the newest backup on a staging copy and open Home, Menu and one form page.

## 2. Updates (staging first)

- [ ] On staging: update WordPress core, then the theme (Hello Elementor), then plugins one at a time
      (Elementor, UpdraftPlus, Two Factor, Limit Login Attempts Reloaded, WP Super Cache). Read each changelog first;
      security releases go first.
- [ ] After each update: Home, Menu, Catering, Reservations and Contact load, no new line in the PHP error log.
- [ ] Repeat on the live site; clear the page cache once at the end (WP Super Cache → Delete Cache).
- [ ] Remove plugins that are switched off and no longer needed (after a backup).

## 3. Uptime and hosting

- [ ] Uptime monitor (from the hosting panel or a free monitor) shows no outage; investigate any downtime longer than
      a few minutes.
- [ ] SSL certificate valid for more than 30 days; `http://` redirects to `https://` (option `lk_force_https` = 1 on the host).
- [ ] Disk space and PHP version: PHP still supported by WordPress and the plugins.

## 4. Forms

- [ ] Send one test reservation, one catering quote, one contact message and one newsletter sign-up from the live
      site (use a test address and a test name).
- [ ] Each one shows the thank-you message, appears under **Inquiries** in wp-admin with a reference number, and the
      notification arrives in the restaurant's inbox (SMTP working).
- [ ] Mark or remove the test entries afterwards.

## 5. Logs

- [ ] PHP error log: no new warnings, notices or fatal errors (`bash qa/scripts/check-php-log.sh lans-kitchen` locally).
- [ ] Limit Login Attempts Reloaded log: look for repeated lockouts from the same addresses.
- [ ] Mail log / SMTP plugin log: no failed sends.

## 6. Links and content

- [ ] Crawl internal links: `node sites/lans-kitchen/audit/crawl-links.mjs after --force` → 0 dead links.
- [ ] Opening hours, prices and holiday notices are current; the menu matches what the kitchen serves.
- [ ] Old URLs that were redirected (`/events/`, `/catering-menu-2022/`) still answer 301.

## 7. Security

- [ ] No unknown administrator accounts; no user called `admin`; 2FA still active for every administrator.
- [ ] `DISALLOW_FILE_EDIT` still set; `/xmlrpc.php` answers 403; `/wp-json/wp/v2/users` is not public.
- [ ] No plugin or theme with an open security advisory (check the update screen and the plugin pages).

## 8. Speed and accessibility

- [ ] PageSpeed Insights for Home and Menu (mobile): Performance ≥ 85, Accessibility ≥ 90, LCP < 2.5 s, CLS < 0.1.
      Compare with last month; a drop of more than 5 points needs a look (new images, new plugin, cache off).
- [ ] New images are WebP, under 150 KB, with alt text.
- [ ] Quick keyboard check: Tab through the header menu and the reservation form.
