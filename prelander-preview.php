<?php
/** Admin-only preview of a pre-lander page (CTA links are inert). Used by the CRM Pre-landers tab. */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();
no_cache_headers();
$id = (string) ($_GET['id'] ?? '');
if (!preg_match('/^[a-z0-9_-]+$/i', $id)) { http_response_code(400); exit('bad id'); }
$file = __DIR__ . '/prelanders/' . $id . '.html';
if (!is_file($file)) { http_response_code(404); exit('No pre-lander page built for this offer yet.'); }
header('Content-Type: text/html; charset=utf-8');
echo str_replace('{{CTA}}', '#', file_get_contents($file));
