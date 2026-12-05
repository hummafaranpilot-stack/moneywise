<?php
define('DATA_DIR', __DIR__ . '/../data');

/** Tells browsers AND any server/CDN-level cache (e.g. Hostinger LiteSpeed) to
 * never cache this response — these pages show live, frequently-changing data. */
function no_cache_headers() {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function db_read($file, $default = []) {
    $path = DATA_DIR . '/' . $file;
    if (!file_exists($path)) return $default;
    $json = file_get_contents($path);
    $data = json_decode($json, true);
    return $data === null ? $default : $data;
}

function db_write($file, $data) {
    $path = DATA_DIR . '/' . $file;
    // Changes to the CRM's own data go to the activity log (includes/activity.php). Clicks, postbacks
    // and caches never load it, so the redirect does not depend on it.
    if (in_array($file, ['offers.json', 'networks-live.json', 'identities.json', 'plans.json', 'domains.json', 'fb-pages.json', 'ad-accounts.json', 'postback-urls.json', 'settings.json'], true)) {
        try { require_once __DIR__ . '/activity.php'; activity_record($file, db_read($file, null), $data); } catch (Throwable $e) {}
    }
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/** Rebuilds offers-map.json (id -> link) from offers.json — called after every offer save/delete. */
function sync_offers_map() {
    $offers = db_read('offers.json', []);
    $map = [];
    foreach ($offers as $o) {
        if (empty($o['deleted']) && !empty($o['id']) && !empty($o['link'])) {
            $map[$o['id']] = $o['link'];
        }
    }
    db_write('offers-map.json', $map);
}
