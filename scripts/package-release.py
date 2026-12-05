#!/usr/bin/env python3
"""Build a local cPanel release ZIP from a committed revision."""

import argparse
import hashlib
import json
import os
import re
import shutil
import stat
import subprocess
import tempfile
from pathlib import Path, PurePosixPath
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo


REPO = Path(__file__).resolve().parents[1]
SOURCE = (
    'app', 'artisan', 'bootstrap', 'composer.json', 'composer.lock', 'config',
    'database', 'deploy/cpanel.env.example', 'lang', 'public', 'resources',
    'routes', 'storage',
)


def run(*command, cwd=REPO, env=None, capture=False):
    return subprocess.run(command, cwd=cwd, env=env, check=True,
                          capture_output=capture).stdout


def sha256(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream, 'sha256').hexdigest()


def export_source(revision, build):
    source_zip = build.parent / 'source.zip'
    run('git', 'archive', '--format=zip', '-o', str(source_zip), revision, '--', *SOURCE)
    with ZipFile(source_zip) as archive:
        for member in archive.infolist():
            if member.is_dir():
                continue
            name = PurePosixPath(member.filename)
            if (name.is_absolute() or '..' in name.parts or '\\' in member.filename
                    or any(':' in part for part in name.parts)
                    or stat.S_ISLNK(member.external_attr >> 16)):
                raise ValueError(f'Unsupported Git archive entry: {name}')
            if name.parts[0] == 'storage' or str(name).startswith('bootstrap/cache/'):
                if name.name != '.gitignore' and str(name) != 'storage/app/public/.htaccess':
                    continue
            if str(name) == 'deploy/cpanel.env.example':
                name = PurePosixPath('.env.example')
            target = build.joinpath(*name.parts)
            target.parent.mkdir(parents=True, exist_ok=True)
            with archive.open(member) as source, target.open('xb') as output:
                shutil.copyfileobj(source, output)


def check_files(build):
    assets = (build / 'config/asset_versions.php').read_text(encoding='utf-8')
    entries = re.findall(r"'([^']+)' => '([a-f0-9]{16})'", assets)
    if not entries:
        raise ValueError('The committed asset manifest is empty')
    for name, expected in entries:
        if not sha256(build / 'public/assets' / name).startswith(expected):
            raise ValueError(f'Asset digest mismatch: {name}')

    files = []
    for item in build.rglob('*'):
        name = item.relative_to(build)
        if item.is_symlink() or any(part in ('.git', 'node_modules') for part in name.parts):
            raise ValueError(f'Unexpected checkout, build dependency or symlink: {name}')
        if item.is_file():
            if (item.name == 'auth.json' or item.name.startswith('.env') and name.as_posix() != '.env.example'
                    or item.suffix in ('.sql', '.sqlite', '.sqlite3', '.key', '.p12', '.pfx', '.log')):
                raise ValueError(f'Unexpected sensitive or runtime file: {name}')
            if item.suffix == '.pem' and b'PRIVATE KEY-----' in item.read_bytes():
                raise ValueError(f'Unexpected private key: {name}')
            files.append(item)
    return sorted(files, key=lambda item: item.relative_to(build).as_posix())


def package(args):
    composer = args.composer.resolve(strict=True)
    if composer.suffix.lower() != '.phar' or sha256(composer) != args.composer_sha256.lower():
        raise ValueError('Composer PHAR digest does not match the supplied checksum')
    revision = run('git', 'rev-parse', '--verify', '--end-of-options', args.revision + '^{commit}',
                   capture=True).decode().strip()
    output = args.output.resolve()
    output.mkdir(parents=True, exist_ok=True)
    filename = f'news2026-{revision[:12]}.zip'

    with tempfile.TemporaryDirectory(prefix='news2026-build-', dir=output) as work:
        build = Path(work) / 'release'
        export_source(revision, build)
        composer_env = os.environ.copy()
        for key in ('COMPOSER', 'COMPOSER_AUTH', 'COMPOSER_VENDOR_DIR'):
            composer_env.pop(key, None)
        composer_env.update(COMPOSER_HOME=str(Path(work) / 'composer-home'), COMPOSER_ROOT_VERSION='dev-main')
        composer_command = (args.php, '-d', 'opcache.enable_cli=0', str(composer), '--no-plugins', '--no-scripts')
        run(*composer_command, 'validate', '--strict', cwd=build, env=composer_env)
        run(*composer_command, 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader',
            '--no-interaction', '--no-progress', cwd=build, env=composer_env)
        run(*composer_command, 'check-platform-reqs', '--no-dev', cwd=build, env=composer_env)

        files = check_files(build)
        manifest = {
            'revision': revision,
            'composer_phar_sha256': args.composer_sha256.lower(),
            'files': {item.relative_to(build).as_posix(): sha256(item) for item in files},
        }
        staged_zip = Path(work) / filename
        with ZipFile(staged_zip, 'w', compression=ZIP_DEFLATED, compresslevel=9) as archive:
            for item in files:
                name = item.relative_to(build).as_posix()
                entry = ZipInfo(name)
                entry.create_system = 3
                entry.external_attr = (stat.S_IFREG | (0o755 if name == 'artisan' else 0o644)) << 16
                archive.writestr(entry, item.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
            entry = ZipInfo('release-manifest.json')
            entry.create_system = 3
            entry.external_attr = (stat.S_IFREG | 0o644) << 16
            archive.writestr(entry, json.dumps(manifest, indent=2, sort_keys=True) + '\n',
                             compress_type=ZIP_DEFLATED, compresslevel=9)
        digest = sha256(staged_zip)
        target = output / filename
        if target.exists() and sha256(target) != digest:
            raise ValueError(f'Existing release has a different digest: {target}')
        if not target.exists():
            staged_zip.replace(target)
        target.with_suffix('.zip.sha256').write_text(f'{digest}  {filename}\n', encoding='ascii', newline='\n')
    print(f'{digest}  {target}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--revision', required=True, help='Committed Git revision to package')
    parser.add_argument('--composer', required=True, type=Path, help='Path to a verified patched Composer PHAR')
    parser.add_argument('--composer-sha256', required=True, help='Published SHA-256 of that PHAR')
    parser.add_argument('--output', required=True, type=Path, help='Directory for the ZIP and checksum')
    parser.add_argument('--php', default='php', help='PHP executable used at build time')
    package(parser.parse_args())
