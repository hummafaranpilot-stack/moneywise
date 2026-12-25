<?php
/**
 * "Raj Postback Receiver": a dummy affiliate tracker for testing TopNotchAds postbacks.
 *
 *   https://moneywise2026.com/raj-postback.php?cid={click_id}&payout={payout}&status={status}&event={event}...
 *        → saves what came in (data/raj-postback-log.json, last 200) and answers "OK"
 *   https://moneywise2026.com/raj-postback.php        (no parameters) → the page that lists what was received
 */
require_once __DIR__ . '/includes/db.php';
no_cache_headers();

const RPB_FILE = 'raj-postback-log.json';
$params = array_merge($_GET, $_POST);
unset($params['clear']);

if ($params) {
    $clip = fn($v) => is_string($v) ? mb_substr(mb_scrub($v, 'UTF-8'), 0, 300) : '';
    $row = ['ts' => gmdate('c'), 'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120), 'params' => []];
    foreach (array_slice($params, 0, 30, true) as $k => $v) $row['params'][substr((string) $k, 0, 40)] = $clip($v);
    db_update(RPB_FILE, function ($l) use ($row) { $l[] = $row; return array_slice($l, -200); });
    header('Content-Type: text/plain');
    echo 'OK';
    exit;
}
if (isset($_GET['clear'])) { db_write(RPB_FILE, []); header('Location: /raj-postback.php'); exit; }

$log = array_reverse(db_read(RPB_FILE, []));
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$url = 'https://moneywise2026.com/raj-postback.php?cid={click_id}&payout={payout}&status={status}&event={event}&txid={txid}&offer={offer_id}&sub1={sub1}&sub2={sub2}';
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Raj Postback Receiver</title>
<meta http-equiv="refresh" content="15">
<style>
  body{margin:0;background:#f4f6fa;color:#0f172a;font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:28px}
  .w{max-width:1100px;margin:0 auto} h1{margin:0 0 4px;font-size:22px} .sub{color:#64748b;margin:0 0 18px}
  .card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px 20px;margin-bottom:16px}
  .code{font-family:ui-monospace,Menlo,monospace;font-size:12.5px;background:#0f172a;color:#e2e8f0;border-radius:8px;padding:10px 12px;word-break:break-all}
  table{width:100%;border-collapse:collapse} th{text-align:left;font-size:11.5px;text-transform:uppercase;color:#64748b;padding:8px;border-bottom:1px solid #e2e8f0} td{padding:9px 8px;border-bottom:1px solid #f1f5f9;vertical-align:top}
  .k{display:inline-block;margin:0 6px 4px 0;padding:2px 8px;border-radius:6px;background:#eef4ff;font-family:ui-monospace,Menlo,monospace;font-size:12px} .k b{color:#0054de}
  .pill{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:600} .ok{background:#dcfce7;color:#166534} .no{background:#fee2e2;color:#991b1b} .ev{background:#e0f2fe;color:#075985}
  a.btn{display:inline-block;padding:7px 12px;border-radius:6px;background:#fff;border:1px solid #e2e8f0;color:#0f172a;text-decoration:none;font-weight:600;font-size:13px}
</style></head><body><div class="w">
<h1>Raj Postback Receiver</h1>
<p class="sub">A test tracker. Postbacks sent to the URL below show up here (this page refreshes every 15 seconds).</p>
<div class="card"><b>Postback URL to give TopNotchAds</b><div class="code" style="margin-top:8px"><?= $e($url) ?></div></div>
<div class="card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px"><b>Received (<?= count($log) ?>)</b><a class="btn" href="/raj-postback.php?clear=1" onclick="return confirm('Clear the list?')">Clear</a></div>
<?php if (!$log): ?><p class="sub" style="margin:10px 0">Nothing received yet.</p><?php else: ?>
<table><thead><tr><th>Time (NY)</th><th>Type</th><th>Values</th><th>From</th></tr></thead><tbody>
<?php foreach ($log as $r): $p = $r['params']; $ev = strtolower($p['event'] ?? ''); $st = strtolower($p['status'] ?? '');
  $t = (new DateTimeImmutable($r['ts']))->setTimezone(new DateTimeZone('America/New_York'))->format('M j, g:i:s A'); ?>
<tr><td><?= $e($t) ?></td>
<td><?php if ($ev !== '' && $ev !== 'sale'): ?><span class="pill ev"><?= $e($ev) ?></span><?php else: ?><span class="pill <?= $st === 'declined' ? 'no' : 'ok' ?>">sale<?= $st ? ' · ' . $e($st) : '' ?></span><?php endif; ?></td>
<td><?php foreach ($p as $k => $v): ?><span class="k"><?= $e($k) ?>=<b><?= $e($v) ?></b></span><?php endforeach; ?></td>
<td style="color:#64748b;font-size:12px"><?= $e($r['ip']) ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>
</div></body></html>
