"""Build reproducible ZIP/TAR.GZ packages and the native Dune update feed."""
import gzip
import hashlib
import io
import tarfile
import xml.etree.ElementTree as ET
import zipfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
manifest = ET.parse(root / 'plugin/dune_plugin.xml').getroot()
version = manifest.findtext('version')
index = manifest.findtext('version_index')
assert version and all(c.isdigit() or c == '.' for c in version)
files = sorted(p for p in (root / 'plugin').rglob('*') if p.is_file() and p.name != 'icon.png')
packages = root / 'packages'
packages.mkdir(exist_ok=True)
stem = 'dune_plugin_online_service_tiles_' + version

def write_zip(path, entries):
    with zipfile.ZipFile(path, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for name, data in sorted(entries):
            info = zipfile.ZipInfo(name, date_time=(2026, 12, 13, 0, 0, 0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            info.compress_type = zipfile.ZIP_DEFLATED
            archive.writestr(info, data, compresslevel=9)

entries = [(p.relative_to(root / 'plugin').as_posix(), p.read_bytes()) for p in files]
write_zip(packages / (stem + '.zip'), entries)
stream = io.BytesIO()
with tarfile.open(fileobj=stream, mode='w', format=tarfile.USTAR_FORMAT) as archive:
    for name, data in entries:
        info = tarfile.TarInfo(name)
        info.size = len(data)
        info.mode = 0o644
        info.mtime = 0
        archive.addfile(info, io.BytesIO(data))
tgz = packages / (stem + '.tar.gz')
compressed = io.BytesIO()
with gzip.GzipFile(filename='', fileobj=compressed, mode='wb', compresslevel=9, mtime=0) as writer:
    writer.write(stream.getvalue())
tgz.write_bytes(compressed.getvalue())
feed = ('<?xml version="1.0" encoding="UTF-8"?>\n'
    '<dune_plugin_update_info><schema>2</schema><name>online_service_tiles</name>\n'
    '<next_check_update_timeout>21600</next_check_update_timeout>\n'
    '<plugin_version_descriptor><version_index>' + index + '</version_index><version>' + version + '</version>\n'
    '<beta>no</beta><critical>no</critical>\n'
    '<url>https://raw.githubusercontent.com/Juniperuscommunus/Android_icons_for_dune_hd/main/packages/' + tgz.name + '</url>\n'
    '<md5>' + hashlib.md5(tgz.read_bytes()).hexdigest() + '</md5><size>' + str(sum(len(data) for _, data in entries)) + '</size>\n'
    '<caption>Иконки приложений ' + version + '</caption></plugin_version_descriptor></dune_plugin_update_info>\n')
(root / 'update_info.xml').write_bytes(feed.encode('utf-8'))
sources = [('plugin/' + name, data) for name, data in entries]
for folder in ['tests', 'scripts', '.github/workflows']:
    sources += [(p.relative_to(root).as_posix(), p.read_bytes())
                for p in sorted((root / folder).glob('*')) if p.is_file() and p.suffix in ['.php', '.py', '.yml']]
for name in ['README.md', 'VALIDATION_RU.md', 'RELEASE_NOTES_RU.md', 'update_info.xml', 'Android_TV_icon_names_1.0.0.txt']:
    sources.append((name, (root / name).read_bytes()))
sourcezip = packages / ('online_service_tiles_' + version + '_sources.zip')
write_zip(sourcezip, sources)
names = [stem + '.zip', stem + '.tar.gz', sourcezip.name]
sums = ''.join(hashlib.sha256((packages / name).read_bytes()).hexdigest() + '  ' + name + '\n' for name in names)
(root / 'SHA256SUMS.txt').write_bytes(sums.encode('ascii'))
print('Built version', version)
print(sums, end='')
