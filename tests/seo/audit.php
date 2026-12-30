<?php
/**
 * Denonbay SEO audit (local, no network). Run:  php tests/seo/audit.php
 * Renders each page through render.php (SQLite fallback DB) and checks metadata, headings,
 * canonicals, images, JSON-LD, internal links and 404 behaviour. Exit code 1 on any FAIL.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__, 2);
$php  = PHP_BINARY;
$fails = 0; $warns = 0;
function fail($m) { global $fails; $fails++; echo "  FAIL: $m\n"; }
function warn($m) { global $warns; $warns++; echo "  WARN: $m\n"; }

function render($page, $qs = '') {
    global $php;
    $cmd = escapeshellarg($php) . ' ' . escapeshellarg(__DIR__ . '/render.php') . ' ' . escapeshellarg($page) . ' ' . escapeshellarg($qs);
    $out = (string)shell_exec($cmd);
    $pos = strrpos($out, "@@JSON@@");
    $j = $pos !== false ? json_decode(substr($out, $pos + 8), true) : null;
    return $j ?: ['status' => 0, 'headers' => [], 'errors' => ['unparseable output: ' . substr($out, 0, 300)], 'body' => ''];
}

// ---- URL set ----
$dests = require $root . '/includes/destinations_data.php';
$urls = [];
foreach (['index', 'rooms', 'packages', 'amenities', 'gallery', 'explore', 'about', 'faq', 'contact', 'booking'] as $p) {
    $urls[] = ["$p.php", '', 200];
}
foreach ([1, 2, 3, 4, 5] as $id) $urls[] = ['room-details.php', "id=$id", 200];
foreach (array_keys($dests) as $slug) $urls[] = ['destination-details.php', 'slug=' . $slug, 200];
// invalid / edge cases
$urls[] = ['room-details.php', 'id=99999', 404];
$urls[] = ['room-details.php', 'id=abc', 301];
$urls[] = ['room-details.php', '', 301];
$urls[] = ['room-details.php', 'slug=does-not-exist', 404];
$urls[] = ['destination-details.php', 'slug=does-not-exist', 404];
$urls[] = ['destination-details.php', '', 301];
$urls[] = ['404.php', '', 404];

$titles = []; $descs = [];
$ldTotal = 0;
foreach ($urls as [$page, $qs, $expect]) {
    $label = $page . ($qs ? "?$qs" : '');
    echo "== $label (expect $expect)\n";
    $r = render($page, $qs);
    foreach ($r['errors'] as $e) fail("PHP notice/error: $e");
    if ((int)$r['status'] !== $expect) { fail("HTTP status {$r['status']} != $expect"); }
    if ($expect === 301) {
        $loc = ''; foreach ($r['headers'] as $h) if (stripos($h, 'Location:') === 0) $loc = trim(substr($h, 9));
        // CLI SAPI does not expose Location in headers_list(); status 301 is the verified part here.
        echo $loc ? "  redirects to $loc\n" : "  301 returned (Location header not observable in CLI; see live.ps1)\n";
        continue;
    }
    if (trim($r['body']) === '') { fail('empty body'); continue; }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8"?>' . $r['body']);
    $x = new DOMXPath($dom);
    $meta = function ($sel) use ($x) { $n = $x->query($sel); return $n->length ? $n->item(0)->getAttribute('content') : null; };
    $count = function ($q) use ($x) { return $x->query($q)->length; };

    $title = trim($x->query('//title')->item(0)->textContent ?? '');
    $desc  = $meta('//meta[@name="description"]');
    $robots = $meta('//meta[@name="robots"]');
    $canon = $x->query('//link[@rel="canonical"]');
    $noindex = $robots && stripos($robots, 'noindex') !== false;

    if ($count('//title') !== 1) fail('title tag count = ' . $count('//title'));
    if ($count('//meta[@name="description"]') !== 1) fail('description tag count = ' . $count('//meta[@name="description"]'));
    if ($count('//meta[@name="keywords"]')) fail('meta keywords present');
    if ($count('//meta[@name="robots"]') !== 1) fail('robots tag count != 1');
    if ($expect === 200 && $noindex) fail('indexable page has noindex');
    $tl = mb_strlen($title); $dl = mb_strlen((string)$desc);
    if ($tl < 30 || $tl > 60) warn("title length $tl: $title");
    if (($dl < 110 || $dl > 160) && !$noindex) warn("description length $dl");
    if (!$noindex) {
        $titles[$title][] = $label; $descs[$desc][] = $label;
        if ($canon->length !== 1) fail('canonical count = ' . $canon->length);
        else {
            $c = $canon->item(0)->getAttribute('href');
            if (!preg_match('#^https://denonbay\.com/#', $c)) fail("canonical not absolute https non-www: $c");
            if (preg_match('/[?&](utm_|fbclid|gclid|status=)/', $c)) fail("canonical has tracking params: $c");
            echo "  canonical $c\n";
        }
        foreach (['og:title', 'og:description', 'og:type', 'og:url', 'og:image', 'og:site_name', 'og:locale'] as $p) {
            if (!$meta("//meta[@property=\"$p\"]")) fail("missing $p");
        }
        foreach (['twitter:card', 'twitter:title', 'twitter:description', 'twitter:image'] as $p) {
            if (!$meta("//meta[@name=\"$p\"]")) fail("missing $p");
        }
        $ogimg = $meta('//meta[@property="og:image"]');
        if ($ogimg && preg_match('#^https://denonbay\.com/(.+)$#', $ogimg, $m) && !is_file($root . '/' . rawurldecode($m[1]))) fail("og:image file missing: $ogimg");
    }

    // headings
    if (!$noindex) {
        $h1 = $count('//h1');
        if ($h1 !== 1) fail("h1 count = $h1");
        $prev = 1;
        foreach ($x->query('//h1|//h2|//h3|//h4') as $h) {
            $lvl = (int)substr($h->nodeName, 1);
            if ($lvl > $prev + 1) { warn("heading jump h$prev -> h$lvl: " . trim(mb_substr($h->textContent, 0, 40))); }
            $prev = $lvl;
        }
    }
    // images
    foreach ($x->query('//img') as $img) {
        $src = $img->getAttribute('src');
        if (strpos($src, 'data:image/gif') === 0) continue; // lightbox placeholder, src/alt set by JS on open
        if (!$img->hasAttribute('alt') || trim($img->getAttribute('alt')) === '') fail("img missing alt: $src");
        if (!$img->hasAttribute('width') || !$img->hasAttribute('height')) warn("img missing width/height: $src");
        if ($src && !preg_match('#^(https?:)?//|^data:#', $src)) {
            $f = $root . '/' . rawurldecode(preg_replace('/\?.*$/', '', $src));
            if (!is_file($f)) fail("broken image: $src");
        }
    }
    // JSON-LD
    $ids = [];
    foreach ($x->query('//script[@type="application/ld+json"]') as $s) {
        $j = json_decode($s->textContent, true);
        if ($j === null) { fail('invalid JSON-LD: ' . json_last_error_msg()); continue; }
        $ldTotal++;
        $types = [];
        foreach (($j['@graph'] ?? [$j]) as $n) {
            $t = $n['@type'] ?? '?'; $types[] = is_array($t) ? implode('/', $t) : $t;
            if (isset($n['@id'])) { $ids[$n['@id']] = ($ids[$n['@id']] ?? 0) + 1; }
            if (in_array($t, ['FAQPage', 'Review', 'AggregateRating'], true)) fail("unexpected schema $t");
        }
        echo '  JSON-LD: ' . implode(', ', $types) . "\n";
    }
    foreach ($ids as $id => $n) if ($n > 1) fail("duplicate schema @id $id");
    // internal links
    foreach ($x->query('//a[@href]') as $a) {
        $h = $a->getAttribute('href');
        if ($h === '' || $h[0] === '#' || preg_match('#^(https?:|mailto:|tel:|javascript:)#i', $h)) continue;
        $path = parse_url($h, PHP_URL_PATH);
        if ($path === './' || $path === '/' || $path === '') continue;
        if (!is_file($root . '/' . ltrim($path, '/'))) fail("broken internal link: $h");
    }
    echo "  title($tl): $title\n  desc($dl)\n";
}

echo "\n== Cross-page uniqueness\n";
foreach ($titles as $t => $l) if (count($l) > 1) fail("duplicate title '$t': " . implode(', ', $l));
foreach ($descs as $d => $l) if (count($l) > 1) fail('duplicate description: ' . implode(', ', $l));

// ---- sitemap ----
echo "\n== sitemap.php\n";
$r = render('sitemap.php');
foreach ($r['errors'] as $e) fail("PHP: $e");
$sx = @simplexml_load_string($r['body']);
if (!$sx) fail('sitemap XML invalid');
else {
    $locs = [];
    foreach ($sx->url as $u) $locs[] = (string)$u->loc;
    echo '  ' . count($locs) . " urls\n";
    if (count($locs) !== count(array_unique($locs))) fail('duplicate sitemap URLs');
    foreach ($locs as $l) {
        if (!preg_match('#^https://denonbay\.com/#', $l)) fail("bad sitemap URL $l");
        if (preg_match('#admin|actions|booking-success|404|index\.php#', $l)) fail("private/dup URL in sitemap: $l");
    }
    foreach ($sx->url as $u) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$u->lastmod)) fail('bad lastmod ' . $u->lastmod);
}

echo "\nSummary: $fails FAIL, $warns WARN, $ldTotal JSON-LD blocks parsed\n";
exit($fails ? 1 : 0);
