<?php
/**
 * Denonbay - Dynamic XML Sitemap
 * ------------------------------
 * Served at /sitemap.xml via .htaccess rewrite (and directly at /sitemap.php).
 */

@ini_set('display_errors', '0');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo.php';

if (ob_get_level()) {
    ob_clean();
}

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

$today = date('Y-m-d');
$urls  = [];
$seen  = [];

$addUrl = function ($loc, $lastmod = null, $changefreq = 'weekly', $priority = '0.8') use (&$urls, &$seen, $today) {
    $abs = seo_abs_url($loc);
    if (isset($seen[$abs])) {
        return;
    }
    $seen[$abs] = true;
    $urls[] = [
        'loc'        => $abs,
        'lastmod'    => $lastmod ?: $today,
        'changefreq' => $changefreq,
        'priority'   => $priority,
    ];
};

$fileLastMod = function ($file) use ($today) {
    $path = __DIR__ . '/' . ltrim($file, '/');
    return is_file($path) ? date('Y-m-d', filemtime($path)) : $today;
};

// 1. Static indexable public pages
$staticPages = [
    ['',              'index.php',     'daily',   '1.0'],
    ['rooms.php',     'rooms.php',     'weekly',  '0.9'],
    ['packages.php',  'packages.php',  'weekly',  '0.9'],
    ['amenities.php', 'amenities.php', 'monthly', '0.8'],
    ['gallery.php',   'gallery.php',   'weekly',  '0.8'],
    ['explore.php',   'explore.php',   'weekly',  '0.8'],
    ['about.php',     'about.php',     'monthly', '0.7'],
    ['faq.php',       'faq.php',       'monthly', '0.7'],
    ['contact.php',   'contact.php',   'monthly', '0.7'],
    ['booking.php',   'booking.php',   'weekly',  '0.8'],
];

foreach ($staticPages as $page) {
    $addUrl($page[0], $fileLastMod($page[1]), $page[2], $page[3]);
}

// 2. Dynamic room detail pages (only active/available rooms)
$roomsLoaded = false;
if ($pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT id, created_at FROM rooms WHERE is_available = 1 ORDER BY id ASC");
        if ($stmt) {
            while ($row = $stmt->fetch()) {
                $mod = !empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : $fileLastMod('room-details.php');
                $addUrl('room-details.php?id=' . (int)$row['id'], $mod, 'weekly', '0.8');
                $roomsLoaded = true;
            }
        }
    } catch (\Throwable $e) {
        $roomsLoaded = false;
    }
}
if (!$roomsLoaded) {
    foreach ([1, 2, 3, 4, 5] as $fallbackId) {
        $addUrl('room-details.php?id=' . $fallbackId, $fileLastMod('room-details.php'), 'weekly', '0.8');
    }
}

// 3. Published destination guides
$destDataFile = __DIR__ . '/includes/destinations_data.php';
if (is_file($destDataFile)) {
    $destinations = require $destDataFile;
    $destMod = $fileLastMod('includes/destinations_data.php');
    if (is_array($destinations)) {
        foreach ($destinations as $slug => $dest) {
            $id = $dest['id'] ?? $slug;
            $addUrl('destination-details.php?slug=' . urlencode($id), $destMod, 'monthly', '0.7');
        }
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    echo '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
    echo '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
