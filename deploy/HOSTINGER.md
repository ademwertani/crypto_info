# Deploying CryptoInfo to Hostinger (shared hosting)

The new version is prepared in its own folder next to the live one and then
swapped in. The site is offline for about a minute, and going back is one
swap the other way.

Folders on the server:

```
~/domains/cryptoinfo.business/
    laravel/        the application (.env, storage, vendor...)
    public_html     a link to laravel/public, the only folder visitors reach
```

Do steps 1 to 3 in advance. Steps 4 to 7 take about 20 minutes.

## 1. Check the server

1. hPanel > Advanced > PHP Configuration: PHP **8.4**, with `pdo_mysql`,
   `mbstring`, `intl`, `gd`, `curl`, `dom` and `zip` enabled.
2. hPanel > Advanced > SSH Access: enable it, then connect.
3. On the server:

```bash
cd ~/domains/cryptoinfo.business
php -v                 # must say 8.4
composer --version     # must say 2.x; if not, try: composer2 --version
ls -ld public_html     # should show: public_html -> .../laravel/public
```

If `php -v` shows another version, find the 8.4 program
(`ls /opt/alt/php84/usr/bin/php`) and write that full path instead of `php` in
every command below, including the cron job.

If `public_html` is a real folder and not a link, stop and read
"If public_html is a real folder" at the end.

## 2. Check the .env file

The `.env` in the project folder on your computer holds the settings for the
server; your local settings are in `.env.local`, which stays on the computer.
Still empty: `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` (step 5).

An old `cryptoinfo.zip` with a `.env` in it was pushed to the Git repository.
It was a local one: it exposed an `APP_KEY`, an OpenAI key that no longer
works and the `REVERB_*` values (no longer used), not the database or mailbox
password. The new `.env` has a new `APP_KEY`. That signs everybody out once;
nothing stored in the database depends on it.

## 3. Build the package on your computer

In PowerShell, in the project folder. `VITE_REVERB_APP_KEY` must be empty in
`.env` and `.env.local`, because its value is written into the JavaScript files.

```powershell
npm ci
npm run build
tar.exe -a -c -f "$HOME\cryptoinfo-release.zip" --exclude "bootstrap/cache/*.php" --exclude "public/storage" --exclude "public/hot" --exclude "database/*.sqlite" --exclude "deploy/.env.production" app artisan bootstrap composer.json composer.lock config database deploy lang public resources routes
```

The package contains no `.env`, no `storage` and no `vendor` folder. Upload it
to `~/domains/cryptoinfo.business/` with the hPanel file manager.

## 4. Prepare the new version next to the live one

```bash
cd ~/domains/cryptoinfo.business
mkdir laravel-new && unzip -q cryptoinfo-release.zip -d laravel-new
cd laravel-new
mkdir -p bootstrap/cache storage/app/public storage/logs storage/framework/{cache/data,sessions,views}
cp deploy/hostinger.env.example .env      # provisional, replaced in step 5
composer install --no-dev --optimize-autoloader --no-interaction
```

## 5. Put the .env in place

Upload the `.env` from your computer into `laravel-new/`, replacing the
provisional one. It contains secret keys, so it is not in the package; never
put it in a public folder. Then:

```bash
chmod 600 .env
grep -E '^(DB_DATABASE|DB_USERNAME|DB_PASSWORD|MAIL_PASSWORD|CLARITY_ID)=' ../laravel/.env
nano .env
```

`grep` shows the values the live site uses now. Copy the three `DB_` values,
and `CLARITY_ID` if there is one. If `MAIL_PASSWORD` is different, the one of
the live site is the one known to work.

Two settings to decide:

- `NEWS_AUTO_PUBLISH=true` publishes a news article once every automatic check
  passes and keeps the others as drafts. The checks catch most errors, not all.
  With `false`, nothing appears on `/news` before you publish it in `/admin`.
- `COINGECKO_API_KEY` is optional. A free "Demo" key avoids the refusals that
  the shared server address gets from CoinGecko at busy moments.

## 6. Switch

```bash
cd ~/domains/cryptoinfo.business

# Offline, then back up the database (asks for the current password).
(cd laravel && php artisan down --retry=60)
mysqldump --no-tablespaces -u DB_USERNAME -p DB_DATABASE > ~/cryptoinfo-before-update.sql
ls -lh ~/cryptoinfo-before-update.sql      # must not be empty
```

Then:

```bash
# Uploaded files and coin logos. public/storage was a plain folder on the
# server, so some logos exist only there.
cp -a laravel/storage/app/. laravel-new/storage/app/
[ -L laravel/public/storage ] || cp -an laravel/public/storage/. laravel-new/storage/app/public/
ln -s ../storage/app/public laravel-new/public/storage

# Update the database, then swap.
(cd laravel-new && php artisan migrate --force)
mv laravel laravel-old && mv laravel-new laravel
(cd laravel && php artisan optimize)
```

If `migrate` reports an error, stop before the `mv` line: run
`(cd laravel && php artisan up)` to bring the old version back online. The new
folder is not in maintenance mode, so the site is online again after the swap.

`php artisan optimize` stores the configuration. **After every later change to
`.env`, run it again**, otherwise the change has no effect. Use it on the
server only: on your computer it would make the tests run on your real
database.

## 7. Start the content and check

```bash
cd ~/domains/cryptoinfo.business/laravel
php artisan app:check-apis          # calls every API once; all should pass
php artisan app:fetch-crypto-data
php artisan app:fetch-news
php artisan news:generate --limit=3
php artisan images:warm-coin-cache  # downloads the missing coin logos
php artisan schedule:list
```

Cron job, in hPanel > Advanced > Cron Jobs, every minute. Change the existing
one if there is one; two of them would start everything twice. `ACCOUNT` is
your account name, shown by `whoami`:

```
* * * * * cd /home/ACCOUNT/domains/cryptoinfo.business/laravel && php artisan schedule:run >> /dev/null 2>&1
```

It runs the price and news updates, the AI articles, the newsletter and the
mail queue. No other process is needed.

Then look at:

- https://cryptoinfo.business/news: new articles and today's headlines
- a coin page: logo, chart and explanation
- https://cryptoinfo.business/admin: "Scheduled & background tasks" and
  "External APIs" on the dashboard. After 15 minutes the price update must
  show a recent run; "Late" means that the cron job does not work.

## 8. Clean up

`public.zip` in the old `public` folder could be downloaded by anyone. It is
gone with the swap. Remove the package, and after a few days without problems
also the old version, its database backup and the old `.env` copies in it:

```bash
cd ~/domains/cryptoinfo.business
rm cryptoinfo-release.zip
rm -rf laravel-old ~/cryptoinfo-before-update.sql   # only when you are sure
```

## Going back

```bash
cd ~/domains/cryptoinfo.business
mv laravel laravel-failed && mv laravel-old laravel
cd laravel
php artisan optimize:clear && php artisan up
```

The update only adds to the database, so the old version keeps working with
it. Restore the backup only if the data itself is damaged; everything added
since the update is then lost:

```bash
mysql -u DB_USERNAME -p DB_DATABASE < ~/cryptoinfo-before-update.sql
```

## If public_html is a real folder

Its `index.php` then loads the application from a fixed path, and the swap
alone does not update the CSS and JavaScript. Replace the folder with a link
while the site is offline in step 6, right after the line with the two `mv`:

```bash
cd ~/domains/cryptoinfo.business
mv public_html public_html-old && ln -s laravel/public public_html
```

If the site then answers "403 Forbidden", undo it with
`rm public_html && mv public_html-old public_html` and ask Hostinger support
to point the domain to `laravel/public`.

## Problems

| What you see | Where to look |
| --- | --- |
| Error 500 | newest file `storage/logs/laravel-*.log` |
| No new prices or news | dashboard in `/admin`, then `storage/logs/schedule-*.log` |
| A news feed "answered 429" | nothing to do: it was asked too often. The site waits 15 minutes and the next run imports the missing items |
| An API shows "Failing" | `php artisan app:check-apis`; it names the variable to correct |
| A changed `.env` value has no effect | `php artisan optimize` |
| Newsletter not sent | `/admin` > Newsletter Report, then `php artisan queue:failed` |
