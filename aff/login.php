<?php
/**
 * TopNotchAds affiliate login (email + password). Only approved accounts get in; pending, rejected and
 * blocked ones see why. 8 failed tries from one IP in 15 minutes lock that IP out for 15 minutes.
 */
require_once __DIR__ . '/_lib.php';
aff_session_start();
if (aff_current()) { header('Location: /panel'); exit; }

$err = ''; $info = '';
$email = aff_norm_email($_POST['email'] ?? '');
if (isset($_GET['out'])) $info = 'You are logged out.';
if (isset($_GET['reset'])) $info = 'If that email has an account, our team will reset the password and contact you.';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aff_csrf_ok()) $err = 'Your session expired. Please try again.';
    elseif (aff_hits('login-fail', 900) >= 8) $err = 'Too many failed attempts. Please wait 15 minutes and try again.';
    else {
        $a = aff_find_by_email($email);
        // Same work and same message whether the email exists or not.
        $good = password_verify((string) ($_POST['password'] ?? ''), $a['passHash'] ?? aff_dummy_hash());
        if (!$a || !$good) { aff_hit('login-fail', 900); $err = 'Wrong email or password.'; }
        elseif ($a['status'] === 'pending') $info = 'Your account is still under review. We will let you know on Telegram once it is approved.';
        elseif ($a['status'] === 'rejected') $err = 'Your application was not approved. Contact ' . AFF_CONTACT . ' if you think this is a mistake.';
        elseif ($a['status'] !== 'approved') $err = 'This account is suspended. Contact ' . AFF_CONTACT . '.';
        else {
            aff_clear_hits('login-fail');
            $newHash = null;
            if (password_needs_rehash($a['passHash'], PASSWORD_DEFAULT)) $newHash = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
            $a = aff_update($a['id'], function ($r) use (&$newHash) {
                if (!empty($newHash)) $r['passHash'] = $newHash;
                $r['lastLoginAt'] = gmdate('c'); $r['lastLoginIp'] = aff_ip();
                return $r;
            }) ?: $a;
            aff_login_as($a);
            header('Location: /panel');
            exit;
        }
    }
}

aff_head('Log in'); ?>
<div class="card">
  <h1>Welcome back</h1>
  <p class="sub">Log in to your TopNotchAds account.</p>
  <?php if ($err): ?><div class="msg err"><?= aff_esc($err) ?></div><?php endif; ?>
  <?php if ($info): ?><div class="msg info"><?= aff_esc($info) ?></div><?php endif; ?>
  <form method="post" data-once>
    <?= aff_csrf_field() ?>
    <label>Email<input name="email" type="email" required autofocus autocomplete="username" value="<?= aff_esc($email) ?>"></label>
    <label class="pw">Password<input name="password" type="password" required autocomplete="current-password"><button type="button" aria-label="Show password" title="Show password"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></label>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p class="alt"><a href="/forgot">Forgot password?</a></p>
  <p class="alt" style="margin-top:6px">New here? <a href="/signup">Create an account</a></p>
</div>
<?php aff_foot();
