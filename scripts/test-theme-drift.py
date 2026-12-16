import os
import subprocess
import tempfile
from pathlib import Path

guard = Path(__file__).with_name('check-theme-drift.py').resolve()
with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp)
    def git(*args):
        return subprocess.check_output(['git', *args], cwd=root, stderr=subprocess.DEVNULL).decode().strip()
    git('init', '-q')
    git('config', 'user.email', 'test@example.invalid')
    git('config', 'user.name', 'Test')
    (root / 'theme.js').write_text('old')
    git('add', 'theme.js')
    git('commit', '-qm', 'base')
    base = git('rev-parse', 'HEAD')
    (root / 'theme.js').write_text('new')
    git('commit', '-qam', 'release')
    backup = root / 'backup'
    backup.mkdir()
    (backup / 'theme.js').write_text('old')
    (backup / 'server-only.js').write_text('retain')
    env = dict(os.environ, DEPLOY_BASE_SHA=base)
    def check():
        return subprocess.run(['python3', str(guard), str(backup)], cwd=root, env=env,
                              capture_output=True, text=True)
    assert check().returncode == 0, 'A reviewed change from the deployed baseline should pass'
    assert (backup / 'server-only.js').read_text() == 'retain'
    (backup / 'theme.js').write_text('manual live edit')
    assert check().returncode != 0, 'An unreviewed live edit must stop the deployment'
    (backup / 'theme.js').write_text('new')
    assert check().returncode == 0, 'An already-deployed release should pass'
    (backup / 'theme.js').write_text('old')
    env['DEPLOY_BASE_SHA'] = ''
    assert check().returncode != 0, 'An unknown baseline must not overwrite live changes'
print('PASS: deployment retains server-only files and rejects unreviewed live edits')
