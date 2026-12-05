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
        if ($cid === '') continue;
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
