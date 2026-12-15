"""
Trace History: map positions for stops whose research gave no coordinates.

For each such stop it asks OpenStreetMap's Nominatim (one request every 1.2 s, coordinates only,
generic user agent) for the town ("Town, Province, Philippines") and for the site itself
("Name, Town, Province, Philippines"). The site's position is used when it lies within 25 km of
the town; otherwise the town centre, marked approx. Coordinates the research took from a page are
never changed. Answers are cached in tools/history-research/geocode_cache.json.

    python tools/history-research/geocode.py            dry run
    python tools/history-research/geocode.py --apply    write database/data/history/*.json
"""
import glob, json, math, os, sys, time, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CACHE = os.path.join(ROOT, 'tools', 'history-research', 'geocode_cache.json')
UA = 'route-preview/1.0 (generic client)'
apply = '--apply' in sys.argv
cache = json.load(open(CACHE, encoding='utf-8')) if os.path.exists(CACHE) else {}
last = [0.0]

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
    cache[q] = hit
    json.dump(cache, open(CACHE, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    return hit

def km(a, b):
    p = math.pi / 180
    x = (b['lng'] - a['lng']) * p * math.cos((a['lat'] + b['lat']) / 2 * p)
    y = (b['lat'] - a['lat']) * p
    return 6371 * math.hypot(x, y)

# A better search phrase for stops whose name does not match an OpenStreetMap place. A district, plaza
# or campus marks the stop approx; a phrase starting with '=' names the site itself (exact).
QUERY = {
    ('jose-rizal-trail', 3): 'Intramuros, Manila',
    ('jose-rizal-trail', 5): 'Tondo, Manila',
    ('katipunan-trail-1892-1897', 1): 'Elcano Street, Tondo, Manila',
    ('katipunan-trail-1892-1897', 2): 'San Nicolas, Manila',
    ('manila-galleon-trade-trail', 1): 'Fort San Pedro, Cebu City',
    ('manila-galleon-trade-trail', 2): 'Intramuros, Manila',
    ('women-in-philippine-history', 12): 'Ermita, Manila',
    ('world-war-ii-philippines-sites', 1): 'Clark Freeport Zone, Pampanga',
    ('world-war-ii-philippines-sites', 7): 'Pangatian, Cabanatuan',
    ('world-war-ii-philippines-sites', 8): 'Intramuros, Manila',
    ('heroes-houses-and-shrines', 13): 'Jaro, Iloilo City',
    ('edsa-people-power-1983-1986', 7): 'Dakila, Malolos, Bulacan',
    ('philippine-american-war-1899-1913', 1): 'Agnaya, Plaridel, Bulacan',
    ('philippine-american-war-1899-1913', 4): 'Bagong Silangan, Quezon City',
    ('philippine-american-war-1899-1913', 5): 'Bayanga, Cagayan de Oro',
    ('presidents-houses-and-hometowns', 16): '=The Mansion, Baguio',
    ('revolution-in-the-visayas-and-mindanao-1896-1899', 8): 'San Sebastian Cathedral, Bacolod',
    ('spanish-era-lighthouses', 7): '=Malabrigo Lighthouse, Lobo, Batangas',
    ('spanish-era-lighthouses', 8): '=San Bernardino Islands, Sorsogon',
    ('spanish-forts-and-watchtowers', 9): '=Campanario de Dumaguete',
    ('sultanates-of-mindanao-and-sulu', 2): 'Marawi City Hall, Marawi',
    ('sultanates-of-mindanao-and-sulu', 3): 'Mindanao State University, Marawi',
    ('sultanates-of-mindanao-and-sulu', 7): 'Taluksangay, Zamboanga City',
    ('legazpi-expedition-founding-of-manila-1565-1571', 3): 'Hinawanan, Loay, Bohol',
    ('legazpi-expedition-founding-of-manila-1565-1571', 9): '=Fort Santiago, Intramuros, Manila',
    ('legazpi-expedition-founding-of-manila-1565-1571', 10): 'Moriones, Tondo, Manila',
    ('revolts-against-spanish-rule', 4): 'San Carlos City, Pangasinan',
    ('revolts-against-spanish-rule', 6): 'Caba, La Union',
    ('american-era-philippines-1898-1946', 3): "=Lion's Head, Kennon Road",
    ('oldest-schools-and-universities-philippines', 5): "=St. Mary's College, Quezon City",
    ('oldest-schools-and-universities-philippines', 11): '=University of the Philippines Diliman, Quezon City',
    ('marian-shrines-and-pilgrim-churches', 9): '=Peñafrancia Basilica, Naga',
    ('marian-shrines-and-pilgrim-churches', 11): '=Regla, Lapu-Lapu City',
    ('marian-shrines-and-pilgrim-churches', 12): 'Joroan, Tiwi, Albay',
    ('capitals-of-the-philippines-1565-1976', 6): '=Malolos Cathedral, Malolos, Bulacan',
    ('cordillera-highlands-history', 2): '=Echo Valley, Sagada',
    ('cordillera-highlands-history', 3): 'Nagacadan, Kiangan, Ifugao',
    ('cordillera-highlands-history', 4): 'Hapao, Hungduan, Ifugao',
    ('cordillera-highlands-history', 6): 'Maligcong, Bontoc, Mountain Province',
    ('cordillera-highlands-history', 8): 'Kayan, Tadian, Mountain Province',
    ('cordillera-highlands-history', 9): '=Bontoc Museum, Bontoc',
    ('cordillera-highlands-history', 11): 'Buscalan, Tinglayan, Kalinga',
    ('volcanic-eruptions-philippine-history', 1): '=Taal Church Ruins, San Nicolas',
    ('volcanic-eruptions-philippine-history', 4): 'Bonbon, Catarman, Camiguin',
    ('volcanic-eruptions-philippine-history', 9): 'Mabinit, Legazpi, Albay',
    ('chinese-filipino-heritage-trail', 6): 'Calle Crisologo, Vigan, Ilocos Sur',
    ('volcanic-eruptions-philippine-history', 11): '=Kanlaon Volcano',
}

left = 0
for f in sorted(glob.glob(os.path.join(ROOT, 'database', 'data', 'history', '*.json'))):
    if os.path.basename(f).startswith('_'):
        continue
    d = json.load(open(f, encoding='utf-8'))
    changed = False
    for i, s in enumerate(d['stops']):
        if isinstance(s.get('lat'), (int, float)) and isinstance(s.get('lng'), (int, float)):
            continue
        town, prov = (s.get('town') or '').strip(), (s.get('province') or '').strip()
        t = search(f'{town}, {prov}, Philippines') or search(f'{town}, Philippines')
        if not t:
            left += 1
            print(f"  NONE  {d['slug']} #{i+1} {s['name']} ({town}, {prov})")
            continue
        q = QUERY.get((d['slug'], i + 1))
        exact = bool(q) and q.startswith('=')
        q = q.lstrip('=') if q else q
        site = search(q + ', Philippines') if q else search(f"{s['name'].split('(')[0].strip()}, {town}, {prov}, Philippines")
        if site and km(site, t) <= 25:
            s['lat'], s['lng'] = round(site['lat'], 5), round(site['lng'], 5)
            s['coord_note'] = ((s.get('coord_note') or '') + f" Position from an OpenStreetMap search: {site['name']}.").strip()
            if q and not exact:
                s['approx'] = True  # a district or area, not the building
            how = 'site'
        else:
            s['lat'], s['lng'] = round(t['lat'], 5), round(t['lng'], 5)
            s['coord_note'] = ((s.get('coord_note') or '') + f' Pin at the centre of {town}, not the exact site.').strip()
            s['approx'] = True
            how = 'town'
        changed = True
        print(f"  {how:5} {d['slug'][:28]:28} #{i+1:<2} {s['name'][:46]:46} -> {s['lat']:.4f},{s['lng']:.4f}  {(site or t)['name'][:60] if how == 'site' else t['name'][:60]}")
    if changed and apply:
        json.dump(d, open(f, 'w', encoding='utf-8'), ensure_ascii=False, indent=2)
        open(f, 'a', encoding='utf-8').write('\n')
print(('written' if apply else 'dry run') + f', {left} stops without a position')
