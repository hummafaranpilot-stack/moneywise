<?php
/**
 * Pre-landers list for the CRM Pre-landers tab: every offer that has the Pre-lander
 * switch on, joined with its page file (prelanders/<offerId>.html).
 * GET → [ { id, name, network, identity, color, domain, status, built, title, masthead, builtAt, image, preLink, directLink } ]
 * Status changes go through offers-api.php (prelander: needed | live).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/store.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

$lc = fn($v) => strtolower(trim((string) $v));
$netFile = file_exists(DATA_DIR . '/networks-live.json') ? 'networks-live.json' : 'networks.json';
$nets = array_values(array_filter(db_read($netFile, []), fn($n) => empty($n['deleted'])));
$netOf = function ($o) use ($nets, $lc) {
    $same = array_values(array_filter($nets, fn($n) => $lc($n['name'] ?? '') === $lc($o['network'] ?? '')));
    foreach ($same as $n) if ($lc($n['identity'] ?? '') === $lc($o['account'] ?? '')) return $n;
    return count($same) === 1 ? $same[0] : null;
};

$out = [];
foreach (db_read('offers.json', []) as $o) {
    if (!empty($o['deleted']) || !in_array($o['prelander'] ?? '', ['needed', 'live'], true)) continue;
    $id = $o['id'];
    $file = __DIR__ . '/prelanders/' . basename($id) . '.html';
    $built = is_file($file);
    $title = $masthead = '';
    if ($built) {
        $html = (string) file_get_contents($file);
        if (preg_match('#<title>(.*?)</title>#is', $html, $m)) $title = html_entity_decode(trim($m[1]), ENT_QUOTES);
        if (preg_match('#class="paper-name">(.*?)<#is', $html, $m)) $masthead = html_entity_decode(trim($m[1]), ENT_QUOTES);
    }
    $n = $netOf($o);
    $domain = $o['domain'] ?? 'moneywise2026.com';
    $base = $domain === 'direct' ? '' : 'https://' . $domain . offer_path_prefix($domain) . $id;
    $out[] = [
        'id' => $id, 'name' => $o['name'] ?? '', 'network' => $o['network'] ?? '', 'identity' => $o['account'] ?? '',
        'color' => $n['color'] ?? '#94a3b8', 'networkState' => $n ? (($n['enabled'] ?? true) === false ? 'paused' : (!empty($n['pendingSince']) ? 'pending' : 'active')) : '',
        'enabled' => ($o['enabled'] ?? true) !== false, 'domain' => $domain,
        'status' => $o['prelander'] === 'live' ? 'live' : 'pending',
        'built' => $built, 'title' => $title, 'masthead' => $masthead, 'builtAt' => $built ? gmdate('c', filemtime($file)) : null,
        'image' => $o['image'] ?? '',
        'preLink' => $base !== '' ? $base . '?prelander=1' : '', 'directLink' => $base !== '' ? $base . '?prelander=0' : '',
    ];
}
usort($out, fn($a, $b) => strcmp($a['status'], $b['status']) ?: strcasecmp($a['name'], $b['name']));
echo json_encode($out, JSON_UNESCAPED_SLASHES);
