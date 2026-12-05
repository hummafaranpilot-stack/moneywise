<?php
/**
 * Bot clicks. They are still redirected (so Facebook's ad review keeps working),
 * but counted apart from valid clicks so clicks and CR stay clean.
 * Decided when reading the log, so every click with a user agent / ISP is judged the same way.
 */

/** null for a person, else why it is a bot: 'Facebook crawler', 'Bot' or 'Data center'. */
function click_bot($c) {
    $ua = (string) ($c['ua'] ?? '');
    $isp = (string) ($c['isp'] ?? '') . ' ' . (string) ($c['org'] ?? '');
    if (preg_match('/facebookexternalhit|facebookcatalog|meta-externalagent|meta-externalfetcher|Facebot/i', $ua)) return 'Facebook crawler';
    if (preg_match('/\b(facebook|meta platforms)\b/i', $isp)) return 'Facebook crawler';
    if ($ua !== '' && preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless|preview|scrapy|httpclient/i', $ua)) return 'Bot';
    // Data-center IPs, only when not a phone: iPhones behind iCloud Private Relay also show as data center.
    if ($ua !== '' && !empty($c['hosting']) && !preg_match('/Mobi|iPhone|iPad|Android/i', $ua)) return 'Data center';
    return null;
}
