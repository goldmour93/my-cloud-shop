"""Small, read-only Starbound Books checks. Python 3.11+, standard library only."""
import argparse
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime, timezone
from http.client import HTTPSConnection, HTTPException
import json
import math
import os
import re
from statistics import mean, median
import time

ROUTES = {
    'health': '/api/health.php',
    'catalogue': '/api/books.php?genre=Fantasy',
    'recommendations': '/api/recommendations-proxy.php?genre=Fantasy',
}
METRICS = ('db_connect', 'catalogue_sql', 'recommendations')
MAX_BYTES = 1048576


def utc():
    return datetime.now(timezone.utc).isoformat(timespec='seconds')


def hostname():
    host = os.environ.get('STARBOUND_APP_HOST', '').lower()
    if not re.fullmatch(r'firstwebpage-cs(?:-[a-z0-9]+\.italynorth-01)?\.azurewebsites\.net', host):
        raise SystemExit('Set STARBOUND_APP_HOST to the approved firstwebpage-cs hostname only.')
    return host


def valid(route, data):
    if route == 'health':
        return data == {'status': 'ok'}
    if not isinstance(data, dict):
        return False
    books = data.get('books' if route == 'catalogue' else 'recommendations')
    limit = 100 if route == 'catalogue' else 3
    return (isinstance(books, list) and 0 < len(books) <= limit
            and type(data.get('count')) is int and len(books) == data['count']
            and all(isinstance(b, dict) and b.get('genre') == 'Fantasy'
                    and isinstance(b.get('title'), str) and b['title'].strip() for b in books))


def timings(header):
    result = {}
    for part in header.split(','):
        key, _, value = part.strip().partition(';dur=')
        if key in METRICS and re.fullmatch(r'[0-9]{1,9}(?:\.[0-9]+)?', value):
            result[key] = float(value)
    return result


def sample(host, route):
    start = time.perf_counter()
    conn = HTTPSConnection(host, timeout=30)
    entry = {'utc': utc(), 'status': 0, 'ok': False, 'timing': {}}
    try:
        conn.request('GET', ROUTES[route], headers={'Accept': 'application/json'})
        response = conn.getresponse()
        entry['status'] = response.status
        entry['timing'] = timings(response.getheader('Server-Timing', ''))
        if response.status == 200 and response.headers.get_content_type() == 'application/json':
            body = response.read(MAX_BYTES + 1)
            if len(body) <= MAX_BYTES:
                entry['ok'] = valid(route, json.loads(body.decode('utf-8')))
    except (OSError, HTTPException, ValueError, RecursionError):
        pass
    finally:
        conn.close()
    entry['ms'] = round((time.perf_counter() - start) * 1000, 2)
    return entry


def summary(entries):
    values = sorted(x['ms'] for x in entries if x['ok'])
    result = {'attempts': len(entries), 'failed': len(entries) - len(values)}
    if values:
        result.update(mean_ms=round(mean(values), 2), median_ms=round(median(values), 2),
                      p95_ms=values[math.ceil(.95 * len(values)) - 1], max_ms=values[-1])
    for key in METRICS:
        measured = [x['timing'][key] for x in entries if x['ok'] and key in x['timing']]
        if measured:
            result[key] = {'samples': len(measured), 'mean_ms': round(mean(measured), 2)}
    return result


def run(host, mode, fetch=sample):
    report = {'started_utc': utc(), 'mode': mode, 'stages': []}
    stages = [('health', 1, 1), ('catalogue', 1, 1)]
    if mode == 'compare':
        stages += [('catalogue', 1, 20), ('catalogue', 2, 20), ('recommendations', 1, 5)]
    for route, workers, count in stages:
        entries = []
        with ThreadPoolExecutor(max_workers=workers) as pool:
            for batch in range(count // workers):
                if batch:
                    time.sleep(1)
                results = list(pool.map(lambda _: fetch(host, route), range(workers)))
                entries.extend(results)
                if not all(row['ok'] for row in results):
                    break
        stats = summary(entries)
        report['stages'].append({'route': route, 'parallel_requests': workers,
                                 'summary': stats, 'samples': entries})
        if stats['failed']:
            break
    report['finished_utc'] = utc()
    return report


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('mode', choices=('smoke', 'compare'))
    report = run(hostname(), parser.parse_args().mode)
    print(json.dumps(report, indent=2))
    raise SystemExit(int(any(s['summary']['failed'] for s in report['stages'])))
