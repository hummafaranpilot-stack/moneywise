<?php
/** topnotchads.com — the public home page (company profile). Login moved to /login. */
require_once __DIR__ . '/_lib.php';
$in = aff_current() ? true : false;
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$tg = AFF_TELEGRAM; $mail = AFF_CONTACT; $yr = date('Y');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TopNotchAds · US CPA network for performance affiliates</title>
<meta name="description" content="TopNotchAds is a CPA affiliate network for US health and wellness offers. Flexible weekly or monthly payouts, real-time postbacks and direct support on Telegram.">
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg?v=3"><link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png?v=3"><link rel="apple-touch-icon" href="/images/brand/icon-180.png">
<meta property="og:title" content="TopNotchAds · US CPA network"><meta property="og:description" content="US health and wellness CPA offers, flexible payouts, real-time postbacks."><meta property="og:image" content="https://topnotchads.com/images/brand/icon-512.png">
<style>
  :root{--blue:#0054DE;--navy:#0B1533;--ink:#1e293b;--muted:#64748b;--line:#e5e9f2;--bg:#f5f7fb}
  *{box-sizing:border-box} body{margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:#fff;line-height:1.6}
  a{color:var(--blue);text-decoration:none} .w{max-width:1120px;margin:0 auto;padding:0 24px}
  .btn{display:inline-flex;align-items:center;gap:8px;background:var(--blue);color:#fff;border:1px solid var(--blue);border-radius:4px;padding:11px 20px;font-weight:600;font-size:15px}
  .btn:hover{filter:brightness(1.08)} .btn.gh{background:#fff;color:var(--navy);border-color:var(--line)} .btn.gh:hover{border-color:#cbd5e1;filter:none}
  header{position:sticky;top:0;background:rgba(255,255,255,.95);backdrop-filter:blur(6px);border-bottom:1px solid var(--line);z-index:10}
  header .w{display:flex;align-items:center;gap:20px;height:80px} header img{height:52px;display:block} header nav{margin-left:auto;display:flex;align-items:center;gap:22px;font-size:14.5px}
  header nav a.l{color:var(--ink)} header nav a.l:hover{color:var(--blue)} header .btn{padding:8px 16px;font-size:14px}
  .hero{padding:90px 0 80px;background:var(--bg);border-bottom:1px solid var(--line)}
  .hero .tag{display:inline-block;font-size:12.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--blue);background:#e8f0fe;border-radius:4px;padding:5px 10px}
  .hero h1{font-size:52px;line-height:1.1;letter-spacing:-.03em;color:var(--navy);margin:18px 0 18px;max-width:760px} .hero h1 span{color:var(--blue)}
  .hero p{font-size:19px;color:var(--muted);max-width:640px;margin:0 0 30px} .hero .cta{display:flex;gap:12px;flex-wrap:wrap}
  .hero{text-align:center} .hero h1,.hero p{margin-left:auto;margin-right:auto} .hero .cta,.hero .facts{justify-content:center}
  .facts{display:flex;gap:36px;flex-wrap:wrap;margin-top:46px} .facts div{font-size:13.5px;color:var(--muted)} .facts b{display:block;font-size:22px;color:var(--navy);letter-spacing:-.02em}
  section{padding:84px 0} section h2{font-size:34px;letter-spacing:-.02em;color:var(--navy);margin:0 0 10px} section .sub{color:var(--muted);font-size:17px;margin:0 0 40px;max-width:620px}
  .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
  .card{border:1px solid var(--line);border-radius:8px;padding:24px;background:#fff} .card .ic{width:42px;height:42px;border-radius:6px;background:#e8f0fe;color:var(--blue);display:grid;place-items:center;margin-bottom:16px}
  .card .ic svg{width:22px;height:22px} .card h3{margin:0 0 6px;font-size:17px;color:var(--navy)} .card p{margin:0;color:var(--muted);font-size:14.5px}
  .how{background:var(--bg);border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
  .steps{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:s} .step{position:relative;padding:24px;border-radius:8px;background:#fff;border:1px solid var(--line)}
  .step::before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:34px;height:34px;border-radius:4px;background:var(--blue);color:#fff;font-weight:700;margin-bottom:14px}
  .step h3{margin:0 0 6px;font-size:16.5px;color:var(--navy)} .step p{margin:0;color:var(--muted);font-size:14.5px}
  .band{background:var(--navy);color:#fff;border-radius:8px;padding:48px;display:flex;align-items:center;justify-content:space-between;gap:30px;flex-wrap:wrap}
  .band h2{color:#fff;margin:0 0 6px} .band p{margin:0;color:#cbd5e1;font-size:16.5px} .band .btn.gh{background:transparent;color:#fff;border-color:#334155}
  .contact{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;max-width:760px} .contact .card{display:flex;gap:16px;align-items:center} .contact .card .ic{margin:0;flex:none} .contact b{display:block;color:var(--navy)}
  footer{border-top:1px solid var(--line);padding:28px 0;color:var(--muted);font-size:13.5px} footer .w{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap} footer img{height:34px}
  @media(max-width:900px){.grid,.steps{grid-template-columns:repeat(2,1fr)}.hero h1{font-size:40px}}
  @media(max-width:560px){.grid,.steps,.contact{grid-template-columns:1fr}.hero{padding:60px 0}.hero h1{font-size:32px}.hero p{font-size:17px}header nav a.l{display:none}section{padding:60px 0}.band{padding:30px}}
</style></head><body>
<header><div class="w"><a href="/"><img src="/images/brand/logo-900.png" alt="TopNotchAds"></a>
  <nav><a class="l" href="#why">Why us</a><a class="l" href="#how">How it works</a><a class="l" href="#contact">Contact</a>
  <?php if ($in): ?><a class="btn" href="/panel">Open dashboard</a><?php else: ?><a class="l" href="/login">Log in</a><a class="btn" href="/signup">Sign up</a><?php endif; ?></nav></div></header>

<div class="hero"><div class="w">
  <span class="tag">CPA affiliate network</span>
  <h1>US health and wellness offers for <span>performance affiliates</span></h1>
  <p>TopNotchAds connects media buyers with proven US offers. Get approved, build your tracking link and get paid on terms that fit your business.</p>
  <div class="cta"><a class="btn" href="/signup">Become an affiliate</a><a class="btn gh" href="https://t.me/<?= aff_esc($tg) ?>" target="_blank" rel="noopener">Talk to us on Telegram</a></div>
  <div class="facts"><div><b>Weekly or monthly</b>payout terms</div><div><b>Wire or USDT</b>payment methods</div><div><b>Real time</b>postbacks and stats</div><div><b>US traffic</b>focused offers</div></div>
</div></div>

<section id="why"><div class="w">
  <h2>Why affiliates run with us</h2><p class="sub">Everything you need to scale, without the back and forth.</p>
  <div class="grid">
    <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="13" rx="2"/><path d="M2 10h20M6 15h4"/></svg></div><h3>Flexible payouts</h3><p>Weekly or monthly terms, set per offer. Paid by Wire or USDT.</p></div>
    <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h12M12 6l6 6-6 6"/><path d="M20 5v14"/></svg></div><h3>Real time postbacks</h3><p>Every sale is sent straight to your tracker with your click id and sub ids.</p></div>
    <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg></div><h3>Clear reporting</h3><p>Clicks, conversions, earnings and every click's details in your own dashboard.</p></div>
    <div class="card"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 4L3 11l6 2 2 6 3-4 5 4z"/></svg></div><h3>Direct support</h3><p>Your own Telegram group with our team for approvals, caps and payouts.</p></div>
  </div>
</div></section>

<section id="how" class="how"><div class="w">
  <h2>How it works</h2><p class="sub">From signup to your first payout in four steps.</p>
  <div class="steps">
    <div class="step"><h3>Sign up</h3><p>Tell us about your traffic. Our team reviews every account.</p></div>
    <div class="step"><h3>Get approved</h3><p>Pick offers in your dashboard and request access.</p></div>
    <div class="step"><h3>Build your link</h3><p>Add your click id macro, choose a landing page and start sending traffic.</p></div>
    <div class="step"><h3>Get paid</h3><p>Track every sale live and get paid on your terms.</p></div>
  </div>
</div></section>

<section id="contact"><div class="w">
  <div class="band"><div><h2>Ready to run US offers?</h2><p>Create your account today and our team will review it.</p></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn" href="/signup">Sign up now</a><a class="btn gh" href="/login">Log in</a></div></div>
  <h2 style="margin-top:70px">Contact us</h2><p class="sub">Questions about offers, caps or payouts? Reach out any time.</p>
  <div class="contact">
    <a class="card" href="mailto:<?= aff_esc($mail) ?>"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></div><div><b>Email</b><?= aff_esc($mail) ?></div></a>
    <a class="card" href="https://t.me/<?= aff_esc($tg) ?>" target="_blank" rel="noopener"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 4L3 11l6 2 2 6 3-4 5 4z"/></svg></div><div><b>Telegram</b>@<?= aff_esc($tg) ?></div></a>
  </div>
</div></section>

<footer><div class="w"><img src="/images/brand/logo-900.png" alt="TopNotchAds"><span>© <?= $yr ?> TopNotchAds. All rights reserved.</span></div></footer>
</body></html>
