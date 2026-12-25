<?php
require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/includes/db.php';
no_cache_headers();

// Wrong passwords: 8 tries per IP in 15 minutes, then a 15-minute wait (the CRM is on a public domain).
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$now = time();
$fails = array_values(array_filter((db_read('admin-login-fails.json', [])[$ip] ?? []), fn($t) => $t > $now - 900));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (count($fails) >= 8) $error = 'Too many wrong passwords. Wait 15 minutes and try again.';
    elseif (admin_password_ok($_POST['password'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['mw_admin'] = true;
        db_update('admin-login-fails.json', function ($l) use ($ip) { unset($l[$ip]); return $l; });
        header('Location: /crm.php');
        exit;
    } else {
        db_update('admin-login-fails.json', function ($l) use ($ip, $now) {
            foreach ($l as $k => $ts) { $l[$k] = array_values(array_filter($ts, fn($t) => $t > $now - 900)); if (!$l[$k]) unset($l[$k]); }
            $l[$ip][] = $now; return $l;
        });
        $error = 'Wrong password';
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>TopNotchAds — Admin login</title>
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg?v=3"><link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png?v=3">
<style>
  * { box-sizing: border-box; }
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#010b20;color:#e6ebf5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;}
  form{background:#13204a;padding:34px 32px;border-radius:16px;width:320px;border:1px solid rgba(255,255,255,.08);box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}
  .lg{display:flex;align-items:center;gap:10px;margin:0 0 22px} .lg img{width:36px;height:36px} .lg b{font-size:19px;color:#fff} .lg b span{color:#3d7dff}
  .lg small{display:block;color:#94a3b8;font-size:12px;font-weight:500}
  input{width:100%;padding:11px 12px;margin-bottom:14px;background:#0b1533;border:1px solid #2a3a6b;border-radius:9px;color:#e6ebf5;outline:none} input:focus{border-color:#0054de}
  button{width:100%;padding:11px;background:#0054de;color:#fff;border:none;border-radius:4px;font-weight:700;cursor:pointer;font-size:14px}
  .err{color:#fca5a5;font-size:12px;margin:-6px 0 14px;}
</style></head>
<body>
<form method="post">
  <div class="lg"><img src="/images/brand/favicon.svg" alt=""><b>TopNotch<span>Ads</span><small>Admin</small></b></div>
  <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <input type="password" name="password" placeholder="Password" autofocus>
  <button type="submit">Log In</button>
</form>
</body></html>
