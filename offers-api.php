<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/network-hold.php';
require_once __DIR__ . '/includes/plans.php';
require_login_api();
no_cache_headers();

header('Content-Type: application/json');

function slugify($s) {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '_', $s);
    return trim($s, '_');
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    apply_due_plans();
    unstar_offers_of_held_networks();
    $offers = db_read('offers.json', []);
    $offers = array_values(array_filter($offers, fn($o) => empty($o['deleted'])));
    echo json_encode($offers);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['_action'] ?? 'create';
$offers = db_read('offers.json', []);

if ($action === 'create') {
    if (empty($body['name'])) { http_response_code(400); echo json_encode(['error' => 'name required']); exit; }
    if (empty($body['link']) && empty($body['forwardTo'])) { http_response_code(400); echo json_encode(['error' => 'link required']); exit; }
    $id = !empty($body['id']) ? slugify($body['id']) : slugify($body['name']);
    foreach ($offers as $o) {
        if ($o['id'] === $id) { http_response_code(409); echo json_encode(['error' => 'id already exists']); exit; }
    }
    $new = [
        'id' => $id,
        'link' => $body['link'],
        'name' => $body['name'],
        'domain' => $body['domain'] ?? 'moneywise2026.com',
        'network' => $body['network'] ?? '',
        'account' => $body['account'] ?? '',
        'accountEmail' => $body['accountEmail'] ?? '',
        'accountTelegram' => $body['accountTelegram'] ?? '',
        'offerTracker' => $body['offerTracker'] ?? '',
        'merchant' => $body['merchant'] ?? '',
        'tracker' => $body['tracker'] ?? '',
        'trackerEmail' => $body['trackerEmail'] ?? '',
        'payout' => $body['payout'] ?? '',
        'conversionRate' => $body['conversionRate'] ?? '',
        'internalName' => $body['internalName'] ?? '',
        'cap' => $body['cap'] ?? null,
        'dailyCap' => $body['dailyCap'] ?? null,
        'weeklyThreshold' => $body['weeklyThreshold'] ?? null,
        'weeklyThresholdType' => $body['weeklyThresholdType'] ?? 'conversions',
        'restrictions' => $body['restrictions'] ?? [],
        // Pre-lander plan: '' = none, 'needed' = to be built, 'live' = built and running.
        'prelander' => in_array($body['prelander'] ?? '', ['needed', 'live'], true) ? $body['prelander'] : '',
        // Favourite (running this week) is the star; CRM stage 'ready' = ready to launch in readyWeek.
        'priority' => !empty($body['priority']),
        'stage' => in_array($body['stage'] ?? '', ['active', 'ready'], true) ? $body['stage'] : '',
        'readyWeek' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['readyWeek'] ?? '')) ? $body['readyWeek'] : '',
        'color' => $body['color'] ?? '#64748b',
        // Offer chain: this offer's links are served by that offer (see index.php).
        'forwardTo' => trim((string) ($body['forwardTo'] ?? '')),
        'variations' => clean_variations($body['variations'] ?? []),
        'createdAt' => gmdate('c'),
    ];
    if ($new['variations']) $new['link'] = $new['variations'][0]['link'];   // with variations, the offer's link is the first one
    // Same network, same rule: a new offer gets the Link Builder parameters and postback of the network's
    // other offers (same identity first, then any identity), latest saved setup. Only the offer id differs.
    $lc = fn($v) => strtolower(trim((string) $v));
    if ($lc($new['network']) !== '' && empty($body['params'])) {
        $best = null; $bestRank = null;
        foreach ($offers as $o) {
            if (!empty($o['deleted']) || $lc($o['network'] ?? '') !== $lc($new['network']) || empty($o['params']) || !is_array($o['params'])) continue;
            $rank = [$lc($o['account'] ?? '') === $lc($new['account']) ? 1 : 0, !empty($o['postback']) ? 1 : 0, (string) ($o['lbSavedAt'] ?? $o['updatedAt'] ?? '')];
            if ($bestRank === null || $rank > $bestRank) { $best = $o; $bestRank = $rank; }
        }
        if ($best) {
            $new['params'] = $best['params'];
            if (!empty($best['postback'])) $new['postback'] = $best['postback'];
            $new['lbSavedAt'] = gmdate('c');
            $new['lbCopiedFrom'] = $best['id'];
        }
    }
    $offers[] = $new;
    db_write('offers.json', $offers);
    sync_offers_map();
    echo json_encode($new);
    exit;
}

/** Variations of an offer: [{key, name, link}], keys a–z 0–9 and dashes, links http(s). Anything else is dropped. */
function clean_variations($v) {
    $out = []; $seen = [];
    foreach (is_array($v) ? $v : [] as $x) {
        $key = substr(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($x['key'] ?? ''))), 0, 24);
        $name = mb_substr(trim((string) ($x['name'] ?? '')), 0, 40); $link = trim((string) ($x['link'] ?? ''));
        if ($key === '' || $name === '' || !preg_match('#^https?://\S+$#i', $link) || isset($seen[$key])) continue;
        $seen[$key] = 1; $out[] = ['key' => $key, 'name' => $name, 'link' => $link];
    }
    return $out;
}

if ($action === 'update') {
    $id = $body['id'] ?? '';
    foreach ($offers as &$o) {
        if ($o['id'] === $id) {
            foreach ($body as $k => $v) {
                if (in_array($k, ['id', '_action', 'createdAt'], true)) continue;
                $o[$k] = $k === 'variations' ? clean_variations($v) : $v;
            }
            if (!empty($o['variations'])) $o['link'] = $o['variations'][0]['link'];   // with variations, the offer's link is the first one
            $o['updatedAt'] = gmdate('c');
            db_write('offers.json', $offers);
            sync_offers_map();
            echo json_encode($o);
            exit;
        }
    }
    unset($o);
    http_response_code(404);
    echo json_encode(['error' => 'not found']);
    exit;
}

// Card positions on the Offers page (drag and drop): { slots: { offerId: slotIndex|null } }.
if ($action === 'reorder') {
    $slots = is_array($body['slots'] ?? null) ? $body['slots'] : [];
    foreach ($offers as &$o) {
        if (!array_key_exists($o['id'], $slots)) continue;
        $v = $slots[$o['id']];
        if ($v === null) unset($o['slot']);
        else $o['slot'] = max(0, (int) $v);
    }
    unset($o);
    db_write('offers.json', $offers);
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'delete') {
    $id = $body['id'] ?? '';
    $offers = array_values(array_filter($offers, fn($o) => $o['id'] !== $id));
    db_write('offers.json', $offers);
    sync_offers_map();
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'unknown action']);
