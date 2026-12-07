"""Builds storage/deploy/abroadigo-site-YYYY-MM-DD.zip: the whole website folder ready to unzip on the server
(code, built assets, media, originals, install lock), without .git, .env, logs, caches, backups or old bundles.
Also writes storage/deploy/env-production.txt (rename to .env on the server) for the given domain.
Usage: python scripts/dev/package-site.py abroadigo.nirjharkhan.com"""
import os, sys, zipfile, datetime, secrets, re

root = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
domain = sys.argv[1] if len(sys.argv) > 1 else 'example.com'
day = datetime.date.today().isoformat()
out = os.path.join(root, 'storage', 'deploy'); os.makedirs(out, exist_ok=True)
skip_dirs = {'.git', 'node_modules', os.path.join('storage', 'deploy'), os.path.join('storage', 'backups'), os.path.join('storage', 'seed-images')}
empty_dirs = {os.path.join('storage', 'logs'), os.path.join('storage', 'cache')}  # keep the folders, not their files
skip_files = {'.env', 'start.bat', 'stop.bat', 'set-admin-password.bat'}

zpath = os.path.join(out, f'abroadigo-site-{day}.zip')
n = 0
with zipfile.ZipFile(zpath, 'w', zipfile.ZIP_DEFLATED) as z:
    for d, dirs, files in os.walk(root):
        rel = os.path.relpath(d, root)
        if any(rel == s or rel.startswith(s + os.sep) for s in skip_dirs):
            dirs[:] = []; continue
        if any(rel == e or rel.startswith(e + os.sep) for e in empty_dirs):
            z.writestr(rel.replace(os.sep, '/') + '/.gitkeep', ''); dirs[:] = []; continue
        for f in files:
            if rel == '.' and f in skip_files: continue
            p = os.path.join(d, f)
            z.write(p, os.path.relpath(p, root).replace(os.sep, '/')); n += 1

env = open(os.path.join(root, '.env'), encoding='utf8').read()
key = re.search(r'^APP_KEY=(.*)$', env, re.M).group(1).strip()
prev = os.path.join(out, 'env-production.txt')
m = re.search(r'^ADMIN_PATH=(.+)$', open(prev, encoding='utf8').read(), re.M) if os.path.exists(prev) else None
admin = m.group(1).strip() if m else 'abg-office-' + secrets.token_hex(3)  # keep the live admin address once chosen
open(os.path.join(out, 'env-production.txt'), 'w', encoding='utf8', newline='\n').write(f"""# Rename this file to .env and put it in the website folder (next to app/ and public/).
APP_ENV=production
APP_DEBUG=false
APP_URL=https://{domain}
APP_KEY={key}
ADMIN_PATH={admin}

# From cPanel -> MySQL Databases (names usually start with your cPanel username, e.g. nirjhar_abroadigo)
DB_HOST=localhost
DB_PORT=3306
DB_NAME=CHANGE_ME
DB_USER=CHANGE_ME
DB_PASS=CHANGE_ME

SESSION_NAME=abroadigo_sess
TIMEZONE=Asia/Dhaka
""")
print(f'{zpath} ({os.path.getsize(zpath)/1e6:.1f} MB, {n} files)')
print(f'admin address: https://{domain}/{admin}')
