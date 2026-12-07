<?php
/**
 * Identities (account holders) for the CRM Identities tab.
 *
 * The list is built from every identity name used on a network or an offer, plus the
 * extra details saved here (data/identities.json, gitignored live data):
 *   name, emails[], telegram, phone (US format), phoneProvider, status (active|paused), mediaBuyerId,
 *   domains[], fbPages[], notes, avatar (data:image URI, uploaded or fetched from Telegram).
 *
 * GET                       → [ { name, emails, telegram, ..., hasRecord } ]
 * POST _action save         { originalName?, name, ...fields }  renaming also renames the
 *                           identity on every network and offer that uses the old name
 * POST _action pause        { name }  every network of this identity → Paused; status → paused
 * POST _action status       { name, status }  quick status change, networks untouched
 * POST _action delete       { name }  removes the saved details only (networks/offers untouched)
 * POST _action tgfetch      { telegram }  reads the public t.me page: display name, bio, profile photo
 * POST _action tgrefresh    { name }  pulls the identity's current Telegram photo and saves it as its avatar
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/network-hold.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

const ID_FILE = 'identities.json';
const ID_STATUSES = ['active', 'paused'];

function norm($s) { return strtolower(trim((string) $s)); }
function net_file() { return file_exists(DATA_DIR . '/networks-live.json') ? 'networks-live.json' : 'networks.json'; }
function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }
function str_list($v) {
    if (is_string($v)) $v = preg_split('/[,\n]/', $v);
    $out = [];
    foreach ((array) $v as $x) { $x = trim((string) $x); if ($x !== '' && !in_array($x, $out, true)) $out[] = $x; }
    return $out;
}

/** Only a small data:image URI is stored as the picture. */
function clean_avatar($v) {
    $v = (string) $v;
    if ($v === '' || strlen($v) > 400000) return '';
    return preg_match('#^data:image/(png|jpe?g|webp|gif);base64,[A-Za-z0-9+/=]+$#', $v) ? $v : '';
}

function http_get($url, $timeout = 6) {
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "User-Agent: Mozilla/5.0 (compatible; MoneyWise)\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? null : $body;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $recs = db_read(ID_FILE, []);
    $names = [];
    foreach ($recs as $r) if (norm($r['name'] ?? '') !== '') $names[norm($r['name'])] = $r['name'];
    foreach (db_read(net_file(), []) as $n) {
        if (!empty($n['deleted'])) continue;
        $k = norm($n['identity'] ?? '');
        if ($k !== '' && !isset($names[$k])) $names[$k] = trim($n['identity']);
    }
    foreach (db_read('offers.json', []) as $o) {
        if (!empty($o['deleted'])) continue;
        $k = norm($o['account'] ?? '');
        if ($k !== '' && !isset($names[$k])) $names[$k] = trim($o['account']);
    }
    $out = [];
    foreach ($names as $k => $display) {
        $rec = null;
        foreach ($recs as $r) if (norm($r['name'] ?? '') === $k) { $rec = $r; break; }
        $out[] = [
            'name'         => $display,
            'emails'       => $rec['emails'] ?? [],
            'telegram'     => $rec['telegram'] ?? '',
            'phone'        => $rec['phone'] ?? '',
            'phoneProvider'=> $rec['phoneProvider'] ?? '',
            // "resting" / "banned" from earlier versions count as paused.
            'status'       => (($rec['status'] ?? 'active') === 'active') ? 'active' : 'paused',
            'mediaBuyerId' => $rec['mediaBuyerId'] ?? '',
            'domains'      => $rec['domains'] ?? [],
            'fbPages'      => $rec['fbPages'] ?? [],
            'notes'        => $rec['notes'] ?? '',
            'avatar'       => $rec['avatar'] ?? '',
            'hasRecord'    => $rec !== null,
        ];
    }
    usort($out, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    echo json_encode($out);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['_action'] ?? '';
$recs = db_read(ID_FILE, []);

if ($action === 'save') {
    $name = trim((string) ($body['name'] ?? ''));
    if ($name === '') fail(400, 'name required');
    $orig = trim((string) ($body['originalName'] ?? ''));
    $key = norm($orig !== '' ? $orig : $name);

    // Rename: carry the new name onto every network and offer that used the old one.
    if ($orig !== '' && norm($orig) !== norm($name)) {
        $nets = db_read(net_file(), []);
        foreach ($nets as &$n) if (norm($n['identity'] ?? '') === norm($orig)) { $n['identity'] = $name; $n['updatedAt'] = gmdate('c'); }
        unset($n);
        db_write('networks-live.json', $nets);
        $offers = db_read('offers.json', []);
        foreach ($offers as &$o) if (norm($o['account'] ?? '') === norm($orig)) { $o['account'] = $name; $o['updatedAt'] = gmdate('c'); }
        unset($o);
        db_write('offers.json', $offers);
        // A saved record under the new name would be a duplicate: drop it, this one wins.
        $recs = array_values(array_filter($recs, fn($r) => norm($r['name'] ?? '') !== norm($name)));
    }

    $status = in_array($body['status'] ?? '', ID_STATUSES, true) ? $body['status'] : 'active';
    $rec = [
        'name'         => $name,
        'emails'       => str_list($body['emails'] ?? []),
        'telegram'     => trim((string) ($body['telegram'] ?? '')),
        'phone'        => trim((string) ($body['phone'] ?? '')),
        'phoneProvider'=> trim((string) ($body['phoneProvider'] ?? '')),
        'status'       => $status,
        'mediaBuyerId' => trim((string) ($body['mediaBuyerId'] ?? '')),
        'domains'      => str_list($body['domains'] ?? []),
        'fbPages'      => str_list($body['fbPages'] ?? []),
        'notes'        => trim((string) ($body['notes'] ?? '')),
        'avatar'       => clean_avatar($body['avatar'] ?? ''),
        'updatedAt'    => gmdate('c'),
    ];
    $found = false;
    foreach ($recs as &$r) if (norm($r['name'] ?? '') === $key) { $r = $rec; $found = true; break; }
    unset($r);
    if (!$found) $recs[] = $rec;
    db_write(ID_FILE, array_values($recs));
    echo json_encode($rec);
    exit;
}

// Quick status change from the card: only the identity's own status, networks untouched.
if ($action === 'status') {
    $name = trim((string) ($body['name'] ?? ''));
    $status = $body['status'] ?? '';
    if ($name === '' || !in_array($status, ID_STATUSES, true)) fail(400, 'name and a valid status required');
    $found = false;
    foreach ($recs as &$r) if (norm($r['name'] ?? '') === norm($name)) { $r['status'] = $status; $r['updatedAt'] = gmdate('c'); $found = true; }
    unset($r);
    if (!$found) $recs[] = ['name' => $name, 'emails' => [], 'telegram' => '', 'phone' => '', 'status' => $status, 'mediaBuyerId' => '', 'domains' => [], 'fbPages' => [], 'notes' => '', 'updatedAt' => gmdate('c')];
    db_write(ID_FILE, array_values($recs));
    echo json_encode(['ok' => true, 'status' => $status]);
    exit;
}

if ($action === 'pause') {
    $name = trim((string) ($body['name'] ?? ''));
    if ($name === '') fail(400, 'name required');
    $nets = db_read(net_file(), []);
    $count = 0;
    foreach ($nets as &$n) {
        if (norm($n['identity'] ?? '') !== norm($name) || ($n['enabled'] ?? true) === false) continue;
        $n['enabled'] = false; $n['pendingSince'] = ''; $n['updatedAt'] = gmdate('c'); $count++;
    }
    unset($n);
    db_write('networks-live.json', $nets);
    unstar_offers_of_held_networks();
    $found = false;
    foreach ($recs as &$r) if (norm($r['name'] ?? '') === norm($name)) { $r['status'] = 'paused'; $r['updatedAt'] = gmdate('c'); $found = true; }
    unset($r);
    if (!$found) $recs[] = ['name' => $name, 'emails' => [], 'telegram' => '', 'phone' => '', 'status' => 'paused', 'mediaBuyerId' => '', 'domains' => [], 'fbPages' => [], 'notes' => '', 'updatedAt' => gmdate('c')];
    db_write(ID_FILE, array_values($recs));
    echo json_encode(['ok' => true, 'pausedNetworks' => $count]);
    exit;
}

/** Public Telegram profile of a username or t.me link: name, bio and photo (as a data URI). */
function tg_profile($raw) {
    $u = trim((string) $raw);
    $u = preg_replace('#^(https?://)?(www\.)?(t\.me|telegram\.me)/#i', '', $u);
    $u = ltrim(trim($u, '/ '), '@');
    if (!preg_match('/^[A-Za-z0-9_]{4,32}$/', $u)) fail(400, 'not a valid Telegram username');
    $html = http_get('https://t.me/' . $u);
    if ($html === null) fail(502, 'could not reach Telegram');
    $meta = function ($prop) use ($html) {
        return preg_match('#<meta property="' . preg_quote($prop, '#') . '" content="([^"]*)"#i', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
    };
    $title = $meta('og:title');
    $bio = $meta('og:description');
    $img = $meta('og:image');
    // t.me shows its own logo when there is no public photo, and "Telegram: Contact @x" when the user doesn't exist.
    if (stripos($img, 'telegram.org/img') !== false) $img = '';
    if (stripos($bio, 'If you have Telegram, you can contact') === 0) $bio = '';
    $avatar = '';
    if ($img !== '') {
        $bytes = http_get($img);
        if ($bytes !== null && strlen($bytes) < 300000) {
            $mime = class_exists('finfo') ? ((new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg') : 'image/jpeg';
            if (strpos($mime, 'image/') === 0) $avatar = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        }
    }
    if ($title === '' || stripos($title, 'Telegram: Contact') === 0) $title = '';
    return ['username' => $u, 'link' => 'https://t.me/' . $u, 'name' => $title, 'bio' => $bio, 'avatar' => $avatar, 'found' => $title !== '' || $avatar !== ''];
}

if ($action === 'tgfetch') {
    echo json_encode(tg_profile($body['telegram'] ?? ''));
    exit;
}

// Refresh button next to the Telegram username: pull the current profile photo and save it as the avatar.
if ($action === 'tgrefresh') {
    $name = trim((string) ($body['name'] ?? ''));
    $i = null;
    foreach ($recs as $k => $r) if (norm($r['name'] ?? '') === norm($name)) { $i = $k; break; }
    if ($i === null || trim((string) ($recs[$i]['telegram'] ?? '')) === '') fail(404, 'No Telegram username saved for this identity');
    $prof = tg_profile($recs[$i]['telegram']);
    if ($prof['avatar'] === '') fail(404, 'No public profile photo on Telegram');
    $recs[$i]['avatar'] = clean_avatar($prof['avatar']);
    $recs[$i]['updatedAt'] = gmdate('c');
    db_write(ID_FILE, array_values($recs));
    echo json_encode(['avatar' => $recs[$i]['avatar']]);
    exit;
}

if ($action === 'delete') {
    $name = norm($body['name'] ?? '');
    db_write(ID_FILE, array_values(array_filter($recs, fn($r) => norm($r['name'] ?? '') !== $name)));
    echo json_encode(['ok' => true]);
    exit;
}

fail(400, 'unknown action');
