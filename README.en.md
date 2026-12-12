<p align="center"><img src="docs/assets/banner.svg" width="100%" alt="SuratKilat: an Indonesian formal letter generator"></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

<p align="center">
<a href="README.md">🇮🇩 Bahasa Indonesia</a> · <strong>🇬🇧 English</strong>
</p>

<p align="center">
A generator for formal and semi-formal letters in Indonesian. Fill in a short form, see the result instantly, then download it as an A4 PDF.
</p>

---

## About the project

Looking for a sample leave letter, job application, or power of attorney usually ends with copying some text and replacing the names, dates, and addresses one by one. The result is often untidy and does not necessarily follow Indonesian letter-writing conventions.

SuratKilat is built to cut that process short. Visitors pick a letter type, fill in a tailored form, and the letter is assembled automatically in the standard format on the right side of the screen. No account is required, and nothing you type is stored on the server.

The project is also designed as a complete Laravel application example: from data modeling, a custom template engine, and PDF export, to SEO, security, performance, and automated testing. Each of these is explained below so it is easy to trace.

> **Note:** The letters themselves are generated in Indonesian. This document is an English translation of the project README.

## Key features

**For visitors**

- **Ten letter types** in three categories: Leave Letters, Employment and Internship Letters, and Administrative Letters.
- **Dynamic forms** that differ for each letter type, with validation and error messages in Indonesian. Errors only appear after a field has been touched, so the form is not covered in red messages when it first opens.
- **Live preview.** Every change in the form is reflected in the letter immediately. Required fields that are still empty are shown as placeholders, for example `[Nama Lengkap]`.
- **Print-ready A4 PDF download**, or **copy the letter text** with one click.
- **Writing guides, sample letters, and an FAQ** on every letter page.
- **Mobile-friendly**, tested down to a 360 px screen width.
- **No account and no stored input.** What you type only lives on the page and in the request being processed.

**For developers and maintainers**

- **Adding a letter only requires adding data.** One letter is one definition class (field schema, body template, FAQ, and sample data); no component or route code needs to change.
- **All site settings live in `.env`**: site name, contact details, ad ID, analytics ID, log retention period, and cookie banner.
- **Ads and analytics are off by default** until their IDs are filled in, which keeps local and staging environments safe.

### Available letters

| Category                        | Letter types                                                                    |
| ------------------------------- | ------------------------------------------------------------------------------- |
| Leave Letters                   | Sick Leave, School Absence, Work Absence                                        |
| Employment and Internship       | Job Application, Resignation, Leave Request, Internship (Magang/PKL) Application |
| Administrative Letters          | Power of Attorney, Statement Letter, Certificate of Residence                   |

Sample PDF output for every letter is available in [`docs/contoh-hasil`](docs/contoh-hasil), so you can see the final result without running the app.

## How to use

1. Open the home page and choose a category, or go straight to a letter type.
2. Fill in the form. The preview beside it updates as you type.
3. Once all required fields are filled, choose **Download PDF** or **Copy text**.
4. If some fields are incomplete, pressing either button shows all the errors at once.

The generated letters are samples and a formatting aid. Every institution may have its own requirements, so check the requirements of whoever is requesting the letter.

## Stack and technology

| Layer                | Choice                                                                                          |
| -------------------- | ----------------------------------------------------------------------------------------------- |
| Language & framework | PHP 8.3 or newer, Laravel 13                                                                    |
| Dynamic UI           | Livewire 4 and Alpine.js                                                                        |
| Presentation         | Blade, Tailwind CSS v4, daisyUI v5 (custom theme), Instrument Sans font                         |
| Frontend build       | Vite 8                                                                                          |
| PDF export           | `barryvdh/laravel-dompdf`                                                                       |
| Database             | SQLite (local and CI), portable schema for other databases                                      |
| Testing              | Pest 4, Playwright, axe-core, Lighthouse CI, `node --test`                                      |
| Code quality         | Laravel Pint, Larastan (PHPStan level 5), `declare(strict_types=1)` across all application code |
| CI                   | GitHub Actions                                                                                  |

## Technical decisions worth a look

All architectural decisions are recorded as ADRs in [`docs/adr`](docs/adr), complete with context, rationale, and consequences. In summary:

**A custom template engine.** Letter bodies are written in a small syntax (`{{ key }}`, `{{#if}}`, `{{else}}`, `{{/if}}`) that `TemplateParser` turns into a data tree, which `LetterRenderer` then interprets. There is no `eval`, no function calls, and no free-form expressions. User-supplied values are inserted after the template has been parsed, so text such as `{{ ... }}` typed by a user is never interpreted. The preview, the PDF, and the copied text all use the same single render result.

**Forms built from a schema.** Validation rules, labels, and initial values come from `FieldSchemaBuilder` rather than being written per letter. A single Livewire component (`LetterGenerator`) serves every letter type. All fields are re-validated on every change, so cross-field errors, such as an end date earlier than the start date, are always up to date.

**Safe and consistent PDFs.** Downloads use a plain POST form instead of a Livewire action, so server-side re-validation and rate limiting live at the route level. The PDF is generated in memory without writing user input to disk, with external resources and PHP inside the template disabled. The font automatically switches to DejaVu Serif when the letter contains characters outside Windows-1252. The last paragraph and the signature block are kept together so a signature never ends up alone on a new page.

**SEO and structured data.** JSON-LD (BreadcrumbList, WebSite, WebApplication, FAQPage) is produced by pure, tested classes. The sitemap and `robots.txt` are generated dynamically, and `robots.txt` blocks the entire site outside production so staging is not indexed. Guide content is stored as PHP files in `database/content/letters`, protected by quality tests (structure, minimum length, uniqueness, and internal link validity).

**Responsible cookie consent and ads.** The cookie banner is written in framework-free JavaScript, and its logic is tested separately. Ads and analytics are not loaded until the visitor consents. Ads are also not served to visitors from the EEA, the UK, and Switzerland, because a simple banner is not a certified CMP. The decision is made through the `GET /ads/eligibility` endpoint, which reads `CF-IPCountry`, so letter pages can remain cacheable.

**Two-level cache.** Public pages without tokens (home, categories, static pages) are fully cached, with a content check as a safeguard so that pages containing a CSRF token or a Livewire component are never stored. Letter pages are not fully cached; their fragments are. All cache keys use a global version, so clearing is just `php artisan pages:flush`.

**Layered security.**

- A Content-Security-Policy that starts in `report-only` mode (reports go to `POST /csp-report`), with an `enforce` option once the observation period is clean.
- HSTS (production and HTTPS only), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and `Permissions-Policy`.
- Rate limiting: PDF downloads at 10 per minute and 60 per hour per IP, Livewire updates at 300 per minute, and CSP reports at 30 per minute.
- Output is escaped in the view layer, and only keys present in the schema are passed to the renderer.

**Accessibility enforced automatically** on three layers: a static HTML audit in feature tests, theme color-contrast tests read directly from `app.css`, and axe-core in the browser.

## Testing and quality

- More than 250 Pest test cases (unit and feature) covering the template engine, schema validation, PDF rendering, SEO, the sitemap, security headers, caching, query budgets, and content completeness.
- JavaScript tests with `node --test` for cookie consent, button actions, and theme contrast.
- Around 30 Playwright end-to-end scenarios across three device profiles (360 px phone, typical phone, and desktop) for the main flow, responsiveness, accessibility, and cookies and security.
- Lighthouse CI with targets of over 90 for performance, accessibility, and SEO, CLS under 0.1, and LCP under 2.5 seconds.
- GitHub Actions runs dependency audits (`composer audit`, `npm audit`), Pint, Larastan, JavaScript tests, and Pest on every push and pull request.

## Project structure

```
app/
  Http/Controllers/        Home, categories, letter pages, PDF, sitemap, robots, CSP, ad eligibility
  Http/Middleware/         SecurityHeaders, CachePublicPage
  Livewire/                LetterGenerator (dynamic form and preview)
  Services/Letter/         TemplateParser, LetterRenderer, FieldSchemaBuilder, DateFormatter, PdfExporter
  Services/Seo/            JsonLd, SitemapBuilder, RobotsTxt
  Services/Security/       CspPolicy
  Services/Performance/    PageCache
  Services/Ads/            AdPolicy
database/
  migrations/              Categories, letter types, FAQs, articles
  seeders/Letters/         One definition class per letter type
  content/letters/         Guides and FAQs per letter
resources/                 Blade, Tailwind, JavaScript (consent, actions)
tests/                     Feature, Unit, e2e (Playwright), js (node --test)
docs/                      ADRs, daily guides, sample PDF output, sample Nginx config
```

## Installation

### Requirements

- **PHP 8.3 or newer** (with the usual Laravel extensions: `mbstring`, `xml`, `curl`, `zip`, `gd`, `pdo_sqlite`)
- **Composer** 2.x
- **Node.js** (the LTS version is recommended) and npm
- **Git**

SQLite is used by default, so no separate database server is needed for local development.

### Local installation

```bash
# 1. Clone the repository
git clone https://github.com/your-username/suratkilat.git
cd suratkilat

# 2. One-shot setup: install dependencies, copy .env, generate the app key,
#    run migrations, and build frontend assets
composer setup

# 3. Seed the categories and the ten letter types
php artisan db:seed

# 4. Start the development server
composer dev                   # or: php artisan serve  and  npm run dev
```

The app runs at `http://localhost:8000`.

<details>
<summary>Prefer to run the steps manually instead of <code>composer setup</code>?</summary>

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite   # if using SQLite and the file does not exist yet
php artisan migrate

npm run build
php artisan db:seed
php artisan serve
```

</details>

### Verifying the installation

```bash
composer check                 # lint, static analysis, and tests in one go
```

If everything passes, open `http://localhost:8000`, pick a letter type, and try downloading a PDF.

### Production installation

The steps below are the typical Laravel deployment flow; adjust them to your own server.

```bash
git clone https://github.com/your-username/suratkilat.git
cd suratkilat

composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.production.example .env
php artisan key:generate
# edit .env: APP_URL, SITE_*, database settings, etc.

php artisan migrate --force
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Then:

1. Point your web server's document root to the `public/` directory. A sample Nginx configuration is available at [`docs/server/nginx.conf.contoh`](docs/server/nginx.conf.contoh).
2. Make sure `storage/` and `bootstrap/cache/` are writable by the web server user.
3. Turn on the full-page cache (`PAGE_CACHE`) and review `CSP_MODE` and `HSTS_ENABLED` (see [Configuration](#configuration)).
4. Behind Cloudflare or another proxy, set the trusted proxies so that rate limiting reads the visitor's real IP.

### Commonly used commands

```bash
composer test                  # the whole Pest suite
composer lint                  # check code style (Pint)
composer analyse               # static analysis (Larastan)
composer check                 # lint, analyse, and tests together

npm run test:js                # JavaScript tests
npm run e2e:install            # install Playwright browsers (once only)
npm run e2e                    # end-to-end tests (needs a seeded database)
npm run lighthouse             # Lighthouse audit

php artisan pages:flush        # clear the public page cache
```

## Configuration

Example files are provided as `.env.example` (local) and `.env.production.example` (production). The most relevant settings:

| Variable                                        | Purpose                                                                          |
| ----------------------------------------------- | -------------------------------------------------------------------------------- |
| `SITE_NAME`, `SITE_OWNER`, `SITE_CONTACT_EMAIL` | Site identity shown on the About, Contact, and Privacy Policy pages              |
| `SITE_COOKIE_BANNER`                            | Enables the cookie consent banner                                                |
| `SITE_LOG_RETENTION_DAYS`                       | How long logs are kept, as quoted in the Privacy Policy                          |
| `ADSENSE_CLIENT`, `ADSENSE_SLOT_CONTENT`        | Ad IDs; empty means no ads at all                                                |
| `GA4_ID`                                        | Analytics ID; only loaded after the visitor consents                             |
| `PAGE_CACHE`, `PAGE_CACHE_TTL`                  | Full-page cache (off by default, enable it in production)                        |
| `CSP_MODE`                                      | `off`, `report-only`, or `enforce`                                               |
| `HSTS_ENABLED`, `HSTS_MAX_AGE`                  | HSTS settings                                                                    |

A sample Nginx configuration is available at [`docs/server/nginx.conf.contoh`](docs/server/nginx.conf.contoh). Behind Cloudflare or another proxy, set the trusted proxies so that rate limiting reads the visitor's correct IP.

## Adding a new letter type

1. Copy one of the classes in `database/seeders/Letters/` and change `definition()` and `sample()`: category, title, field schema, body template, FAQ, and sample data.
2. Register the class in `LetterTypeSeeder`.
3. Add a guide file at `database/content/letters/{slug}.php`.
4. Run `php artisan db:seed --class=LetterTypeSeeder`.

The seeder rejects templates that use keys not present in the schema, so typos are caught before they reach visitors.

## Skills reflected in this project

- Modern Laravel application development: routing, Eloquent, migrations, seeders, factories, middleware, rate limiters, and clearly separated service classes.
- Livewire for reactive interfaces without leaving Blade, with SEO and caching in mind.
- Designing an injection-safe template parser and renderer.
- Server-side PDF generation, including font handling and page layout.
- Technical SEO: structured data, sitemap, robots, and quality-tested content.
- Web security: CSP, HSTS, security headers, rate limiting, server-side validation, and privacy protection.
- Performance: tiered caching strategy, tested query budgets, and Lighthouse targets.
- Accessibility and responsive design verified automatically.
- Software engineering practice: layered testing, static analysis, CI, dependency audits, and decision records through ADRs.

## Additional documentation

- [`docs/adr`](docs/adr): architecture decision records (stack, template syntax, dynamic forms, PDF export, SEO and cookies, and quality and security).
- `docs/HARI-1_Panduan.md` through `docs/HARI-6_Panduan.md`: day-by-day guides for Sprint 1 (in Indonesian).
- [`docs/contoh-hasil`](docs/contoh-hasil): sample PDFs for every letter type.

## Developer

Developed by Muhammad Prima Saifullah.

## License

This project is built on [Laravel](https://laravel.com), which is released under the [MIT license](https://opensource.org/licenses/MIT).
