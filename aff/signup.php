<?php
/** TopNotchAds affiliate signup. The account waits for admin approval (status "pending") before it can log in. */
require_once __DIR__ . '/_lib.php';
aff_session_start();
if (aff_current()) { header('Location: /panel'); exit; }

$err = ''; $done = false; $newId = 0;
$v = fn($k) => trim((string) ($_POST[$k] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = aff_norm_email($v('email'));
    $pass = (string) ($_POST['password'] ?? '');
    $traffic = array_values(array_intersect(AFF_TRAFFIC, (array) ($_POST['traffic'] ?? [])));
    if (!aff_csrf_ok()) $err = 'Your session expired. Please submit the form again.';
    elseif ($v('website') !== '') $done = true;   // honeypot: bots fill the hidden field; pretend it worked
    elseif (aff_hits('signup', 3600) >= 5) $err = 'Too many signups from your network. Please try again in an hour.';
    elseif (mb_strlen($v('name')) < 2 || mb_strlen($v('name')) > 80) $err = 'Please enter your full name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) $err = 'Please enter a valid email address.';
    elseif (strlen($pass) < 8 || strlen($pass) > 200) $err = 'The password must be at least 8 characters.';
    elseif ($pass !== (string) ($_POST['password2'] ?? '')) $err = 'The two passwords do not match.';
    elseif (!preg_match('/^@?[A-Za-z0-9_]{4,40}$/', $v('telegram'))) $err = 'Please enter your Telegram username (like @yourname).';
    elseif (!in_array($v('country'), AFF_COUNTRIES, true)) $err = 'Please pick your country.';
    elseif (!$traffic) $err = 'Please pick at least one traffic source.';
    elseif (!in_array($v('volume'), AFF_VOLUMES, true)) $err = 'Please pick your monthly volume.';
    elseif (!in_array($v('experience'), AFF_EXPERIENCE, true)) $err = 'Please pick your experience.';
    elseif (empty($_POST['terms'])) $err = 'Please accept the terms to continue.';
    else {
        aff_hit('signup', 3600);
        $clip = fn($s, $n) => mb_substr(trim((string) $s), 0, $n);
        $dup = false;
        $ok = db_update(AFF_FILE, function ($list) use (&$dup, &$newId, $email, $pass, $traffic, $v, $clip) {
            foreach ($list as $a) if (($a['email'] ?? '') === $email) { $dup = true; return $list; }
            $next = AFF_FIRST_ID;
            foreach ($list as $a) $next = max($next, (int) ($a['id'] ?? 0) + 1);
            $newId = $next;
            $list[] = [
                'id' => $next, 'email' => $email, 'passHash' => password_hash($pass, PASSWORD_DEFAULT),
                'name' => $clip($v('name'), 80), 'telegram' => '@' . ltrim($v('telegram'), '@'), 'company' => $clip($v('company'), 80),
                'country' => $clip($v('country'), 60), 'traffic' => $traffic, 'trafficOther' => $clip($v('traffic_other'), 120),
                'volume' => $v('volume'), 'experience' => $v('experience'), 'heardFrom' => $clip($v('heard'), 120),
                'notes' => $clip($v('notes'), 600), 'timezone' => 'America/New_York',   // default; the affiliate can change it in Settings
                'status' => 'pending', 'createdAt' => gmdate('c'), 'signupIp' => aff_ip(),
            ];
            return $list;
        });
        if (!$ok) $err = 'Something went wrong on our side. Please try again in a minute.';
        elseif ($dup) $err = 'An account with this email already exists. Please log in instead.';
        else $done = true;
    }
}

aff_head('Sign up');
if ($done): ?>
<div class="card">
  <div class="done-ic"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="5 12.5 10 17.5 19 7.5"/></svg></div>
  <h1 style="text-align:center">Thanks for signing up!</h1>
  <p class="sub" style="text-align:center;margin-bottom:16px">Your account is <b>under review</b>. Our team checks every application by hand, usually within 24 hours. You can log in as soon as it is approved.</p>
  <div class="msg info">To speed things up, message us on Telegram <a href="https://t.me/<?= aff_esc(AFF_TELEGRAM) ?>" target="_blank" rel="noopener">@<?= aff_esc(AFF_TELEGRAM) ?></a> with your account email.</div>
  <?php $tgLink = null; if ($newId) { try { require_once __DIR__ . '/../includes/telegram.php'; $tgLink = tg_connect_link($newId); } catch (Throwable $e) {} } ?>
  <?php if ($tgLink): ?><a class="btn" href="<?= aff_esc($tgLink) ?>" target="_blank" rel="noopener" style="text-align:center;text-decoration:none;margin-bottom:10px">Get notified on Telegram</a><?php endif; ?>
  <a class="btn<?= $tgLink ? ' ghost' : '' ?>" href="/login" style="text-align:center;text-decoration:none">Go to login</a>
</div>
<?php else:
$o = fn($list, $sel) => implode('', array_map(fn($x) => '<option' . ($x === $sel ? ' selected' : '') . '>' . aff_esc($x) . '</option>', $list));
$checked = (array) ($_POST['traffic'] ?? []);
?>
<div class="card wide">
  <h1>Join TopNotchAds</h1>
  <p class="sub">Premium CPA offers, flexible payouts. Tell us a little about your traffic. Fields with <span class="rq">*</span> are required.</p>
  <?php if ($err): ?><div class="msg err"><?= aff_esc($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="on" data-once>
    <?= aff_csrf_field() ?>
    <div class="hp"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="row">
      <label>Full name<span class="rq">*</span><input name="name" required maxlength="80" value="<?= aff_esc($v('name')) ?>" autocomplete="name"></label>
      <label>Email<span class="rq">*</span><input name="email" type="email" required maxlength="120" value="<?= aff_esc($v('email')) ?>" autocomplete="email"></label>
    </div>
    <div class="row">
      <label class="pw">Password<span class="rq">*</span><input name="password" type="password" required minlength="8" autocomplete="new-password"><button type="button" aria-label="Show password" title="Show password"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></label>
      <label class="pw">Confirm password<span class="rq">*</span><input name="password2" type="password" required minlength="8" autocomplete="new-password"><button type="button" aria-label="Show password" title="Show password"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></label>
    </div>
    <div class="row">
      <label>Telegram username<span class="rq">*</span><input name="telegram" required placeholder="@yourname" maxlength="41" value="<?= aff_esc($v('telegram')) ?>"></label>
      <label>Company <span class="o">(optional)</span><input name="company" maxlength="80" value="<?= aff_esc($v('company')) ?>" autocomplete="organization"></label>
    </div>
    <label>Country<span class="rq">*</span><select name="country" required data-search autocomplete="country-name"><option value="">Choose…</option><optgroup label="Popular"><?= $o(AFF_COUNTRIES_TOP, $v('country')) ?></optgroup><optgroup label="All countries"><?= $o(array_slice(AFF_COUNTRIES, count(AFF_COUNTRIES_TOP)), $v('country')) ?></optgroup></select></label>
    <label>Traffic sources<span class="rq">*</span>
      <div class="chips"><?php foreach (AFF_TRAFFIC as $t): ?><label><input type="checkbox" name="traffic[]" value="<?= aff_esc($t) ?>"<?= in_array($t, $checked, true) ? ' checked' : '' ?>><?= aff_esc($t) ?></label><?php endforeach; ?></div>
    </label>
    <label>Other traffic details <span class="o">(optional)</span><input name="traffic_other" maxlength="120" value="<?= aff_esc($v('traffic_other')) ?>" placeholder="e.g. Advantage+ campaigns, own Facebook pages"></label>
    <div class="row">
      <label>Monthly ad spend<span class="rq">*</span><select name="volume" required><option value="">Choose…</option><?= $o(AFF_VOLUMES, $v('volume')) ?></select></label>
      <label>Experience<span class="rq">*</span><select name="experience" required><option value="">Choose…</option><?= $o(AFF_EXPERIENCE, $v('experience')) ?></select></label>
    </div>
    <label>How did you hear about us? <span class="o">(optional)</span><input name="heard" maxlength="120" value="<?= aff_esc($v('heard')) ?>"></label>
    <label>Anything else? <span class="o">(optional)</span><textarea name="notes" rows="3" maxlength="600" placeholder="Verticals you run, GEOs, past networks…"><?= aff_esc($v('notes')) ?></textarea></label>
    <label class="chips" style="font-weight:500"><label style="border:0;padding:0"><input type="checkbox" name="terms" value="1" required> <span class="rq">*</span> I agree to run only compliant traffic and to the TopNotchAds payout terms.</label></label>
    <button class="btn" type="submit">Create account</button>
  </form>
  <p class="alt">Already have an account? <a href="/login">Log in</a></p>
</div>
<?php endif;
aff_foot();
