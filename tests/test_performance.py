import os
import unittest
from unittest.mock import patch
from tools import performance as perf


def result(ms, ok=True):
    return {'ok': ok, 'ms': ms, 'timing': {}}


class PerformanceTests(unittest.TestCase):
    def test_scope(self):
        for host in ['other.azurewebsites.net', 'firstwebpage-cs.azurewebsites.net/private', '']:
            with patch.dict(os.environ, STARBOUND_APP_HOST=host), self.assertRaises(SystemExit):
                perf.hostname()

    def test_payload(self):
        self.assertTrue(perf.valid('health', {'status': 'ok'}))
        self.assertFalse(perf.valid('health', {'status': 'error'}))
        item = {'title': 'Test', 'genre': 'Fantasy'}
        self.assertTrue(perf.valid('catalogue', {'count': 1, 'books': [item]}))
        self.assertFalse(perf.valid('catalogue', {'count': 0, 'books': []}))
        self.assertFalse(perf.valid('recommendations', {'count': 4, 'recommendations': [item]*4}))

    def test_timings(self):
        self.assertEqual(perf.timings('db_connect;dur=20.25, catalogue_sql;dur=3, other;dur=9'),
                         {'db_connect': 20.25, 'catalogue_sql': 3})
        stats = perf.summary([result(i) for i in range(1, 21)] + [result(999, False)])
        self.assertEqual((stats['failed'], stats['p95_ms'], stats['median_ms']), (1, 19, 10.5))

    @patch('tools.performance.time.sleep')
    def test_limits_and_early_stop(self, _):
        stages = perf.run('fixture', 'compare', lambda *args: result(3))['stages']
        self.assertEqual([len(s['samples']) for s in stages], [1, 1, 20, 20, 5])
        self.assertEqual(len(perf.run('fixture', 'smoke', lambda *args: result(1))['stages']), 2)
        self.assertEqual(len(perf.run('fixture', 'compare', lambda *args: result(1, False))['stages']), 1)


if __name__ == '__main__':
    unittest.main()
