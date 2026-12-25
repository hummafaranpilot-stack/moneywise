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
    // A file being written by another request can read as half done: try again a moment later.
    for ($try = 0; $try < 5; $try++) {
        $json = @file_get_contents($path);
        if ($json === false || trim($json) === '') { if ($try < 4) { usleep(40000); continue; } return $default; }
        $data = json_decode($json, true);
        if ($data !== null) return $data;
        usleep(40000);
    }
    return $default;
}

/**
 * Read, change and save a file while no other request can do the same (clicks arrive many at once).
 * $fn gets the current data and returns the new data. If the file exists but can't be read as JSON,
 * nothing is written, so a bad read can never replace the whole file with one entry.
 */
/** From a JSON list that was cut off, the entries before the cut (null if nothing can be rescued). */
function db_salvage_list($raw) {
    $raw = rtrim($raw);
    if ($raw === '' || $raw[0] !== '[') return null;
    $end = strlen($raw);
    for ($i = 0; $i < 2000; $i++) {
        $p = strrpos(substr($raw, 0, $end), '}');
        if ($p === false) return [];
        $try = json_decode(substr($raw, 0, $p + 1) . ']', true);
        if (is_array($try)) return $try;
        $end = $p;
    }
    return null;
}

function db_update($file, callable $fn) {
    $path = DATA_DIR . '/' . $file;
    $lock = @fopen($path . '.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    try {
        $raw = file_exists($path) ? @file_get_contents($path) : '';
        $data = ($raw === '' || $raw === false) ? [] : json_decode($raw, true);
        if (!is_array($data)) {
            // A list cut off in the middle of a save: keep a copy of it, then rescue every complete entry.
            @copy($path, $path . '.broken-' . gmdate('Ymd-His'));
            $data = db_salvage_list((string) $raw);
            if (!is_array($data)) return false;
        }
        db_write($file, $fn($data));
        return true;
    } finally {
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    }
}

function db_write($file, $data) {
    $path = DATA_DIR . '/' . $file;
    // Changes to the CRM's own data go to the activity log (includes/activity.php). Clicks, postbacks
    // and caches never load it, so the redirect does not depend on it.
    if (in_array($file, ['offers.json', 'networks-live.json', 'identities.json', 'plans.json', 'domains.json', 'fb-pages.json', 'ad-accounts.json', 'postback-urls.json', 'settings.json', 'affiliates.json', 'aff-assignments.json', 'aff-offers.json', 'aff-payouts.json', 'aff-requests.json', 'aff-connectors.json'], true)) {
        try { require_once __DIR__ . '/activity.php'; activity_record($file, db_read($file, null), $data); } catch (Throwable $e) {}
    }
    // Write a temp file, then swap it in: anyone reading sees the whole old file or the whole new one.
    // Bad UTF-8 in one value (e.g. a click's parameter) must never turn the whole file into an empty write.
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) return;
    $tmp = $path . '.tmp' . getmypid() . bin2hex(random_bytes(3));
    if (file_put_contents($tmp, $json) === false || !@rename($tmp, $path)) {
        @unlink($tmp);
        file_put_contents($path, $json, LOCK_EX);
    }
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
