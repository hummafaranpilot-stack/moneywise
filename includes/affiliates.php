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
    $ny = new DateTimeZone('America/New_York');
    $monthly = $terms['cycle'] === 'monthly';
    $startOf = function ($t) use ($ny, $monthly) {
        $d = (new DateTimeImmutable('@' . $t))->setTimezone($ny)->setTime(0, 0);
        return $monthly ? $d->modify('first day of this month') : $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
    };
    $endOf = fn($start) => $monthly ? $start->modify('first day of next month') : $start->modify('+7 days');
    $label = fn($start) => $monthly ? $start->format('F Y') : $start->format('M j') . ' – ' . $start->modify('+6 days')->format('M j');
    $blank = fn($w) => ['week' => $w, 'approved' => 0, 'pending' => 0, 'declined' => 0, 'earned' => 0.0, 'pendingUsd' => 0.0];
    $weeks = [];
    foreach ($ledger as $r) {
        if ((int) ($r['affId'] ?? 0) !== (int) $affId || ($r['kind'] ?? '') !== 'sale') continue;
        $rt = strtotime((string) ($r['ts'] ?? '')); if (!$rt) continue;
        $w = $startOf($rt)->format('Y-m-d');
        $weeks[$w] = $weeks[$w] ?? $blank($w);
        $st = in_array($r['status'], ['approved', 'declined'], true) ? $r['status'] : 'pending';
        $weeks[$w][$st]++;
        if ($st === 'approved') $weeks[$w]['earned'] += (float) $r['payout']; elseif ($st === 'pending') $weeks[$w]['pendingUsd'] += (float) $r['payout'];
    }
    $cur = $startOf(time())->format('Y-m-d');
    $weeks[$cur] = $weeks[$cur] ?? $blank($cur);
    ksort($weeks);
    $payouts = array_values(array_filter(is_array($payoutsAll) ? $payoutsAll : [], fn($p) => (int) ($p['affId'] ?? 0) === (int) $affId));
    $paid = array_sum(array_map(fn($p) => (float) ($p['amount'] ?? 0), $payouts));
    $left = $paid; $now = time(); $due = 0.0; $earned = 0.0; $pending = 0.0;
    foreach ($weeks as &$w) {
        $w['earned'] = round($w['earned'], 2); $w['pendingUsd'] = round($w['pendingUsd'], 2); $earned += $w['earned']; $pending += $w['pendingUsd'];
        $start = new DateTimeImmutable($w['week'] . ' 00:00', $ny); $end = $endOf($start);
        $dueAt = $end->modify('+' . $terms['net'] . ' days');
        $w['label'] = $label($start);
        $w['dueDate'] = $dueAt->format('Y-m-d');
        $cover = min($left, $w['earned']); $left -= $cover;
        if ($w['earned'] > 0 && $cover >= $w['earned'] - 0.005) $w['status'] = 'paid';
        elseif ($now < $end->getTimestamp()) $w['status'] = 'open';
        elseif ($now < $dueAt->getTimestamp()) $w['status'] = 'net';
        else { $w['status'] = $w['earned'] > 0 ? 'due' : 'none'; $due += $w['earned'] - $cover; }
        $w['unpaid'] = round($w['earned'] - $cover, 2);
    }
    unset($w);
    $due = round($due, 2);
    foreach ($weeks as &$w) if ($w['status'] === 'due' && $due < AFF_MIN_PAYOUT) $w['status'] = 'rollover';
    unset($w);
    return ['weeks' => array_reverse(array_values($weeks)), 'earned' => round($earned, 2), 'pendingUsd' => round($pending, 2), 'paid' => round($paid, 2),
        'balance' => round($earned - $paid, 2), 'due' => $due, 'min' => AFF_MIN_PAYOUT, 'payable' => $due >= AFF_MIN_PAYOUT, 'payouts' => array_reverse($payouts), 'terms' => $terms];
}

/**
 * Offer requests, data/aff-requests.json: an affiliate presses Apply on an offer → { id, affId, offerId, status: pending |
 * approved | rejected, createdAt, decidedAt }. The admin approves (which assigns the offer) or rejects it in the CRM.
 */
const AFF_REQUESTS_FILE = 'aff-requests.json';
function aff_requests() { $l = db_read(AFF_REQUESTS_FILE, []); return is_array($l) ? $l : []; }
