#!/usr/bin/python3
"""Publish a validated main commit. Install this file separately from the web root."""
import fcntl
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import time
from pathlib import Path

REPO = Path('/srv/facepaw')
STACK = Path('/srv/facepaw-stack')
WEB = Path('/var/www/facepaw')
STATE = Path('/var/lib/facepaw-deploy')
OVERRIDE = STACK / 'compose.override.yaml'
CURRENT = WEB / 'current'
COMPOSE = ['docker', 'compose']
BASE_AI = Path('/opt/facepaw-ai')
os.chdir(STACK)
os.umask(0o022)
os.environ['GIT_TERMINAL_PROMPT'] = '0'


def run(*args, **opts):
    return subprocess.run(args, check=True, **opts)


def read(*args):
    return run(*args, stdout=subprocess.PIPE, text=True).stdout.strip()


def git(*args):
    return read('git', '-C', REPO, *args)


def passed(sha):
    url = ('https://api.github.com/repos/JosephUriel/FacePaw/actions/workflows/'
           f'facepaw.yml/runs?event=push&branch=main&head_sha={sha}&per_page=5')
    runs = json.loads(read('curl', '-fsSL', '--max-time', '25', url))['workflow_runs']
    if not runs:
        print('Waiting for GitHub Actions', sha)
        return False
    job = runs[0]
    print(job['html_url'], job['conclusion'] or job['status'])
    return (job['head_sha'] == sha and job['event'] == 'push' and
            job['head_branch'] == 'main' and job['conclusion'] == 'success')


def smoke():
    base = 'https://facepaw.dev'
    def get(path):
        return read('curl', '-fsS', '--max-time', '15', '--resolve',
                    'facepaw.dev:443:127.0.0.1', base + path)
    if 'FacePaw' not in get('/') or 'google-callback.php' not in get('/iniciar-sesion'):
        raise RuntimeError('Homepage or Google login unavailable')
    if not json.loads(get('/api/login_google.php')).get('client_id'):
        raise RuntimeError('Google client unavailable')
    get('/mapa')
    run(*COMPOSE, 'exec', '-T', '-u', 'www-data', '-e',
        'TUPOINT_MASCOTAS_CONFIG=/etc/facepaw/config.php', 'web', 'php', '-r',
        'require "/var/www/facepaw/current/app/bootstrap.php";'
        'db()->query("SELECT 1 FROM usuarios LIMIT 1");'
        'if (!is_writable($config["upload_dir"])) exit(1);'
        '$ch=curl_init($config["ai_url"]."/health");'
        'curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);'
        'exit((json_decode(curl_exec($ch),true)["ok"]??false)?0:1);')


def stage(sha, old):
    # Only export regular Git files. Never run a deployment script from the candidate.
    if re.search(r'^(120000|160000) ', git('ls-tree', '-r', sha), re.M):
        raise RuntimeError('Review symlinks or submodules manually')
    with tempfile.TemporaryDirectory(dir=WEB / 'releases') as tmp:
        src = Path(tmp)
        archive = src / 'source.tar'
        git('archive', '--format=tar', '-o', archive, sha)
        run('tar', '-xf', archive, '-C', src)
        archive.unlink()
        web = src / 'public-release'
        web.mkdir()
        for item in src.iterdir():
            if item.name in ('api', 'app', 'assets', 'partials') or (
                    item.is_file() and re.fullmatch(r'[a-zA-Z][\w-]*\.php', item.name)
                    and item.name != 'config.php'):
                item.rename(web / item.name)
        for required in ['index.php', 'router.php', 'api/login_google.php', 'app/bootstrap.php']:
            if not (web / required).is_file():
                raise RuntimeError('Missing ' + required)
        (web / 'uploads').mkdir()
        (web / 'uploads/mascotas').symlink_to('/var/lib/facepaw/mascotas')
        mobile = web / 'app/google-mobile'
        prev = old / 'app/google-mobile'
        if all((mobile / f).read_bytes() == (prev / f).read_bytes()
               for f in ('composer.json', 'composer.lock')):
            shutil.copytree(prev / 'vendor', mobile / 'vendor')
        else:
            run('docker', 'run', '--rm', '-v', f'{mobile}:/app', '-w', '/app',
                'composer:2', 'install', '--no-dev', '--no-plugins', '--no-scripts',
                '--no-interaction', '--prefer-dist', '--no-progress')
        target = WEB / 'releases' / sha
        if not target.exists():
            web.rename(target)
        return target, prepare_ai(src / 'ia-service', sha, old.name)


def prepare_ai(src, sha, previous):
    if git('rev-parse', sha + ':ia-service') == git('rev-parse', previous + ':ia-service'):
        return None
    target = STACK / 'ai-releases' / sha
    target.parent.mkdir(exist_ok=True)
    if not target.exists():
        shutil.copytree(src, target)
    models = target / 'models'
    if not models.exists() and not models.is_symlink():
        models.symlink_to(BASE_AI / 'models')
    image = 'facepaw-ai:3fc4f9e'
    python = '/opt/facepaw-ai/venv/bin/python'
    if (src / 'requirements.txt').read_bytes() != (BASE_AI / 'requirements.txt').read_bytes():
        image = 'facepaw-ai:' + sha
        python = '/opt/runtime/bin/python'
        recipe = """FROM facepaw-ai:3fc4f9e
RUN apt-get update && apt-get install -y --no-install-recommends python3-venv
COPY requirements.txt /tmp/requirements.txt
RUN python3 -m venv /opt/runtime && /opt/runtime/bin/pip install --no-cache-dir torch --index-url https://download.pytorch.org/whl/cpu && /opt/runtime/bin/pip install --no-cache-dir -r /tmp/requirements.txt && /opt/runtime/bin/pip check
"""
        run('docker', 'build', '-t', image, '-f', '-', src, input=recipe, text=True)
    return json.dumps({'services': {'ai': {
        'image': image, 'working_dir': '/srv/ia',
        'volumes': [f'{target}:/srv/ia:ro'],
        'command': [python, '-m', 'uvicorn', 'main:app', '--host', '0.0.0.0', '--port', '8000']
    }}})


def point(target):
    link = WEB / '.current-next'
    link.unlink(missing_ok=True)
    link.symlink_to(target)
    link.replace(CURRENT)


def switch_ai(config):
    if config is None:
        OVERRIDE.unlink(missing_ok=True)
    else:
        tmp = OVERRIDE.with_suffix('.new')
        tmp.write_text(config)
        tmp.replace(OVERRIDE)
    run(*COMPOSE, 'up', '-d', '--no-build', '--no-deps', '--wait',
        '--wait-timeout', '120', 'ai')


def deploy():
    git('fetch', '--quiet', '--no-tags', 'origin', 'main')
    sha = git('rev-parse', 'origin/main')
    old = CURRENT.resolve(strict=True)
    failed = STATE / 'rejected'
    if old.name == sha or (failed.exists() and failed.read_text() == sha):
        return
    if not passed(sha):
        return
    target, ai = stage(sha, old)
    run(*COMPOSE, 'exec', '-T', '-u', 'www-data', 'web', 'sh', '-ec',
        'find "$1" -name "*.php" -type f -print0 | xargs -0 -n100 php -n -l >/dev/null; '
        'php -r \'require $argv[1]; exit(class_exists("Google\\\\Auth\\\\AccessToken")?0:1);\' '
        '"$1/app/google-mobile/vendor/autoload.php"', 'check', target)
    if git('ls-remote', 'origin', 'refs/heads/main').split()[0] != sha:
        print('Superseded by a newer push')
        return
    backup = OVERRIDE.read_text() if OVERRIDE.exists() else None
    try:
        if ai is not None:
            switch_ai(ai)
        point(target)
        smoke()
    except BaseException:
        point(old)
        failed.write_text(sha)
        if ai is not None:
            switch_ai(backup)
        print('Rolled back to', old.name)
        smoke()
        raise
    failed.unlink(missing_ok=True)
    (STATE / 'previous').write_text(old.name)
    print('Published', sha)
    # Retain recent releases and avoid disrupting requests still in flight.
    for folder in (WEB / 'releases').iterdir():
        if (folder not in (old, target) and re.fullmatch('[0-9a-f]{40}', folder.name)
                and folder.is_dir() and not folder.is_symlink()
                and time.time() - folder.stat().st_ctime > 7 * 86400):
            shutil.rmtree(folder)


if __name__ == '__main__':
    with (STATE / 'lock').open('w') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        if sys.argv[1:] == ['--check']:
            smoke()
            print('Health checks passed')
        else:
            deploy()
