<?php
/**
 * Denonbay - Centralised SEO Helpers
 * -----------------------------------
 * One place for <title>, meta description, canonical URL, robots directives,
 * Open Graph / Twitter Card tags and Schema.org JSON-LD.
 *
 * Usage (inside <head>):   <?php seo_render($seo); ?>
 */

require_once __DIR__ . '/seo-config.php';

if (!defined('SEO_SITE_URL'))      define('SEO_SITE_URL', 'https://denonbay.com');
if (!defined('SEO_SITE_NAME'))     define('SEO_SITE_NAME', 'Denonbay');
if (!defined('SEO_PHONE'))         define('SEO_PHONE', '+94773011436');
if (!defined('SEO_EMAIL'))         define('SEO_EMAIL', 'hello@denonbay.com');
if (!defined('SEO_DEFAULT_IMAGE')) define('SEO_DEFAULT_IMAGE', 'assets/images/og/denonbay-og-default.webp');
if (!defined('SEO_FALLBACK_IMAGE')) define('SEO_FALLBACK_IMAGE', 'assets/images/explore/hero-surfer-girl.webp');
if (!defined('SEO_ROBOTS_INDEX'))  define('SEO_ROBOTS_INDEX', 'index, follow, max-image-preview:large');
if (!defined('SEO_ROBOTS_NOINDEX')) define('SEO_ROBOTS_NOINDEX', 'noindex, nofollow');

/* ------------------------------------------------------------------
 * Small utilities
 * ------------------------------------------------------------------ */

function seo_e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function seo_root_dir() {
    return dirname(__DIR__);
}

function seo_strlen($s) {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function seo_substr($s, $start, $len) {
    return function_exists('mb_substr') ? mb_substr($s, $start, $len, 'UTF-8') : substr($s, $start, $len);
}

/** Plain text: no tags, decoded entities, collapsed whitespace. */
function seo_text($value) {
    $value = html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $value));
}

/** Truncate on a word boundary, never exceeding $max characters. */
function seo_truncate($text, $max = 160) {
    $text = seo_text($text);
    if (seo_strlen($text) <= $max) {
        return $text;
    }
    $cut = seo_substr($text, 0, $max - 1);
    $space = strrpos($cut, ' ');
    if ($space !== false && $space > ($max * 0.6)) {
        $cut = substr($cut, 0, $space);
    }
    return rtrim($cut, " ,;:.-\u{2013}\u{2014}") . "\u{2026}";
}

/**
 * Meta description: use $text, append $suffix when too short, then cap at $max.
 */
function seo_description($text, $suffix = '', $min = 120, $max = 160) {
    $text = seo_text($text);
    if ($suffix !== '' && seo_strlen($text) < $min) {
        $text = rtrim($text, ' ') . (preg_match('/[.!?]$/u', $text) ? ' ' : '. ') . $suffix;
    }
    return seo_truncate($text, $max);
}

/** Pick the first title variant that fits in $max characters. */
function seo_title($primary, array $suffixes = [' | Denonbay Hiriketiya'], $max = 60) {
    $primary = seo_text($primary);
    foreach ($suffixes as $suffix) {
        if (seo_strlen($primary . $suffix) <= $max) {
            return $primary . $suffix;
        }
    }
    return seo_truncate($primary, $max);
}

/** Absolute HTTPS URL on the canonical host. */
function seo_abs_url($path = '') {
    $path = (string)$path;
    if ($path === '' || $path === '/') {
        return SEO_SITE_URL . '/';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $query = '';
    if (($pos = strpos($path, '?')) !== false) {
        $query = substr($path, $pos);
        $path  = substr($path, 0, $pos);
    }
    $segments = array_map('rawurlencode', explode('/', ltrim($path, '/')));
    return SEO_SITE_URL . '/' . implode('/', $segments) . $query;
}

/**
 * Image information for social sharing / schema.
 * Returns ['url' => absolute, 'width' => int|null, 'height' => int|null].
 */
function seo_image($path = '') {
    $path = trim((string)$path);
    if ($path === '') {
        $path = SEO_DEFAULT_IMAGE;
    }
    if (preg_match('#^https?://#i', $path)) {
        return ['url' => $path, 'width' => null, 'height' => null];
    }
    $path  = ltrim(preg_replace('/\?.*$/', '', $path), '/');
    $local = seo_root_dir() . '/' . $path;
    if (!is_file($local)) {
        $path  = is_file(seo_root_dir() . '/' . SEO_DEFAULT_IMAGE) ? SEO_DEFAULT_IMAGE : SEO_FALLBACK_IMAGE;
        $local = seo_root_dir() . '/' . $path;
    }
    $w = $h = null;
    if (is_file($local) && ($info = @getimagesize($local))) {
        $w = (int)$info[0];
        $h = (int)$info[1];
    }
    return ['url' => seo_abs_url($path), 'width' => $w, 'height' => $h];
}

/**
 * width/height attributes for a local image (prevents layout shift).
 * Example:  <img src="..." <?= seo_img_size($src) ?> alt="...">
 */
function seo_img_size($path) {
    static $cache = [];
    $path = ltrim(preg_replace('/\?.*$/', '', trim((string)$path)), '/');
    if ($path === '' || preg_match('#^(https?:)?//#i', $path) || strpos($path, 'data:') === 0) {
        return '';
    }
    if (!isset($cache[$path])) {
        $local = seo_root_dir() . '/' . $path;
        $info  = is_file($local) ? @getimagesize($local) : false;
        $cache[$path] = $info ? ' width="' . (int)$info[0] . '" height="' . (int)$info[1] . '"' : '';
    }
    return $cache[$path];
}

/** Returns $url only if it is a real https profile URL (not a bare domain / placeholder). */
function seo_real_url($url) {
    $url   = trim((string)$url);
    $parts = parse_url($url);
    if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
        return '';
    }
    $path = trim($parts['path'] ?? '', '/');
    return ($path === '' && empty($parts['query'])) ? '' : $url;
}

/** Verified social profile URLs: config + Admin > Settings (placeholders ignored). */
function seo_same_as($pdo = null) {
    $list = @unserialize(SEO_SAME_AS);
    $list = is_array($list) ? $list : [];
    if ($pdo instanceof PDO && function_exists('get_setting')) {
        $list[] = get_setting($pdo, 'instagram_url', '');
        $list[] = get_setting($pdo, 'facebook_url', '');
    }
    $out = [];
    foreach ($list as $u) {
        if (($u = seo_real_url($u)) !== '') {
            $out[$u] = $u;
        }
    }
    if (($g = seo_real_url(SEO_GBP_URL)) !== '') {
        $out[$g] = $g;
    }
    return array_values($out);
}

function seo_json($data) {
    return json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PARTIAL_OUTPUT_ON_ERROR
    );
}

/* ------------------------------------------------------------------
 * Schema.org builders
 * ------------------------------------------------------------------ */

function seo_graph(array $nodes) {
    return ['@context' => 'https://schema.org', '@graph' => array_values($nodes)];
}

/** Lowest / highest nightly rate of available rooms (string like "$40 - $110") or null. */
function seo_price_range($pdo = null) {
    if (!($pdo instanceof PDO)) {
        return null;
    }
    try {
        $row = $pdo->query("SELECT MIN(price_per_night) AS mn, MAX(price_per_night) AS mx FROM rooms WHERE is_available = 1")->fetch();
        if (!$row || $row['mn'] === null) {
            return null;
        }
        $fmt = function ($n) {
            $n = (float)$n;
            return '$' . (floor($n) == $n ? number_format($n, 0) : number_format($n, 2));
        };
        return ((float)$row['mn'] === (float)$row['mx']) ? $fmt($row['mn']) : $fmt($row['mn']) . ' - ' . $fmt($row['mx']);
    } catch (\Throwable $e) {
        return null;
    }
}

function seo_clock($value, $default) {
    return (preg_match('/(\d{1,2}):(\d{2})/', (string)$value, $m)) ? sprintf('%02d:%02d', $m[1], $m[2]) : $default;
}

/** LodgingBusiness node (no @context) describing Denonbay. */
function seo_lodging_node($pdo = null) {
    $in  = '14:00';
    $out = '11:00';
    if ($pdo instanceof PDO && function_exists('get_setting')) {
        $in  = seo_clock(get_setting($pdo, 'checkin_time', '14:00'), '14:00');
        $out = seo_clock(get_setting($pdo, 'checkout_time', '11:00'), '11:00');
    }

    $logo   = is_file(seo_root_dir() . '/assets/images/logo/PrimaryLogo.webp') ? seo_abs_url('assets/images/logo/PrimaryLogo.webp') : null;
    $images = [seo_image(SEO_FALLBACK_IMAGE)['url']];
    $og     = seo_image(SEO_DEFAULT_IMAGE)['url'];
    if (!in_array($og, $images, true)) {
        array_unshift($images, $og);
    }

    $node = [
        '@type'       => 'LodgingBusiness',
        '@id'         => SEO_SITE_URL . '/#lodging',
        'name'        => SEO_SITE_NAME,
        'url'         => SEO_SITE_URL . '/',
        'description' => 'Denonbay is a relaxed coastal stay in Hiriketiya, Dickwella, Sri Lanka, close to Hiriketiya Beach, with comfortable rooms, flexible packages and local surf and travel advice.',
        'image'       => $images,
        'telephone'   => SEO_PHONE,
        'email'       => SEO_EMAIL,
        'address'     => [
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Hiriketiya, Dickwella',
            'addressRegion'   => 'Southern Province',
            'addressCountry'  => 'LK',
        ],
        'checkinTime'  => $in,
        'checkoutTime' => $out,
        'contactPoint' => [
            '@type'             => 'ContactPoint',
            'contactType'       => 'reservations',
            'telephone'         => SEO_PHONE,
            'email'             => SEO_EMAIL,
            'availableLanguage' => 'English',
        ],
    ];
    if ($logo) {
        $node['logo'] = $logo;
    }
    if ($sameAs = seo_same_as($pdo)) {
        $node['sameAs'] = $sameAs;
    }
    if (seo_real_url(SEO_MAPS_URL) !== '') {
        $node['hasMap'] = SEO_MAPS_URL;
    }
    if (is_numeric(SEO_GEO_LAT) && is_numeric(SEO_GEO_LNG)) {
        $node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)SEO_GEO_LAT, 'longitude' => (float)SEO_GEO_LNG];
    }
    if ($range = seo_price_range($pdo)) {
        $node['priceRange'] = $range;
    }
    return $node;
}

function seo_website_node() {
    return [
        '@type'      => 'WebSite',
        '@id'        => SEO_SITE_URL . '/#website',
        'url'        => SEO_SITE_URL . '/',
        'name'       => SEO_SITE_NAME,
        'inLanguage' => 'en',
        'publisher'  => ['@id' => SEO_SITE_URL . '/#lodging'],
    ];
}

/** BreadcrumbList node. $crumbs = [[name, path], ...] */
function seo_breadcrumb_node(array $crumbs) {
    $items = [];
    foreach (array_values($crumbs) as $i => $crumb) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => seo_text($crumb[0]),
            'item'     => seo_abs_url($crumb[1]),
        ];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** FAQPage schema from [['q' => ..., 'a' => ...], ...] (must match visible content). */
function seo_faq_schema(array $faqs) {
    $entities = [];
    foreach ($faqs as $faq) {
        if (empty($faq['q']) || empty($faq['a'])) {
            continue;
        }
        $entities[] = [
            '@type'          => 'Question',
            'name'           => seo_text($faq['q']),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => seo_text($faq['a'])],
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
}

/** Room graph: LodgingBusiness + Offer, HotelRoom and breadcrumbs. */
function seo_room_schema(array $room, $canonicalUrl, $pdo = null) {
    $roomId = $canonicalUrl . '#room';
    $image  = seo_image($room['image_url'] ?? '')['url'];

    $amenities = [];
    foreach (array_filter(array_map('trim', explode(',', (string)($room['amenities'] ?? '')))) as $name) {
        $amenities[] = ['@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => true];
    }

    $hotelRoom = [
        '@type'           => 'HotelRoom',
        '@id'             => $roomId,
        'name'            => seo_text($room['name']),
        'description'     => seo_text($room['description'] ?? ''),
        'url'             => $canonicalUrl,
        'image'           => $image,
        'containedInPlace' => ['@id' => SEO_SITE_URL . '/#lodging'],
    ];
    if (!empty($room['capacity'])) {
        $hotelRoom['occupancy'] = ['@type' => 'QuantitativeValue', 'maxValue' => (int)$room['capacity']];
    }
    if (!empty($room['bed_type'])) {
        $hotelRoom['bed'] = ['@type' => 'BedDetails', 'typeOfBed' => seo_text($room['bed_type'])];
    }
    if ($amenities) {
        $hotelRoom['amenityFeature'] = $amenities;
    }

    $lodging = seo_lodging_node($pdo);
    if (isset($room['price_per_night']) && (float)$room['price_per_night'] > 0) {
        $price = number_format((float)$room['price_per_night'], 2, '.', '');
        $lodging['makesOffer'] = [[
            '@type'              => 'Offer',
            'url'                => $canonicalUrl,
            'price'              => $price,
            'priceCurrency'      => 'USD',
            'priceSpecification' => [
                '@type'         => 'UnitPriceSpecification',
                'price'         => $price,
                'priceCurrency' => 'USD',
                'unitCode'      => 'DAY',
                'unitText'      => 'night',
            ],
            'itemOffered'        => ['@id' => $roomId],
        ]];
    }

    return seo_graph([
        $lodging,
        $hotelRoom,
        seo_breadcrumb_node([['Home', ''], ['Rooms', 'rooms.php'], [$room['name'], $canonicalUrl]]),
    ]);
}

/** Destination graph: TouristAttraction + breadcrumbs. */
function seo_destination_schema(array $dest, $canonicalUrl) {
    $attraction = [
        '@type'       => 'TouristAttraction',
        '@id'         => $canonicalUrl . '#attraction',
        'name'        => seo_text($dest['title']),
        'description' => seo_text($dest['summary'] ?? ''),
        'url'         => $canonicalUrl,
        'image'       => seo_image($dest['image'] ?? '')['url'],
        'address'     => array_filter([
            '@type'           => 'PostalAddress',
            'addressLocality' => seo_text($dest['location'] ?? ''),
            'addressRegion'   => seo_text($dest['region'] ?? ''),
            'addressCountry'  => 'LK',
        ]),
    ];
    return seo_graph([
        $attraction,
        seo_breadcrumb_node([['Home', ''], ['Explore', 'explore.php'], [$dest['title'], $canonicalUrl]]),
    ]);
}

/* ------------------------------------------------------------------
 * Head renderer
 * ------------------------------------------------------------------
 * Options:
 *   title, description, canonical (path or URL), robots ('index'|'noindex'),
 *   image, image_alt, keywords, preload_image, schema (array of JSON-LD arrays)
 */
function seo_render(array $o) {
    $title       = seo_text($o['title'] ?? SEO_SITE_NAME);
    $description = seo_text($o['description'] ?? '');
    $canonical   = seo_abs_url($o['canonical'] ?? '');
    $noindex     = (($o['robots'] ?? 'index') === 'noindex');
    $robots      = $noindex ? SEO_ROBOTS_NOINDEX : SEO_ROBOTS_INDEX;
    $image       = seo_image($o['image'] ?? '');
    $imageAlt    = seo_text($o['image_alt'] ?? ($title . ' - ' . SEO_SITE_NAME));

    echo '<title>' . seo_e($title) . "</title>\n";
    if ($description !== '') {
        echo '    <meta name="description" content="' . seo_e($description) . "\">\n";
    }
    // (meta keywords intentionally not output - ignored by Google)
    if (SEO_GSC_VERIFICATION !== '' && preg_match('/^[A-Za-z0-9_\-]{20,100}$/', SEO_GSC_VERIFICATION)) {
        echo '    <meta name="google-site-verification" content="' . seo_e(SEO_GSC_VERIFICATION) . "\">\n";
    }
    echo '    <meta name="robots" content="' . seo_e($robots) . "\">\n";
    if (!$noindex) {
        echo '    <link rel="canonical" href="' . seo_e($canonical) . "\">\n";
    }
    echo '    <meta name="theme-color" content="#0B2A5B">' . "\n";

    // Open Graph
    echo "\n    <!-- Open Graph -->\n";
    echo '    <meta property="og:type" content="website">' . "\n";
    echo '    <meta property="og:site_name" content="' . seo_e(SEO_SITE_NAME) . "\">\n";
    echo '    <meta property="og:locale" content="en_US">' . "\n";
    echo '    <meta property="og:title" content="' . seo_e($title) . "\">\n";
    if ($description !== '') {
        echo '    <meta property="og:description" content="' . seo_e($description) . "\">\n";
    }
    echo '    <meta property="og:url" content="' . seo_e($canonical) . "\">\n";
    echo '    <meta property="og:image" content="' . seo_e($image['url']) . "\">\n";
    echo '    <meta property="og:image:secure_url" content="' . seo_e($image['url']) . "\">\n";
    if ($image['width'] && $image['height']) {
        echo '    <meta property="og:image:width" content="' . (int)$image['width'] . "\">\n";
        echo '    <meta property="og:image:height" content="' . (int)$image['height'] . "\">\n";
    }
    echo '    <meta property="og:image:alt" content="' . seo_e($imageAlt) . "\">\n";

    // Twitter Card
    echo "\n    <!-- Twitter Card -->\n";
    echo '    <meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '    <meta name="twitter:title" content="' . seo_e($title) . "\">\n";
    if ($description !== '') {
        echo '    <meta name="twitter:description" content="' . seo_e($description) . "\">\n";
    }
    echo '    <meta name="twitter:image" content="' . seo_e($image['url']) . "\">\n";
    echo '    <meta name="twitter:image:alt" content="' . seo_e($imageAlt) . "\">\n";

    // LCP image preload (home hero)
    if (!empty($o['preload_image'])) {
        echo '    <link rel="preload" as="image" href="' . seo_e(ltrim($o['preload_image'], '/')) . '" fetchpriority="high">' . "\n";
    }

    // Analytics (GA4) - only when a Measurement ID is configured and page is indexable.
    // The script itself waits for visitor consent before loading Google tag.
    if (!$noindex && preg_match('/^G-[A-Z0-9]{6,14}$/', SEO_GA4_ID)) {
        echo "\n    <script>window.DENONBAY_GA4 = " . seo_json(SEO_GA4_ID) . ";</script>\n";
        echo '    <script src="assets/js/analytics.js?v=' . (int)@filemtime(seo_root_dir() . '/assets/js/analytics.js') . '" defer></script>' . "\n";
    }

    // Structured data
    foreach (($o['schema'] ?? []) as $schema) {
        if (!empty($schema)) {
            echo "\n    <script type=\"application/ld+json\">" . seo_json($schema) . "</script>\n";
        }
    }
}
