"""One-time guarded release of the Christmas campaign and geometric generator."""
import errno
import io
import os
from pathlib import PurePosixPath
import secrets
import subprocess

from paramiko import AutoAddPolicy, SSHClient

BASE = 'ae3df5170f8fd9b16084486a156f8ca0b6cbccac'
ROOT = PurePosixPath('/htdocs/wp-content/themes/kreativfont.com')
ORDER = [
    'assets/font-generator/original-geometric-source.txt',
    'assets/pro-landing/kreativ-pro-font-families.webp',
    'assets/pro-landing/kreativ-pro-holiday-greetings.webp',
    'assets/pro-landing/kreativ-pro-merry-and-bright.webp',
    'assets/pro-landing/kreativ-pro-photo-packs.webp',
    'assets/pro-landing/kreativ-pro-tool-examples.webp',
    'licenses/generated-font-resale-v1.txt',
    'js/kreativ-original-geometric-worker.js',
    'js/kreativ-original-geometric.js',
    'css/kreativ-font-generator.css',
    'css/kreativ-header.css',
    'css/kreativ-pro-landing.css',
    'inc/original-geometric-generator.php',
    'functions.php',
    'inc/pro-workspace.php',
    'inc/pro-landing.php',
    'header.php',
]
RELEASE = subprocess.check_output(['git', 'rev-parse', 'HEAD^1'], text=True).strip()


def require_release_on_main():
    actual = subprocess.check_output(['git', 'ls-remote', 'origin', 'refs/heads/main'], text=True).split()
    if not actual or actual[0] != RELEASE:
        raise RuntimeError('Main changed before the production write')


def blob(revision, path):
    return subprocess.check_output(['git', 'show', f'{revision}:{path}'])


def installed(sftp, path):
    try:
        with sftp.open(str(path), 'rb') as file:
            return file.read()
    except OSError as error:
        if error.errno == errno.ENOENT:
            return None
        raise


def remove_if_present(sftp, path):
    try:
        sftp.remove(str(path))
    except OSError as error:
        if error.errno != errno.ENOENT:
            raise


def upload(sftp, path, data):
    sftp.putfo(io.BytesIO(data), str(path), file_size=len(data))
    if installed(sftp, path) != data:
        raise RuntimeError(f'SFTP upload verification failed for {path.name}')


changes = {}
for row in subprocess.check_output(['git', 'diff', '--name-status', BASE, RELEASE], text=True).splitlines():
    status, path = row.split('\t', 1)
    if path == 'scripts/audit-production.php' and status == 'M':
        continue
    if status not in ('A', 'M') or path not in ORDER:
        raise RuntimeError(f'Unexpected file in release: {path}')
    changes[path] = (None if status == 'A' else blob(BASE, path), blob(RELEASE, path))
if set(changes) != set(ORDER):
    raise RuntimeError('The release file list differs from the reviewed scope')

require_release_on_main()
with SSHClient() as ssh:
    ssh.load_system_host_keys()
    ssh.set_missing_host_key_policy(AutoAddPolicy())
    ssh.connect(os.environ['WP_SSH_HOST'], port=int(os.environ['WP_SSH_PORT']),
                username=os.environ['WP_SSH_USER'], password=os.environ['WP_SSH_PASSWORD'],
                look_for_keys=False, allow_agent=False, timeout=15, banner_timeout=15)
    with ssh.open_sftp() as sftp:
        current = {key: installed(sftp, ROOT / key) for key in ORDER}
        conflicts = [key for key, actual in current.items() if actual not in changes[key]]
        if conflicts:
            raise RuntimeError('Live files differ from main. Nothing written: ' + ', '.join(conflicts))
        pending = [key for key in ORDER if current[key] != changes[key][1]]
        suffix = secrets.token_hex(8)
        staged = {}
        applied = []
        try:
            for key in pending:
                path = ROOT / key
                try:
                    sftp.stat(str(path.parent))
                except OSError as error:
                    if error.errno != errno.ENOENT or path.parent != ROOT / 'assets/pro-landing':
                        raise
                    sftp.mkdir(str(path.parent))
                temp = path.with_name(f'.kf-{suffix}-{path.name}')
                staged[key] = temp
                upload(sftp, temp, changes[key][1])

            require_release_on_main()
            for key in pending:
                path = ROOT / key
                if installed(sftp, path) != current[key]:
                    raise RuntimeError(f'Live file changed while staging: {key}')
                sftp.posix_rename(str(staged[key]), str(path))
                applied.append(key)
                if installed(sftp, path) != changes[key][1]:
                    raise RuntimeError(f'Verification failed after replacing {key}')
                print(f'Published {key}', flush=True)
        except Exception:
            for key in reversed(applied):
                path = ROOT / key
                if installed(sftp, path) != changes[key][1]:
                    print(f'Live file changed after write and needs manual review: {key}', flush=True)
                    continue
                try:
                    if current[key] is None:
                        sftp.remove(str(path))
                    else:
                        upload(sftp, staged[key], current[key])
                        sftp.posix_rename(str(staged[key]), str(path))
                    print(f'Restored original {key}', flush=True)
                except OSError:
                    print(f'Failed to restore {key}', flush=True)
            raise
        finally:
            for temp in staged.values():
                remove_if_present(sftp, temp)
        print(f'{len(pending)} reviewed files deployed; all other server files preserved.', flush=True)
