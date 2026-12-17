from pathlib import Path
from zipfile import ZipFile
import hashlib
import json

root = Path(__file__).resolve().parents[1]
manifest = json.loads((root / 'download/manifest.json').read_text())
for package in manifest['packages']:
    path = root / 'download' / package['file']
    assert hashlib.sha256(path.read_bytes()).hexdigest() == package['sha256']
    with ZipFile(path) as archive:
        assert archive.testzip() is None
        names = archive.namelist()
        assert all(not name.startswith('/') and '..' not in Path(name).parts for name in names)
        assert package['required_file'] in names
print('OK: ZIP integrity, checksums and expected WordPress entries')
