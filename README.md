# KUHANN — International Heavy Vehicle Marketplace

KUHANN is an independent marketplace for heavy trucks, commercial vehicles and trailers.
Sellers register, publish vehicle listings with structured technical data, and buyers search,
compare, save and contact them through internal inquiries and messaging.

**Every listing lives in KUHANN's own database. There is no scraping, crawling or external
vehicle-search API anywhere in this codebase.**

---

## Technology

| Layer | Implementation |
| --- | --- |
| Front end | HTML, hand-written CSS (design system in `public/assets/css/app.css`), vanilla JavaScript (`public/assets/js/app.js`) |
| Backend | Custom PHP 8.3 (no framework), front controller + small controllers, PDO prepared statements |
| Database | MySQL 8 (InnoDB, foreign keys, indexes, migrations in `database/migrations`) |
| Web server | Apache 2.4 + mod_rewrite with PHP-FPM module (`php:8.3-apache`) |

This is **not** a React application and **not** a Base44-managed backend. Base44 is only used
to run the repository in a Docker sandbox for preview; the application, its PHP code, MySQL
schema and all business logic are part of this repository.

---

## Feature overview

**Public marketplace**
- Homepage with hero search, categories, featured vehicles, latest listings, popular brands, verified sellers, "why KUHANN", business statistics.
- Category pages (`/trucks`, `/trailers`, `/commercial-vehicles`, `/category/{slug}`).
- Advanced internal search: category, brand, model, year range, country, city, condition, seller type, price range + currency, mileage, power (HP/kW), engine capacity, fuel, gearbox, gears, emission class, axles, axle configuration, cab type, body type; eight sort orders, pagination, result count, clear filters, mobile filter drawer, saved filters in the URL.
- Vehicle detail page with image gallery + lightbox, full specification table, seller card, inquiry form, internal messaging, favourites, comparison, report form, similar vehicles, JSON-LD and Open Graph metadata.
- Seller directory and public seller profiles.
- Comparison of up to four vehicles with difference highlighting.
- Static pages (About, Contact, Privacy, Terms) whose content is editable by administrators.
- `sitemap.xml` (published listings only) and `robots.txt`.

**Accounts & roles**
- Buyer and seller registration (seller company profile starts as *pending*).
- Login with lockout after repeated failures, password reset flow, session hardening.
- Server-side RBAC: `superadmin`, `admin`, `manager`, `staff`, `seller`, `buyer` with a permission matrix stored in `role_permissions` and enforced by `require_permission()` on every admin action.
- Staff accounts can only be created by the SuperAdmin.

**Seller dashboard**
- Statistics (listings, views, inquiries, verification status).
- Listing list by status, 7-step create/edit form, draft saving, submit for review, image upload (validated by content, not extension), primary image, reordering, removal, mark reserved/sold/withdraw, inquiries list, company profile + logo.

**Buyer dashboard**
- Favourites, saved searches (save/rename/delete/run), inquiries, messages, notifications, profile and password settings.

**Messaging & notifications**
- Conversations tied to a listing, unread counts, message reporting, notification centre with read/unread and "mark all read".
- Notifications are created for moderation decisions, messages, inquiries and account events.

**Administration**
- Dashboard statistics and recent audit activity.
- Listing moderation (approve, reject with reason, suspend, restore, feature, status changes, status history).
- Seller verification, user management, reports, message moderation.
- Category management (create, edit, activate/deactivate, image, order, safe delete).
- Brands, models and countries management.
- Website content (homepage sections, About/Contact/Privacy/Terms), settings, role-permission matrix, audit logs.

**Security**
- `password_hash` / `password_verify`, CSRF tokens on every POST, PDO prepared statements everywhere.
- Output escaping through `e()`; no raw user HTML is rendered.
- Session cookie flags (`HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS), session id regeneration on login.
- Upload validation with `finfo` MIME detection + `getimagesize`, size and dimension limits, random file names, `.htaccess` in the uploads directory that disables PHP execution.
- Ownership checks: a seller can only read/modify their own listings and images; conversations are limited to participants (moderators with `messages.moderate` may review).
- Login attempt lockout, rate limits on inquiries and messages, audit logging of sensitive actions.
- Soft deletion for listings/messages where history matters.

---

## Running the app

The repository ships a Docker setup used by the Base44 sandbox
(`docker-compose.base44.yml` in the environment configuration repository) with:

- `db` — MySQL 8 with a named volume;
- `setup` — one-shot migration + seed runner (`php bin/migrate.php && php bin/seed.php`);
- `web` — Apache + PHP 8.3 serving `public/`, exposed on host port **3000**.

On any LAMP/LEMP host the equivalent is: point the document root at `public/`, enable
`mod_rewrite` (or the equivalent `try_files` fallback to `index.php`), create a MySQL
database, and set:

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=kuhhan
DB_USER=kuhhan
DB_PASSWORD=...
APP_URL=https://your-domain.example   # optional, used for canonical/OG URLs
```

Then run `php bin/migrate.php && php bin/seed.php` once. Uploaded images are written to
`public/uploads` (must be writable by the web server).

### Development accounts (sample data)

| Role | Email | Password |
| --- | --- | --- |
| SuperAdmin | `admin@kuhann.com` | `Kuhhan!Admin2026` |
| Seller (approved) | `seller@kuhann.com` | `Kuhhan!Seller2026` |
| Seller (approved) | `dealer@kuhann.com` | `Kuhhan!Dealer2026` |
| Seller (pending) | `partner@kuhann.com` | `Kuhhan!Partner2026` |
| Buyer | `buyer@kuhann.com` | `Kuhhan!Buyer2026` |

**These accounts and the sample listings exist only for development.** Every seeded listing
title starts with `[Sample]`, carries the `is_sample` flag and a "Sample data" badge in the UI.
Remove the sample listings (keeping reference data and accounts) with:

```
php bin/unseed.php
```

---

## Project structure

```
app/
  bootstrap.php        autoloader, config, session
  config.php           environment-driven configuration
  Database.php         PDO connection
  Auth.php             authentication, lockout, permissions
  ListingRepository.php prepared search queries (public catalogue only)
  Uploader.php         validated image uploads
  Router.php           tiny regex router
  helpers.php          escaping, views, CSRF, formatting, icons
  controllers/         public, account, seller and admin controllers
  views/               layouts, partials and page templates
bin/
  migrate.php          applies database/migrations/*.sql
  seed.php             reference data + sample listings (idempotent)
  unseed.php           removes sample listings
database/migrations/   MySQL schema
public/
  index.php            front controller
  assets/              CSS, JS, SVG artwork
  uploads/             runtime image uploads (gitignored)
tests/
  bootstrap.php        PHPUnit bootstrap (disposable test database)
  Support/             HTTP client, test server, base test case
  Integration/         end-to-end listing lifecycle tests
  fixtures/            sample image used by the upload test
composer.json          dev tooling (PHPUnit)
```

---

## Testing

The integration suite runs the real application over HTTP against a disposable
MySQL database. PHPUnit starts PHP's built-in server on `127.0.0.1:8099`, the
bootstrap applies `bin/migrate.php`, seeds reference data with `bin/seed.php`,
and the tests then drive the marketplace through the same routes and forms a
browser uses — including real session cookies, CSRF tokens and multipart uploads.

```bash
composer install

# One-time: a disposable database the application user may write to.
mysql -e "CREATE DATABASE kuhhan_test; GRANT ALL PRIVILEGES ON kuhhan_test.* TO 'kuhhan'@'%';"

TEST_DB_NAME=kuhhan_test vendor/bin/phpunit
```

`TEST_DB_NAME` defaults to `kuhhan_test`; the bootstrap refuses to run when it
matches the application database (`DB_NAME`). Connection settings come from the
existing `DB_HOST`, `DB_PORT`, `DB_USER` and `DB_PASSWORD` variables. Each test
creates its own seller/admin accounts and listing, and removes them — including
uploaded files — when it finishes.

---

## Known limitations

- **Email delivery is not configured.** Notifications are internal only. The password-reset
  flow creates a valid one-time token; in preview mode the link is shown on screen because no
  mail transport exists. No email is claimed to have been sent.
- **No currency conversion.** Prices are stored and displayed in the seller's currency; the
  price filter compares amounts in their own currency. No exchange-rate source is connected.
- **Two-factor authentication** is not implemented; privileged accounts rely on strong
  passwords, lockout and server-side authorisation.
- **No payment processing.** KUHANN is a marketplace; transactions happen between buyer and
  seller outside the platform.
- Privacy policy and terms are placeholder texts and must be reviewed before production.
- Sample listings are development fixtures, not real inventory.

---

## Verification performed

- PHP syntax check on every application file (`php -l`).
- Database migrations applied against MySQL 8 from an empty schema.
- Seed data created and sample listings rendered through the real listing/search queries.
- Registration, login, listing creation, image upload, moderation, favourites, comparison,
  saved searches, inquiries, messaging, notifications and permission checks exercised against
  the running application.
