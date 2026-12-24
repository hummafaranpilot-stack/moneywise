<?php
/**
 * Manual conversion for a click whose postback never arrived (Click details → Add conversion).
 *
 * POST { clickid, status: approved|pending|declined, payout, txid?, note? }
 * POST { offerId, date: YYYY-MM-DD, status, payout, note? }
 * POST { edit: true, txid, clickid, offerId, status, payout } → changes an existing conversion (an update on the
 *       same transaction id, or on the same click when it has none); its date stays the first postback's.   → a conversion without a click, dated that NY day
 * POST { delete: true, txid, clickid, ts? } → removes a conversion (every postback of it); the removed postbacks are
 *       kept in data/postbacks-deleted.json so nothing is lost.
 * Saved in data/postbacks.json like a postback from the network, marked manual, so the Dashboard,
 * Conversions page, caps and thresholds count it the same way. A later real postback with the same
 * transaction id replaces its status as usual.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/postbacks.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

function fail($code, $msg) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST only');
$in = json_decode(file_get_contents('php://input'), true) ?: [];

// Delete a conversion: its postbacks (same transaction id, or same click when it has none) leave postbacks.json.
if (!empty($in['delete'])) {
    $dTx = trim((string) ($in['txid'] ?? '')); $dClick = trim((string) ($in['clickid'] ?? ''));
    // No transaction id and no click id (e.g. a test postback with an empty clickid): the postback with that exact time.
    $dTs = trim((string) ($in['ts'] ?? ''));
    if ($dTx === '' && $dClick === '' && $dTs === '') fail(400, 'This conversion has no transaction id or click id');
    $fh = @fopen(DATA_DIR . '/postbacks.json', 'c+');
    if (!$fh || !flock($fh, LOCK_EX)) fail(500, 'Could not open the postbacks file');
    $raw = stream_get_contents($fh);
    $all = trim($raw) === '' ? [] : json_decode($raw, true);
    if (!is_array($all)) { flock($fh, LOCK_UN); fclose($fh); fail(500, 'Postbacks file could not be read; nothing was changed'); }
    $keep = []; $gone = [];
    foreach ($all as $pb) {
        $p = $pb['params'] ?? []; $tx = (string) ($p['txid'] ?? '');
        $hit = $dTx !== '' ? $tx === $dTx : ($dClick !== '' ? ($tx === '' && postback_click_id($p) === $dClick)
            : ($tx === '' && postback_click_id($p) === '' && ($pb['ts'] ?? '') === $dTs));
        if ($hit) $gone[] = $pb + ['deletedAt' => gmdate('c')]; else $keep[] = $pb;
    }
    if (!$gone) { flock($fh, LOCK_UN); fclose($fh); fail(404, 'Conversion not found'); }
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($keep, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    fflush($fh); flock($fh, LOCK_UN); fclose($fh);
    db_update('postbacks-deleted.json', fn($d) => array_merge($d, $gone));
    // TopNotchAds: an affiliate's conversion leaves their ledger too.
    try { require_once __DIR__ . '/includes/aff-postbacks.php'; foreach (array_unique(array_map(fn($g) => postback_click_id($g['params'] ?? []), $gone)) as $gc) aff_ledger_remove($gc); } catch (Throwable $e) {}
    echo json_encode(['ok' => true, 'removed' => count($gone)]);
    exit;
}
$clickId = trim((string) ($in['clickid'] ?? ''));
$status = strtolower(trim((string) ($in['status'] ?? '')));
$payout = trim((string) ($in['payout'] ?? ''));
$offerId = trim((string) ($in['offerId'] ?? ''));
$isEdit = !empty($in['edit']);
$day = (string) ($in['date'] ?? '');
if ($clickId === '' && $offerId === '') fail(400, 'Pick a click or an offer');
if (!in_array($status, ['approved', 'pending', 'declined'], true)) fail(400, 'Status must be approved, pending or declined');
if ($payout !== '' && !is_numeric($payout)) fail(400, 'Payout must be a number');

// The click, for its offer.
$click = null;
if ($clickId !== '') {
    foreach (db_read('clicks-log.json', []) as $c) if (($c['s2'] ?? '') === $clickId) $click = $c;
    if (!$click && !$isEdit) fail(404, 'No click with this click id');
    if ($click) $offerId = $click['offerId'] ?? $offerId;
}
// Dated now, or on the chosen NY day (noon) when that day is in the past.
$ts = gmdate('c');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $tz = new DateTimeZone('America/New_York');
    if ($day < (new DateTimeImmutable('now', $tz))->format('Y-m-d')) $ts = (new DateTimeImmutable($day . ' 12:00', $tz))->setTimezone(new DateTimeZone('UTC'))->format('c');
}

if ($isEdit && trim((string) ($in['txid'] ?? '')) === '' && $clickId === '') fail(400, 'This conversion has no transaction id or click id to update');
$txid = trim((string) ($in['txid'] ?? '')) ?: ($isEdit ? '' : 'manual-' . ($clickId !== '' ? substr(md5($clickId), 0, 10) : bin2hex(random_bytes(5))));
$record = [
    'ts' => $ts, 'ip' => 'manual', 'method' => 'MANUAL', 'host' => '',
    'params' => array_filter([
        'clickid' => $clickId, 'status' => $status, 'payout' => $payout === '' ? null : (string) (float) $payout,
        'txid' => $txid, 'offer' => $offerId, ($isEdit ? 'edited' : 'manual') => '1',
        'note' => trim((string) ($in['note'] ?? '')),
    ], fn($v) => $v !== null && $v !== ''),
];

// Same lock as postback.php.
$fh = @fopen(DATA_DIR . '/postbacks.json', 'c+');
if (!$fh || !flock($fh, LOCK_EX)) fail(500, 'Could not open the postbacks file');
$raw = stream_get_contents($fh);
$all = trim($raw) === '' ? [] : json_decode($raw, true);
if (!is_array($all)) { flock($fh, LOCK_UN); fclose($fh); fail(500, 'Postbacks file could not be read; nothing was changed'); }
$all[] = $record;
if (count($all) > 5000) $all = array_slice($all, -5000);
ftruncate($fh, 0); rewind($fh);
fwrite($fh, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
fflush($fh); flock($fh, LOCK_UN); fclose($fh);

echo json_encode(['ok' => true, 'record' => $record]);
// TopNotchAds: a manual sale or status change on an affiliate's click reaches the affiliate like a network postback
// (after the CRM already has its answer, so sending to the affiliate never slows it down).
if (strpos((string) ($record['params']['clickid'] ?? ''), 'tna') === 0) {
    if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    try { require_once __DIR__ . '/includes/aff-postbacks.php'; aff_handle_postback($record['params'], $record['ts'], 'manual'); } catch (Throwable $e) {}
}
