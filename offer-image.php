<?php
/**
 * Product (bottle) image for an offer, shown on its CRM card.
 * Files are saved to images/products/<offerId>.<ext> and the offer's "image" field points there.
 *
 * POST _action candidates { id }        follow the offer's destination link to the final page and
 *                                       list its images, likeliest product/bottle shot first
 * POST _action save       { id, url }   download that image and set it as the offer's picture
 * POST _action save       { id, data }  same, from an uploaded data:image URI
 * POST _action clear      { id }        remove the picture
 *
 * Following the link counts as one click on the network's side.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

define('IMG_DIR', __DIR__ . '/images/products');
const UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

/** GET a URL following redirects. Returns [body, finalUrl] or [null, null]. */
function fetch_url($url, $timeout = 12) {
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'follow_location' => 1, 'max_redirects' => 10, 'ignore_errors' => true,
        'header' => "User-Agent: " . UA . "\r\nAccept: text/html,image/*,*/*\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) return [null, null];
    $final = $url;
    foreach ($http_response_header ?? [] as $h) {
        if (stripos($h, 'Location:') === 0) $final = resolve_url($final, trim(substr($h, 9)));
    }
    return [$body, $final];
}

function resolve_url($base, $rel) {
    if ($rel === '') return $base;
    if (preg_match('#^https?://#i', $rel)) return $rel;
    $p = parse_url($base);
    $root = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
    if (strpos($rel, '//') === 0) return ($p['scheme'] ?? 'https') . ':' . $rel;
    if ($rel[0] === '/') return $root . $rel;
    $dir = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/');
    return $root . $dir . $rel;
}

/** Higher = more likely the product bottle. */
function score_image($url) {
    $f = strtolower(basename(parse_url($url, PHP_URL_PATH) ?? ''));
    $s = 0;
    foreach (['bottle' => 6, 'product' => 5, 'prod' => 3, 'pack' => 3, 'jar' => 3, 'btl' => 3, 'box' => 2, 'pouch' => 2, 'main' => 1, 'hero' => 1] as $k => $v) if (strpos($f, $k) !== false) $s += $v;
    foreach (['logo' => -6, 'icon' => -5, 'flag' => -5, 'star' => -4, 'rev' => -4, 'review' => -4, 'testimon' => -4, 'doctor' => -4, 'step' => -4, 'badge' => -3,
              'seal' => -3, 'arrow' => -4, 'bg' => -2, 'banner' => -1, 'photo' => -2, 'avatar' => -4, 'payment' => -5, 'card' => -3, 'ssl' => -5, 'secure' => -4,
              'gummies' => -1, 'state' => -4, 'couple' => -4, 'footer' => -5, 'header' => -2, 'sprite' => -5, 'pixel' => -6, 'spacer' => -6] as $k => $v) if (strpos($f, $k) !== false) $s += $v;
    if (preg_match('/\.png/', $f)) $s += 1; // product shots are usually transparent PNGs
    return $s;
}

function find_offer($id) {
    foreach (db_read('offers.json', []) as $o) if (($o['id'] ?? '') === $id) return $o;
    return null;
}

function set_offer_image($id, $path) {
    $offers = db_read('offers.json', []);
    foreach ($offers as &$o) if (($o['id'] ?? '') === $id) { $o['image'] = $path; $o['updatedAt'] = gmdate('c'); }
    unset($o);
    db_write('offers.json', $offers);
}

function save_bytes($id, $bytes) {
    if (strlen($bytes) > 4000000) fail(400, 'image too large');
    $info = @getimagesizefromstring($bytes);
    if (!$info) fail(400, 'not an image');
    $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2]] ?? null;
    if (!$ext) fail(400, 'unsupported image type');
    if (!is_dir(IMG_DIR)) @mkdir(IMG_DIR, 0755, true);
    foreach (glob(IMG_DIR . '/' . $id . '.*') ?: [] as $old) @unlink($old);
    if (@file_put_contents(IMG_DIR . '/' . $id . '.' . $ext, $bytes) === false) fail(500, 'could not save image');
    $path = '/images/products/' . $id . '.' . $ext . '?v=' . time();
    set_offer_image($id, $path);
    return $path;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['_action'] ?? '';
$id = (string) ($body['id'] ?? '');
if (!preg_match('/^[a-z0-9_-]+$/i', $id)) fail(400, 'bad offer id');
$offer = find_offer($id);
if (!$offer) fail(404, 'offer not found');

if ($action === 'candidates') {
    $link = $offer['link'] ?? '';
    if (!preg_match('#^https?://#i', $link)) $link = 'https://' . ltrim($link, '/');
    [$html, $final] = fetch_url($link);
    if ($html === null) fail(502, 'could not open the offer link');
    // Some trackers hand off with a meta refresh or window.location instead of a 302: follow those too.
    for ($hop = 0; $hop < 5 && $html !== null; $hop++) {
        $next = '';
        if (preg_match('#http-equiv=["\']refresh["\'][^>]*content=["\'][^"\']*url=([^"\'>]+)#i', $html, $mm)) $next = html_entity_decode($mm[1]);
        elseif (preg_match('#(?:window\.)?location(?:\.href)?\s*=\s*["\']([^"\']+)["\']#i', $html, $mm)) $next = json_decode('"' . $mm[1] . '"') ?: stripslashes($mm[1]);
        elseif (preg_match('#\bvar\s+url\s*=\s*["\']([^"\']+)["\']|let\s+url\s*=\s*["\']([^"\']+)["\']#i', $html, $mm)) $next = json_decode('"' . ($mm[1] ?: $mm[2]) . '"') ?: '';
        if ($next === '' || strlen($html) > 60000) break;
        [$h2, $f2] = fetch_url(resolve_url($final, $next));
        if ($h2 === null) break;
        $html = $h2; $final = $f2;
    }
    preg_match_all('#(?:src|data-src|data-lazy-src|content|href)=["\']([^"\']+\.(?:png|jpe?g|webp)(?:\?[^"\']*)?)["\']#i', $html, $m);
    $seen = [];
    foreach ($m[1] as $u) {
        $abs = resolve_url($final, html_entity_decode($u));
        if (!isset($seen[$abs])) $seen[$abs] = score_image($abs);
    }
    arsort($seen);
    $list = [];
    foreach (array_slice($seen, 0, 16, true) as $u => $sc) $list[] = ['url' => $u, 'score' => $sc];
    echo json_encode(['finalUrl' => $final, 'candidates' => $list]);
    exit;
}

if ($action === 'save') {
    if (!empty($body['data'])) {
        if (!preg_match('#^data:image/[a-z]+;base64,(.+)$#i', (string) $body['data'], $mm)) fail(400, 'bad data');
        echo json_encode(['image' => save_bytes($id, base64_decode($mm[1]))]);
        exit;
    }
    $url = (string) ($body['url'] ?? '');
    if (!preg_match('#^https?://#i', $url)) fail(400, 'bad url');
    [$bytes] = fetch_url($url);
    if ($bytes === null) fail(502, 'could not download the image');
    echo json_encode(['image' => save_bytes($id, $bytes)]);
    exit;
}

if ($action === 'clear') {
    foreach (glob(IMG_DIR . '/' . $id . '.*') ?: [] as $old) @unlink($old);
    set_offer_image($id, '');
    echo json_encode(['ok' => true]);
    exit;
}

fail(400, 'unknown action');
