# Measuring Starbound Books

## Baseline from Azure Monitor

On 30 December 2026 the rolling one-day view for firstwebpage-cs in Italy North showed 601 requests, an average response time of 2.18 seconds and zero HTTP 5xx responses on one Free F1 instance. The screenshots do not record the exact start and end times. These are mixed requests across the app. They do not establish uptime, unique visitor counts, concurrent capacity or a cause for slow responses.

Save the two screenshots together, mask the subscription ID and keep the one-day selector visible. For the next capture use Azure Monitor Metrics with explicit UTC start/end times. Record Requests (Sum), Response Time (Average), Http Server Errors (Sum), the instance count, deployment commit and workload. Use a full post-deployment day with similar traffic. Avoid comparing overlapping windows as independent samples.

## What each check measures

- GET /api/health.php checks PHP liveness. It returns 200 and a small JSON status without sessions, Azure SQL or calls to other services. No Azure Health Check setting is changed.
- GET /api/books.php?genre=Fantasy checks SQL connectivity and catalogue data. The check expects at least one active Fantasy book. An empty selection fails this demo check even if SQL is online.
- Developer tools → Network → Response Headers shows Server-Timing on the catalogue page and books API. db_connect measures acquiring a connection and catalogue_sql measures execution plus fetching rows in milliseconds. Neither measures browser rendering.
- The recommendations proxy reports recommendations for its outbound request including network and Function time. An unconfigured proxy can fail before a timing exists. Response bodies, SQL and customer details are never saved in the report.

## Running a comparison

Only use an authorised deployment after resolving the outstanding Safe Browsing warning. Use Python 3.11 or newer. In PowerShell set STARBOUND_APP_HOST to the hostname from App Service Overview, without the scheme or a path. Run from the repository root.

~~~powershell
$env:STARBOUND_APP_HOST = 'REPLACE_WITH_APPROVED_APP_HOSTNAME'
python tools/performance.py smoke
python tools/performance.py compare | Out-File -Encoding utf8 run-before.json
~~~

Smoke sends one liveness request and one catalogue request. It checks HTTPS, status and payload and does not follow redirects. For automatic checks after main deployments set GitHub Actions repository variables STARBOUND_APP_HOST and STARBOUND_SMOKE_ENABLED (true) after clearance. Leave the flag unset to skip. Failure is reported after deployment and does not roll back Azure.

Compare starts with the same two probes, then 20 sequential catalogue requests, 10 pairs of catalogue requests and five sequential recommendation requests. Batches pause one second between starts after completion. There are at most 47 client requests, two in flight. The Function may make additional catalogue calls. Stop after the first failed batch. No login, writes, retries or real payments. Usage can count towards Azure quotas and charges. No scheduled load job.

The first catalogue request is reported separately and may include startup. It does not prove a cold start. Each client sample uses a fresh HTTPS connection. Success requires a valid response with the expected data. A status of 0 means no HTTP status was received. Check failures before interpreting timings. The report gives mean, median, nearest-rank p95 and maximum for successful requests, and means for available server timings. With five samples p95 is the maximum.

## Evidence for PRES1

Repeat three times on the same client under comparable conditions. Record the commit, UTC window, failures, median and p95 per stage. After changing one factor, repeat as run-after.json. Compare like stages only. For example a high db_connect figure suggests investigating connection acquisition or database wake-up. A high recommendations time merits checking Function duration. A slow overall request with fast server timings calls for more investigation before changing the database.

| Commit and UTC | Stage | Attempts | Failures | Median ms | p95 ms | Mean db_connect ms | Mean catalogue_sql ms |
|---|---|---:|---:|---:|---:|---:|---:|
| Before | Sequential | | | | | | |
| Before | Pairs | | | | | | |
| After | Sequential | | | | | | |
| After | Pairs | | | | | | |

Do not compare endpoint p95 with the portal average. Two simultaneous requests are a small concurrency comparison, not evidence of high-volume scalability or deployed load balancing. Keep scaling proposals separate from observed results.
