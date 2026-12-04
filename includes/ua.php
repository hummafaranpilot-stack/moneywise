<?php
/** Device, OS, browser, in-app browser and phone model from a user agent string. */
function parse_ua($ua) {
    $r = ['device' => 'Unknown', 'os' => 'Unknown', 'browser' => 'Unknown', 'app' => '', 'model' => ''];
    if ($ua === '') return $r;
    $m = [];
    if (preg_match('/bot|crawl|spider|slurp|facebookexternalhit|curl|wget|python|headless|preview/i', $ua)) {
        $r['device'] = 'Bot';
    } elseif (preg_match('/iPad|Tablet|PlayBook|Silk|Kindle/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
        $r['device'] = 'Tablet';
    } elseif (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone/i', $ua)) {
        $r['device'] = 'Mobile';
    } else {
        $r['device'] = 'Desktop';
    }
    // OS
    if (preg_match('/(?:iPhone|CPU) OS (\d+)[_.](\d+)/', $ua, $m)) $r['os'] = 'iOS ' . $m[1] . '.' . $m[2];
    elseif (preg_match('/Android (\d+(?:\.\d+)?)/', $ua, $m)) $r['os'] = 'Android ' . $m[1];
    elseif (preg_match('/Windows NT (\d+\.\d+)/', $ua, $m)) $r['os'] = ['10.0' => 'Windows 10/11', '6.3' => 'Windows 8.1', '6.2' => 'Windows 8', '6.1' => 'Windows 7'][$m[1]] ?? 'Windows';
    elseif (preg_match('/Mac OS X (\d+)[_.](\d+)/', $ua, $m)) $r['os'] = 'macOS ' . $m[1] . '.' . $m[2];
    elseif (stripos($ua, 'CrOS') !== false) $r['os'] = 'ChromeOS';
    elseif (stripos($ua, 'Linux') !== false) $r['os'] = 'Linux';
    // In-app browsers (ads open inside these)
    if (preg_match('/FBAN|FBAV|FB_IAB|FBIOS/', $ua)) $r['app'] = 'Facebook';
    elseif (stripos($ua, 'Instagram') !== false) $r['app'] = 'Instagram';
    elseif (stripos($ua, 'Messenger') !== false) $r['app'] = 'Messenger';
    elseif (preg_match('/musical_ly|BytedanceWebview|TikTok/i', $ua)) $r['app'] = 'TikTok';
    elseif (stripos($ua, 'Snapchat') !== false) $r['app'] = 'Snapchat';
    elseif (stripos($ua, 'Pinterest') !== false) $r['app'] = 'Pinterest';
    elseif (preg_match('/GSA\//', $ua)) $r['app'] = 'Google app';
    // Browser
    if ($r['app'] !== '') $r['browser'] = $r['app'] . ' in-app';
    elseif (preg_match('/SamsungBrowser\/(\d+)/', $ua, $m)) $r['browser'] = 'Samsung Internet ' . $m[1];
    elseif (preg_match('/EdgA?\/(\d+)|EdgiOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Edge ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/OPR\/(\d+)|OPiOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Opera ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/FxiOS\/(\d+)|Firefox\/(\d+)/', $ua, $m)) $r['browser'] = 'Firefox ' . ($m[1] ?: ($m[2] ?? ''));
    elseif (preg_match('/CriOS\/(\d+)/', $ua, $m)) $r['browser'] = 'Chrome ' . $m[1];
    elseif (preg_match('/; wv\)/', $ua)) $r['browser'] = 'Android WebView';
    elseif (preg_match('/Chrome\/(\d+)/', $ua, $m)) $r['browser'] = 'Chrome ' . $m[1];
    elseif (preg_match('/Version\/(\d+(?:\.\d+)?).*Safari/', $ua, $m)) $r['browser'] = 'Safari ' . $m[1];
    elseif (stripos($ua, 'Safari') !== false) $r['browser'] = 'Safari';
    // Model: Facebook's FBDV, else the Android build model (Chrome's reduced "K" is not a model).
    if (preg_match('/FBDV\/([^;\]]+)/', $ua, $m)) $r['model'] = trim($m[1]);
    elseif (preg_match('/Android [\d.]+; ([^;)]+?)(?: Build\/[^;)]*)?[;)]/', $ua, $m) && trim($m[1]) !== 'K') $r['model'] = trim($m[1]);
    elseif (stripos($ua, 'iPhone') !== false) $r['model'] = 'iPhone';
    elseif (stripos($ua, 'iPad') !== false) $r['model'] = 'iPad';
    return $r;
}
