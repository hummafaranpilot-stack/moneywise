<?php
/**
 * CRM Activity log (see includes/activity.php).
 * GET ?area=<Offer|Network|…>&action=created|updated|deleted&q=<text>&auto=0|1&page=<n>   (50 a page, newest first)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login_api();
no_cache_headers();
header('Content-Type: application/json');

$all = array_reverse(db_read('activity-log.json', []));
$area = (string) ($_GET['area'] ?? '');
$action = (string) ($_GET['action'] ?? '');
$auto = (string) ($_GET['auto'] ?? '');
$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$page = max(1, (int) ($_GET['page'] ?? 1));

$areas = [];
foreach ($all as $e) $areas[$e['area']] = ($areas[$e['area']] ?? 0) + 1;
ksort($areas);

$list = array_values(array_filter($all, function ($e) use ($area, $action, $auto, $q) {
    if ($area !== '' && $e['area'] !== $area) return false;
    if ($action !== '' && $e['action'] !== $action) return false;
    if ($auto === '0' && !empty($e['auto'])) return false;
    if ($auto === '1' && empty($e['auto'])) return false;
    if ($q !== '') {
        $hay = strtolower($e['target'] . ' ' . $e['targetId'] . ' ' . $e['area'] . ' ' . json_encode($e['changes'] ?? []));
        if (strpos($hay, $q) === false) return false;
    }
    return true;
}));
$n = count($list);
echo json_encode(['entries' => array_slice($list, ($page - 1) * 50, 50), 'matched' => $n, 'page' => $page, 'pages' => max(1, (int) ceil($n / 50)), 'areas' => $areas, 'total' => count($all)]);
