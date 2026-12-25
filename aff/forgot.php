<?php
/**
 * Forgot password: there is no email sending yet, so the request is noted on the account and the admin
 * resets the password from the CRM (Affiliates). The page never says whether the email exists.
 */
require_once __DIR__ . '/_lib.php';
aff_session_start();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aff_csrf_ok()) $err = 'Your session expired. Please try again.';
    elseif (aff_hits('forgot', 3600) >= 5) $err = 'Too many requests. Please try again later.';
    else {
        aff_hit('forgot', 3600);
        $a = aff_find_by_email($_POST['email'] ?? '');
        if ($a) aff_update($a['id'], function ($r) { $r['resetRequestedAt'] = gmdate('c'); return $r; });
        header('Location: /login?reset=1');
        exit;
    }
}
aff_head('Forgot password'); ?>
<div class="card">
  <h1>Forgot your password?</h1>
  <p class="sub">Enter your account email. Our team will reset your password and send you a new one on Telegram. You can also message <a href="https://t.me/<?= aff_esc(AFF_TELEGRAM) ?>" target="_blank" rel="noopener">@<?= aff_esc(AFF_TELEGRAM) ?></a>.</p>
  <?php if ($err): ?><div class="msg err"><?= aff_esc($err) ?></div><?php endif; ?>
  <form method="post" data-once>
    <?= aff_csrf_field() ?>
    <label>Email<input name="email" type="email" required autofocus autocomplete="username"></label>
    <button class="btn" type="submit">Request reset</button>
  </form>
  <p class="alt"><a href="/login">Back to login</a></p>
</div>
<?php aff_foot();
