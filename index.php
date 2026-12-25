<?php
/**
 * MoneyWise redirect service (PHP — runs on standard shared hosting, no Node needed).
 *
 * moneywise2026.com/{offerId}?any=params  →  validates visitor IP is US,
 * shows a blank page, and immediately forwards to the mapped offer's
 * real tracking link with all incoming query params merged in.
 * Non-US (or unresolvable) IPs are rejected — never redirected.
 */

require_once __DIR__ . '/includes/db.php';

function client_ip() {
    // TopNotchAds affiliate clicks: the address the server saw (an affiliate could write a fake US IP in X-Forwarded-For).
    if (!empty($GLOBALS['AFF_CLICK'])) return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

// Sticky-session proxies (NodeMaven/IPRoyal) often reuse the same exit IP
// across many clicks in a short window — cache geo results per IP for 5 min
// so those hits skip the slow external ip-api.com round-trip entirely.
define('GEO_CACHE_FILE', __DIR__ . '/data/geo-cache.json');
define('GEO_CACHE_TTL', 300); // seconds

function geo_cache_get($ip) {
    $all = db_read('geo-cache.json', []);
    $hit = $all[$ip] ?? null;
    if (!$hit || $hit['expiresAt'] < time()) return null;
    return $hit['geo'];
}

function geo_cache_set($ip, $geo) {
    $all = db_read('geo-cache.json', []);
    // Prune expired entries so the file doesn't grow forever.
    $now = time();
    foreach ($all as $k => $v) { if ($v['expiresAt'] < $now) unset($all[$k]); }
    $all[$ip] = ['geo' => $geo, 'expiresAt' => $now + GEO_CACHE_TTL];
    db_write('geo-cache.json', $all);
}

function geo_lookup($ip) {
    $cached = geo_cache_get($ip);
    if ($cached !== null) return $cached;

    $url = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=status,message,country,countryCode,regionName,city,zip,lat,lon,timezone,isp,org,mobile,proxy,hosting,query';
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) return null;
    $j = json_decode($body, true);
    if (!$j || ($j['status'] ?? '') !== 'success') return null;
    geo_cache_set($ip, $j);
    return $j;
}

// What the visitor's browser sent, kept with every click for the Clicks page:
// user agent (device / OS / browser), referrer, language, our domain and the link's parameters.
function click_meta() {
    $clip = fn($v, $n) => substr((string) $v, 0, $n);
    $params = [];
    foreach ($_GET as $k => $v) {
        if ($k === 'offer') continue;
        if (count($params) >= 30) break;
        $params[$clip($k, 60)] = is_array($v) ? '' : $clip($v, 300);
    }
    return [
        'ua' => $clip($_SERVER['HTTP_USER_AGENT'] ?? '', 500),
        'ref' => $clip($_SERVER['HTTP_REFERER'] ?? '', 300),
        'lang' => $clip($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 60),
        'host' => $clip($_SERVER['HTTP_HOST'] ?? '', 100),
        'params' => $params,
    ];
}

// Network details of the IP from the geo lookup: ISP, mobile / proxy / hosting flags, timezone, coordinates.
function geo_meta($geo) {
    if (!$geo) return [];
    return [
        'isp' => $geo['isp'] ?? null, 'org' => $geo['org'] ?? null,
        'mobile' => $geo['mobile'] ?? null, 'proxy' => $geo['proxy'] ?? null, 'hosting' => $geo['hosting'] ?? null,
        'tz' => $geo['timezone'] ?? null, 'lat' => $geo['lat'] ?? null, 'lon' => $geo['lon'] ?? null,
    ];
}

function append_click($record) {
    global $chainFrom, $AFF_CLICK;
    if (!empty($chainFrom)) $record['chainFrom'] = $chainFrom;
    // A TopNotchAds affiliate's click (aff-click.php): who sent it, with their own click id and sub ids.
    if (!empty($AFF_CLICK)) { $record['aff'] = ['id' => $AFF_CLICK['id'], 'as' => $AFF_CLICK['as'], 'code' => $AFF_CLICK['code'], 'clickId' => $AFF_CLICK['clickId'], 'subs' => $AFF_CLICK['subs']]; $record['s2'] = $AFF_CLICK['ourId']; }
    $record += click_meta();
    // One request at a time; if the log can't be read it is left alone and the click goes to a side file.
    $side = DATA_DIR . '/clicks-unsaved.jsonl';
    $ok = db_update('clicks-log.json', function ($clicks) use ($record, $side) {
        // Clicks parked in the side file while the log couldn't be read go back in first, in order.
        if (is_file($side)) {
            foreach (file($side, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) { $c = json_decode($line, true); if (is_array($c)) $clicks[] = $c; }
            @unlink($side);
        }
        $clicks[] = $record;
        return $clicks;
    });
    if (!$ok) @file_put_contents(DATA_DIR . '/clicks-unsaved.jsonl', json_encode($record, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
}

function esc($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }

function render_redirecting($destUrl) {
    $dest = esc($destUrl);
    echo <<<HTML
<!doctype html>
<html><head><meta charset="utf-8">
<title></title>
<meta name="referrer" content="origin">
<meta http-equiv="refresh" content="0;url={$dest}">
</head>
<body></body></html>
HTML;
}

function render_rejected() {
    echo <<<HTML
<!doctype html>
<html><head><meta charset="utf-8">
<title></title>
</head>
<body></body></html>
HTML;
}

$offerId = $_GET['offer'] ?? '';

if ($offerId === '') {
    // Each parked domain shows its own text on the bare root page.
    $host = preg_replace('/^www\.|:\d+$/', '', strtolower($_SERVER['HTTP_HOST'] ?? ''));
    // A domain with its own site (sites/<domain>.html) shows it. {{AVATAR}} becomes the photo of the
    // identity named in its <meta name="identity">, from the Identities page.
    $site = preg_match('/^[a-z0-9.-]+$/', $host) ? __DIR__ . '/sites/' . $host . '.html' : '';
    if ($site !== '' && is_file($site)) {
        $html = (string) file_get_contents($site);
        $img = '';
        if (preg_match('/<meta name="identity" content="([^"]+)"/', $html, $m)) {
            foreach (db_read('identities.json', []) as $p) {
                if (strcasecmp(trim($p['name'] ?? ''), $m[1]) === 0 && preg_match('#^data:image/(png|jpe?g|webp|gif);base64,[A-Za-z0-9+/=]+$#', (string) ($p['avatar'] ?? ''))) { $img = $p['avatar']; break; }
            }
        }
        $initials = preg_match('/<meta name="identity" content="([^"]+)"/', $html, $m) ? implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(preg_split('/\s+/', trim($m[1])), 0, 2))) : '';
        $html = str_replace('{{AVATAR}}', $img !== '' ? '<img src="' . $img . '" alt="' . esc($m[1] ?? '') . '">' : '<b>' . esc($initials) . '</b>', $html);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }
    // Only risingmax.net shows text; every other domain gets a blank page.
    $rootTexts = [
        'risingmax.net' => 'Server is Running!',
    ];
    // The Domains page sets each domain's root text; the list above is only the fallback.
    try {
        require_once __DIR__ . '/includes/store.php';
        foreach (store_read('domains') as $d) {
            if (($d['domain'] ?? '') === $host) { $rootTexts[$host] = (string) ($d['rootText'] ?? ''); break; }
        }
    } catch (Throwable $e) {}
    $rootText = esc($rootTexts[$host] ?? '');
    header('Content-Type: text/html');
    if ($rootText === '') {
        render_rejected(); // same blank page
        exit;
    }
    echo <<<HTML
<!doctype html>
<html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$rootText}</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
    background:#fff;color:#0f172a;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;}
  h1{margin:0;padding:16px;font-size:32px;font-weight:700;text-align:center;}
</style></head>
<body><h1>{$rootText}</h1></body></html>
HTML;
    exit;
}

// This week's plan (Plans page) takes effect on the first request of the week.
// Never let a plan problem stop a redirect.
try {
    require_once __DIR__ . '/includes/plans.php';
    apply_due_plans();
} catch (Throwable $e) {}

// Redirect entire offer (Offers → Edit, toggle under Unique ID): a link of offer abc is served as offer cbc, in the
// same request (no extra hop), with every parameter kept. Where both offers are set up in Link Builder,
// each value also goes under the name cbc's network expects (matched by macro, e.g. {fbclid}).
// Chains can go further (abc → cbc → xyz); a loop stops at the first repeat.
$chainFrom = null;
$chainForward = [];
try {
    $byId = [];
    foreach (db_read('offers.json', []) as $o) if (empty($o['deleted']) && isset($o['id'])) $byId[$o['id']] = $o;
    $start = $offerId; $seen = [$offerId => true];
    while (isset($byId[$offerId]) && ($to = trim((string) ($byId[$offerId]['forwardTo'] ?? ''))) !== '' && isset($byId[$to]) && !isset($seen[$to])) {
        $seen[$to] = true; $offerId = $to;
    }
    if ($offerId !== $start) {
        $chainFrom = $start;
        $byMacro = [];
        foreach ($byId[$start]['params'] ?? [] as $r) {
            $v = (string) ($_GET[$r['key'] ?? ''] ?? '');
            if (($r['val'] ?? '') !== '' && $v !== '' && $v[0] !== '{') $byMacro[$r['val']] = $v;
        }
        foreach ($byId[$offerId]['params'] ?? [] as $r) {
            $k = $r['key'] ?? ''; $m = $r['val'] ?? '';
            $have = (string) ($_GET[$k] ?? '');
            if ($k !== '' && isset($byMacro[$m]) && ($have === '' || $have[0] === '{')) $chainForward[$k] = $byMacro[$m];
        }
    }
} catch (Throwable $e) {}

$map = db_read('offers-map.json', []);
$dest = $map[$offerId] ?? null;
$ip = client_ip();
// Our click id for this visit (traffic link ?s2=...); postbacks are matched back to it.
$s2 = (string) ($_GET['s2'] ?? '');
// Networks that take the click id under their own name: Everflow as sub2 on its tracking
// links (e.g. Equantis) or subid2 on advertiser sites (e.g. Orbio World), and adbrt-style
// trackers as aff_click_id, apritrun as click_id. The postback returns it, and we match
// it against this value.
// All our traffic links put {fbclid} in the network's click-id param, so a real fbclid is the
// click id whenever s2 isn't given. Without fbclid, fall back to the networks' own names.
foreach (['fbclid', 'subid2', 'sub2', 'aff_click_id', 'click_id'] as $k) {
    if ($s2 === '' || $s2[0] === '{') $s2 = (string) ($_GET[$k] ?? $s2);
}
// A TopNotchAds affiliate's click: always our own id made in aff-click.php (already in the network's click-id param).
if (!empty($AFF_CLICK['ourId'])) $s2 = $AFF_CLICK['ourId'];
// Params we add or overwrite on the way to the destination.
$forward = $chainForward;

// A param that carries a real value — not empty and not an unreplaced macro like "{fbclid}".
function real_param($name) {
    $v = (string) ($_GET[$name] ?? '');
    return ($v === '' || $v[0] === '{') ? '' : $v;
}

// Mobidea only: it needs a click id in pub_click_id, and returns it in the postback
// as s2. When the traffic link is missing either one, fill both with the same id —
// whichever was sent, else Facebook's fbclid, else one generated here.
$offer = null;
foreach (db_read('offers.json', []) as $o) {
    if (($o['id'] ?? '') === $offerId) { $offer = $o; break; }
}
// Variations (Edit Offer → Landing pages → Variations): ?variant=<key> sends the visitor to that variation's final link
// instead of the Destination link. Unknown or no variant = the Destination link, as before.
$variantKey = is_string($_GET['variant'] ?? null) ? $_GET['variant'] : '';
if ($dest && $offer && !empty($offer['variations'])) {
    $pick = null;
    foreach ($offer['variations'] as $vv) if ($variantKey !== '' && ($vv['key'] ?? '') === $variantKey) $pick = $vv;
    $pick = $pick ?: $offer['variations'][0];   // no or unknown variant: the first variation
    if (preg_match('#^https?://#i', (string) ($pick['link'] ?? ''))) $dest = $pick['link'];
}

if ($offer && strtolower(trim($offer['network'] ?? '')) === 'mobidea') {
    $pubClickId = real_param('pub_click_id');
    $ourId = real_param('s2');
    if ($pubClickId === '' || $ourId === '') {
        $clickId = !empty($AFF_CLICK['ourId']) ? $AFF_CLICK['ourId'] : ($pubClickId ?: $ourId ?: real_param('fbclid') ?: bin2hex(random_bytes(8)));
        if ($pubClickId === '') $forward['pub_click_id'] = $clickId;
        if ($ourId === '') $forward['s2'] = $s2 = $clickId;
    }
}

// Only reviril_adbrt: sub_id3 (media buyer ID) always goes; a visitor who lands with just
// fbclid (no aff_click_id) also gets aff_click_id and sub_id1. sub_id2 (placement) is never filled.
if ($offerId === 'reviril_adbrt') {
    // Media buyer ID the network asked for: on every click, unless the link already has one.
    if (real_param('sub_id3') === '') $forward['sub_id3'] = 'RF_SA_US_934831';
    if (real_param('aff_click_id') === '' && real_param('fbclid') !== '') {
        $forward['aff_click_id'] = $s2 = real_param('fbclid');
        if (real_param('sub_id1') === '') $forward['sub_id1'] = 'Reviril_US_Purchase_01';
    }
}

if (!$dest) {
    append_click(['ts' => gmdate('c'), 'offerId' => $offerId, 'ip' => $ip, 'country' => null, 'region' => null, 'city' => null, 'zip' => null, 'valid' => false, 'redirected' => false, 'reason' => 'offer-not-found', 's2' => $s2]);
    http_response_code(404);
    header('Content-Type: text/plain');
    echo 'Offer not found: ' . $offerId;
    exit;
}

// A disabled offer, or an offer whose network is disabled (Not active on the Networks
// page), is not forwarded: the visitor gets the same blank page as a rejected click.
// A network that is "Active but pending" still counts as enabled.
function offer_network_disabled($offer) {
    $file = file_exists(DATA_DIR . '/networks-live.json') ? 'networks-live.json' : 'networks.json';
    $lc = fn($v) => strtolower(trim((string) $v));
    $sameName = array_values(array_filter(db_read($file, []), fn($n) =>
        empty($n['deleted']) && $lc($n['name'] ?? '') === $lc($offer['network'] ?? '')));
    // The same network + identity can be listed twice (an old paused copy): one live copy is enough.
    $match = array_values(array_filter($sameName, fn($n) => $lc($n['identity'] ?? '') === $lc($offer['account'] ?? '')));
    if (!$match && count($sameName) === 1) $match = $sameName;
    if (!$match) return false;
    foreach ($match as $n) if (($n['enabled'] ?? true) !== false) return false;
    return true;
}
$blockReason = null;
if ($offer && ($offer['enabled'] ?? true) === false) $blockReason = 'offer-disabled';
elseif ($offer && trim($offer['network'] ?? '') !== '' && offer_network_disabled($offer)) $blockReason = 'network-disabled';
if ($blockReason) {
    append_click(['ts' => gmdate('c'), 'offerId' => $offerId, 'ip' => $ip, 'country' => null, 'region' => null, 'city' => null, 'zip' => null, 'valid' => false, 'redirected' => false, 'reason' => $blockReason, 's2' => $s2]);
    header('Content-Type: text/html');
    render_rejected();
    exit;
}

$geo = geo_lookup($ip);
$isUs = $geo && ($geo['countryCode'] ?? '') === 'US';

if (!$isUs) {
    append_click([
        'ts' => gmdate('c'), 'offerId' => $offerId, 'ip' => $ip,
        'country' => $geo['country'] ?? null, 'region' => $geo['regionName'] ?? null, 'city' => $geo['city'] ?? null, 'zip' => $geo['zip'] ?? null,
        'valid' => false, 'redirected' => false, 'reason' => $geo ? 'non-us-ip' : 'geo-lookup-failed', 's2' => $s2,
    ] + geo_meta($geo));
    header('Content-Type: text/html');
    render_rejected();
    exit;
}

// Merge incoming query params into the destination URL (incoming wins on key clash).
$parts = parse_url($dest);
parse_str($parts['query'] ?? '', $destParams);
$incoming = $_GET;
unset($incoming['offer']);
// Our own switch, never passed on: ?prelander=1 shows the pre-lander, anything else redirects.
$wantPrelander = (string) ($incoming['prelander'] ?? '') === '1';
unset($incoming['prelander'], $incoming['variant']);   // our own switches, never passed on
$merged = array_merge($destParams, $incoming, $forward);
$query = http_build_query($merged);
$scheme = $parts['scheme'] ?? 'https';
$host = $parts['host'] ?? '';
$path = $parts['path'] ?? '';
$finalUrl = $scheme . '://' . $host . $path . ($query ? '?' . $query : '');

// Pre-lander page, only when the offer has the Pre-lander box ticked and its page exists
// (prelanders/<offerId>.html). Otherwise ?prelander=1 just redirects like before.
// Its CTA links ({{CTA}}) get the exact same final URL the direct redirect would use.
$prelanderFile = __DIR__ . '/prelanders/' . basename($offerId) . '.html';
$showPrelander = $wantPrelander && $offer && !empty($offer['prelander']) && is_file($prelanderFile);

append_click(['ts' => gmdate('c'), 'offerId' => $offerId, 'ip' => $ip, 'country' => $geo['country'], 'region' => $geo['regionName'], 'city' => $geo['city'], 'zip' => $geo['zip'] ?? null, 'valid' => true, 'redirected' => true, 'reason' => null, 's2' => $s2, 'prelander' => $showPrelander] + geo_meta($geo));

// Same referrer either way: the network only ever sees "https://<our domain>/".
header('Referrer-Policy: origin');
header('Content-Type: text/html');
if ($showPrelander) {
    $html = str_replace('{{CTA}}', esc($finalUrl), file_get_contents($prelanderFile));
    // When we filled parameters in (e.g. reviril_adbrt from just fbclid), show them in the
    // address bar too, without reloading: same page URL, query = what came in + what we added.
    if ($forward) {
        $visible = array_merge($_GET, $forward);
        unset($visible['offer']);
        $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        $visibleUrl = $path . '?' . http_build_query($visible);
        $script = '<script>try{history.replaceState(null,"",' . json_encode($visibleUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ')}catch(e){}</script>';
        $html = preg_replace('~</head>~i', $script . '</head>', $html, 1);
    }
    echo $html;
    exit;
}
render_redirecting($finalUrl);
