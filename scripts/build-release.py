from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import hashlib, json
root = Path(__file__).resolve().parents[1]
version = '0.2.0-beta.4'
packages = []
for relative, required in [('themes/fresh-theme','style.css'),('plugins/fresh-builder','fresh-builder.php')]:
    source = root/relative
    assert version in (source/required).read_text()
    filename = f'{source.name}-{version}.zip'
    path = root/'download'/filename
    with ZipFile(path,'w',ZIP_DEFLATED,compresslevel=9) as archive:
        for f in sorted(source.rglob('*')):
            if f.is_file():
                archive.write(f, str(Path(source.name)/f.relative_to(source)))
    packages.append({'file':filename,'sha256':hashlib.sha256(path.read_bytes()).hexdigest(),'required_file':f'{source.name}/{required}'})
(root/'download/manifest.json').write_text(json.dumps({'version':version,'status':'testing-dev-only','packages':packages},indent=2)+'\n')
