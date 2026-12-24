<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (admin_password_ok($_POST['password'] ?? '')) {
        $_SESSION['mw_admin'] = true;
        header('Location: /offers.php');
        exit;
    }
    $error = 'Wrong password';
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>TopNotchAds — Admin login</title>
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg">
<style>
  * { box-sizing: border-box; }
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(900px 500px at 15% -10%,rgba(7,154,149,.25),transparent 60%),radial-gradient(900px 500px at 110% 110%,rgba(10,99,230,.25),transparent 60%),#0b1533;color:#e6ebf5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;}
  form{background:#13204a;padding:34px 32px;border-radius:16px;width:320px;border:1px solid rgba(255,255,255,.08);box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}
  .lg{display:flex;align-items:center;gap:10px;margin:0 0 22px} .lg img{width:36px;height:36px} .lg b{font-size:19px;color:#fff} .lg b span{background:linear-gradient(90deg,#079a95,#0a63e6);-webkit-background-clip:text;background-clip:text;color:transparent}
  .lg small{display:block;color:#94a3b8;font-size:12px;font-weight:500}
  input{width:100%;padding:11px 12px;margin-bottom:14px;background:#0b1533;border:1px solid #2a3a6b;border-radius:9px;color:#e6ebf5;outline:none} input:focus{border-color:#0a63e6}
  button{width:100%;padding:11px;background:linear-gradient(90deg,#079a95,#0a63e6);color:#fff;border:none;border-radius:9px;font-weight:700;cursor:pointer;font-size:14px}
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
