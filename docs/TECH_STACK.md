# Technology Stack and Compatibility

## Phase 14 additions

Advertising uses existing Laravel, MySQL, Blade, Bootstrap and a deferred local JavaScript asset. The article insertion boundary uses PHP's DOM extension and existing sanitized editorial HTML. No runtime dependency was added. [Environment and code boundaries](ADS_MANAGEMENT.md)

## Phase 13 social distribution (2026-12-05)

Phase 13 uses the existing Laravel 13, PHP, MySQL, Blade, Bootstrap and Laravel database queue stack. Provider requests use native application HTTP and cURL transport. No dependency lock or package changes. Local verification uses existing Composer, Pint and Playwright tooling.

## Phase 10 implementation status (2026-12-04)

Native Laravel 13 HTTP Client, encryption, Eloquent transactions and queued jobs implement the approved five-provider text foundation. No SDK/package/framework upgrade was added. Protocols: OpenAI and xAI Responses; Anthropic Messages (version 2026-10-21, Bearer auth); Gemini generateContent (x-goog-api-key); Perplexity Agent /v1/agent. Actual account/model availability is NOT VERIFIED; all deterministic fixtures use synthetic model identifiers. Existing PHP >=8.4.1 lock/cPanel parity requirements remain.

Acceptance: PARTIALLY COMPLETE pending authorized live provider/model tests and deferred image/R2 prerequisites. Current A–Q report: TESTING.md. Earlier sections are historical.

<!-- phase10-end -->

## Phase 09 implementation status (2026-12-04)

Phase 09 authorizes the supported S3 adapter. Installed: league/flysystem-aws-s3-v3 3.35.3 (^3.0), aws/aws-sdk-php 3.411.1, aws/aws-crt-php 1.2.7, mtdowling/jmespath.php 2.11.0 and symfony/filesystem 8.2.0. Laravel 13.45.0, PHP 8.5.13, MySQL 8.4.9, Blade, Bootstrap 5.3.9 and jQuery 3.8.0 remain in place. No image service/library or production Node backend was added. Native GD + Fileinfo + EXIF handle images; real JPEG/PNG/WebP/AVIF decode/encode tests passed locally. cPanel capabilities remain unverified. Composer validation/platform/audit passed; no advisories found.

The locked symfony/filesystem 8.2.0 dependency requires PHP >=8.4.1 (verified from composer.lock); provision a compatible production PHP version and run check-platform-reqs on cPanel. Laravel-level version support alone does not satisfy this lock.

Current acceptance: PARTIALLY COMPLETE until actual owner-approved R2/private-public/CDN verification. Evidence and pending matrix: TESTING.md, Phase 09 A–Q report. Earlier phase records below are historical.

| Layer | Status | Technology / constraint |
|---|---|---|
| Backend | Required | Laravel 13.x, pinned compatible patch |
| Runtime | Required | PHP `^8.4.1` for the current dependency lock; PHP 8.5.13 verified locally. Check the cPanel web and CLI versions and platform requirements. |
| Templates | Required | Blade server-rendered views |
| UI | Required | Bootstrap 5.x, HTML5, CSS |
| JS | Required | Minified jQuery; minimal custom JS; Bootstrap 5 bundle only if needed |
| Database | Approved (`D01`) | MySQL (`InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`, unsigned `BIGINT` PKs); local dev/test verified on `8.4.9`; cPanel DB version pending (`D03`) |
| Media | Required | Cloudflare R2, S3-compatible adapter; verify compatible dependency |
| CDN/cache | Proposed implementation | Cloudflare CDN + Laravel cache; backend cache driver pending |
| Deployment | Required | cPanel with secure public root and scheduled tasks |
| AI | Pending | Provider/model/access/quotas not selected |
| Social/ad | Pending credentials | Official provider APIs and approved ad network |
| QA | Proposed | Laravel's supported test runner and approved browser automation tooling |

## Version and build rules
Check `php -v`, `php -m`, `composer --version`, `composer check-platform-reqs`, database connectivity, actual web SAPI PHP version, file permissions, available build tools and cron limits. Confirm Composer dependencies against Laravel 13, lock exact versions and audit dependencies. No uncontrolled CDN scripts, duplicate jQuery or Bootstrap versions, unnecessary SPA/JS build dependencies, or package upgrades without evidence. If a local build tool is chosen, build assets before upload; no Node runtime requirement is assumed for cPanel production.

Check required Laravel extensions against the actual release documentation; verify PDO driver, TLS, image processing capabilities and R2 integration. Do not commit .env or keys. Record the verified versions and host limitations in CHANGELOG.

## Official references (checked 2026-12-03; recheck during build)
- Laravel release support: https://laravel.com/docs/13.x/releases
- Laravel deployment: https://laravel.com/docs/13.x/deployment
- Laravel queues: https://laravel.com/docs/13.x/queues
- Laravel scheduling: https://laravel.com/docs/13.x/scheduling
- R2 custom domain caching: https://developers.cloudflare.com/cache/interaction-cloudflare-products/r2/

## Phase 00.1 environment & compatibility verification (2026-12-04)
- **Official Laravel 13 requirements (verified via Context7 `/laravel/docs` `13.x`):** Supports PHP `8.3–8.5`; requires `Ctype`, `cURL`, `DOM`, `Fileinfo`, `Filter`, `Hash`, `Mbstring`, `OpenSSL`, `PCRE`, `PDO`, `Session`, `Tokenizer`, and `XML`; supports MySQL `5.7+` (JSON where clauses `8.0+`) and MariaDB `10.3+`.
- **Local development environment (read-only verified):**
  - PHP `8.5.13` (`PATH`, WinGet NTS x64) with all 13 required Laravel 13 extensions plus `pdo_mysql` (`mysqlnd 8.5.13`), `mysqli`, `pdo_sqlite`, `gd`, `intl`, `exif`, `bcmath`, `zip`, `zlib`, `Zend OPcache`. Secondary PHP `8.5.12` also exists in `herd-lite\bin`.
  - Composer `2.8.12`, Laravel Installer `5.32.0`, Git `2.56.1.windows.2`, Node `v24.20.0`, npm `11.19.0`.
  - Local MySQL binaries found off-PATH: MySQL Community Server `8.4.9` (`C:\Program Files\MySQL\MySQL Server 8.4\bin`), Laragon MySQL `8.4.3` and `8.0.30` (`C:\laragon\bin\mysql`), with Laragon data directories `mysql-8` and `mysql-8.4`. No MySQL/MariaDB Windows service is registered, no `mysqld` process is running, and no `.env`/DB connection is configured.
- **Pending approvals & unverified production constraints:**
  - `D01` (MySQL engine approval & credentials) remains **PENDING OWNER APPROVAL**; SQLite availability does not prove MySQL compatibility.
  - `D03` (cPanel production compatibility) remains **PENDING PRODUCTION VERIFICATION** — target host PHP web/CLI parity, extensions, Composer support, database server, outbound HTTPS, and cron/queue worker capabilities have not been inspected.

## Phase 00.2 isolated MySQL dev evaluation (2026-12-04)
- Existing Laragon data directories (`C:\laragon\data\mysql-8`, `C:\laragon\data\mysql-8.4`) contain pre-existing data/databases and must remain unmodified for strict project isolation.
- Recommended isolated local development instance (pending owner `D01` approval; not initialized in Phase 00): **MySQL Community Server `8.4.9`** (`C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe`), initialized only with a dedicated, project-isolated `--datadir` and port, using **InnoDB** and **`utf8mb4`**. Target cPanel MySQL/MariaDB version (`D03`) must still be verified so Phase 02 migrations remain compatible.

## Phase 01 installed foundation versions (2026-12-04)
- **Laravel Framework:** `laravel/framework` `v13.45.0` (`laravel/laravel` `v13.0.0`), `laravel/tinker` `3.2.0`; dev packages: `phpunit/phpunit` `12.5.45`, `laravel/pint` `1.32.3`, `laravel/pail` `1.3.0`, `mockery/mockery` `1.6.15`, `fakerphp/faker` `1.24.1`, `nunomaduro/collision` `8.9.6`.
- **PHP & Composer:** Active CLI `PHP 8.5.13` (`WinGet`), secondary `8.5.12` (`herd-lite`), `Composer 2.8.12`. `composer validate --strict`, `composer check-platform-reqs`, and `composer audit` (`No security vulnerability advisories found`) all passed. Note: `composer diagnose` reported upstream advisories affecting the global `Composer 2.8.12` PHAR itself (fixed in `2.11.3`; system software not upgraded without authorization).
- **Frontend Foundation Assets:** Removed default Tailwind CSS (`tailwindcss`, `@tailwindcss/vite`), `axios`, `concurrently`, and `vite.config.js`. Pinned `bootstrap@5.3.9` and `jquery@3.8.0` (`npm audit`: 0 vulnerabilities) with locally served minified assets (`public/assets/vendor/bootstrap/bootstrap.min.css`, `bootstrap.bundle.min.js`, `public/assets/vendor/jquery/jquery.min.js`) plus minimal `public/assets/css/app.css` and `public/assets/js/app.js` — requiring zero Node.js runtime on cPanel production.

## Phase 02 MySQL foundation verified (2026-12-04)
- **Approved Engine (`D01`):** MySQL `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`, unsigned `BIGINT` primary keys (`config/database.php` configured with `'engine' => env('DB_ENGINE', 'InnoDB')`).
- **Isolated Local Runtime:** Standalone MySQL `8.4.9` initialized at `C:\Users\User\AppData\Local\NewsAppMysql84\my.ini` (port `3307`, `127.0.0.1` loopback-only, UTC `+00:00`, strict SQL modes) with separate databases `news_app_dev` (`news_dev_user`, `.env`) and `news_app_test` (`news_test_user`, `.env.testing` gitignored). Pre-existing Laragon data directories untouched.
