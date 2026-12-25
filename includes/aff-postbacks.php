<?php
/**
 * TopNotchAds: a network postback for an affiliate's click (our click id starts with "tna", made in aff-click.php)
 * goes into the affiliate ledger and is sent on to the affiliate's own postback URL.
 * Called by postback.php (after it answered the network) and by manual-conversion-api.php. Other clicks return at once.
 *
 * Affiliate postback settings (affiliates.json → postback): { url, eventUrl } — eventUrl optional, else events go to url.
 * Macros: {click_id} {sub1}…{sub5} {payout} {status} {event} {offer_id} {offer_name} {txid} {currency}
 *   status = approved | pending | declined;  event = sale | lead | bundle | …;  payout = the affiliate's (0 for events)
 *   offer_id = the public link code; txid = our id for this conversion (stable for later status changes).
 */
require_once __DIR__ . '/affiliates.php';

const AFF_PB_LOG = 'aff-postback-log.json';
const AFF_PB_LOG_MAX = 3000;

/**
 * $params: the postback's parameters. $ts: when it arrived. $ip: who sent it (kept on the row, to check before paying).
 * Sales: one row per click; later postbacks change its status and, when they carry one, its payout.
 * The affiliate's payout is never more than the offer's payout in the CRM minus the margin, whatever a postback claims.
 */
function aff_handle_postback($params, $ts = null, $ip = '') {
    $cid = postback_click_id($params);
    if (strpos($cid, 'tna') !== 0) return;                       // not an affiliate click: nothing to do
    $ts = $ts ?: gmdate('c');
    $event = postback_event($params);
    $status = $event === null ? status_name($params['status'] ?? '') : null;
    if ($event === null && $status === null) return;              // neither a sale status nor an event
    if ($status === 'hold') $status = 'pending';
    $txid = is_string($params['txid'] ?? null) ? substr(trim($params['txid']), 0, 120) : '';
    // One sale per click, like the CRM's conversions (a manual sale and the network's later postback, or a decline sent
    // without the transaction id, all update the same row: an affiliate can never be paid twice for one click).
    $key = $event === null ? 'sale:' . $cid : 'ev:' . $event . ':' . $cid;
    $sentPay = is_numeric($params['payout'] ?? null) && (float) $params['payout'] > 0 ? (float) $params['payout'] : null;

    // A row we already have: update it without reading the click log.
    $existing = null;
    foreach (aff_ledger() as $r) if (($r['key'] ?? '') === $key) { $existing = $r; break; }
    $click = null; $offer = null; $as = null;
    if (!$existing) {
        foreach (db_read('clicks-log.json', []) as $c) if (($c['s2'] ?? '') === $cid) $click = $c;
        if (!$click || empty($click['aff']['id'])) return;
        foreach (aff_assignments() as $x) if (($x['id'] ?? '') === ($click['aff']['as'] ?? '')) $as = $x;
    }
    $offers = aff_offers_by_id();
    $offer = $offers[$existing['offerId'] ?? ($click['offerId'] ?? '')] ?? null;
    $offerPay = $offer ? offer_payout_number($offer) : 0.0;
    // What the network pays us for this sale: what it sent (never above the offer's payout), else the offer's payout.
    $netPay = fn($prev) => round($sentPay !== null ? ($offerPay > 0 ? min($sentPay, $offerPay) : $sentPay) : ($prev ?? $offerPay), 2);
    $send = null;

    db_update(AFF_LEDGER_FILE, function ($l) use ($key, $event, $status, $ts, $ip, $click, $as, $cid, $txid, $netPay, $sentPay, &$send) {
        foreach ($l as &$r) {
            if (($r['key'] ?? '') !== $key) continue;
            if ($event !== null) return $l;                       // a partial event counts once
            $pay = $sentPay !== null ? $netPay($r['offerPayout']) : (float) $r['offerPayout'];
            if ($r['status'] === $status && abs($pay - (float) $r['offerPayout']) < 0.005) return $l;   // nothing changed
            $r['status'] = $status; $r['lastTs'] = $ts; if ($txid !== '') $r['txid'] = $txid;
            $r['offerPayout'] = $pay; $r['payout'] = round($pay * (1 - (float) $r['margin'] / 100), 2);
            $r['history'][] = ['ts' => $ts, 'status' => $status, 'payout' => $r['payout'], 'ip' => $ip];
            $send = $r; return $l;
        }
        unset($r);
        if (!$click) return $l;
        $aff = $click['aff'];
        $margin = isset($as['margin']) ? (float) $as['margin'] : AFF_DEFAULT_MARGIN;
        $pay = $event === null ? $netPay(null) : 0.0;
        $row = [
            'key' => $key, 'kind' => $event === null ? 'sale' : 'event', 'event' => $event ?? 'sale', 'status' => $event === null ? $status : 'approved',
            'ts' => $ts, 'lastTs' => $ts, 'affId' => (int) $aff['id'], 'as' => (string) ($aff['as'] ?? ''), 'code' => (string) ($aff['code'] ?? ''),
            'offerId' => (string) ($click['offerId'] ?? ''), 'ourId' => $cid, 'txid' => $txid, 'affClickId' => (string) ($aff['clickId'] ?? ''), 'subs' => (array) ($aff['subs'] ?? []),
            'offerPayout' => $pay, 'margin' => $margin, 'payout' => round($pay * (1 - $margin / 100), 2),
            'terms' => !empty($as['terms']) ? $as['terms'] : null,   // the offer's payout terms at the time of the sale
            'id' => 'tx' . substr(hash('sha256', $key), 0, 14), 'ip' => $ip,
            'history' => [['ts' => $ts, 'status' => $event === null ? $status : 'approved', 'ip' => $ip]],
        ];
        $l[] = $send = $row;
        return $l;
    });
    if ($send) aff_fire_postback($send, $offer);
}

/** A conversion removed in the CRM (Delete): its sale row and events leave the ledger too. */
function aff_ledger_remove($cid) {
    if (strpos((string) $cid, 'tna') !== 0) return;
    db_update(AFF_LEDGER_FILE, fn($l) => array_values(array_filter($l, fn($r) => ($r['ourId'] ?? '') !== $cid)));
}

/** Sends one ledger row to the affiliate's postback URL (if set) and logs the result. */
function aff_fire_postback($row, $offer) {
    $aff = null; foreach (db_read('affiliates.json', []) as $a) if ((int) $a['id'] === (int) $row['affId']) $aff = $a;
    if (!$aff) return;
    $pb = $aff['postback'] ?? [];
    $url = trim((string) ($row['kind'] === 'event' && !empty($pb['eventUrl']) ? $pb['eventUrl'] : ($pb['url'] ?? '')));
    if ($url === '' || !preg_match('#^https?://#i', $url)) return;
    $meta = aff_offer_meta();
    $vals = [
        '{click_id}' => $row['affClickId'], '{payout}' => number_format((float) $row['payout'], 2, '.', ''), '{status}' => $row['status'],
        '{event}' => $row['event'], '{offer_id}' => $row['code'], '{offer_name}' => $offer ? aff_offer_title($offer, $meta) : '',
        '{txid}' => $row['id'], '{currency}' => 'USD',
    ];
    for ($i = 1; $i <= 5; $i++) $vals['{sub' . $i . '}'] = (string) ($row['subs']['sub' . $i] ?? '');
    $final = strtr($url, array_map('rawurlencode', $vals));
    aff_send_and_log($final, (int) $row['affId'], $row['kind'] . ':' . $row['event'] . ':' . $row['status'], $row['id']);
}

/**
 * [host, port, ip] when the URL is http(s) on a public address, else null: never localhost, our own server,
 * private networks (10/8, 172.16/12, 192.168/16), link-local / cloud metadata (169.254/16) or other reserved ranges.
 */
function aff_public_target($url) {
    $p = parse_url($url);
    if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return null;
    $scheme = strtolower($p['scheme']); $port = (int) ($p['port'] ?? ($scheme === 'https' ? 443 : 80));
    if (!in_array($port, [80, 443], true)) return null;                         // web ports only
    $host = strtolower(trim($p['host'], '[]'));
    if ($host === 'localhost' || substr($host, -10) === '.localhost' || preg_match('/^\d+$/', $host)) return null;   // also blocks "http://2130706433/"
    if (filter_var($host, FILTER_VALIDATE_IP)) $ips = [$host];
    else {
        $ips = @gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $rr) if (!empty($rr['ipv6'])) $ips[] = $rr['ipv6'];
    }
    if (!$ips) return null;
    $flags = defined('FILTER_FLAG_GLOBAL_RANGE') ? FILTER_FLAG_GLOBAL_RANGE : (FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    foreach ($ips as $ip) {
        if (stripos($ip, '::ffff:') === 0) return null;                          // IPv4 written as IPv6
        if (!filter_var($ip, FILTER_VALIDATE_IP, $flags)) return null;
    }
    $v4 = array_values(array_filter($ips, fn($x) => filter_var($x, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)));
    return [$host, $port, $v4 ? $v4[0] : $ips[0]];
}

/** One GET to the affiliate's server (5 s timeout, no redirects, only to a public address), logged in aff-postback-log.json. */
function aff_send_and_log($url, $affId, $what, $txid = '') {
    $t0 = microtime(true); $code = 0; $err = '';
    $target = aff_public_target($url);
    if (!$target) $err = 'blocked: not a public address';
    elseif (!function_exists('curl_init')) $err = 'curl is not available';
    else {
        [$host, $port, $ip] = $target;
        $ch = curl_init($url);
        // The checked IP is pinned, so the name can't be switched to a private address between the check and the request.
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (strpos($ip, ':') !== false ? '[' . $ip . ']' : $ip)], CURLOPT_USERAGENT => 'TopNotchAds-Postback/1.0']);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
        curl_close($ch);
    }
    $row = ['ts' => gmdate('c'), 'affId' => $affId, 'what' => $what, 'txid' => $txid, 'url' => substr($url, 0, 600), 'code' => $code,
        'ok' => $code >= 200 && $code < 400, 'ms' => (int) round((microtime(true) - $t0) * 1000), 'error' => substr($err, 0, 200)];
    db_update(AFF_PB_LOG, function ($l) use ($row) { $l[] = $row; return count($l) > AFF_PB_LOG_MAX ? array_slice($l, -AFF_PB_LOG_MAX) : $l; });
    return $row;
}
