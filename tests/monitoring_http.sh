#!/usr/bin/env bash
# Exercise real PHP responses on loopback without Azure settings or external traffic.
set -eu
unset DB_USER DB_PASSWORD RECOMMENDATIONS_FUNCTION_URL
php -S 127.0.0.1:18762 >/dev/null 2>&1 &
pid=$!
trap 'kill "$pid" || true' EXIT
python - <<'PY'
from http.client import HTTPConnection
import json
import time
from tools.performance import timings
def request(path, method='GET'):
    c = HTTPConnection('127.0.0.1', 18762, timeout=4)
    try:
        c.request(method, path)
        r = c.getresponse()
        assert r.headers.get_content_type() == 'application/json'
        return r.status, r.headers, json.loads(r.read())
    finally:
        c.close()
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
print('PHP health and dependency failure responses passed')
PY
