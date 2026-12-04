<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_login();
no_cache_headers();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MoneyWise — CRM</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --side-bg: #1e293b; --side-active: #263449; --side-text: #cbd5e1; --side-muted: #94a3b8; --side-head: #e2e8f0;
    --bg: #f1f5f9; --card: #ffffff; --line: #e8edf3; --text: #1e293b; --muted: #64748b;
    --blue: #3b82f6; --blue-soft: #eff6ff; --teal: #2dc6a8; --amber: #f59e0b; --red: #dc2626;
    --green-soft: #dcfce7; --green-ink: #15803d; --amber-soft: #fef3c7; --amber-ink: #b45309; --red-soft: #fee2e2;
    --side-w: 228px;
  }
  body.dark {
    --bg: #0f172a; --card: #1e293b; --line: #2b3a52; --text: #e2e8f0; --muted: #94a3b8;
    --blue-soft: #1e3a5f; --green-soft: #14532d; --green-ink: #86efac; --amber-soft: #422006; --amber-ink: #fcd34d; --red-soft: #450a0a;
    --side-bg: #111827; --side-active: #1f2937;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; }
  body { font-size: 13px; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: var(--bg); color: var(--text); }
  svg.i { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; flex: none; }

  /* ---------- Sidebar ---------- */
  .side { position: fixed; inset: 0 auto 0 0; width: var(--side-w); background: var(--side-bg); color: var(--side-text); display: flex; flex-direction: column; z-index: 40; transition: transform .2s; }
  .brand { display: flex; align-items: center; gap: 10px; padding: 18px 20px; }
  .brand-logo { width: 30px; height: 30px; border-radius: 8px; background: var(--blue); display: grid; place-items: center; color: #fff; font-weight: 800; font-size: 14px; }
  .brand-name { font-size: 15px; font-weight: 600; color: #fff; }
  .side-scroll { flex: 1; overflow-y: auto; padding-bottom: 12px; }
  .side-head { font-size: 10.5px; font-weight: 600; letter-spacing: .12em; color: var(--side-muted); padding: 16px 20px 6px; }
  .nav-item { display: flex; align-items: center; gap: 11px; padding: 8px 20px; color: var(--side-text); text-decoration: none; font-size: 13.5px; cursor: pointer; border: none; background: none; width: 100%; text-align: left; font-family: inherit; }
  .nav-item:hover { color: #fff; }
  .nav-item.parent { background: var(--side-active); color: #fff; border-left: 2px solid var(--blue); padding-left: 18px; }
  .nav-item .chev { margin-left: auto; width: 13px; height: 13px; transition: transform .2s; }
  .nav-item.parent.closed .chev { transform: rotate(-90deg); }
  .sub { padding: 4px 0 6px; }
  .sub.closed { display: none; }
  .sub a { display: block; position: relative; padding: 6px 20px 6px 47px; color: var(--side-muted); text-decoration: none; font-size: 13px; }
  .sub a:hover { color: #fff; }
  .sub a.on { color: var(--blue); }
  .sub a.on::before { content: ''; position: absolute; left: 27px; top: 7px; bottom: 7px; width: 2px; border-radius: 2px; background: var(--blue); }
  .side-user { display: flex; align-items: center; gap: 10px; padding: 12px 18px; border-top: 1px solid rgba(255,255,255,.07); }
  .side-user .who { flex: 1; min-width: 0; }
  .side-user .who b { display: block; color: #fff; font-weight: 500; font-size: 13px; }
  .side-user .who span { font-size: 11px; color: var(--side-muted); }
  .side-user a { color: var(--side-muted); }
  .side-user a:hover { color: #fff; }
  .avatar { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; color: #fff; font-weight: 600; font-size: 11px; flex: none; }

  /* ---------- Main ---------- */
  .main { margin-left: var(--side-w); min-height: 100vh; transition: margin .2s; }
  body.side-closed .side { transform: translateX(-100%); }
  body.side-closed .main { margin-left: 0; }
  .topbar { display: flex; align-items: center; gap: 10px; padding: 12px 24px; }
  .icon-btn { background: none; border: none; color: var(--muted); cursor: pointer; padding: 6px; border-radius: 8px; display: grid; place-items: center; position: relative; }
  .icon-btn:hover { color: var(--text); background: rgba(100,116,139,.1); }
  .icon-btn svg.i { width: 18px; height: 18px; }
  .kbd { font-size: 10px; color: var(--muted); border: 1px solid var(--line); background: var(--card); border-radius: 6px; padding: 3px 7px; }
  .topbar .grow { flex: 1; }
  .badge-dot { position: absolute; top: -3px; right: -3px; background: #10b981; color: #fff; font-size: 9px; font-weight: 700; border-radius: 999px; min-width: 15px; height: 15px; display: grid; place-items: center; border: 2px solid var(--bg); }
  .content { padding: 0 24px 28px; }
  .page-title { font-size: 17px; font-weight: 600; margin: 4px 0 4px; }
  .crumbs { color: var(--muted); font-size: 12.5px; margin-bottom: 18px; }
  .crumbs a { color: var(--muted); text-decoration: none; }
  .crumbs a:hover { color: var(--blue); }

  .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
  .grid-2 { display: grid; grid-template-columns: 1fr 2fr; gap: 18px; margin-top: 18px; }
  @media (max-width: 1200px) { .grid-3 { grid-template-columns: 1fr 1fr; } .grid-2 { grid-template-columns: 1fr; } }
  @media (max-width: 760px) { .grid-3 { grid-template-columns: 1fr; } }

  .card { background: var(--card); border-radius: 10px; border: 1px solid var(--line); min-width: 0; }
  .card-head { display: flex; align-items: center; gap: 8px; padding: 12px 18px; border-bottom: 1px solid var(--line); font-weight: 600; font-size: 13.5px; min-height: 48px; }
  .card-head .grow { flex: 1; }
  .card-body { padding: 16px 18px; }
  .seg { display: inline-flex; gap: 6px; }
  .seg button { border: 1px solid var(--line); background: var(--card); color: var(--muted); border-radius: 5px; padding: 2px 8px; font: 500 11.5px Inter, sans-serif; cursor: pointer; }
  .seg button.on { background: var(--blue); border-color: var(--blue); color: #fff; }
  .big-num { font-size: 26px; font-weight: 600; letter-spacing: -.02em; }
  .sub-txt { color: var(--muted); font-size: 12px; margin-top: 2px; }
  .spark { width: 100%; height: 70px; margin-top: 12px; }

  .rating { text-align: center; padding: 22px 16px; }
  .rating .score { display: inline-flex; align-items: center; gap: 8px; font-size: 36px; font-weight: 700; }
  .rating .score svg { width: 32px; height: 32px; }
  .stars { display: flex; justify-content: center; gap: 4px; margin: 6px 0 12px; }
  .stars svg { width: 17px; height: 17px; }
  .pill-up { display: inline-flex; align-items: center; gap: 6px; background: var(--teal); color: #fff; border-radius: 4px; padding: 3px 10px; font-size: 11.5px; font-weight: 500; }

  .bars { padding: 18px 18px 14px; }
  .bar-row { display: grid; grid-template-columns: 46px 1fr; align-items: center; gap: 10px; height: 30px; font-size: 11.5px; color: var(--muted); }
  .bar-row span { text-align: right; }
  .bar-track { position: relative; height: 100%; border-left: 1px solid var(--line); display: flex; align-items: center; }
  .bar { height: 10px; background: var(--teal); border-radius: 3px; }
  .axis { display: grid; grid-template-columns: 46px 1fr; gap: 10px; font-size: 10.5px; color: var(--muted); margin-top: 4px; }
  .axis div { display: flex; justify-content: space-between; border-top: 1px solid var(--line); padding-top: 6px; }

  .donut-wrap { display: flex; flex-direction: column; align-items: center; padding: 18px 16px 16px; }
  .donut-wrap svg { width: 190px; max-width: 100%; height: auto; }
  .legend { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; margin-top: 12px; font-size: 12px; color: var(--muted); }
  .legend i { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; vertical-align: 1px; }

  .tools { display: flex; gap: 8px; align-items: center; margin-bottom: 12px; flex-wrap: wrap; }
  .search { flex: 1; min-width: 180px; max-width: 320px; display: flex; align-items: center; gap: 8px; border: 1px solid var(--line); border-radius: 6px; padding: 0 10px; height: 32px; background: var(--card); color: var(--muted); }
  .search input { border: none; outline: none; background: transparent; flex: 1; font: 400 12.5px Inter, sans-serif; color: var(--text); }
  .tool-btn { display: inline-flex; align-items: center; gap: 6px; border: 1px dashed #cbd5e1; background: var(--bg); color: var(--text); border-radius: 6px; padding: 0 10px; height: 30px; font: 500 12px Inter, sans-serif; cursor: pointer; }
  .tool-btn.solid { border-style: solid; background: var(--card); margin-left: auto; }
  table { width: 100%; border-collapse: collapse; }
  th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--line); font-size: 12.5px; }
  th { font-weight: 600; white-space: nowrap; color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .05em; }
  th .sort { color: #cbd5e1; margin-left: 4px; font-size: 13px; }
  td.user { display: flex; align-items: center; gap: 10px; font-weight: 500; }
  td.email { color: var(--muted); }
  .status { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
  .st-approved { background: var(--green-soft); color: var(--green-ink); }
  .st-pending { background: var(--amber-soft); color: var(--amber-ink); }
  .st-rejected { background: var(--red-soft); color: var(--red); }
  .act { display: inline-flex; align-items: center; gap: 4px; border: none; border-radius: 5px; padding: 3px 8px; font: 500 11.5px Inter, sans-serif; cursor: pointer; }
  .act.ok { background: var(--blue-soft); color: var(--blue); margin-right: 4px; }
  .act.no { background: var(--red-soft); color: var(--red); }
  .act svg.i { width: 12px; height: 12px; }
  .table-wrap { overflow-x: auto; }

  .scrim { display: none; }
  @media (max-width: 1000px) {
    .main { margin-left: 0; }
    body:not(.side-open) .side { transform: translateX(-100%); }
    body.side-open .scrim { display: block; position: fixed; inset: 0; background: rgba(15,23,42,.45); z-index: 30; }
    .topbar, .content { padding-left: 16px; padding-right: 16px; }
    .card-head, .card-body, .bars { padding-left: 14px; padding-right: 14px; }
  }
</style>
</head>
<body>

<aside class="side">
  <div class="brand"><div class="brand-logo">M</div><div class="brand-name">MoneyWise</div></div>
  <div class="side-scroll">
    <div class="side-head">CAMPAIGNS</div>
    <a class="nav-item" href="/offers.php"><svg class="i" viewBox="0 0 24 24"><path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>Offers</a>
    <a class="nav-item" href="/networks.php"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><line x1="12" y1="7.5" x2="6.2" y2="16.8"/><line x1="12" y1="7.5" x2="17.8" y2="16.8"/><line x1="7.5" y1="19" x2="16.5" y2="19"/></svg>Networks</a>
    <a class="nav-item" href="#prelanders"><svg class="i" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="12" y2="16"/></svg>Pre-landers</a>
    <a class="nav-item" href="#link-builder"><svg class="i" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg>Link Builder</a>

    <div class="side-head">TRACKING</div>
    <a class="nav-item" href="/stats.php"><svg class="i" viewBox="0 0 24 24"><path d="M9 9l11 4-5 2-2 5z"/><path d="M5 3v3M3 5h3M8 4l1 2M4 8l2 1"/></svg>Clicks</a>
    <a class="nav-item" href="/postbacks.php"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/></svg>Conversions</a>
    <a class="nav-item" href="#postback-urls"><svg class="i" viewBox="0 0 24 24"><path d="M4 12h12"/><polyline points="12 8 16 12 12 16"/><path d="M20 5v14"/></svg>Postback URLs</a>
    <a class="nav-item" href="#domains"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="3" y1="12" x2="21" y2="12"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18"/></svg>Domains</a>

    <div class="side-head">ACCOUNTS</div>
    <a class="nav-item" href="#identities"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Identities</a>
    <a class="nav-item" href="#fb-pages"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M15 8h-2a2 2 0 0 0-2 2v11"/><line x1="9" y1="13" x2="15" y2="13"/></svg>FB Pages / Ad Accounts</a>

    <div class="side-head">TOOLS</div>
    <a class="nav-item" href="#settings"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>Settings</a>
  </div>
  <div class="side-user">
    <div class="avatar" style="background:var(--blue)">SA</div>
    <div class="who"><b>Sadaqat A.</b><span>Admin</span></div>
    <a href="/logout.php" title="Log out"><svg class="i" viewBox="0 0 24 24"><path d="M10 4H5v16h5"/><polyline points="15 8 19 12 15 16"/><line x1="19" y1="12" x2="9" y2="12"/></svg></a>
  </div>
</aside>
<div class="scrim" onclick="document.body.classList.remove('side-open')"></div>

<div class="main">
  <div class="topbar">
    <button class="icon-btn" onclick="toggleSide()" title="Menu"><svg class="i" viewBox="0 0 24 24"><line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><line x1="4" y1="6" x2="4.01" y2="6"/><line x1="4" y1="12" x2="4.01" y2="12"/><line x1="4" y1="18" x2="4.01" y2="18"/></svg></button>
    <button class="icon-btn" title="Search" onclick="document.getElementById('user-search').focus()"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg></button>
    <span class="kbd">⌘K</span>
    <div class="grow"></div>
    <button class="icon-btn" onclick="toggleDark()" title="Dark mode"><svg class="i" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></button>
    <button class="icon-btn" title="Theme"><svg class="i" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.6 0-1.1-.9-1.4-.9-2.4 0-1 .8-1.5 1.8-1.5H17a4 4 0 0 0 4-4c0-4.7-4-8.5-9-8.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="14.5" cy="7" r="1"/></svg></button>
    <button class="icon-btn" title="Notifications"><svg class="i" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4z"/><path d="M10 21h4"/></svg><span class="badge-dot">2</span></button>
    <div class="avatar" style="background:var(--blue)">SA</div>
  </div>

  <div class="content">
    <div class="page-title">CRM</div>
    <div class="crumbs"><a href="/crm">Home</a> / <a href="/crm">Dashboard</a> / CRM</div>

    <div class="grid-3">
      <div class="card">
        <div class="card-head"><span class="grow">Transactions</span>
          <div class="seg" id="tx-seg"><button data-d="7">7d</button><button data-d="30" class="on">30d</button><button data-d="90">90d</button></div>
        </div>
        <div class="card-body">
          <div class="big-num" id="tx-total">$208,187</div>
          <div class="sub-txt">Total this period</div>
          <svg class="spark" viewBox="0 0 460 110" preserveAspectRatio="none"><path id="tx-line" fill="none" stroke="#3b82f6" stroke-width="2.2"/></svg>
        </div>
      </div>

      <div class="card">
        <div class="card-head">Project Rating</div>
        <div class="rating">
          <div class="score"><svg viewBox="0 0 24 24"><polygon fill="#f59e0b" points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26"/></svg>4.3</div>
          <div class="stars" id="stars"></div>
          <span class="pill-up"><svg class="i" viewBox="0 0 24 24" style="width:12px;height:12px"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="6 11 12 5 18 11"/></svg>+0.4 this month</span>
        </div>
      </div>

      <div class="card">
        <div class="card-head">News Statistics</div>
        <div class="bars">
          <div class="bar-row"><span>Sport</span><div class="bar-track"><div class="bar" style="width:88%"></div></div></div>
          <div class="bar-row"><span>Music</span><div class="bar-track"><div class="bar" style="width:22%"></div></div></div>
          <div class="bar-row"><span>Travel</span><div class="bar-track"><div class="bar" style="width:50%"></div></div></div>
          <div class="bar-row"><span>News</span><div class="bar-track"><div class="bar" style="width:7%"></div></div></div>
          <div class="axis"><span></span><div><span>0</span><span>10</span><span>20</span><span>30</span><span>40</span><span>50</span><span>60</span></div></div>
        </div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head"><svg class="i" viewBox="0 0 24 24" style="color:var(--blue)"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>Phone Calls</div>
        <div class="donut-wrap">
          <svg viewBox="0 0 320 320" id="donut"></svg>
          <div class="legend"><span><i style="background:#3b82f6"></i>Answered</span><span><i style="background:#e5820b"></i>Missed</span><span><i style="background:#dc2626"></i>Voicemail</span></div>
        </div>
      </div>

      <div class="card">
        <div class="card-head">Recent Users</div>
        <div class="card-body">
          <div class="tools">
            <label class="search"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg><input id="user-search" placeholder="Search users..." oninput="renderUsers()"></label>
            <button class="tool-btn" onclick="cycleStatus()" id="status-btn"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg><span>Status</span></button>
            <button class="tool-btn solid"><svg class="i" viewBox="0 0 24 24"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="7" cy="18" r="2"/></svg>Columns</button>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>User <span class="sort">⇅</span></th><th>Email <span class="sort">⇅</span></th><th>Status <span class="sort">⇅</span></th><th>Actions</th></tr></thead>
              <tbody id="users"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Placeholder data, same as the reference design. Real MoneyWise data goes in tab by tab.
const USERS = [
  { name: 'Alex Smith', email: 'alex.smith@example.com', status: 'approved', color: '#3b82f6' },
  { name: 'John Doe', email: 'john.doe@example.com', status: 'pending', color: '#16a34a' },
  { name: 'Sarah Wilson', email: 'sarah.wilson@example.com', status: 'approved', color: '#e5820b' },
  { name: 'Mike Johnson', email: 'mike.j@example.com', status: 'pending', color: '#0ea5e9' },
  { name: 'Emma Lewis', email: 'emma.lewis@example.com', status: 'pending', color: '#8b5cf6' },
];
const TX = { 7: [48210, [40,52,46,60,55,70,64]], 30: [208187, [30,38,34,26,40,44,38,36,72,84,80,78,74,70,72,68,74,70,66,62]], 90: [612940, [20,28,40,36,52,48,60,58,66,72,64,70,80,76,84,90,86,92]] };
let statusFilter = '';

function esc(s) { return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
function initials(n) { return n.split(' ').map(p => p[0]).join('').slice(0, 2).toUpperCase(); }

function renderUsers() {
  const q = document.getElementById('user-search').value.trim().toLowerCase();
  const rows = USERS.filter(u => (!q || (u.name + ' ' + u.email).toLowerCase().includes(q)) && (!statusFilter || u.status === statusFilter));
  document.getElementById('users').innerHTML = rows.map(u => `
    <tr>
      <td class="user"><span class="avatar" style="background:${u.color}">${esc(initials(u.name))}</span>${esc(u.name)}</td>
      <td class="email">${esc(u.email)}</td>
      <td><span class="status st-${u.status}">${u.status[0].toUpperCase() + u.status.slice(1)}</span></td>
      <td style="white-space:nowrap">
        <button class="act ok" onclick="setStatus('${esc(u.email)}','approved')"><svg class="i" viewBox="0 0 24 24"><polyline points="5 12 10 17 19 7"/></svg>Approve</button>
        <button class="act no" onclick="setStatus('${esc(u.email)}','rejected')"><svg class="i" viewBox="0 0 24 24"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>Reject</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--muted)">No users match.</td></tr>';
}
function setStatus(email, st) { const u = USERS.find(x => x.email === email); if (u) { u.status = st; renderUsers(); } }
function cycleStatus() {
  const order = ['', 'approved', 'pending', 'rejected'];
  statusFilter = order[(order.indexOf(statusFilter) + 1) % order.length];
  document.querySelector('#status-btn span').textContent = statusFilter ? 'Status: ' + statusFilter : 'Status';
  renderUsers();
}

function smoothPath(vals, w, h) {
  const max = Math.max(...vals), min = Math.min(...vals), pad = 10;
  const pts = vals.map((v, i) => [i * (w / (vals.length - 1)), h - pad - ((v - min) / ((max - min) || 1)) * (h - pad * 2)]);
  let d = 'M' + pts[0].join(',');
  for (let i = 1; i < pts.length; i++) {
    const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], mx = (x0 + x1) / 2;
    d += ` C${mx},${y0} ${mx},${y1} ${x1},${y1}`;
  }
  return d;
}
function setTx(days) {
  const [total, vals] = TX[days];
  document.getElementById('tx-total').textContent = '$' + total.toLocaleString('en-US');
  document.getElementById('tx-line').setAttribute('d', smoothPath(vals, 460, 110));
  document.querySelectorAll('#tx-seg button').forEach(b => b.classList.toggle('on', b.dataset.d == days));
}
document.querySelectorAll('#tx-seg button').forEach(b => b.addEventListener('click', () => setTx(b.dataset.d)));

function drawStars() {
  const star = (fill) => `<svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26" fill="${fill ? '#e5900b' : 'none'}" stroke="${fill ? '#e5900b' : '#64748b'}" stroke-width="1.4" stroke-linejoin="round"/></svg>`;
  document.getElementById('stars').innerHTML = [1, 1, 1, 1, 0].map(star).join('');
}

function drawDonut() {
  const parts = [[65, '#3b82f6'], [25, '#e5820b'], [10, '#dc2626']];
  const cx = 160, cy = 160, r = 120, rin = 76;
  let a = -90, out = '';
  const pt = (ang, rad) => [cx + rad * Math.cos(ang * Math.PI / 180), cy + rad * Math.sin(ang * Math.PI / 180)];
  parts.forEach(([pct, col]) => {
    const a2 = a + pct * 3.6, large = pct > 50 ? 1 : 0;
    const [x1, y1] = pt(a, r), [x2, y2] = pt(a2, r), [x3, y3] = pt(a2, rin), [x4, y4] = pt(a, rin);
    out += `<path d="M${x1},${y1} A${r},${r} 0 ${large} 1 ${x2},${y2} L${x3},${y3} A${rin},${rin} 0 ${large} 0 ${x4},${y4} Z" fill="${col}" stroke="#fff" stroke-width="3"/>`;
    const [lx, ly] = pt(a + pct * 1.8, (r + rin) / 2 + (pct > 50 ? 26 : 0));
    out += `<text x="${lx}" y="${ly}" text-anchor="middle" dominant-baseline="middle" fill="#fff" font-size="13" font-weight="700" font-family="Inter, sans-serif">${pct.toFixed(1)}%</text>`;
    a = a2;
  });
  document.getElementById('donut').innerHTML = out;
}

function toggleDash() {
  document.getElementById('dash-toggle').classList.toggle('closed');
  document.getElementById('dash-sub').classList.toggle('closed');
}
function toggleSide() {
  if (window.innerWidth <= 1000) document.body.classList.toggle('side-open');
  else document.body.classList.toggle('side-closed');
}
function toggleDark() {
  document.body.classList.toggle('dark');
  try { localStorage.setItem('mw-crm-dark', document.body.classList.contains('dark') ? '1' : ''); } catch (_) {}
}
try { if (localStorage.getItem('mw-crm-dark')) document.body.classList.add('dark'); } catch (_) {}
document.addEventListener('keydown', e => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); document.getElementById('user-search').focus(); } });

setTx(30); drawStars(); drawDonut(); renderUsers();
</script>
</body>
</html>
