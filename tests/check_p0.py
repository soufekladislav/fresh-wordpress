from pathlib import Path
import json
root = Path(__file__).resolve().parents[1]
plugin = root/'plugins/fresh-builder'
data = json.loads((plugin/'site-data.json').read_text())
p0 = json.loads((plugin/'packages/freshcrackers/p0.json').read_text())
pages = p0['pages']
known = set(pages) | {p['slug'] for p in data['pages']} | {p['slug'] for p in data['landing']}
products = {p['slug'] for p in data['products']}
assert p0['version'] == '0.2.0-beta.2'
assert len(pages) >= 20
for slug, page in pages.items():
    for key in ('title','headline','intro','action','section','closing'):
        assert page[key].strip(), (slug,key)
    assert set(page.get('cards', []) + page.get('more', [])) <= known, slug
    assert set(page.get('offers', [])) <= products, slug
print(f'OK: {len(pages)} P0 pages, all content and product references resolved in source data')
