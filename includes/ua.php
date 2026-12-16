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
    elseif (preg_match('/\((iPhone\d+,\d+|iPad\d+,\d+);/', $ua, $m)) $r['model'] = $m[1];   // Instagram: "(iPhone15,2; iOS 18_1; ...)"
    elseif (preg_match('/Android [\d.]+; ([^;)]+?)(?: Build\/[^;)]*)?[;)]/', $ua, $m) && trim($m[1]) !== 'K') $r['model'] = trim($m[1]);
    elseif (stripos($ua, 'iPhone') !== false) $r['model'] = 'iPhone';
    elseif (stripos($ua, 'iPad') !== false) $r['model'] = 'iPad';
    // Apple's machine id (iPhone17,2) → the name people know (iPhone 16 Pro Max). Plain Safari never sends a model.
    if (isset(APPLE_MODELS[$r['model']])) $r['model'] = APPLE_MODELS[$r['model']];
    return $r;
}

const APPLE_MODELS = [
    'iPhone10,1' => 'iPhone 8', 'iPhone10,4' => 'iPhone 8', 'iPhone10,2' => 'iPhone 8 Plus', 'iPhone10,5' => 'iPhone 8 Plus', 'iPhone10,3' => 'iPhone X', 'iPhone10,6' => 'iPhone X',
    'iPhone11,2' => 'iPhone XS', 'iPhone11,4' => 'iPhone XS Max', 'iPhone11,6' => 'iPhone XS Max', 'iPhone11,8' => 'iPhone XR',
    'iPhone12,1' => 'iPhone 11', 'iPhone12,3' => 'iPhone 11 Pro', 'iPhone12,5' => 'iPhone 11 Pro Max', 'iPhone12,8' => 'iPhone SE (2nd gen)',
    'iPhone13,1' => 'iPhone 12 mini', 'iPhone13,2' => 'iPhone 12', 'iPhone13,3' => 'iPhone 12 Pro', 'iPhone13,4' => 'iPhone 12 Pro Max',
    'iPhone14,4' => 'iPhone 13 mini', 'iPhone14,5' => 'iPhone 13', 'iPhone14,2' => 'iPhone 13 Pro', 'iPhone14,3' => 'iPhone 13 Pro Max', 'iPhone14,6' => 'iPhone SE (3rd gen)',
    'iPhone14,7' => 'iPhone 14', 'iPhone14,8' => 'iPhone 14 Plus', 'iPhone15,2' => 'iPhone 14 Pro', 'iPhone15,3' => 'iPhone 14 Pro Max',
    'iPhone15,4' => 'iPhone 15', 'iPhone15,5' => 'iPhone 15 Plus', 'iPhone16,1' => 'iPhone 15 Pro', 'iPhone16,2' => 'iPhone 15 Pro Max',
    'iPhone17,3' => 'iPhone 16', 'iPhone17,4' => 'iPhone 16 Plus', 'iPhone17,1' => 'iPhone 16 Pro', 'iPhone17,2' => 'iPhone 16 Pro Max', 'iPhone17,5' => 'iPhone 16e',
    'iPhone18,3' => 'iPhone 17', 'iPhone18,4' => 'iPhone Air', 'iPhone18,1' => 'iPhone 17 Pro', 'iPhone18,2' => 'iPhone 17 Pro Max',
];
