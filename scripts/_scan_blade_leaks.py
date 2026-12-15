"""Scan Blade views for common source-leak patterns."""
from pathlib import Path
import re

root = Path(__file__).resolve().parents[1] / 'resources' / 'views'
patterns = [
    (re.compile(r"->\{\{\s*__\("), 'nested Blade inside property access'),
    (re.compile(r"__\([^)]*\\'\)"), 'escaped quote closing __() mid JS'),
    (re.compile(r"__\('\\'\s*\+"), '__() wrapping JS concat'),
    (re.compile(r"php artisan"), 'CLI command shown in UI'),
]

hits = []
for path in root.rglob('*.blade.php'):
    text = path.read_text(encoding='utf-8', errors='replace')
    for i, line in enumerate(text.splitlines(), 1):
        for rx, label in patterns:
            if rx.search(line):
                hits.append((str(path.relative_to(root.parent.parent)), i, label, line.strip()[:160]))

print(f'hits={len(hits)}')
for h in hits:
    print(f'{h[0]}:{h[1]} [{h[2]}] {h[3]}')
