#!/usr/bin/env python3
"""لحظة — اختبار حمل HTTP بسيط (stdlib فقط).

الاستخدام:
  python3 tests/load/http_load.py --base https://lahzaah.com \
      --paths /,/plans,/health --concurrency 20 --duration 30
"""
import argparse
import random
import ssl
import threading
import time
import urllib.request
import urllib.error
from concurrent.futures import ThreadPoolExecutor

def parse_args():
    p = argparse.ArgumentParser()
    p.add_argument('--base', required=True)
    p.add_argument('--paths', default='/')
    p.add_argument('--concurrency', type=int, default=10)
    p.add_argument('--duration', type=int, default=20)
    p.add_argument('--timeout', type=float, default=15)
    p.add_argument('--cookie', default='')
    p.add_argument('--max-errors', type=float, default=5.0)
    return p.parse_args()

def main():
    a = parse_args()
    paths = [x.strip() for x in a.paths.split(',') if x.strip()]
    base = a.base.rstrip('/')
    ctx = ssl.create_default_context()
    stop = time.time() + a.duration
    lock = threading.Lock()
    lat = []
    codes = {}
    errors = []

    def worker(idx):
        local_lat = []
        local_codes = {}
        local_err = []
        i = idx
        while time.time() < stop:
            path = paths[i % len(paths)]
            i += 1
            url = base + path
            req = urllib.request.Request(url, headers={'User-Agent': 'LahdhaLoadTest/1.0'})
            if a.cookie:
                req.add_header('Cookie', a.cookie)
            start = time.perf_counter()
            try:
                with urllib.request.urlopen(req, timeout=a.timeout, context=ctx) as resp:
                    resp.read(2048)
                    code = resp.status
            except urllib.error.HTTPError as e:
                code = e.code
            except Exception as e:
                code = 'ERR'
                local_err.append(f'{url} :: {type(e).__name__}: {e}')
            elapsed = (time.perf_counter() - start) * 1000
            local_lat.append(elapsed)
            local_codes[code] = local_codes.get(code, 0) + 1
        with lock:
            lat.extend(local_lat)
            for k, v in local_codes.items():
                codes[k] = codes.get(k, 0) + v
            errors.extend(local_err)

    t0 = time.perf_counter()
    with ThreadPoolExecutor(max_workers=a.concurrency) as ex:
        for idx in range(a.concurrency):
            ex.submit(worker, idx)
    total_time = time.perf_counter() - t0

    lat.sort()
    n = len(lat)
    def pct(p):
        return lat[min(n - 1, int(n * p))] if n else 0

    ok = sum(v for k, v in codes.items() if isinstance(k, int) and k < 500)
    bad = n - ok
    print('=== نتيجة اختبار الحمل ===')
    print(f'الهدف: {base} | التزامن: {a.concurrency} | المدة: {a.duration}s')
    print(f'الطلبات: {n} | المدة الفعلية: {total_time:.1f}s | RPS: {n / total_time:.1f}')
    print(f'الاستجابات: {codes}')
    print(f'نجاح: {ok} | فشل: {bad} ({bad / n * 100:.1f}%)' if n else 'no requests')
    print(f'زمن الاستجابة ms: mean={sum(lat)/n:.0f} p50={pct(.5):.0f} p90={pct(.9):.0f} p95={pct(.95):.0f} p99={pct(.99):.0f} max={lat[-1]:.0f}')
    for e in errors[:5]:
        print('ERR', e)

    if bad / n * 100 > a.max_errors if n else True:
        print('⚠️ تجاوز حد الأخطاء — أوقف الاختبار.')

if __name__ == '__main__':
    main()
