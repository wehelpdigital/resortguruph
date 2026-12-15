"""
Philippine heroes: map positions for life stops and places whose research gave no coordinates.

A stop or place with a listed `marker` takes the marker's position (Wikidata). Otherwise it asks
OpenStreetMap's Nominatim (one request every 1.2 s, coordinates only, generic user agent) for the
town ("Town, Province, Philippines") and for the site itself ("Name, Town, Province, Philippines").
The site's position is used when it lies within 25 km of the town; otherwise the town centre,
marked approx. Coordinates the research took from a page are never changed. Stops abroad (a
`country` other than the Philippines) are left alone. Answers are cached in
tools/heroes-research/geocode_cache.json (seeded from the history trails' cache).

    python tools/heroes-research/geocode.py [files...]           dry run (default: database/data/heroes/*.json)
    python tools/heroes-research/geocode.py --apply [files...]   write the files
"""
import glob, json, math, os, sys, time, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CACHE = os.path.join(ROOT, 'tools', 'heroes-research', 'geocode_cache.json')
SEED = os.path.join(ROOT, 'tools', 'history-research', 'geocode_cache.json')
UA = 'route-preview/1.0 (generic client)'
apply = '--apply' in sys.argv
files = [a for a in sys.argv[1:] if not a.startswith('--')] or sorted(glob.glob(os.path.join(ROOT, 'database', 'data', 'heroes', '*.json')))
own = json.load(open(CACHE, encoding='utf-8')) if os.path.exists(CACHE) else {}
cache = dict(json.load(open(SEED, encoding='utf-8')) if os.path.exists(SEED) else {}, **own)
last = [0.0]
markers = {m['qid']: m for m in json.load(open(os.path.join(ROOT, 'database', 'data', 'markers', 'index.json'), encoding='utf-8'))['markers']}

def search(q):
    if q in cache:
        return cache[q]
    wait = 1.2 - (time.time() - last[0])
    if wait > 0:
        time.sleep(wait)
    url = 'https://nominatim.openstreetmap.org/search?' + urllib.parse.urlencode({'q': q, 'format': 'jsonv2', 'limit': 1, 'countrycodes': 'ph'})
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers={'User-Agent': UA}), timeout=20) as r:
            res = json.load(r)
    except Exception as e:
        print('   error', q, e)
        res = []
    last[0] = time.time()
    hit = {'lat': float(res[0]['lat']), 'lng': float(res[0]['lon']), 'name': res[0].get('display_name', '')[:120]} if res else None
    cache[q] = own[q] = hit
    json.dump(own, open(CACHE, 'w', encoding='utf-8', newline='\n'), ensure_ascii=False, indent=1)
    return hit

def km(a, b):
    p = math.pi / 180
    x = (b['lng'] - a['lng']) * p * math.cos((a['lat'] + b['lat']) / 2 * p)
    y = (b['lat'] - a['lat']) * p
    return 6371 * math.hypot(x, y)

# A better search phrase for entries whose name does not match an OpenStreetMap place, keyed by
# (slug, 'life' or 'places', 1-based index). A district or area marks the entry approx; a phrase
# starting with '=' names the site itself (exact).
QUERY = {
    ('melchora-aquino', 'life', 2): 'Pugad Lawin Shrine, Quezon City',
    ('melchora-aquino', 'life', 3): 'Pasong Tamo, Quezon City',
    ('melchora-aquino', 'life', 7): 'Banlat, Quezon City',
    ('melchora-aquino', 'life', 8): 'Banlat, Quezon City',
    ('melchora-aquino', 'life', 9): 'Manila North Cemetery, Manila',
    ('melchora-aquino', 'places', 6): 'Manila North Cemetery, Manila',
    ('gabriela-silang', 'life', 2): 'Vigan, Ilocos Sur',
    ('gabriela-silang', 'life', 3): 'Vigan, Ilocos Sur',
    ('gabriela-silang', 'life', 4): 'Vigan, Ilocos Sur',
    ('gabriela-silang', 'life', 5): 'Pidigan, Abra',
    ('gabriela-silang', 'life', 6): 'Cabugao, Ilocos Sur',
    ('gabriela-silang', 'life', 8): 'Vigan, Ilocos Sur',
    ('lapulapu', 'life', 1): 'Mactan Island',
    ('lapulapu', 'life', 2): 'Mactan Island',
    ('lapulapu', 'life', 4): 'Plaza Independencia, Cebu City',
    ('jose-rizal', 'life', 3): 'Intramuros, Manila',
    ('andres-bonifacio', 'life', 15): '=National Museum of Fine Arts, Manila',
    ('emilio-jacinto', 'life', 1): 'Gagalangin, Tondo, Manila',
    ('emilio-jacinto', 'places', 4): 'Gagalangin, Tondo, Manila',
    ('emilio-jacinto', 'life', 2): 'Manila',
    ('emilio-jacinto', 'life', 8): 'Laguna',
    ('emilio-jacinto', 'life', 10): 'Manila North Cemetery, Manila',
    ('emilio-jacinto', 'places', 3): 'Manila North Cemetery, Manila',
    ('emilio-jacinto', 'life', 11): '=Himlayang Pilipino, Quezon City',
    ('emilio-jacinto', 'places', 2): '=Himlayang Pilipino, Quezon City',
    ('apolinario-mabini', 'life', 3): 'Tondo, Manila',
    ('apolinario-mabini', 'life', 4): 'Los Baños, Laguna',
    ('apolinario-mabini', 'life', 7): 'Malolos, Bulacan',
    ('gregorio-del-pilar', 'life', 7): 'Santa Barbara, Pangasinan',
    ('marcelo-h-del-pilar', 'life', 3): 'Intramuros, Manila',
    ('marcelo-h-del-pilar', 'life', 4): 'Manila',
    ('marcelo-h-del-pilar', 'life', 5): 'Manila',
    ('graciano-lopez-jaena', 'life', 4): 'Pototan, Iloilo',
    ('antonio-luna', 'life', 9): 'Calumpit, Bulacan',
    ('antonio-luna', 'life', 11): 'Bayambang, Pangasinan',
}

left = 0
for f in files:
    if os.path.basename(f).startswith('_'):
        continue
    d = json.load(open(f, encoding='utf-8'))
    changed = False
    for lst in ('life', 'places'):
        for i, s in enumerate(d.get(lst) or []):
            if isinstance(s.get('lat'), (int, float)) and isinstance(s.get('lng'), (int, float)):
                continue
            c = (s.get('country') or '').strip()
            if c and c.lower() != 'philippines':
                continue
            q = (s.get('marker') or '').strip()
            if q in markers and markers[q].get('lat') is not None:
                m = markers[q]
                s['lat'], s['lng'] = round(m['lat'], 6), round(m['lng'], 6)
                s['coord_note'] = ((s.get('coord_note') or '') + f' Position of historical marker {q} (Wikidata).').strip()
                changed = True
                print(f"  mark  {d['slug'][:22]:22} {lst[:4]} #{i+1:<2} {s['name'][:46]:46} -> {s['lat']:.4f},{s['lng']:.4f}")
                continue
            town, prov = (s.get('town') or '').strip(), (s.get('province') or '').strip()
            t = search(f'{town}, {prov}, Philippines') or search(f'{town}, Philippines')
            if not t:
                left += 1
                print(f"  NONE  {d['slug']} {lst} #{i+1} {s['name']} ({town}, {prov})")
                continue
            q = QUERY.get((d['slug'], lst, i + 1))
            exact = bool(q) and q.startswith('=')
            q = q.lstrip('=') if q else q
            site = search(q + ', Philippines') if q else search(f"{s['name'].split('(')[0].strip()}, {town}, {prov}, Philippines")
            if site and km(site, t) <= 25:
                s['lat'], s['lng'] = round(site['lat'], 5), round(site['lng'], 5)
                s['coord_note'] = ((s.get('coord_note') or '') + f" Position from an OpenStreetMap search: {site['name']}.").strip()
                # a district or area, not the building; or the search only found the town itself
                if (q and not exact) or site['name'].split(',')[0].strip().lower() == town.lower():
                    s['approx'] = True
                how = 'site'
            else:
                s['lat'], s['lng'] = round(t['lat'], 5), round(t['lng'], 5)
                s['coord_note'] = ((s.get('coord_note') or '') + f' Pin at the centre of {town}, not the exact site.').strip()
                s['approx'] = True
                how = 'town'
            changed = True
            print(f"  {how:5} {d['slug'][:22]:22} {lst[:4]} #{i+1:<2} {s['name'][:46]:46} -> {s['lat']:.4f},{s['lng']:.4f}  {(site or t)['name'][:60] if how == 'site' else t['name'][:60]}")
    if changed and apply:
        json.dump(d, open(f, 'w', encoding='utf-8', newline='\n'), ensure_ascii=False, indent=2)
        open(f, 'a', encoding='utf-8', newline='\n').write('\n')
print(('written' if apply else 'dry run') + f', {left} entries without a position')
