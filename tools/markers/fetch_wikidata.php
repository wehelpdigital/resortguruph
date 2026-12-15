<?php
/**
 * Downloads the historical markers (Wikidata items that are an instance of Q21562164, "historical
 * marker of the Philippines", with current coordinates and not dismantled) with the same queries the
 * Encyclopedia of Philippine Heritage map uses (wikisocph.github.io/eph-historical-markers-map):
 * coordinates, titles, location and address, inscriptions, dates, photos and what each marker
 * commemorates. Wikidata is CC0.
 *
 * Writes storage/app/markers-cache/wikidata.json (raw bindings by query), read by build.php.
 *
 *   php tools/markers/fetch_wikidata.php
 */
const UA = 'route-preview/1.0 (generic client)';
const ENDPOINT = 'https://query.wikidata.org/sparql';
const BATCH = 200;
const GAP = 3; // seconds between requests

$out = __DIR__ . '/../../storage/app/markers-cache/wikidata.json';
@mkdir(dirname($out), 0775, true);

function sparql(string $q): array
{
    for ($try = 1; $try <= 4; $try++) {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "User-Agent: " . UA . "\r\nContent-Type: application/x-www-form-urlencoded\r\nAccept: application/sparql-results+json\r\n",
            'content' => http_build_query(['format' => 'json', 'query' => $q]),
            'timeout' => 90,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents(ENDPOINT, false, $ctx);
        $code = isset($http_response_header[0]) ? (int) explode(' ', $http_response_header[0])[1] : 0;
        $data = $code === 200 ? json_decode((string) $body, true) : null;
        if (is_array($data) && isset($data['results']['bindings'])) return $data['results']['bindings'];
        fwrite(STDERR, "  HTTP $code, retry $try\n");
        sleep(GAP * 4 * $try);
    }
    throw new RuntimeException('query failed');
}

$q0 = 'SELECT ?markerQid ?coord WHERE {
  ?marker wdt:P31 wd:Q21562164 ;
          p:P625 ?coordStatement .
  ?coordStatement ps:P625 ?coord .
  FILTER NOT EXISTS { ?coordStatement pq:P582 ?endTime }
  FILTER NOT EXISTS { ?marker wdt:P576 [] }
  FILTER (!ISIRI(?coord)) .
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid)
}';
$queries = [
    'title' => 'SELECT ?markerQid ?markerLabel ?title ?targetLangQid ?subtitle ?titleNoValue WHERE {
  <VALUES>
  ?marker p:P1476 ?titleStatement .
  OPTIONAL {
    ?titleStatement ps:P1476 ?title .
    OPTIONAL { ?titleStatement pq:P518 ?targetLang }
    OPTIONAL { ?titleStatement pq:P1680 ?subtitle }
  }
  OPTIONAL {
    ?titleStatement a ?titleNoValue .
    FILTER (?titleNoValue = wdno:P1476)
    OPTIONAL { ?titleStatement pq:P518 ?targetLang }
  }
  OPTIONAL { ?marker rdfs:label ?markerLabel . FILTER (LANG(?markerLabel) = "en") }
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid) .
  BIND (SUBSTR(STR(?targetLang), 32) AS ?targetLangQid) .
}',
    'location' => 'SELECT ?markerQid ?locationQid ?locationLabel ?streetAddress ?islandLabel ?countryQid ?countryLabel ?directions
       ?admin0Qid ?admin0Label ?admin0TypeQid ?admin1Qid ?admin1Label ?admin1TypeQid
       ?admin2Qid ?admin2Label ?admin2TypeQid ?admin3Qid ?admin3Label ?admin3TypeQid WHERE {
  <VALUES>
  ?marker wdt:P17 ?country
  OPTIONAL { ?marker wdt:P276 ?location . }
  OPTIONAL { ?marker wdt:P6375 ?streetAddress }
  OPTIONAL { ?marker wdt:P2795 ?directions }
  OPTIONAL {
    ?marker wdt:P131 ?admin0 .
    OPTIONAL { ?admin0 wdt:P31 ?admin0Type . FILTER (?admin0Type IN (wd:Q24698, wd:Q24746, wd:Q29946056, wd:Q106079704, wd:Q106078286, wd:Q24764, wd:Q15634883, wd:Q61878)) }
    OPTIONAL {
      ?admin0 wdt:P131 ?admin1 .
      OPTIONAL { ?admin1 wdt:P31 ?admin1Type . FILTER (?admin1Type IN (wd:Q24698, wd:Q24746, wd:Q29946056, wd:Q106079704, wd:Q106078286, wd:Q24764, wd:Q15634883, wd:Q61878)) }
      OPTIONAL {
        ?admin1 wdt:P131 ?admin2 .
        OPTIONAL { ?admin2 wdt:P31 ?admin2Type . FILTER (?admin2Type IN (wd:Q24698, wd:Q24746, wd:Q29946056, wd:Q106079704, wd:Q106078286, wd:Q24764)) }
        OPTIONAL {
          ?admin2 wdt:P131 ?admin3 .
          OPTIONAL { ?admin3 wdt:P31 ?admin3Type . FILTER (?admin3Type IN (wd:Q24698, wd:Q24746)) }
        }
      }
    }
  }
  OPTIONAL { ?marker wdt:P706 ?island . FILTER EXISTS { ?island wdt:P31/wdt:P279* wd:Q23442 } }
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid) .
  BIND (SUBSTR(STR(?location), 32) AS ?locationQid) .
  BIND (SUBSTR(STR(?country), 32) AS ?countryQid) .
  BIND (SUBSTR(STR(?admin0), 32) AS ?admin0Qid) .
  BIND (SUBSTR(STR(?admin1), 32) AS ?admin1Qid) .
  BIND (SUBSTR(STR(?admin2), 32) AS ?admin2Qid) .
  BIND (SUBSTR(STR(?admin3), 32) AS ?admin3Qid) .
  BIND (SUBSTR(STR(?admin0Type), 32) AS ?admin0TypeQid) .
  BIND (SUBSTR(STR(?admin1Type), 32) AS ?admin1TypeQid) .
  BIND (SUBSTR(STR(?admin2Type), 32) AS ?admin2TypeQid) .
  BIND (SUBSTR(STR(?admin3Type), 32) AS ?admin3TypeQid) .
  SERVICE wikibase:label { bd:serviceParam wikibase:language "en,mul" }
}',
    'inscription' => 'SELECT ?markerQid ?inscription ?inscriptionNoValue WHERE {
  <VALUES>
  ?marker p:P1684 ?inscriptionStatement .
  OPTIONAL { ?inscriptionStatement ps:P1684 ?inscription }
  OPTIONAL { ?inscriptionStatement a ?inscriptionNoValue . FILTER (?inscriptionNoValue = wdno:P1684) }
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid)
}',
    'date' => 'SELECT ?markerQid ?date ?datePrecision ?targetLangQid WHERE {
  <VALUES>
  ?marker p:P571 ?dateStatement .
  OPTIONAL { ?dateStatement pq:P518 ?targetLang }
  ?dateStatement psv:P571 ?dateValue .
  ?dateValue wikibase:timeValue ?date .
  ?dateValue wikibase:timePrecision ?datePrecision .
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid) .
  BIND (SUBSTR(STR(?targetLang), 32) AS ?targetLangQid) .
}',
    'photo' => 'SELECT ?markerQid ?image ?targetLangQid ?ordinal ?vicinityImage WHERE {
  <VALUES>
  ?marker p:P18 ?imageStatement .
  OPTIONAL {
    ?imageStatement ps:P18 ?image .
    OPTIONAL { ?imageStatement pq:P518 ?targetLang }
    OPTIONAL { ?imageStatement pq:P1545 ?ordinal }
    FILTER NOT EXISTS { ?imageStatement pq:P3831 wd:Q16189205 }
  }
  OPTIONAL {
    ?imageStatement ps:P18 ?vicinityImage .
    FILTER EXISTS { ?imageStatement pq:P3831 wd:Q16189205 }
  }
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid) .
  BIND (SUBSTR(STR(?targetLang), 32) AS ?targetLangQid) .
}',
    'commemorates' => 'SELECT ?markerQid ?commemoratesQid ?commemoratesLabel ?commemoratesArticle WHERE {
  <VALUES>
  ?marker wdt:P547 ?commemorates .
  ?commemorates rdfs:label ?commemoratesLabel
  FILTER (LANG(?commemoratesLabel) = "en" || LANG(?commemoratesLabel) = "mul")
  OPTIONAL { ?commemoratesArticle schema:about ?commemorates ; schema:isPartOf <https://en.wikipedia.org/> . }
  BIND (SUBSTR(STR(?marker), 32) AS ?markerQid) .
  BIND (SUBSTR(STR(?commemorates), 32) AS ?commemoratesQid) .
}',
];

echo "coordinates...\n";
$rows = ['coord' => sparql($q0)];
$qids = array_values(array_unique(array_map(fn ($r) => $r['markerQid']['value'], $rows['coord'])));
sort($qids);
echo count($qids) . " markers\n";
foreach ($queries as $name => $q) {
    $rows[$name] = [];
    foreach (array_chunk($qids, BATCH) as $i => $chunk) {
        sleep(GAP);
        $values = 'VALUES ?marker { ' . implode(' ', array_map(fn ($id) => 'wd:' . $id, $chunk)) . ' }';
        $b = sparql(str_replace('<VALUES>', $values, $q));
        $rows[$name] = array_merge($rows[$name], $b);
        echo "  $name batch " . ($i + 1) . ': ' . count($b) . " rows\n";
    }
}
$rows['_fetched'] = date('c');
file_put_contents($out, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "wrote $out (" . round(filesize($out) / 1048576, 1) . " MB)\n";
