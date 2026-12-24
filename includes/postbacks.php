<?php
/** Shared postback helpers for postbacks-api.php and stats-api.php. */
require_once __DIR__ . '/store.php';

// Affise {status} values; other networks are told to send status=1 for a sale.
const STATUS_NAMES = ['1' => 'approved', '2' => 'pending', '3' => 'declined', '5' => 'hold'];
// Networks that send the status as a word ({conv_status} etc.).
const STATUS_WORDS = ['approved' => 'approved', 'approve' => 'approved', 'confirmed' => 'approved', 'sale' => 'approved',
                      'pending' => 'pending', 'hold' => 'hold', 'on_hold' => 'hold',
                      'declined' => 'declined', 'rejected' => 'declined', 'trash' => 'declined', 'cancelled' => 'declined'];

// Conversions count only from 12:00 AM New York on the date set on the CRM Settings page
// (default Mon 7 Dec 2026). Earlier postbacks are still received and stored; they are just not counted.
/** Unix time conversions start counting from. */
function conv_count_from_ts() {
    static $ts = null;
    if ($ts === null) {
        $d = app_settings()['convCountFrom'] ?? '2026-12-07';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $d = '2026-12-07';
        $ts = (new DateTimeImmutable($d . ' 00:00:00', new DateTimeZone('America/New_York')))->getTimestamp();
    }
    return $ts;
}

/** True when a conversion first seen at $iso counts (on or after the count start). */
function conversion_counts($iso) {
    $t = strtotime((string) $iso);
    return $t !== false && $t >= conv_count_from_ts();
}

/**
 * A conversion whose click id matched none of our clicks waits for the admin ("Needs review"): it is listed but not
 * counted anywhere until the admin edits it (status, payout, offer) in the conversion panel. Manual ones count as usual.
 * Applies to conversions from Dec 14, 2026 (NY) on; older unmatched ones (clicks lost before that) keep counting.
 */
const REVIEW_FROM = '2026-12-14T05:00:00Z';
function conversion_needs_review($firstTs, $matched, $byAdmin) {
    if ($matched || $byAdmin) return false;
    $t = strtotime((string) $firstTs);
    return $t !== false && $t >= strtotime(REVIEW_FROM);
}

/** Our status name for a postback's status value (1/2/3/5 or a word), or null if unknown. */
function status_name($raw) {
    $raw = strtolower(trim((string) $raw));
    return STATUS_NAMES[$raw] ?? STATUS_WORDS[$raw] ?? null;
}

/** The click a postback belongs to: clickid, or s2 (the id passed in our traffic link, e.g. ClickDealer). */
function postback_click_id($p) {
    if (($p['clickid'] ?? '') !== '') return (string) $p['clickid'];
    return (string) ($p['s2'] ?? '');
}

/** An offer's payout as a number ("$165" → 165). Used when a network sends no payout in its postback. */
function offer_payout_number($offer) {
    return preg_match('/\d+(?:\.\d+)?/', str_replace(',', '', (string) ($offer['payout'] ?? '')), $m) ? (float) $m[0] : 0.0;
}

/**
 * A partial event postback (e.g. event=lead when the buyer fills the prospect page, event=bundle on bundle
 * selection): its name, or null for a sale. Events are counted on their own and never as conversions.
 */
function postback_event($p) {
    $e = strtolower(trim((string) ($p['event'] ?? '')));
    return ($e === '' || $e[0] === '{' || $e[0] === '#' || in_array($e, ['sale', 'conversion', 'purchase', 'order'], true)) ? null : $e;
}

/** Partial events per click id: [clickId => ['lead' => ts, 'bundle' => ts, ...]] (first time each happened). */
function events_by_click($postbacks) {
    $out = [];
    foreach ($postbacks as $pb) {
        $p = $pb['params'] ?? []; $e = postback_event($p); $cid = postback_click_id($p);
        if ($e === null || $cid === '') continue;
        if (!isset($out[$cid][$e])) $out[$cid][$e] = $pb['ts'];
    }
    return $out;
}

/**
 * Latest conversion postback per click id: [clickId => ['status', 'payout', 'currency', 'txid', 'ts', 'firstTs', 'counted']].
 * Only postbacks with a known status are conversions (other hits are events or tests).
 * $all = false keeps only conversions counted from the Settings date; true keeps every one (for showing them).
 */
function conversions_by_click($postbacks, $all = false) {
    $out = [];
    $first = [];
    foreach ($postbacks as $pb) {
        $p = $pb['params'] ?? [];
        $cid = postback_click_id($p);
        if ($cid === '' || postback_event($p) !== null) continue;
        // A conversion is dated by its first postback; ones that started before the count start stay out.
        $st = status_name($p['status'] ?? '');
        if ($st === null) continue;
        if (!isset($first[$cid])) $first[$cid] = $pb['ts'];
        $counted = conversion_counts($first[$cid]);
        if (!$all && !$counted) continue;
        $out[$cid] = [
            'status' => $st,
            'payout' => is_numeric($p['payout'] ?? null) ? (float) $p['payout'] : 0.0,
            'currency' => (string) ($p['currency'] ?? ''),
            'txid' => (string) ($p['txid'] ?? ''),
            'ts' => $pb['ts'], 'firstTs' => $first[$cid], 'counted' => $counted,
        ];
    }
    return $out;
}
