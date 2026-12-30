#!/usr/bin/env bash
# Exercise real PHP responses on loopback without Azure settings or external traffic.
set -eu
unset DB_USER DB_PASSWORD RECOMMENDATIONS_FUNCTION_URL GOOGLE_OAUTH_CLIENT_ID
php -S 127.0.0.1:18762 -t "${1:-public}" >/dev/null 2>&1 &
pid=$!
trap 'kill "$pid" || true' EXIT
python - <<'PY'
from http.client import HTTPConnection
import json
import time
from tools.performance import timings
def fetch(path, method='GET'):
    c = HTTPConnection('127.0.0.1', 18762, timeout=4)
    try:
        c.request(method, path)
        r = c.getresponse()
        return r.status, r.headers, r.read()
    finally:
        c.close()
def request(path, method='GET'):
    status, headers, data = fetch(path, method)
    assert headers.get_content_type() == 'application/json', path
    return status, headers, json.loads(data)
for i in range(30):
    try:
        status, headers, body = request('/api/health.php')
        break
    except ConnectionRefusedError:
        time.sleep(.1)
else:
    raise RuntimeError('Local PHP server did not start')
assert status == 200 and body == {'status': 'ok'}
assert 'Set-Cookie' not in headers and 'no-store' in headers['Cache-Control']
assert request('/api/health.php','POST')[0] == 405
status, headers, body = request('/api/books.php?genre=Fantasy')
assert status == 503 and 'db_connect' in timings(headers['Server-Timing'])
assert request('/api/recommendations-proxy.php')[0] == 503
assert request('/api/order_status.php?order=' + 'a'*32)[0] == 401
for path in ['/', '/login.php', '/register.php', '/privacy.php', '/assets/shop.css',
             '/assets/cover-fallback.js', '/assets/recommendations.js', '/assets/order_tracking.js']:
    status, _, data = fetch(path)
    assert status == 200 and data, (path, status)
from pathlib import Path
for token in Path('public').glob('google*.html'):
    assert fetch('/' + token.name)[2] == token.read_bytes()
for page in ['admin', 'account', 'privacy_center', 'oauth_callback', 'oauth_google', 'success']:
    status, headers, _ = fetch('/' + page + '.php')
    assert status == 303 and headers['Location'] == ('register.php' if page == 'success' else 'login.php'), page
for path in ['/_bootstrap.php', '/_app/Views/Admin/admin.php', '/_app/Infrastructure/database.php',
             '/db/01_prepare_real_books.sql', '/README.md', '/tests/shop_helpers_test.php']:
    assert fetch(path)[0] == 404, path
print('PHP health and dependency failure responses passed')
PY
