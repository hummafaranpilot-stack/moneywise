<?php
/**
 * Simple saved lists for the CRM pages that had only sample data before:
 * settings, domains, fb-pages, ad-accounts, postback-urls (added by hand).
 *
 * Each lives in data/<name>.json (gitignored live data, so a deploy never overwrites it).
 * The first read of a missing file saves the starting data below: what those pages showed,
 * plus, for domains, every domain already listed on an identity.
 */
require_once __DIR__ . '/db.php';

const STORES = ['settings', 'domains', 'fb-pages', 'ad-accounts', 'postback-urls'];

const SETTINGS_DEFAULTS = [
    'displayName' => 'Sadaqat',
    'mediaBuyerId' => 'RF_SA_US_934831',
    'defaultDomain' => 'risingmax.net',
    'convCountFrom' => '2026-12-07',      // New York date; conversions count from 12:00 AM that day
    'alertPendingDays' => 3,              // network "Active but pending" for this many days
    'alertNoPostbackDays' => 2,           // no postback at all for this many days
    'alertNoConvClicks' => 50,            // favourite with this many clicks in 3 days and no conversion
    'alertNoClickHour' => 10,             // favourite with no click today after this NY hour
    'passwordHash' => '',                 // empty: the built-in password in includes/auth.php
];

function store_seed($name) {
    $now = gmdate('c');
    $id = fn($p) => $p . '_' . bin2hex(random_bytes(4));
    switch ($name) {
        case 'settings':
            return SETTINGS_DEFAULTS;
        case 'domains':
            $list = [
                ['domain' => 'moneywise2026.com', 'type' => 'main', 'identity' => '', 'ssl' => 'active', 'rootText' => '', 'status' => 'active'],
                ['domain' => 'mindframemedia.in', 'type' => 'parked', 'identity' => '', 'ssl' => 'active', 'rootText' => '', 'status' => 'active'],
                ['domain' => 'risingmax.net', 'type' => 'parked', 'identity' => '', 'ssl' => 'active', 'rootText' => 'Server is Running!', 'status' => 'active'],
                ['domain' => 'trk.supplynutraplus.com', 'type' => 'parked', 'identity' => '', 'ssl' => 'active', 'rootText' => '', 'status' => 'active'],
            ];
            // Domains already written on identities, with that identity as owner.
            $have = array_map(fn($d) => $d['domain'], $list);
            foreach (db_read('identities.json', []) as $p) {
                foreach ($p['domains'] ?? [] as $d) {
                    $d = strtolower(trim(preg_replace('#^https?://|/.*$#', '', (string) $d)));
                    if ($d === '') continue;
                    $i = array_search($d, $have, true);
                    if ($i === false) { $list[] = ['domain' => $d, 'type' => 'parked', 'identity' => $p['name'] ?? '', 'ssl' => 'active', 'rootText' => '', 'status' => 'active']; $have[] = $d; }
                    elseif ($list[$i]['identity'] === '') $list[$i]['identity'] = $p['name'] ?? '';
                }
            }
            return array_map(fn($d) => ['id' => $id('dm'), 'registrar' => '', 'expires' => '', 'notes' => '', 'createdAt' => $now] + $d, $list);
        case 'ad-accounts':
            return [
                ['id' => $id('ad'), 'accountId' => 'act_1029…', 'name' => 'Daily Wellness', 'identity' => 'Ryan Foster', 'network' => 'MobPlus', 'offers' => ['Striction BP', 'Glucose Blood'], 'pages' => ['Daily Wellness'], 'status' => 'active', 'bm' => '', 'currency' => 'USD', 'limit' => '', 'payment' => '', 'notes' => 'Account id was shortened in the old sample; fill in the full id.', 'createdAt' => $now],
                ['id' => $id('ad'), 'accountId' => 'act_8841…', 'name' => 'Noventra Wellness', 'identity' => 'Ryan Foster', 'network' => 'Ad BRT', 'offers' => ['Reviril (Adbrt)'], 'pages' => ['Noventra Wellness'], 'status' => 'active', 'bm' => '', 'currency' => 'USD', 'limit' => '', 'payment' => '', 'notes' => 'Account id was shortened in the old sample; fill in the full id.', 'createdAt' => $now],
                ['id' => $id('ad'), 'accountId' => 'act_5520…', 'name' => 'KetoWater', 'identity' => 'Rajpurohit', 'network' => 'VIP Response', 'offers' => ['Zenuva'], 'pages' => ['KetoWater'], 'status' => 'restricted', 'bm' => '', 'currency' => 'USD', 'limit' => '', 'payment' => '', 'notes' => 'Account id was shortened in the old sample; fill in the full id.', 'createdAt' => $now],
            ];
        case 'fb-pages':
            $list = [
                ['name' => 'Daily Wellness', 'identity' => 'Ryan Foster', 'status' => 'active'],
                ['name' => 'Noventra Wellness', 'identity' => 'Ryan Foster', 'status' => 'active'],
                ['name' => 'KetoWater', 'identity' => 'Rajpurohit', 'status' => 'restricted'],
            ];
            // Pages already written on identities.
            $have = array_map(fn($p) => strtolower($p['name']), $list);
            foreach (db_read('identities.json', []) as $p) {
                foreach ($p['fbPages'] ?? [] as $n) {
                    $n = trim((string) $n);
                    if ($n === '' || in_array(strtolower($n), $have, true)) continue;
                    $list[] = ['name' => $n, 'identity' => $p['name'] ?? '', 'status' => 'active']; $have[] = strtolower($n);
                }
            }
            return array_map(fn($p) => ['id' => $id('pg'), 'pageId' => '', 'url' => '', 'notes' => '', 'createdAt' => $now] + $p, $list);
        case 'postback-urls':
            return [
                ['id' => $id('pb'), 'network' => 'Ad BRT', 'domain' => 'risingmax.net', 'url' => 'https://risingmax.net/postback.php?clickid={aff_click_id}&txid={transaction_id}&payout={payout}&status={conv_status}', 'notes' => '', 'createdAt' => $now],
                ['id' => $id('pb'), 'network' => 'Mobidea', 'domain' => 'risingmax.net', 'url' => 'https://risingmax.net/postback.php?s2={pub_click_id}&txid={conversion_id}&payout={payout}&status=1', 'notes' => '', 'createdAt' => $now],
                ['id' => $id('pb'), 'network' => 'VIP Response (apritrun)', 'domain' => 'mindframemedia.in', 'url' => 'https://mindframemedia.in/postback.php?clickid=[click_id]&txid=[transaction_id]&payout=[payout]&status=1', 'notes' => '', 'createdAt' => $now],
                ['id' => $id('pb'), 'network' => 'ClickStack (Everflow)', 'domain' => 'moneywise2026.com', 'url' => 'https://moneywise2026.com/postback.php?s2={sub3}&txid={transaction_id}&payout={payout_amount}&status=1', 'notes' => '', 'createdAt' => $now],
            ];
    }
    return [];
}

function store_read($name) {
    $file = $name . '.json';
    if (!file_exists(DATA_DIR . '/' . $file)) {
        $seed = store_seed($name);
        db_write($file, $seed);
        return $seed;
    }
    $data = db_read($file, []);
    if ($name === 'settings') $data = $data + SETTINGS_DEFAULTS;
    return $data;
}

function store_write($name, $data) { db_write($name . '.json', $name === 'settings' ? $data : array_values($data)); }

/** Settings with defaults filled in. Safe to call from public pages. */
/**
 * Path before the offer id in a domain's links, set per domain on the Domains page:
 * offerid → /offerid=<id>, o_id → /o_id=<id>, root → /<id>. Default: /<id> on moneywise2026.com, else /offerid=.
 */
function offer_path_prefix($domain) {
    static $m = null;
    if ($m === null) { $m = []; foreach (store_read('domains') as $d) $m[strtolower($d['domain'] ?? '')] = $d['linkPath'] ?? ''; }
    $p = $m[strtolower((string) $domain)] ?? '';
    if (!in_array($p, ['offerid', 'o_id', 'root'], true)) $p = $domain === 'moneywise2026.com' ? 'root' : 'offerid';
    return $p === 'root' ? '/' : '/' . $p . '=';
}

function app_settings() {
    static $s = null;
    if ($s === null) $s = store_read('settings');
    return $s;
}
