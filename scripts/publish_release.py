"""Verify the checked-in Dune packages before publishing a GitHub release."""
import base64
import hashlib
import json
import os
import tarfile
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
feed = ET.parse(root / 'update_info.xml').getroot().find('plugin_version_descriptor')
manifest = ET.parse(root / 'plugin/dune_plugin.xml').getroot()
version = manifest.findtext('version')
assert version == feed.findtext('version')
assert manifest.findtext('version_index') == feed.findtext('version_index')
assert feed.findtext('url') == ('https://raw.githubusercontent.com/Juniperuscommunus/'
    'Android_icons_for_dune_hd/main/packages/dune_plugin_online_service_tiles_' + version + '.tar.gz')
checks = {}
for line in (root / 'SHA256SUMS.txt').read_text().splitlines():
    digest, name = line.split()
    assert Path(name).name == name
    assert hashlib.sha256((root / 'packages' / name).read_bytes()).hexdigest() == digest
    checks[name] = digest
tarname = Path(urllib.parse.urlparse(feed.findtext('url')).path).name
archive = root / 'packages' / tarname
assert hashlib.md5(archive.read_bytes()).hexdigest() == feed.findtext('md5')
with tarfile.open(archive, 'r:gz') as package:
    members = package.getmembers()
    assert all(m.isfile() and '..' not in Path(m.name).parts and not m.name.startswith('/') for m in members)
    assert sum(m.size for m in members) == int(feed.findtext('size'))
    for member in members:
        assert package.extractfile(member).read() == (root / 'plugin' / member.name).read_bytes()
with zipfile.ZipFile(root / 'packages' / ('dune_plugin_online_service_tiles_' + version + '.zip')) as package:
    assert package.testzip() is None
    assert sorted(package.namelist()) == sorted(m.name for m in members)
    for name in package.namelist():
        assert package.read(name) == (root / 'plugin' / name).read_bytes()
print('Verified packages and update feed:', version)
if os.environ.get('CHECK_ONLY') == '1':
    raise SystemExit(0)
repo = os.environ['GITHUB_REPOSITORY']
assert repo == 'Juniperuscommunus/Android_icons_for_dune_hd'
token = os.environ['GITHUB_TOKEN']
api = 'https://api.github.com/repos/' + repo

def request(url, data=None, method=None, binary=False):
    headers = {'Authorization': 'Bearer ' + token, 'Accept': 'application/vnd.github+json',
               'X-GitHub-Api-Version': '2022-11-28', 'User-Agent': 'Dune-Android-Icons-release'}
    if data is not None:
        headers['Content-Type'] = 'application/octet-stream' if binary else 'application/json'
        if not binary:
            data = json.dumps(data).encode()
    with urllib.request.urlopen(urllib.request.Request(url, data=data, headers=headers, method=method), timeout=60) as response:
        return json.load(response)

source_sha = os.environ['GITHUB_SHA']
head = request(api + '/git/ref/heads/main')['object']['sha']
assert head == source_sha, 'main changed while the release was being built'
source = request(api + '/git/commits/' + source_sha)
entries = []
for name in list(checks) + ['SHA256SUMS.txt', 'update_info.xml']:
    path = name if name in ['SHA256SUMS.txt', 'update_info.xml'] else 'packages/' + name
    data = (root / path).read_bytes()
    blob = request(api + '/git/blobs', {'content': base64.b64encode(data).decode('ascii'), 'encoding': 'base64'}, method='POST')
    entries.append({'path': path, 'mode': '100644', 'type': 'blob', 'sha': blob['sha']})
tree = request(api + '/git/trees', {'base_tree': source['tree']['sha'], 'tree': entries}, method='POST')
release_sha = source_sha
if tree['sha'] != source['tree']['sha']:
    commit = request(api + '/git/commits', {'message': 'Build verified release ' + version,
        'tree': tree['sha'], 'parents': [source_sha]}, method='POST')
    request(api + '/git/refs/heads/main', {'sha': commit['sha'], 'force': False}, method='PATCH')
    release_sha = commit['sha']
try:
    release = request(api + '/releases/tags/v' + version)
except urllib.error.HTTPError as error:
    if error.code != 404:
        raise
    release = request(api + '/releases', {'tag_name': 'v' + version,
        'target_commitish': release_sha, 'name': 'Иконки приложений ' + version,
        'body': (root / 'RELEASE_NOTES_RU.md').read_text(encoding='utf-8'),
        'draft': False, 'prerelease': False}, method='POST')
upload = release['upload_url'].split('{')[0]
assert urllib.parse.urlparse(upload).hostname == 'uploads.github.com'
existing = {a['name']: a for a in release['assets']}
for name in list(checks) + ['SHA256SUMS.txt']:
    data = (root / 'SHA256SUMS.txt' if name == 'SHA256SUMS.txt' else root / 'packages' / name).read_bytes()
    if name in existing:
        asset = existing[name]
        assert asset['size'] == len(data)
        digest = asset.get('digest')
        if not digest:
            with urllib.request.urlopen(asset['browser_download_url'], timeout=60) as response:
                digest = 'sha256:' + hashlib.sha256(response.read()).hexdigest()
        assert digest == 'sha256:' + hashlib.sha256(data).hexdigest()
        continue
    asset = request(upload + '?' + urllib.parse.urlencode({'name': name}), data, method='POST', binary=True)
    assert asset['state'] == 'uploaded' and asset['size'] == len(data)
    print('Published:', name)
print(release['html_url'])
