# SmartMMS - Smart Medicine Management System

One website for a whole family's medicines, working with ESP32 smart medicine boxes.

- Every family member has their own box. At dose time the box beeps and the light of the **compartment** that holds the medicine turns on. One press on **Confirm** and the dashboard shows the dose as taken.
- The **company** runs the website. Families never sign up by themselves: they send an *account request* on the public site, the company approves it (or opens the account directly), makes the boxes and hands over a printed *device setup sheet*.
- Laravel 11, PHP 8.2+, MySQL, Blade only. No Node, no npm build: Tailwind CSS and Chart.js come from a CDN (the visitor's browser needs internet; the server does not).

| Area | Address | Who |
|---|---|---|
| Public website, how it works, support, FAQ, **request an account** | `/` | everyone |
| Family and relative login | `/login` | family owner, family user |
| Company login | `/login/system/admin` | company administrator (not linked from the public site) |
| Company area | `/admin` | company |
| Family area | `/dashboard`, `/members`, `/medicines`, `/boxes`, `/history`, `/diabetes`, `/logins`, `/profile` | family |
| Box API | `POST /api/device/sync` | the ESP32 box |

---

## 1. What you need

- PHP **8.2 or newer** with these extensions: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `ctype`, `fileinfo`, `openssl`, `tokenizer`
- [Composer](https://getcomposer.org) 2
- MySQL **8** (MariaDB 10.6+ also works)

## 2. Install and run (this folder is the complete project)

```bash
# 1. PHP packages
composer install

# 2. Settings
cp .env.example .env
php artisan key:generate

# 3. Database (use your own MySQL user instead of root if you like)
mysql -u root -p -e "CREATE DATABASE smartmms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Open `.env` and set the MySQL login:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartmms
DB_USERNAME=root
DB_PASSWORD=your-mysql-password
```

```bash
# 4. Tables and demo data
php artisan migrate --seed

# 5. Start the website (see section 4 for the address the boxes must use)
php artisan serve --host=0.0.0.0 --port=8000

# 6. In a second terminal: the scheduler (see section 5)
php artisan schedule:work
```

Open <http://localhost:8000>.

`migrate --seed` prints the demo logins and the device token of every demo box. They are also here:

| Who | Login page | Email | Password |
|---|---|---|---|
| Company / super admin (`SuperAdminSeeder`, set in `.env`) | `/login/system/admin` | `superadmin@smartmms.test` | `password` |
| Family owner (Rahim) | `/login` | `owner@smartmms.test` | `password` |
| Relative (Salma) | `/login` | `relative@smartmms.test` | `password` |

Demo family **Rahman Family**: **Rahima** (mother) with box `SMMS-0001`, **Karim** (father, diabetic type 2, with insulin) with box `SMMS-0002`, **Tanvir** (child) with box `SMMS-0003`, plus `SMMS-0004` in the company's stock. Two weeks of history and glucose readings are included, and two account requests (one waiting, one rejected).

The father's box token is always `DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab`. The other tokens are random and shown once by the seeder (only a SHA-256 hash is stored).

> Demo logins and the demo token are public. `DemoSeeder` **refuses to run when `APP_ENV=production`**. To start the demo again from zero: `php artisan migrate:fresh --seed`.

## 3. Alternative: put the files into a fresh Laravel 11

```bash
composer create-project laravel/laravel:^11.0 smartmms
cd smartmms
```

Copy these items from this project into the new folder and overwrite what is there:

```
app/                     (whole folder)
bootstrap/app.php
config/smartmms.php
database/factories/      database/migrations/      database/seeders/
resources/views/         (whole folder)
routes/api.php           routes/console.php        routes/web.php
tests/                   (whole folder)
phpunit.xml              pint.json
```

Take `.env.example` from this project too (it has the `SMARTMMS` settings), then continue with the same steps as in section 2 from `cp .env.example .env` (skip `composer install`, `create-project` already did it) down to `php artisan serve`. Remove `package.json`, `vite.config.js` and `resources/css`, `resources/js` if you want a project without Node files; nothing uses them.

## 4. The website address for the boxes (use the PC's LAN address)

A box can not reach `localhost`. In the box's setup portal the **Website address** must be the address of the computer that runs SmartMMS **on your Wi-Fi network**:

```bash
hostname -I          # Linux, for example 192.168.0.10
ipconfig             # Windows, look for "IPv4 Address"
```

Start the site with `php artisan serve --host=0.0.0.0 --port=8000` and use **`http://192.168.0.10:8000`** (your own address) as the Website address in the box setup portal. Open the firewall for the port if needed.

Put the same address in `.env`, so it is printed on every *device setup sheet* and on the Boxes page:

```ini
WEBSITE_ADDRESS=http://192.168.0.10:8000
```

(If it is empty, `APP_URL` is used.) Run `php artisan config:clear` after changing `.env` when the config is cached.

How a box reaches a family (the company does the work, the family only plugs in):
1. The family asks for an account on the website; you approve it (or open the account yourself).
2. You make the boxes and give them to the family (`/admin/devices`). Put the **Website address** and the **device token** from the setup sheet into each box once, and let it connect on your own Wi-Fi. All boxes run the same firmware.
3. The family tells you its home Wi-Fi name and password. You type them on the family page (`/admin/families/{id}`, card *Home Wi-Fi for the boxes*). The password is stored encrypted and only a super admin sees it. It is never written to the activity log.
4. Every box of that family receives the Wi-Fi inside `config` at its next sync (`config.wifi_ssid`, `config.wifi_password`; both are left out when no Wi-Fi is set) and joins it. **The firmware must read these two fields, keep the old Wi-Fi as a fallback if the new one fails, and use https so the password is protected on the way.**
5. The family takes the box home and plugs it in. It shows *Online* within a minute or two.

Compartments are times of day: each box names its compartments (default 3 boxes: Morning, Noon, Night; 4: Morning, Noon, Evening, Night). The family can rename them on *Boxes -> Settings*. A compartment holds any number of medicines. A medicine takes one compartment; a medicine taken at two times of day is added once per compartment.

## 5. The scheduler (two small jobs)

| Command | When | What it does |
|---|---|---|
| `doses:generate` | every hour | creates the pending dose rows for today and tomorrow in each box's local time |
| `doses:sweep` | every minute | turns old pending or snoozed doses into *missed* (also for boxes that are offline) |

Development: `php artisan schedule:work` (keep it running). Production: one cron line, every minute:

```cron
* * * * * cd /path/to/smartmms && php artisan schedule:run >> /dev/null 2>&1
```

Without the scheduler the board still works, but nothing turns into "missed" and new days have no dose rows until a schedule is saved.

## 6. Try the box API with curl

Plain sync (the exact test of the specification):

```bash
curl -X POST http://localhost:8000/api/device/sync \
  -H "X-Device-Token: DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab" \
  -H "Content-Type: application/json" \
  -d '{"fw":"2.1.0","schedule_version":0,"events":[]}'
```

It answers with `server_time`, `config`, `schedule_version`, the father's six `schedules` (with `slot`), `commands` and `accepted_uids`.

A dose confirmed on the box (use a real `schedule_id` and times from the answer above):

```bash
curl -X POST http://localhost:8000/api/device/sync \
  -H "X-Device-Token: DEMO_DEVICE_TOKEN_CHANGE_ME_0123456789ab" -H "Content-Type: application/json" \
  -d '{"fw":"2.1.0","rssi":-61,"time_valid":true,"temp_c":5.4,"schedule_version":10,
       "events":[{"uid":"E5F6-12","schedule_id":2,"type":"confirmed","scheduled_for":1764000000,"occurred_at":1764000042}]}'
```

Press **Test box** on the website, run the first command again and `"commands":["test"]` comes back once. A wrong token gives `401 {"error":"invalid_token"}`; a deactivated family gives `403 {"error":"family_inactive"}`.

## 7. Tests

```bash
php artisan test                      # SQLite in memory, needs no database
```

The same suite on MySQL (use an empty database; it is wiped):

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=smartmms_test DB_USERNAME=root DB_PASSWORD=secret php artisan test
```

Code style (PSR-12): `vendor/bin/pint --test`.

## 8. Going live

1. Web server document root = `public/`. `storage/` and `bootstrap/cache/` writable by the web user.
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, MySQL login, `WEBSITE_ADDRESS`, and the `COMPANY_NAME` / `SUPPORT_*` lines (they appear on the public site and error pages). Behind HTTPS also set `SESSION_SECURE_COOKIE=true`.
3. `composer install --no-dev --optimize-autoloader`, then `php artisan migrate --force`.
4. **Do not seed the demo.** Create the first company login instead (either set `SUPERADMIN_EMAIL` / `SUPERADMIN_PASSWORD` in `.env` and run `php artisan db:seed --class=SuperAdminSeeder`, or use the command below):
   ```bash
   php artisan smartmms:create-admin you@yourcompany.com --name="Your Name"   # asks for the password
   php artisan smartmms:create-admin you@yourcompany.com --reset              # forgot it: new password
   ```
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. The cron line from section 5.
7. Use **HTTPS** for the website in production: the device token travels in a header. (The box firmware must support the address you type into its portal.)
8. **Laravel 11 note.** The specification asks for Laravel 11. Laravel 11 has stopped getting security fixes and `composer audit` lists advisories that are only fixed in Laravel 12 and newer. SmartMMS does not use the affected parts (no email is sent, no signed URLs, no concurrency tasks) and refuses control characters in every email field, but plan an upgrade to the current Laravel version soon: run `composer audit` now and then. Keep `APP_DEBUG=false` in production.
9. Back up the database. Rare tasks you will do for customers: *Admin → Account requests* (approve), *Admin → Families* (reset the owner's password, switch a family off), *Admin → Boxes* (create, assign, new token, print setup sheet).

## 9. Where things are

```
app/Http/Controllers/Auth|Admin|Family|Site|Api   the pages and the box API
app/Http/Requests                                  every form's rules and friendly messages
app/Services                                       sync, dose rows, sweeping, history, glucose, slots, provisioning
app/Policies                                       who may see or change what (family isolation)
app/Observers                                      raise a box's schedule_version, write the activity log
app/Console/Commands                               doses:generate, doses:sweep, smartmms:create-admin
resources/views                                    Blade pages (layouts: public, app, admin, shell, guest)
routes/web.php  routes/api.php  routes/console.php
database/migrations  factories  seeders            tables, test data, DemoSeeder
tests/Feature                                      439 tests
mms-plan.md                                        the build plan, what was built in each phase, extras and gotchas
```

How a box stays in step: when anything that matters to a box changes (a medicine, a dose time, a box setting, giving the box to someone) its `schedule_version` goes up. The box sends the version it has; if it differs, the answer contains the new `schedules`, otherwise they are left out. `config` is always sent.

## 10. Choices made where the specification left room (one line each)

- No public sign-up: a request form that only asks the company; the company approves it or opens the account directly. No email is sent: the company gives the temporary password by phone or WhatsApp (shown once, copy button).
- Times are stored in UTC and shown in the box's fixed UTC offset (default +06:00, Dhaka). No daylight-saving changes.
- A compartment is a time of day (Morning, Noon, ...) and holds any number of medicines. The compartment number must exist on the member's box; that is checked in the form and inside the save.
- Deleting a medicine or dose time deletes its history; "Switch off" keeps it. Switching off, or changing a dose time, removes its still-open doses so the sweeper cannot invent a "missed" dose.
- A dose time earlier than the moment a schedule was saved is not generated (the box never knew about it).
- The company sees dose **counts** and box status only. Medicine, schedule and member details are hidden from every company screen, including the activity log.
- "Time in range" is the share of glucose readings between the member's low and high target.
- The device token is 40 random characters, shown once; only its SHA-256 hash is stored. A new token replaces the old one at once.
- `POST /api/device/sync` is limited to 60 requests per minute per IP and always answers JSON, even without an `Accept` header. Boxes of an inactive family get `403 family_inactive`; a box in stock (no family) is accepted but has nothing to do.
- Dose-time validity: events for unknown schedules are acknowledged and ignored; a box can only change dose logs of its own member.
- PHPUnit instead of Pest (ships with Laravel). Tailwind and Chart.js (4.4.1) from a CDN, no build step.
- Passwords: at least 8 characters; temporary passwords must be changed at first login; 5 wrong tries per minute per page and email are blocked.

## 11. If something does not work

| Problem | Try |
|---|---|
| A box never gets the home Wi-Fi | the family page has no Wi-Fi saved, the box is not assigned to that family, or the firmware does not read `config.wifi_ssid` / `config.wifi_password` |
| `SQLSTATE ... Access denied` | wrong `DB_USERNAME` / `DB_PASSWORD` in `.env`; then `php artisan config:clear` |
| `No application encryption key` | `php artisan key:generate` |
| Page has no style | the browser needs internet for the Tailwind CDN |
| Box shows *Offline* | wrong Website address (not the LAN address), wrong token, no Wi-Fi, or the family is switched off; open the box's setup portal again (hold both buttons 5 seconds) |
| Doses never become *missed* | the scheduler is not running (section 5) |
| `419 Page expired` | the page was open too long: refresh it |
| Admin can not log in | `php artisan smartmms:create-admin you@example.com --reset` |

SmartMMS is a reminder and logging tool. It does not calculate or recommend insulin doses and is not a medical device. Follow your doctor's prescription.
