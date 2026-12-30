<?php
/**
 * Denonbay - SEO & Analytics Configuration
 * ----------------------------------------
 * Central place for account-specific SEO values.
 * Every value below is intentionally EMPTY until the business owner supplies the
 * real, verified value. Empty values are never output on the website.
 *
 * Values can be set here OR through server environment variables (cPanel > "Setup PHP"/.htaccess SetEnv).
 * Do NOT commit real credentials to a public repository.
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

$__seoCfg = function ($name) {
    $v = getenv($name);
    return $v === false ? '' : trim($v);
};

/** Google Search Console "HTML tag" verification: paste ONLY the content="..." value. */
if (!defined('SEO_GSC_VERIFICATION')) define('SEO_GSC_VERIFICATION', $__seoCfg('DENONBAY_GSC_VERIFICATION'));

/** Google Analytics 4 Measurement ID, format G-XXXXXXXXXX (GA4 > Admin > Data streams). */
if (!defined('SEO_GA4_ID')) define('SEO_GA4_ID', $__seoCfg('DENONBAY_GA4_ID'));

/** Verified Google Business Profile URL (the "Share profile" link) - do not guess it. */
if (!defined('SEO_GBP_URL')) define('SEO_GBP_URL', $__seoCfg('DENONBAY_GBP_URL'));

/** Google Maps URL of the real listing (https://maps.app.goo.gl/... or https://www.google.com/maps/place/...). */
if (!defined('SEO_MAPS_URL')) define('SEO_MAPS_URL', $__seoCfg('DENONBAY_MAPS_URL'));

/** Exact coordinates of the property, only when confirmed by the owner (decimal degrees). */
if (!defined('SEO_GEO_LAT')) define('SEO_GEO_LAT', $__seoCfg('DENONBAY_GEO_LAT'));
if (!defined('SEO_GEO_LNG')) define('SEO_GEO_LNG', $__seoCfg('DENONBAY_GEO_LNG'));

/**
 * Additional verified official profiles (full https URLs) for Organization "sameAs".
 * Instagram / Facebook URLs saved in Admin > Settings are picked up automatically
 * when they are real profile URLs.
 */
if (!defined('SEO_SAME_AS')) define('SEO_SAME_AS', serialize([
    // 'https://www.tripadvisor.com/...',
]));

unset($__seoCfg);
