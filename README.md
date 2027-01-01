# Starbound Books

**[Open the bookshop](https://firstwebpage-cs-gbgsh8dzdjg4d0aw.italynorth-01.azurewebsites.net/)** · [Browse the catalogue](https://firstwebpage-cs-gbgsh8dzdjg4d0aw.italynorth-01.azurewebsites.net/catalog.php) · [View the JSON API](https://firstwebpage-cs-gbgsh8dzdjg4d0aw.italynorth-01.azurewebsites.net/api/books.php?genre=Fantasy) · [GitHub Actions](https://github.com/goldmour93/my-cloud-shop/actions)

Starbound Books is a science fiction and fantasy bookshop built for the CloudCart project at Cardiff Metropolitan University. Readers can discover books, save favourites and follow an order from checkout to delivery. The shop runs on Azure App Service with Azure SQL Database and a Python recommendation service.

> **Coursework demo** — The books are real. Prices, stock, payments and deliveries are simulated. Use fictional customer details. No money changes hands and no orders are shipped.

## Explore the shop

| Area | What it does |
| --- | --- |
| Catalogue | Browse by genre, search by title or author, and sort by price. The homepage suggests available books by genre. |
| Basket and checkout | Add books before signing in, change quantities and place a simulated order. Checkout checks stock and calculates the total from stored prices. |
| Reader account | Save a wishlist, track orders, set up an authenticator app and export personal data through the Privacy Centre. |
| Administration | Authorised staff manage inventory and order status. Access requires an individual administrator grant and authenticator verification. |

## How the shop works

**Catalogue.** When a reader opens [the fantasy catalogue](https://firstwebpage-cs-gbgsh8dzdjg4d0aw.italynorth-01.azurewebsites.net/catalog.php?genre=Fantasy), [the PHP controller](public/catalog.php) validates the filter and requests matching books through the [catalogue module](app/Shop/catalogue.php). The [store template](app/Views/Store/catalog.php) renders the results. This separation lets the HTML page and the JSON API share catalogue logic.

**Checkout.** A basket holds a reader’s selections without reserving stock. At checkout, a SQL transaction reduces stock only if enough copies remain for each item. If any item fails that check, the transaction rolls back earlier reductions. Each order line keeps the title and price at purchase so later catalogue edits leave past receipts intact.

**Recommendations.** The browser calls a [PHP proxy](public/api/recommendations-proxy.php). A [Python Azure Function](python-function/function_app.py) reads the public books API and selects up to three available titles. It uses the same catalogue as the storefront without needing database credentials.

## Repository guide

| Location | Contents |
| --- | --- |
| [public/](public/) | Browser-facing PHP pages, [JSON endpoints](public/api/) and [CSS and JavaScript](public/assets/) |
| [app/Shop/](app/Shop/) and [app/Views/](app/Views/) | Shopping and order logic, page templates and shared layouts |
| [app/Auth/](app/Auth/), [app/Http/](app/Http/) and [app/Privacy/](app/Privacy/) | Authentication, sessions, request protection and account data controls |
| [app/Infrastructure/](app/Infrastructure/) | SQL Server connections and performance measurements |
| [db/](db/) | Numbered SQL scripts for the schema and demo inventory |
| [python-function/](python-function/) | Recommendation service and its tests |
| [tests/](tests/), [tools/](tools/) and [workflows](.github/workflows/) | Automated checks, benchmarks, packaging and deployment |

## Local development

To preview the homepage, run PHP from the repository root with `public/` as the web root.

```sh
php -S 127.0.0.1:8000 -t public
```

Open [127.0.0.1:8000](http://127.0.0.1:8000/). Catalogue, account and checkout features require Microsoft’s `sqlsrv` PHP extension and a configured SQL Server or Azure SQL development database.

<details>
<summary><strong>Database and environment settings</strong></summary>

For an isolated development database, set all four database variables before starting PHP. The application falls back to the Azure server and database names when those two settings are absent. Credentials belong in the environment, outside version control.

| Component | Environment variables |
| --- | --- |
| PHP database connection | `DB_SERVER`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` |
| Authenticator enrolment | `MFA_ENCRYPTION_KEY` (32 random bytes encoded as Base64) |
| Optional Google sign-in | `GOOGLE_OAUTH_CLIENT_ID`, `GOOGLE_OAUTH_CLIENT_SECRET`, `GOOGLE_OAUTH_REDIRECT_URI` |
| PHP recommendation proxy | `RECOMMENDATIONS_FUNCTION_URL` points to the deployed Function endpoint |
| Python Function | `BOOKS_API_URL` points to the shop’s public books API |

For a fresh database, run [the SQL scripts](db/) individually in order 01, 02, 03, 05 and 06. Script 04 is an optional legacy reader import.

> **Data reset** — Script 02 clears baskets and replaces demo inventory. It is intended for initial setup on an empty development database.

</details>

## Testing and deployment

The [GitHub Actions workflow](.github/workflows/main_firstwebpage-cs.yml) checks PHP, JavaScript and Python, runs the test suites and verifies HTTP responses against both the source and packaged layouts. Pushes to `main` deploy the PHP site to Azure App Service. The Python Function has a separate deployment workflow.

The [packaging script](tools/package_web.py) copies the contents of `public/` to the deployment root and the PHP modules to `_app/`. The [bootstrap file](public/_bootstrap.php) resolves the module path in both layouts. SQL scripts and tests stay outside the web package.

[Workflow run #47](https://github.com/goldmour93/my-cloud-shop/actions/runs/52969346127) shows a successful build, deployment and smoke test. The smoke test checks that PHP responds and the catalogue returns valid book data.

<details>
<summary><strong>Test commands and performance checks</strong></summary>

The test suites run on PHP 8.2 and Python 3.11. CI also checks the Azure Functions SDK import on Python 3.15. The full privacy test fixture uses `pdo_sqlite` with `sqlsrv` disabled. The HTTP checks use Bash.

```sh
php tests/shop_helpers_test.php
php tests/customer_features_test.php
php tests/performance_test.php
python -m unittest discover -s tests -p test_performance.py
python -m unittest discover -s python-function/tests
bash tests/monitoring_http.sh
```

[The performance tool](tools/performance.py) reads the deployed hostname from `STARBOUND_APP_HOST`, without a URL scheme or path. The workflow runs the post-deployment check on `main` when the repository variable `STARBOUND_SMOKE_ENABLED` is `true`.

| Command | Measurement |
| --- | --- |
| `python tools/performance.py smoke` | Health and catalogue response checks |
| `python tools/performance.py compare` | Sequential and paired catalogue requests, followed by recommendation timings |

</details>
