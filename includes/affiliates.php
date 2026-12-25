<?php
/**
 * TopNotchAds: which offers affiliates can see and run, shared by the CRM APIs and the affiliate panel.
 *
 * data/aff-offers.json       { offerId: { shown: bool, title: string } }   marketplace settings per offer
 *                            (an offer is listed to affiliates only once the admin turns it on; title = public name, default the CRM name)
 * data/aff-assignments.json  [ { id, affId, offerId, code, margin, capDaily, capWeekly, status, createdAt, updatedAt } ]
 *                            an offer approved for one affiliate. code = the public id in the affiliate's tracking link,
 *                            so our offer id never shows. margin = our cut in % (default 15); the affiliate's CPA is
 *                            the offer payout minus the margin. status: active | paused.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/postbacks.php';
require_once __DIR__ . '/network-hold.php';

const AFF_DEFAULT_MARGIN = 15;
const AFF_ASSIGN_FILE = 'aff-assignments.json';
const AFF_OFFERS_FILE = 'aff-offers.json';

/** Live offers by id (not deleted). */
function aff_offers_by_id() {
    $out = [];
    foreach (db_read('offers.json', []) as $o) if (empty($o['deleted']) && isset($o['id'])) $out[$o['id']] = $o;
    return $out;
}

function aff_offer_meta() { $m = db_read(AFF_OFFERS_FILE, []); return is_array($m) ? $m : []; }
function aff_assignments() { $l = db_read(AFF_ASSIGN_FILE, []); return is_array($l) ? $l : []; }

/** The public name of an offer for affiliates. */
function aff_offer_title($offer, $meta) {
    $t = trim((string) ($meta[$offer['id']]['title'] ?? ''));
    return $t !== '' ? $t : (string) ($offer['name'] ?? 'Offer');
}

/** Affiliate CPA for an offer with our margin taken off, in USD (2 decimals). */
function aff_cpa($offer, $margin) {
    $p = offer_payout_number($offer);
    $m = max(0, min(90, (float) $margin));
    return round($p * (1 - $m / 100), 2);
}

/** A new public link code: 8 lowercase letters/digits, not used by any other assignment. */
function aff_new_code($list) {
    $used = array_flip(array_column($list, 'code'));
    foreach ($list as $x) foreach ((array) ($x['vcodes'] ?? []) as $c) $used[$c] = 1;   // landing page codes too
    $abc = 'abcdefghjkmnpqrstuvwxyz23456789';
    do { $c = ''; for ($i = 0; $i < 8; $i++) $c .= $abc[random_int(0, strlen($abc) - 1)]; } while (isset($used[$c]));
    return $c;
}

/** A cap value from a form: a whole number ≥ 1, or null for no cap. */
function aff_cap($v) {
    if ($v === null || $v === '' || $v === false) return null;
    $n = (int) $v;
    return $n >= 1 ? $n : null;
}

/** The offer can take traffic: not switched off, and its network is not paused (pending networks still run). */
function aff_offer_runs($offer, $networks) {
    if (($offer['enabled'] ?? true) === false) return false;
    $n = offer_network($offer, $networks);
    return !($n && ($n['enabled'] ?? true) === false);
}

/**
 * Affiliate ledger, data/aff-conversions.json: what each affiliate earned, built from the network's postbacks
 * for their clicks (aff_handle_postback). One row per click for the sale ("sale:<our click id>", latest status
 * wins) and one per partial event ("ev:<event>:<our click id>", counted once).
 * Row: { key, kind: sale|event, event, status, ts (first), lastTs, affId, as, code, offerId, ourId, affClickId,
 *        subs, offerPayout, margin, payout (the affiliate's), history: [{ts, status}] }
 */
const AFF_LEDGER_FILE = 'aff-conversions.json';
function aff_ledger() { $l = db_read(AFF_LEDGER_FILE, []); return is_array($l) ? $l : []; }

/** An affiliate's payout terms: cycle weekly|monthly, net 0–15 days (default Weekly · Net-7). */
function aff_terms($a) {
    $t = is_array($a['terms'] ?? null) ? $a['terms'] : [];
    $cycle = in_array($t['cycle'] ?? '', ['weekly', 'monthly'], true) ? $t['cycle'] : 'weekly';
    $net = isset($t['net']) && is_numeric($t['net']) ? max(0, min(15, (int) $t['net'])) : 7;
    return ['cycle' => $cycle, 'net' => $net, 'label' => ucfirst($cycle) . ' · Net-' . $net];
}

/**
 * Money owed to one affiliate, the same for the affiliate's Finance page and the CRM.
 * Periods follow the affiliate's terms: weeks Monday–Sunday or calendar months (New York time). A period is due
 * Net-N days after it ends; payouts pay the oldest periods first; when what is due is under AFF_MIN_PAYOUT it rolls over.
 * Period status: open | net | due | rollover | paid | none.
 */
const AFF_MIN_PAYOUT = 1000;
const AFF_PAYOUTS_FILE = 'aff-payouts.json';
function aff_finance($affId, $ledger = null, $payoutsAll = null, $terms = null) {
    $ledger = $ledger ?? aff_ledger(); $payoutsAll = $payoutsAll ?? db_read(AFF_PAYOUTS_FILE, []);
    if ($terms === null) { $terms = aff_terms([]); foreach (db_read('affiliates.json', []) as $a) if ((int) $a['id'] === (int) $affId) $terms = aff_terms($a); }
    // Each offer can have its own terms (set when it was given); else the affiliate's.
    $asTerms = [];
    foreach (aff_assignments() as $x) if ((int) ($x['affId'] ?? 0) === (int) $affId && !empty($x['terms'])) $asTerms[$x['id'] ?? ''] = aff_terms(['terms' => $x['terms']]);
    $ny = new DateTimeZone('America/New_York');
    $startOf = function ($t, $monthly) use ($ny) {
        $d = (new DateTimeImmutable('@' . $t))->setTimezone($ny)->setTime(0, 0);
        return $monthly ? $d->modify('first day of this month') : $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
    };
    $endOf = fn($start, $monthly) => $monthly ? $start->modify('first day of next month') : $start->modify('+7 days');
    $label = fn($start, $monthly) => $monthly ? $start->format('F Y') : $start->format('M j') . ' – ' . $start->modify('+6 days')->format('M j');
    $blank = fn($w, $t) => ['week' => $w, 'terms' => $t['label'], 'cycle' => $t['cycle'], 'net' => $t['net'], 'approved' => 0, 'pending' => 0, 'declined' => 0, 'earned' => 0.0, 'pendingUsd' => 0.0];
    $weeks = [];
    foreach ($ledger as $r) {
        if ((int) ($r['affId'] ?? 0) !== (int) $affId || ($r['kind'] ?? '') !== 'sale') continue;
        $rt = strtotime((string) ($r['ts'] ?? '')); if (!$rt) continue;
        // The terms stamped on the sale when it came in (so later changes never reshape old statements), else the offer's, else the affiliate's.
        $t = !empty($r['terms']) ? aff_terms(['terms' => $r['terms']]) : ($asTerms[$r['as'] ?? ''] ?? $terms);
        $w = $startOf($rt, $t['cycle'] === 'monthly')->format('Y-m-d');
        $key = $t['label'] . '|' . $w;
        $weeks[$key] = $weeks[$key] ?? $blank($w, $t);
        $st = in_array($r['status'], ['approved', 'declined'], true) ? $r['status'] : 'pending';
        $weeks[$key][$st]++;
        if ($st === 'approved') $weeks[$key]['earned'] += (float) $r['payout']; elseif ($st === 'pending') $weeks[$key]['pendingUsd'] += (float) $r['payout'];
    }
    $cur = $startOf(time(), $terms['cycle'] === 'monthly')->format('Y-m-d');
    $usedTerms = array_unique(array_column($weeks, 'terms'));
    if (!array_filter($weeks, fn($w) => $w['week'] === $cur)) $weeks[$terms['label'] . '|' . $cur] = $blank($cur, $terms);
    // Every period: its end and due date; payouts pay the periods due first.
    foreach ($weeks as &$w) {
        $m = $w['cycle'] === 'monthly'; $start = new DateTimeImmutable($w['week'] . ' 00:00', $ny); $end = $endOf($start, $m);
        $dueAt = $end->modify('+' . $w['net'] . ' days');
        $w['_end'] = $end->getTimestamp(); $w['_due'] = $dueAt->getTimestamp();
        $w['label'] = $label($start, $m); $w['dueDate'] = $dueAt->format('Y-m-d');
        $w['earned'] = round($w['earned'], 2); $w['pendingUsd'] = round($w['pendingUsd'], 2);
    }
    unset($w);
    uasort($weeks, fn($a, $b) => [$a['_due'], $a['week']] <=> [$b['_due'], $b['week']]);
    $payouts = array_values(array_filter(is_array($payoutsAll) ? $payoutsAll : [], fn($p) => (int) ($p['affId'] ?? 0) === (int) $affId));
    $paid = array_sum(array_map(fn($p) => (float) ($p['amount'] ?? 0), $payouts));
    $left = $paid; $now = time(); $due = 0.0; $earned = 0.0; $pending = 0.0;
    foreach ($weeks as &$w) {
        $earned += $w['earned']; $pending += $w['pendingUsd'];
        $cover = min($left, $w['earned']); $left -= $cover;
        if ($w['earned'] > 0 && $cover >= $w['earned'] - 0.005) $w['status'] = 'paid';
        elseif ($now < $w['_end']) $w['status'] = 'open';
        elseif ($now < $w['_due']) $w['status'] = 'net';
        else { $w['status'] = $w['earned'] > 0 ? 'due' : 'none'; $due += $w['earned'] - $cover; }
        $w['unpaid'] = round($w['earned'] - $cover, 2);
        unset($w['_end'], $w['_due']);
    }
    unset($w);
    $due = round($due, 2);
    foreach ($weeks as &$w) if ($w['status'] === 'due' && $due < AFF_MIN_PAYOUT) $w['status'] = 'rollover';
    unset($w);
    $list = array_values($weeks);
    usort($list, fn($a, $b) => strcmp($b['week'], $a['week']) ?: strcmp($a['terms'], $b['terms']));
    return ['weeks' => $list, 'earned' => round($earned, 2), 'pendingUsd' => round($pending, 2), 'paid' => round($paid, 2),
        'balance' => round($earned - $paid, 2), 'due' => $due, 'min' => AFF_MIN_PAYOUT, 'payable' => $due >= AFF_MIN_PAYOUT, 'payouts' => array_reverse($payouts), 'terms' => $terms,
        'mixed' => count($usedTerms) > 1 || (count($usedTerms) === 1 && reset($usedTerms) !== $terms['label'])];
}

/**
 * Offer requests, data/aff-requests.json: an affiliate presses Apply on an offer → { id, affId, offerId, status: pending |
 * approved | rejected, createdAt, decidedAt }. The admin approves (which assigns the offer) or rejects it in the CRM.
 */
const AFF_REQUESTS_FILE = 'aff-requests.json';
function aff_requests() { $l = db_read(AFF_REQUESTS_FILE, []); return is_array($l) ? $l : []; }

/** Server secret for public keys (data/aff-secret.txt, made once). */
function aff_secret() {
    static $k = null; if ($k !== null) return $k;
    $f = DATA_DIR . '/aff-secret.txt';
    $k = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strlen($k) < 32) { $k = bin2hex(random_bytes(32)); @file_put_contents($f, $k, LOCK_EX); }
    return $k;
}
/** Public offer ID shown to affiliates (e.g. O-7K2QX9): stable, and our own offer id can't be worked out from it. */
function aff_pub_id($oid) {
    return 'O-' . strtoupper(substr(strtr(base64_encode(hash_hmac('sha256', 'pub|' . $oid, aff_secret(), true)), ['+' => '', '/' => '', '=' => '', 'O' => '', '0' => '', 'I' => '', 'l' => '']), 0, 6));
}
/** Rules every affiliate gets with an approved offer. */
const AFF_RESTRICTION = 'Do not use brand bidding';

/**
 * One link code per landing page (variation) of an assigned offer: { variationKey: code }, made the first time they're
 * needed and kept, so links never change. trk/<that code> opens that landing page; trk/<assignment code> the first one.
 */
function aff_variant_codes($asId, $offer) {
    $keys = array_column($offer['variations'] ?? [], 'key');
    if (!$keys) return [];
    $out = [];
    db_update(AFF_ASSIGN_FILE, function ($l) use ($asId, $keys, &$out) {
        $used = [];
        foreach ($l as $x) { if (!empty($x['code'])) $used[$x['code']] = 1; foreach ($x['vcodes'] ?? [] as $c) $used[$c] = 1; }
        foreach ($l as &$x) {
            if (($x['id'] ?? '') !== $asId) continue;
            $vc = is_array($x['vcodes'] ?? null) ? $x['vcodes'] : [];
            foreach ($keys as $k) if (empty($vc[$k])) {
                do { $c = aff_new_code([]); } while (isset($used[$c]));
                $vc[$k] = $c; $used[$c] = 1;
            }
            $x['vcodes'] = $vc; $out = $vc;
        }
        unset($x);
        return $l;
    });
    return $out;
}

/** Connectors (CRM → Connectors): per offer, the network parameters filled for an affiliate click. */
const AFF_CONNECTORS_FILE = 'aff-connectors.json';
function aff_connectors() { $m = db_read(AFF_CONNECTORS_FILE, []); return is_array($m) ? $m : []; }
/** The offer can match affiliate sales: its connector, else its Link Builder rows, carry a click id. */
/** A network account's connector key ("net:<network>|<account>"): it covers every offer of that account. */
function aff_net_key($offer) { return 'net:' . ($offer['network'] ?? '') . '|' . ($offer['account'] ?? ''); }
/** The connector an affiliate click of this offer uses: the offer's own, else its network account's, else none. */
function aff_connector_for($offer, $all = null) { $all = $all ?? aff_connectors(); return $all[$offer['id'] ?? ''] ?? ($all[aff_net_key($offer)] ?? null); }
function aff_offer_trackable($offer) {
    $c = aff_connector_for($offer);
    if ($c) return (bool) array_filter($c['rows'] ?? [], fn($r) => ($r['val'] ?? '') === '{click_id}');
    return (bool) array_filter($offer['params'] ?? [], fn($r) => in_array($r['val'] ?? '', ['{clickid}', '{fbclid}', '{gclid}', '{ttclid}'], true));
}
