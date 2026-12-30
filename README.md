# Starbound Books

A CloudCart coursework bookshop built with PHP, Azure SQL and a Python Azure Function. The eight titles are published books. Prices, stock, payments and delivery are simulations. Use fictional customer details.

## Finding the code

| Directory | Responsibility |
| --- | --- |
| `public/` | Web root, page controllers, JSON endpoints in `api/`, browser assets and Google verification |
| `app/Views/` | Shared layout and templates for Store, Account, Auth, Admin and Info |
| `app/Auth/` | Reader and administrator access, Google sign-in and authenticator codes |
| `app/Shop/` | Catalogue, basket, payments and order transitions |
| `app/Http/` | Sessions, CSRF protection, redirects and response headers |
| `app/Infrastructure/` | SQL Server access and performance timing |
| `app/Privacy/` | Reader activity, export and account deletion |
| `db/` | Numbered Azure SQL scripts |
| `python-function/` | Independently deployed recommendation service |
| `tests/`, `tools/` | Automated checks, packaging and performance measurements |

For example, `/catalog.php` runs `public/catalog.php`, which loads `public/_bootstrap.php` and renders `app/Views/Store/catalog.php`. Browser URLs and the Google callback path stay the same.

## Run locally

From the repository root with PHP 8.2 on your PATH, run

```sh
php -S 127.0.0.1:8000 -t public
```

Open http://127.0.0.1:8000/ to preview the homepage. Database-backed pages require the Microsoft SQL Server PHP extension and access to a configured database. Use a separate development database for local testing. Set both server and database explicitly to override the Azure defaults.

Azure App Service application settings (Configuration / Environment variables):

| Name | Purpose |
| --- | --- |
| `DB_USER` | Azure SQL login; never commit it |
| `DB_PASSWORD` | Azure SQL password; never commit it |
| `DB_SERVER` | Optional, defaults to `tcp:callum-sql-italy.database.windows.net,1433` |
| `DB_NAME` | Optional, defaults to `callumitaly` |

The App Service must support PHP and Microsoft's `sqlsrv` extension and have network access to SQL.

A previous public commit reportedly exposed an Azure SQL credential. **Rotate/revoke it if it was ever valid**; changing README or deleting the file does not remove secrets from Git history.

## Database and account setup

Reorganising the PHP files requires no SQL changes. For a new database, run each script separately in order.

1. Follow the [catalogue guide](docs/CATALOGUE.md) for scripts 01 and 02. **Script 02 clears baskets and replaces demo inventory.** Skip reseeding an existing deployment.
2. Apply [customer features](db/03_customer_features.sql). The [legacy reader import](db/04_import_legacy_readers_optional.sql) is optional.
3. Apply [administrator security](db/05_admin_security.sql), then [reader privacy](db/06_customer_privacy.sql).

Follow the [customer setup guide](docs/CUSTOMER_FEATURES_SETUP.md) for Google OAuth and the MFA encryption key. Administrators need an [individual grant and MFA](docs/ADMIN_SETUP.md). Use disposable readers for [privacy tests](docs/READER_PRIVACY.md). See [recommendations](docs/RECOMMENDATIONS.md) for the separate Function App.

## Testing and deployment

```sh
php tests/shop_helpers_test.php
php tests/customer_features_test.php
php tests/performance_test.php
python -m unittest discover -s tests -p test_performance.py
bash tests/monitoring_http.sh
```

The full privacy fixture runs in CI using SQLite with the SQL Server extension disabled. See [performance monitoring](docs/PERFORMANCE.md) for benchmarking.

GitHub Actions builds a fresh `dist/` with `python tools/package_web.py`. It copies the public files to the deployment root and PHP modules to `_app/` for Azure App Service. Modules reject direct requests. The build checks HTTP responses against both layouts. Pushes to `main` deploy to `firstwebpage-cs`. Keep the repository root outside the web root.

## What to test for your coursework

1. Load the homepage, book covers, the two genre filters, author search and price sort.
2. Confirm eight active ISBN records in SQL. Broken cover fetches should fall back to CSS artwork; an unavailable ISBN cover is not a database error.
3. Add books to the basket and update quantities.
4. Complete checkout using **fake** name, email and shipping address, check that a saved order appears and SQL stock falls.
5. Verify that ordering more books than exist cannot oversell stock.
6. Sign in as an approved administrator with MFA and edit a book's price/stock, then confirm changes appear on the site.
7. Call `/api/books.php` and confirm JSON contains only published active products, no credentials or customer data.
8. Test the existing Python Azure Function read-only recommendations API; then run the additional customer-feature checks in `docs/CUSTOMER_FEATURES_SETUP.md`.

**Limitations:** No real payments, fulfilment provider or real retailer inventory. Google OAuth needs external provider credentials before it works. MFA requires a separate Azure encryption key and offers recovery codes for administrators only. Legacy guest orders are not automatically linked to accounts. Verification, GDPR rights workflows, production identity assurance and scale-out sessions still require more work before a real e-commerce launch.
