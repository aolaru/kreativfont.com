#!/usr/bin/env python3
"""Refuse to replace a tracked theme file with unreviewed server edits."""
import os
import subprocess
import sys
from pathlib import Path

repo = Path.cwd()
backup = Path(sys.argv[1])
base = os.environ.get('DEPLOY_BASE_SHA', '')
valid_base = bool(base and set(base) != {'0'} and subprocess.run(
    ['git', 'cat-file', '-e', base + '^{commit}'], stdout=subprocess.DEVNULL,
    stderr=subprocess.DEVNULL, check=False).returncode == 0)
paths = subprocess.check_output(['git', 'ls-files', '-z']).decode().split('\0')
conflicts = []
for name in filter(None, paths):
    if name.startswith(('.github/', 'scripts/')) or name in ('.gitignore', 'README.md', 'robots.txt'):
        continue
    local, live = repo / name, backup / name
    if not local.is_file() or not live.is_file():
        continue
    desired, actual = local.read_bytes(), live.read_bytes()
    if desired == actual:
        continue
    previous = subprocess.run(['git', 'show', base + ':' + name], stdout=subprocess.PIPE,
                              stderr=subprocess.DEVNULL, check=False) if valid_base else None
    if previous is None or previous.returncode != 0 or previous.stdout != actual or previous.stdout == desired:
        conflicts.append(name)
if conflicts:
    print('Deployment stopped: live files differ from both the release and its reviewed base:')
    for name in conflicts:
        print('  ' + name)
    print('Review the saved theme backup and integrate the live changes before deploying.')
    sys.exit(1)
print('Live tracked files match the release or its reviewed base; server-only files will be retained.')
