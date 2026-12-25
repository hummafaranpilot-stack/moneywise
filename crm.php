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
<title>TopNotchAds — CRM</title>
<link rel="icon" type="image/svg+xml" href="/images/brand/favicon.svg?v=3"><link rel="icon" type="image/png" sizes="32x32" href="/images/brand/favicon-32.png?v=3">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --side-bg: #ffffff; --side-active: rgba(0,84,222,.08); --side-text: #334155; --side-muted: #64748b; --side-head: #0b1533;
    --bg: #f1f5f9; --card: #ffffff; --line: #e8edf3; --text: #1e293b; --muted: #64748b;
    --blue: #0054de; --blue-soft: #eaf1fd; --teal: #018c96; --brand-grad: #0054de; --amber: #f59e0b; --red: #dc2626;
    --green-soft: #dcfce7; --green-ink: #15803d; --amber-soft: #fef3c7; --amber-ink: #b45309; --red-soft: #fee2e2;
    --side-w: 228px;
  }
  body.dark {
    --bg: #0f172a; --card: #1e293b; --line: #2b3a52; --text: #e2e8f0; --muted: #94a3b8;
    --blue-soft: #1e3a5f; --green-soft: #14532d; --green-ink: #86efac; --amber-soft: #422006; --amber-ink: #fcd34d; --red-soft: #450a0a;
    --side-bg: #111a33; --side-active: rgba(0,84,222,.22); --side-text: #cbd5e1; --side-muted: #94a3b8; --side-head: #e2e8f0;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; }
  body { font-size: 13px; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: var(--bg); color: var(--text); }
  svg.i { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; flex: none; }

  /* ---------- Sidebar ---------- */
  .side { position: fixed; inset: 0 auto 0 0; width: var(--side-w); background: var(--side-bg); border-right: 1px solid var(--line); color: var(--side-text); display: flex; flex-direction: column; z-index: 40; transition: transform .2s; }
  .brand { display: flex; align-items: center; padding: 18px 18px 14px; }
  .brand-logo { width: 100%; max-width: 186px; height: auto; display: block; }
  body.dark .brand { background: #fff; border-radius: 12px; margin: 10px; padding: 10px 12px; }
  .brand-name { font-size: 15px; font-weight: 700; color: #fff; letter-spacing: -.01em; } .brand-name span { background: var(--brand-grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .side-scroll { flex: 1; overflow-y: auto; padding-bottom: 12px; }
  .side-head { font-size: 10.5px; font-weight: 600; letter-spacing: .12em; color: var(--side-muted); padding: 16px 20px 6px; }
  .nav-item { display: flex; align-items: center; gap: 11px; padding: 8px 20px; color: var(--side-text); text-decoration: none; font-size: 13.5px; cursor: pointer; border: none; background: none; width: 100%; text-align: left; font-family: inherit; }
  .nav-item:hover { color: var(--blue); }
  .nav-item.parent { background: var(--side-active); color: var(--side-head); border-left: 2px solid var(--blue); padding-left: 18px; }
  .nav-item .chev { margin-left: auto; width: 13px; height: 13px; transition: transform .2s; }
  .nav-item.parent.closed .chev { transform: rotate(-90deg); }
  .sub { padding: 4px 0 6px; }
  .sub.closed { display: none; }
  .sub a { display: block; position: relative; padding: 6px 20px 6px 47px; color: var(--side-muted); text-decoration: none; font-size: 13px; }
  .sub a:hover { color: var(--blue); }
  .sub a.on { color: var(--blue); }
  .sub a.on::before { content: ''; position: absolute; left: 27px; top: 7px; bottom: 7px; width: 2px; border-radius: 2px; background: var(--blue); }
  .side-user { display: flex; align-items: center; gap: 10px; padding: 12px 18px; border-top: 1px solid var(--line); }
  .side-user .who { flex: 1; min-width: 0; }
  .side-user .who b { display: block; color: var(--side-head); font-weight: 500; font-size: 13px; }
  .side-user .who span { font-size: 11px; color: var(--side-muted); }
  .side-user a { color: var(--side-muted); }
  .side-user a:hover { color: #dc2626; }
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
  .nt-wrap { position: relative; }
  #nt-btn.on { background: var(--card); color: var(--text); }
  .badge-dot.bad { background: #ef4444; }
  .nt-panel { display: none; position: absolute; right: -8px; top: calc(100% + 10px); width: 360px; max-width: calc(100vw - 24px); background: var(--card); border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 16px 40px rgba(15,23,42,.18); z-index: 60; overflow: hidden; }
  .nt-panel.open { display: block; animation: lbIn .15s ease; }
  .nt-head { display: flex; align-items: baseline; justify-content: space-between; padding: 12px 14px; border-bottom: 1px solid var(--line); }
  .nt-head b { font-size: 13.5px; } .nt-head span { font-size: 11.5px; color: var(--muted); }
  .nt-list { max-height: 420px; overflow: auto; padding: 8px; }
  .nt-list .db-al:last-child { margin-bottom: 0; }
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
  .st-bot { background: #eef2f7; color: #475569; } body.dark .st-bot { background: #1e293b; color: #94a3b8; }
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

  .nav-item.on { background: var(--side-active); color: var(--blue); font-weight: 600; box-shadow: inset 3px 0 0 var(--blue); }
  .proj { font-size: 10px; font-weight: 600; color: var(--blue); background: var(--blue-soft); border-radius: 999px; padding: 2px 8px; vertical-align: 3px; margin-left: 6px; letter-spacing: .03em; }
  .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 14px; }
  .kpi { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 10px 14px; }
  .kpi span { display: block; font-size: 11px; color: var(--muted); }
  .kpi b { font-size: 19px; font-weight: 600; }
  .kpi b.ok { color: #16a34a; } .kpi b.warn { color: #d97706; } .kpi b.bad { color: var(--red); } .kpi b.info { color: var(--blue); }
  .tools .grow { flex: 1; }
  a.pbtn, a.pbtn:hover { text-decoration: none; }
  .pbtn { display: inline-flex; align-items: center; gap: 6px; border: none; background: var(--brand-grad); color: #fff; border-radius: 4px; padding: 0 12px; height: 30px; font: 600 12px Inter, sans-serif; cursor: pointer; }
  .mini { display: inline-flex; align-items: center; gap: 4px; border: 1px solid var(--line); background: var(--card); color: var(--muted); border-radius: 5px; padding: 3px 7px; font: 500 11px Inter, sans-serif; cursor: pointer; }
  .mini svg.i { width: 12px; height: 12px; }
  .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; }
  .ocard { background: var(--card); border: 1px solid var(--line); border-top: 3px solid; border-radius: 10px; padding: 12px 14px; }
  .ocard-top { display: flex; justify-content: space-between; align-items: center; margin: 0 0 8px; }
  .ribbon { color: #fff; font-size: 9.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; padding: 2px 8px; border-radius: 3px; }
  .pl { font-size: 11px; color: var(--muted); display: inline-flex; align-items: center; gap: 5px; }
  .ndot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; margin-right: 6px; }
  .ocard-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
  .ocard-head b { font-size: 13.5px; }
  .po { background: #16a34a; color: #fff; font-size: 11px; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
  .ocard-meta { font-size: 11px; color: var(--muted); margin: 6px 0 10px; }
  .ocard-link { display: flex; align-items: center; gap: 6px; background: var(--bg); border-radius: 6px; padding: 6px 8px; font: 500 11px ui-monospace, Menlo, monospace; }
  .ocard-link span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pm { display: inline-block; margin-top: 3px; font-size: 10px; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 999px; padding: 0 7px; }
  .muted { color: var(--muted); }
  .st-info { background: var(--blue-soft); color: var(--blue); }
  .mono { font: 500 11px ui-monospace, Menlo, monospace; color: var(--muted); }
  .split { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; align-items: start; }
  @media (max-width: 900px) { .split { grid-template-columns: 1fr; } }
  .form { display: flex; flex-direction: column; gap: 12px; }
  .form label { display: flex; flex-direction: column; gap: 5px; font-size: 11.5px; font-weight: 600; color: var(--muted); }
  .form label.row { flex-direction: row; align-items: center; gap: 8px; font-weight: 500; color: var(--text); }
  .form input:not([type=checkbox]), .form select { height: 32px; border: 1px solid var(--line); border-radius: 6px; padding: 0 10px; background: var(--card); color: var(--text); font: 400 12.5px Inter, sans-serif; }
  .form .pbtn { align-self: flex-start; }
  .maprow { display: grid; grid-template-columns: 110px 1fr; gap: 8px; align-items: center; font: 500 12px ui-monospace, Menlo, monospace; color: var(--text); }
  .url { font: 500 12px ui-monospace, Menlo, monospace; background: var(--bg); border: 1px solid var(--line); border-radius: 8px; padding: 10px 12px; word-break: break-all; line-height: 1.55; }
  .btnrow { display: flex; gap: 8px; align-items: center; margin-top: 10px; flex-wrap: wrap; }
  .hint { font-size: 11.5px; color: var(--muted); margin-top: 10px; }
  .stack { display: flex; flex-direction: column; gap: 12px; }
  .pb, .dcard { padding: 12px 14px; }
  .pb-head { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 13.5px; }
  .pb-head .status { margin-left: auto; }
  .drow { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; padding: 5px 0; border-top: 1px solid var(--line); }
  .tags { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }
  .tag { font-size: 11px; background: var(--bg); border: 1px solid var(--line); border-radius: 999px; padding: 1px 8px; }
  .seg.big { margin-bottom: 12px; }
  .seg.big button { padding: 4px 10px; font-size: 12px; }

  #nw-state button { padding: 0 12px; height: 32px; font-size: 12px; }
  /* Networks toolbar: roomier, softer text */
  .nw-tools { gap: 14px; margin-bottom: 16px; }
  .nw-tools .search { color: #b6c0cd; border-color: #edf1f5; }
  .nw-tools .search input { font-size: 12px; color: var(--muted); }
  .nw-tools .search input::placeholder { color: #b6c0cd; }
  .nw-tools #nw-state { gap: 8px; }
  .nw-tools #nw-state button { padding: 0 16px; font-weight: 500; color: #94a3b8; border-color: #edf1f5; }
  .nw-tools #nw-state button.on { color: #fff; border-color: var(--blue); }
  .nw-tools .fsel { padding: 0 12px; font-weight: 400; color: var(--muted); border-color: #edf1f5; min-width: 150px; }
  .fsel { height: 32px; border: 1px solid var(--line); border-radius: 6px; padding: 0 8px; background: var(--card); color: var(--text); font: 500 12px Inter, sans-serif; }
  .nw-table td { vertical-align: middle; }
  .nw-table tr.dim td:not(.keep) { opacity: .5; }
  .nw-table td.notes { white-space: normal; min-width: 160px; max-width: 240px; color: var(--muted); font-size: 12px; }
  .nw-table td.acts { white-space: nowrap; }
  .nw-table td.acts .mini { margin-left: 4px; }
  .mini.del:hover { color: var(--red); border-color: #fca5a5; }
  .stsel { height: 26px; border-radius: 999px; border: 1px solid; padding: 0 8px; font: 600 11.5px Inter, sans-serif; cursor: pointer; }
  .stsel.active { background: #dcfce7; color: #15803d; border-color: #86efac; }
  .stsel.pending { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
  .stsel.paused { background: #f1f5f9; color: #64748b; border-color: #e2e8f0; }
  .tri { position: relative; width: 38px; height: 18px; border: none; border-radius: 999px; background: #cbd5e1; cursor: pointer; padding: 0; vertical-align: middle; }
  .tri span { position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; background: #fff; border-radius: 50%; transition: transform .15s; }
  .tri.pending { background: #f59e0b; } .tri.pending span { transform: translateX(10px); }
  .tri.active { background: #16a34a; } .tri.active span { transform: translateX(20px); }
  .stl { display: block; font-size: 10.5px; font-weight: 600; margin-top: 3px; white-space: nowrap; }
  .stl.ok { color: #16a34a; } .stl.warn { color: #b45309; } .stl.off { color: var(--muted); } .stl.sm { font-weight: 500; margin-top: 0; }
  .pm-pills { display: flex; gap: 4px; margin-top: 3px; }
  .sm-email { font-size: 11.5px; margin-top: 1px; }
  .meta-line { display: flex; align-items: center; gap: 6px; line-height: 1.5; white-space: nowrap; }
  .meta-line + .meta-line { margin-top: 3px; }
  .mi { width: 14px; height: 14px; flex: none; }
  .mback { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: none; align-items: center; justify-content: center; z-index: 100; padding: 16px; }
  .mback.open { display: flex; }
  .mbox { background: var(--card); border-radius: 12px; width: 560px; max-width: 100%; max-height: 92vh; overflow-y: auto; border: 1px solid var(--line); }
  .mhead { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-bottom: 1px solid var(--line); font-size: 14px; }
  .mgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 12px; padding: 14px 16px; }
  @media (max-width: 560px) { .mgrid { grid-template-columns: 1fr; } }
  .mgrid label { display: flex; flex-direction: column; gap: 4px; font-size: 11px; font-weight: 600; color: var(--muted); }
  .mgrid label.full { grid-column: 1 / -1; }
  .mgrid .opt { font-weight: 400; }
  .mgrid input, .mgrid select, .mgrid textarea { height: 32px; border: 1px solid var(--line); border-radius: 6px; padding: 0 9px; background: var(--card); color: var(--text); font: 400 12.5px Inter, sans-serif; }
  .mgrid textarea { height: auto; padding: 7px 9px; resize: vertical; }
  .mgrid input[type=color] { padding: 2px; width: 70px; }
  .mfoot { display: flex; justify-content: flex-end; gap: 8px; padding: 12px 16px; border-top: 1px solid var(--line); }

  .idcard { padding: 14px 16px; cursor: pointer; transition: border-color .15s; }
  .idcard:hover { border-color: #bfdbfe; }
  .idtop { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
  .idname { display: flex; flex-direction: column; min-width: 0; flex: 1; }
  .idname b { font-size: 14px; }
  .idname span { font-size: 11.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .idav { border-radius: 50%; object-fit: cover; flex: none; display: inline-block; }
  .idav.ini { background: var(--blue); color: #fff; display: inline-grid; place-items: center; font-weight: 600; }
  .tag .ndot { margin-right: 4px; }
  .drawer-back { position: fixed; inset: 0; background: rgba(15,23,42,.35); display: none; z-index: 90; }
  .drawer-back.open { display: block; }
  .drawer { position: absolute; top: 0; right: 0; bottom: 0; width: 460px; max-width: 100%; background: var(--card); border-left: 1px solid var(--line); overflow-y: auto; padding: 16px 18px 24px; }
  .dhead { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
  .dsec { padding: 12px 0; border-bottom: 1px solid var(--line); }
  .dsec h4 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
  .dsec .drow:first-of-type { border-top: none; }
  .dsec .drow { align-items: center; }
  .dact { display: flex; align-items: center; gap: 10px; border-bottom: none; }
  .pgrid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
  .pcell { background: var(--bg); border-radius: 8px; padding: 8px 10px; display: flex; flex-direction: column; gap: 2px; }
  .pcell span { font-size: 10.5px; color: var(--muted); } .pcell b { font-size: 14px; } .pcell small { font-size: 10.5px; color: var(--muted); }
  .notesbox { font-size: 12.5px; line-height: 1.55; }
  .avrow { display: flex; align-items: center; gap: 10px; }
  .tgrow { display: flex; gap: 6px; } .tgrow input { flex: 1; }

  #id-cards { grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
  @media (max-width: 1700px) { #id-cards { grid-template-columns: repeat(5, minmax(0, 1fr)); } }
  @media (max-width: 1450px) { #id-cards { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
  @media (max-width: 1150px) { #id-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 820px)  { #id-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 520px)  { #id-cards { grid-template-columns: 1fr; } }
  .idcard2 { position: relative; overflow: hidden; background: var(--card); border-radius: 18px; padding: 20px 12px 14px; text-align: center; cursor: pointer;
    box-shadow: 0 10px 30px rgba(15,23,42,.06), 0 1px 2px rgba(15,23,42,.04); border: 1px solid #eef2f7; transition: transform .15s, box-shadow .15s; }
  .idcard2:hover { transform: translateY(-2px); box-shadow: 0 16px 40px rgba(15,23,42,.09); }
  .idcard2 .blob { position: absolute; width: 140px; height: 140px; border-radius: 50%; background: radial-gradient(circle at 30% 30%, rgba(59,130,246,.22), rgba(59,130,246,0) 70%); pointer-events: none; }
  .idcard2 .blob.tl { top: -60px; left: -60px; }
  .idcard2 .blob.br { bottom: -60px; right: -60px; }
  .idst { position: absolute; top: 10px; right: 10px; display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 600; }
  .idst i { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
  .idst.active { background: #dcfce7; color: #15803d; } .idst.active i { background: #16a34a; }
  .idst.paused { background: #f1f5f9; color: #64748b; }
  select.idst { border: none; appearance: none; -webkit-appearance: none; cursor: pointer; padding-right: 20px; font-family: inherit; z-index: 2;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 6px center; background-size: 10px; }
  select.idst.active { background-color: #dcfce7; } select.idst.paused { background-color: #f1f5f9; }
  .idring { display: inline-block; padding: 5px; border-radius: 50%; background: #e7efff; margin-bottom: 10px; position: relative; }
  .idring .idav.ini { font-size: 28px !important; }
  .idph { font-size: 11.5px; color: var(--muted); margin-top: 1px; font-variant-numeric: tabular-nums; }
  .idph { display: flex; justify-content: center; flex-wrap: wrap; gap: 4px 14px; }
  .idph .cp { cursor: copy; border-radius: 6px; padding: 0 4px; transition: background .15s, color .15s; position: relative; }
  .idph .cp:hover { background: var(--blue-soft); color: var(--blue); }
  .idph .cp.tg { color: #229ED9; }
  .idph .cp.copied { background: #dcfce7; color: #15803d; }
  .idph .cp.copied::after { content: 'Copied'; position: absolute; left: 50%; top: -18px; transform: translateX(-50%); font-size: 9.5px; font-weight: 600; background: #15803d; color: #fff; padding: 1px 6px; border-radius: 4px; white-space: nowrap; }
  .idn { font-size: 15px; font-weight: 700; color: var(--text); }
  .ide { font-size: 11.5px; color: var(--muted); margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .idstats { display: grid; grid-template-columns: repeat(3, 1fr); margin: 12px 0 0; padding: 10px 0; border-top: 1px solid #edf1f6; border-bottom: 1px solid #edf1f6; }
  .idstats > div { display: flex; flex-direction: column; align-items: center; gap: 2px; }
  .idstats > div + div { border-left: 1px solid #edf1f6; }
  .idstats .ic svg { width: 17px; height: 17px; }
  .idstats b { font-size: 17px; font-weight: 800; color: var(--text); line-height: 1.2; }
  .idstats small { font-size: 10.5px; color: var(--muted); }
  .idsub { display: flex; justify-content: center; flex-wrap: wrap; gap: 0; margin: 10px 0 10px; font-size: 11px; color: #475569; }
  .idsub span { display: inline-flex; align-items: center; gap: 5px; padding: 0 10px; }
  .idsub span + span { border-left: 1px solid #e2e8f0; }
  .idsub svg { width: 14px; height: 14px; color: #475569; }
  .idtags { display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; }
  .idtags span { display: inline-flex; align-items: center; gap: 5px; background: #f1f5fb; border-radius: 999px; padding: 2px 8px; font-size: 10.5px; color: var(--text); }
  .idtags i { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
  .idmb { margin-top: 10px; font-size: 10.5px; flex-wrap: wrap; display: flex; align-items: center; justify-content: center; gap: 6px; }
  body.dark .idcard2 { border-color: var(--line); } body.dark .idring { background: #1e3a5f; } body.dark .idtags span { background: var(--bg); }

  .idedit { position: absolute; top: 10px; left: 10px; z-index: 2; width: 26px; height: 26px; border-radius: 8px; border: 1px solid #e6ecf3; background: rgba(255,255,255,.85); color: #64748b; display: grid; place-items: center; cursor: pointer; opacity: .75; transition: opacity .15s, color .15s; }
  .idedit svg { width: 13px; height: 13px; }
  .idcard2:hover .idedit { opacity: 1; } .idedit:hover { color: var(--blue); border-color: #bfdbfe; }
  /* Edit identity modal */
  .idm { background: var(--card); border-radius: 18px; width: 620px; max-width: 100%; max-height: 94vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 30px 80px rgba(15,23,42,.25); }
  .idm-hero { position: relative; display: flex; align-items: center; gap: 18px; padding: 24px 24px 20px; background: linear-gradient(135deg, #eff5ff 0%, #f8fbff 60%, #ffffff 100%); border-bottom: 1px solid var(--line); }
  body.dark .idm-hero { background: linear-gradient(135deg, #1e3a5f 0%, var(--card) 70%); }
  .idm-x { position: absolute; top: 12px; right: 12px; }
  .idm-avwrap { position: relative; cursor: pointer; flex: none; border-radius: 50%; padding: 5px; background: #fff; box-shadow: 0 6px 20px rgba(59,130,246,.18); }
  .idm-avwrap .idav.ini { font-size: 30px !important; }
  .idm-cam { position: absolute; right: 2px; bottom: 2px; width: 28px; height: 28px; border-radius: 50%; background: var(--blue); color: #fff; display: grid; place-items: center; border: 3px solid #fff; }
  .tg-rf { display: inline-grid; place-items: center; width: 20px; height: 20px; margin-left: 4px; padding: 0; border: 0; border-radius: 6px; background: none; color: var(--muted); cursor: pointer; vertical-align: middle; }
  .tg-rf svg { width: 13px; height: 13px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
  .tg-rf:hover { background: var(--blue-soft); color: var(--blue); }
  .tg-rf.spin svg { animation: tgSpin .8s linear infinite; } .tg-rf.ok { color: var(--green-ink); } .tg-rf.bad { color: #dc2626; }
  @keyframes tgSpin { to { transform: rotate(360deg); } }
  .idm-cam svg { width: 13px; height: 13px; }
  .idm-hero-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
  .idm-kicker { font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--blue); }
  .idm-nameinput { border: none; background: transparent; font: 700 22px Inter, sans-serif; color: var(--text); padding: 2px 0; outline: none; border-bottom: 1px dashed transparent; width: 100%; }
  .idm-nameinput:hover, .idm-nameinput:focus { border-bottom-color: #cbd5e1; }
  .idm-statusseg { display: inline-flex; gap: 6px; }
  .idm-statusseg button { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--line); background: var(--card); color: var(--muted); border-radius: 999px; padding: 3px 12px; font: 600 12px Inter, sans-serif; cursor: pointer; }
  .idm-statusseg button i { width: 7px; height: 7px; border-radius: 50%; background: #cbd5e1; }
  .idm-statusseg button.on.active { background: #dcfce7; border-color: #86efac; color: #15803d; } .idm-statusseg button.on.active i { background: #16a34a; }
  .idm-statusseg button.on.paused { background: #f1f5f9; border-color: #cbd5e1; color: #475569; } .idm-statusseg button.on.paused i { background: #64748b; }
  .idm-link { align-self: flex-start; border: none; background: none; color: var(--muted); font: 500 11.5px Inter, sans-serif; cursor: pointer; padding: 0; }
  .idm-link:hover { color: var(--red); }
  .idm-body { overflow-y: auto; padding: 6px 24px 10px; }
  .idm-sec { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 14px; padding: 16px 0; border-bottom: 1px solid var(--line); }
  .idm-sec:last-child { border-bottom: none; }
  @media (max-width: 560px) { .idm-sec { grid-template-columns: 1fr; } }
  .idm-sechead { grid-column: 1 / -1; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
  .idm-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
  .idm-field.full { grid-column: 1 / -1; }
  .idm-lbl { font-size: 12px; font-weight: 600; color: var(--text); }
  .idm-lbl em { font-style: normal; font-weight: 400; color: var(--muted); margin-left: 6px; font-size: 11px; }
  .idm-field input, .idm-field textarea, .pfx { border: 1px solid var(--line); border-radius: 10px; background: var(--card); color: var(--text); font: 400 13px Inter, sans-serif; }
  .idm-field > input { height: 38px; padding: 0 12px; }
  .idm-field input:focus, .idm-field textarea:focus, .pfx:focus-within, .chips:focus-within { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
  .idm-field textarea { padding: 10px 12px; resize: vertical; min-height: 80px; }
  .mono-in { font-family: ui-monospace, Menlo, monospace !important; }
  .pfx { display: flex; align-items: center; height: 38px; overflow: hidden; }
  .pfx span { padding: 0 10px; height: 100%; display: grid; place-items: center; background: var(--bg); color: var(--muted); font-size: 12.5px; border-right: 1px solid var(--line); }
  .pfx input { border: none !important; box-shadow: none !important; flex: 1; height: 100%; padding: 0 12px; background: transparent; outline: none; min-width: 0; }
  .idm-hint { font-size: 11.5px; color: var(--muted); min-height: 14px; }
  .chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-height: 38px; padding: 5px 8px; border: 1px solid var(--line); border-radius: 10px; background: var(--card); cursor: text; }
  .chips input { border: none !important; box-shadow: none !important; outline: none; flex: 1; min-width: 120px; height: 26px; padding: 0 4px; background: transparent; font: 400 13px Inter, sans-serif; color: var(--text); }
  .chip { display: inline-flex; align-items: center; gap: 4px; background: var(--blue-soft); color: #1d4ed8; border-radius: 999px; padding: 3px 4px 3px 10px; font-size: 12px; font-weight: 500; max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
  .chip button { border: none; background: transparent; color: inherit; cursor: pointer; font-size: 14px; line-height: 1; width: 18px; height: 18px; border-radius: 50%; }
  .chip button:hover { background: rgba(29,78,216,.12); }
  .idm-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 24px; border-top: 1px solid var(--line); background: var(--card); }
  .idm-foot .pbtn, .idm-foot .tool-btn { height: 36px; padding: 0 16px; font-size: 13px; border-radius: 10px; }

  .idgroup { grid-column: 1 / -1; display: flex; align-items: center; gap: 8px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-top: 6px; }
  .idgroup:not(:first-child) { margin-top: 18px; padding-top: 16px; border-top: 1px dashed var(--line); }
  .idgroup b { font-size: 10.5px; padding: 1px 8px; border-radius: 999px; }
  .idgroup.ok b { background: #dcfce7; color: #15803d; } .idgroup.off b { background: #f1f5f9; color: #64748b; }
  .idgroup.off ~ .idcard2 { opacity: .82; }

  .idnets { padding-top: 2px; }
  .idnets + .idnets { margin-top: 10px; padding-top: 10px; border-top: 1px solid #edf1f6; }
  .idnets-h { font-size: 9.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
  .idnets-h b { font-weight: 700; opacity: .6; margin-left: 3px; }
  .idtags .none { background: none !important; font-size: 11px; }

  .ofchk { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); cursor: pointer; }
  .ofsec { margin-bottom: 22px; }
  .ofsec-h { display: flex; align-items: baseline; gap: 10px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--line); }
  .ofsec-h b { font-size: 14px; } .ofsec-h span { font-size: 12px; color: var(--muted); }
  .ofsec-h em { font-style: normal; margin-left: auto; font-size: 11px; font-weight: 700; padding: 1px 9px; border-radius: 999px; background: var(--bg); color: var(--muted); }
  .ofsec.fav .ofsec-h b { color: #b45309; } .ofsec.fav .ofsec-h em { background: #fef3c7; color: #b45309; }
  .ofsec.active .ofsec-h b { color: #15803d; } .ofsec.active .ofsec-h em { background: #dcfce7; color: #15803d; }
  .ofsec.ready .ofsec-h b { color: #1d4ed8; } .ofsec.ready .ofsec-h em { background: var(--blue-soft); color: #1d4ed8; }
  .ofsec.held .ofsec-h b { color: #64748b; } .ofsec.held .ofsec-h em { background: #f1f5f9; color: #64748b; } .ofsec.held .ofc2 { opacity: .7; }
  .ofgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 18px; }
  @media (max-width: 520px) { .ofgrid { grid-template-columns: 1fr; } }
  .ofnone { padding: 6px 2px; font-size: 12px; }
  .ofc { position: relative; background: var(--card); border: 1px solid var(--line); border-top: 3px solid var(--c); border-radius: 12px; padding: 0 12px 12px; display: flex; flex-direction: column; gap: 8px; }
  .ofc.off { opacity: .55; }
  .ofc-top { display: flex; align-items: center; gap: 6px; margin: 0 -12px; padding: 0 12px 0 0; }
  .ofc-rib { background: var(--c); color: #fff; font-size: 9.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 4px 14px 4px 12px; clip-path: polygon(0 0, 100% 0, calc(100% - 8px) 50%, 100% 100%, 0 100%); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: none; flex: 0 1 auto; }
  .ofc-np { font-size: 9.5px; font-weight: 700; color: #b45309; background: #fef3c7; border-radius: 999px; padding: 1px 7px; }
  .stagesel { margin-left: auto; height: 24px; border-radius: 999px; border: 1px solid; padding: 0 6px; font: 600 11px Inter, sans-serif; cursor: pointer; flex: none; max-width: 175px; }
  .stagesel.fav { background: #fef3c7; color: #b45309; border-color: #fcd34d; }
  .stagesel.ready { background: var(--blue-soft); color: #1d4ed8; border-color: #bfdbfe; }
  .stagesel.other { background: var(--bg); color: var(--muted); border-color: var(--line); }
  .ofc-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
  .ofc-head b { font-size: 14px; line-height: 1.3; }
  .ofc-po { background: #16a34a; color: #fff; font-size: 11px; font-weight: 700; border-radius: 999px; padding: 2px 9px; white-space: nowrap; }
  .ofc-ctl { display: flex; align-items: center; gap: 6px; }
  .ofc-ctl .grow { flex: 1; }
  .tgl { position: relative; width: 32px; height: 18px; border: none; border-radius: 999px; background: #cbd5e1; cursor: pointer; padding: 0; }
  .tgl span { position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; transition: transform .15s; }
  .tgl.on { background: #16a34a; } .tgl.on span { transform: translateX(14px); }
  .ofc-star { border: none; background: none; cursor: pointer; font-size: 17px; line-height: 1; color: #cbd5e1; padding: 0 2px; }
  .ofc-star.on { color: #f59e0b; }
  .ofc-pl { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; color: var(--muted); }
  .ofc-pl i { width: 7px; height: 7px; border-radius: 50%; }
  .ofc-meta { font-size: 11px; color: var(--muted); }
  .ofc-lnk { display: flex; align-items: center; gap: 5px; background: var(--bg); border-radius: 8px; padding: 6px 8px; font: 500 11px ui-monospace, Menlo, monospace; }
  .ofc-lnk span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .mini.ok { background: #dcfce7; color: #15803d; border-color: #86efac; }
  .ofsel { height: 38px; border: 1px solid var(--line); border-radius: 10px; padding: 0 10px; background: var(--card); color: var(--text); font: 400 13px Inter, sans-serif; }

  .ofc-head { align-items: center; }
  .ofc-head b { flex: 1; min-width: 0; }
  .ofc-img { width: 44px; height: 58px; object-fit: contain; flex: none; filter: drop-shadow(0 3px 6px rgba(15,23,42,.15)); }
  .pimg-row { display: flex; gap: 14px; align-items: center; }
  .pimg-prev { width: 84px; height: 110px; flex: none; border: 1px dashed var(--line); border-radius: 12px; display: grid; place-items: center; background: var(--bg); font-size: 11px; text-align: center; }
  .pimg-prev img { max-width: 76px; max-height: 102px; object-fit: contain; }
  .pimg-btns { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .pimg-btns .pbtn, .pimg-btns .tool-btn { height: 32px; }
  .pimg-btns .idm-hint { flex-basis: 100%; }
  .pimg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(78px, 1fr)); gap: 8px; margin-top: 4px; }
  .pimg-c { height: 96px; border: 1px solid var(--line); border-radius: 10px; background: var(--bg); display: grid; place-items: center; cursor: pointer; padding: 4px; }
  .pimg-c img { max-width: 100%; max-height: 86px; object-fit: contain; }
  .pimg-c:hover { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
  .pimg-c.best { border-color: #86efac; }

  .ofc2 { background: var(--card); border: 1px solid #eef2f7; border-radius: 22px; overflow: hidden; box-shadow: 0 10px 30px rgba(15,23,42,.06); display: flex; flex-direction: column; transition: transform .15s, box-shadow .15s; }
  .ofc2:hover { transform: translateY(-2px); box-shadow: 0 16px 40px rgba(15,23,42,.1); }
  .ofc2.off { opacity: .55; }
  .ofc2-hero { position: relative; height: 230px; padding: 22px 0 14px; display: grid; place-items: center; overflow: hidden;
    background: radial-gradient(120% 90% at 50% 15%, color-mix(in srgb, var(--c) 14%, #fff) 0%, color-mix(in srgb, var(--c) 28%, #eef2f7) 70%, color-mix(in srgb, var(--c) 40%, #e2e8f0) 100%); }
  .ofc2-hero::after { content: ''; position: absolute; left: 12%; right: 12%; bottom: 18px; height: 22px; border-radius: 50%; background: rgba(15,23,42,.14); filter: blur(10px); }
  .ofc2-hero img { position: relative; z-index: 1; max-height: 180px; max-width: 78%; object-fit: contain; filter: drop-shadow(0 12px 18px rgba(15,23,42,.22)); }
  .ofc2-ph { position: relative; z-index: 1; width: 96px; height: 96px; border-radius: 24px; display: grid; place-items: center; background: var(--c); color: #fff; font-size: 34px; font-weight: 800; box-shadow: 0 12px 24px rgba(15,23,42,.18); }
  .ofc2-rib { min-width: 0; max-width: 70%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; background: var(--c); color: #fff; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 4px 11px; border-radius: 999px; }
  .ofc2-top { display: flex; align-items: center; gap: 6px; }
  .ofc2-top .grow { flex: 1; }
  .ofc2-top .stagesel { margin-left: 0; height: 26px; font-size: 11.5px; padding: 0 6px; width: auto; max-width: 130px; }
  .ofc2-np { flex: none; font-size: 10px; font-weight: 700; color: #b45309; background: #fef3c7; border-radius: 999px; padding: 2px 9px; }
  .ofc2-pl { position: absolute; z-index: 2; bottom: 10px; left: 12px; display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600; color: #334155; background: rgba(255,255,255,.85); border-radius: 999px; padding: 3px 10px; }
  .ofc2-pl i { width: 7px; height: 7px; border-radius: 50%; }
  .ofc2-body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 10px; }
  .ofc2-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
  .ofc2-head b { font-size: 17px; font-weight: 800; line-height: 1.25; }
  .ofc2-po { background: #15803d; color: #fff; font-size: 14px; font-weight: 800; border-radius: 999px; padding: 4px 14px; white-space: nowrap; }
  .ofc2-ctl { display: flex; align-items: center; gap: 8px; padding-bottom: 10px; border-bottom: 1px solid var(--line); }
  .ofc2-ctl .grow { flex: 1; }
  .ofc2-ctl .tgl { width: 40px; height: 22px; } .ofc2-ctl .tgl span { width: 18px; height: 18px; } .ofc2-ctl .tgl.on span { transform: translateX(18px); }
  .ofc2-ctl .ofc-star { font-size: 22px; }
  .ofc2-btn { display: inline-flex; align-items: center; gap: 6px; height: 30px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--line); background: var(--bg); color: var(--text); font: 600 12px Inter, sans-serif; cursor: pointer; }
  .ofc2-btn svg, .ofc2-btn svg.i { width: 13px; height: 13px; }
  .ofc2-btn.ic { width: 30px; padding: 0; justify-content: center; }
  .ofc2-btn:hover { border-color: #bfdbfe; color: var(--blue); }
  .ofc2-btn.del:hover { color: var(--red); border-color: #fca5a5; }
  .ofc2-meta { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--muted); }
  .ofc2-meta svg { width: 15px; height: 15px; flex: none; }
  .oe-chain { padding: 10px 12px; border: 1px dashed #c4b5fd; border-radius: 10px; background: rgba(124,58,237,.04); font-size: 13px; }
  .ofc2-aff { display: inline-flex; align-items: center; gap: 6px; margin-left: 8px; height: 26px; padding: 0 10px 0 6px; border: 1px solid var(--line); border-radius: 99px; background: var(--card); color: var(--muted); font: 600 11.5px Inter, sans-serif; cursor: pointer; }
  .ofc2-aff i { width: 22px; height: 13px; border-radius: 99px; background: #cbd5e1; position: relative; transition: background .2s; } .ofc2-aff i::after { content: ''; position: absolute; top: 2px; left: 2px; width: 9px; height: 9px; border-radius: 50%; background: #fff; transition: left .2s; }
  .ofc2-aff.on { color: var(--blue); border-color: #9dbbf5; background: var(--blue-soft); } .ofc2-aff.on i { background: var(--blue); } .ofc2-aff.on i::after { left: 11px; } .ofc2-aff:disabled { opacity: .45; cursor: default; }
  .oe-var { padding: 10px 12px; border: 1px dashed var(--line); border-radius: 10px; margin-top: 6px; } .oe-var-h { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 4px; }
  .oe-seg { display: inline-flex; border: 1px solid var(--line); border-radius: 6px; padding: 2px; gap: 2px; } .oe-seg button { border: 0; background: none; padding: 5px 12px; border-radius: 4px; font: 600 12px Inter, sans-serif; color: var(--muted); cursor: pointer; } .oe-seg button.on { background: var(--blue); color: #fff; }
  .oe-vrow { display: grid; grid-template-columns: 160px 1fr 32px; gap: 8px; margin-top: 8px; } .oe-vrow input { height: 36px; padding: 0 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: inherit; }
  #ofm-vadd { margin-top: 8px; }
  .lb-var { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; font-size: 12.5px; font-weight: 600; color: var(--muted); } .lb-var select { height: 32px; padding: 0 10px; border: 1px solid var(--line); border-radius: 7px; background: var(--card); color: inherit; }
  .oe-chain.oe-aff { border-color: #9dbbf5; background: rgba(0,84,222,.04); margin-top: 10px; } .oe-aff .tgl:disabled { opacity: .45; cursor: default; }
  .oe-chain-h { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; } .oe-chain-h small { color: var(--muted); flex-basis: 100%; padding-left: 42px; margin-top: -4px; }
  .oe-off { opacity: .5; } .oe-off input { cursor: not-allowed; text-decoration: line-through; }
  .oe-chain-h .tgl { width: 32px; height: 18px; flex: none; }
  .oe-chain #ofm-chain:not(:empty) { margin-top: 10px; } .oe-chain-sel { display: grid; gap: 4px; } .oe-chain-sel small { color: var(--muted); }
  .db-li-btn { cursor: pointer; border-radius: 8px; } .db-li-btn:hover { background: var(--blue-soft); }
  .ofc2-chain { color: #7c3aed; } .ofc2-chain b { color: inherit; }
  .ofc2-lnk { display: flex; align-items: center; gap: 8px; background: #f1f5fb; border-radius: 12px; padding: 8px 8px 8px 12px; font: 500 12px ui-monospace, Menlo, monospace; color: var(--text); }
  .ofc2-lnk > svg { width: 15px; height: 15px; color: var(--muted); flex: none; }
  .ofc2-lnk span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ofc2-lnk .mini { background: #fff; height: 26px; }
  body.dark .ofc2-lnk { background: var(--bg); } body.dark .ofc2 { border-color: var(--line); }

  /* ---- Offer edit: bordered sections ---- */
  .oe { background: var(--card); border-radius: 18px; width: 1040px; max-width: 100%; max-height: 94vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 30px 80px rgba(15,23,42,.25); }
  .oe-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 18px 22px 14px; border-bottom: 1px solid var(--line); background: linear-gradient(135deg, #eff5ff, #ffffff 70%); }
  body.dark .oe-head { background: linear-gradient(135deg, #1e3a5f, var(--card) 70%); }
  .oe-sub { font-size: 12px; color: var(--muted); margin-top: 3px; }
  .oe-body { overflow-y: auto; padding: 18px 22px; display: grid; grid-template-columns: 1.45fr 1fr; gap: 16px; background: var(--bg); }
  @media (max-width: 860px) { .oe-body { grid-template-columns: 1fr; } }
  .oe-col { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
  .oe-box { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px 16px; }
  .oe-box > header { display: flex; align-items: center; gap: 10px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid var(--line); }
  .oe-box > header b { display: block; font-size: 13.5px; }
  .oe-box > header small { display: block; font-size: 11.5px; color: var(--muted); }
  .oe-n { width: 24px; height: 24px; border-radius: 8px; background: var(--blue-soft); color: var(--blue); font-size: 12px; font-weight: 800; display: grid; place-items: center; flex: none; }
  .oe-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .oe-grid.three { grid-template-columns: repeat(3, 1fr); }
  @media (max-width: 560px) { .oe-grid, .oe-grid.three { grid-template-columns: 1fr; } }
  .oe-grid .full { grid-column: 1 / -1; }
  .oe-grid label { display: flex; flex-direction: column; gap: 5px; font-size: 12px; font-weight: 600; color: var(--text); min-width: 0; }
  .oe-grid label small { font-weight: 400; color: var(--muted); font-size: 11px; }
  .oe-grid input, .oe-grid select { height: 38px; border: 1px solid var(--line); border-radius: 10px; padding: 0 11px; background: var(--card); color: var(--text); font: 400 13px Inter, sans-serif; }
  .oe-grid input:focus, .oe-grid select:focus { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
  .oe-info { background: var(--bg); border: 1px dashed var(--line); border-radius: 10px; padding: 10px 12px; font-size: 12.5px; }
  .oe-net { display: flex; align-items: center; gap: 6px; margin-bottom: 8px; }
  .oe-net i { width: 10px; height: 10px; border-radius: 50%; }
  .oe-net em { margin-left: auto; font-style: normal; font-size: 10.5px; font-weight: 700; padding: 1px 8px; border-radius: 999px; text-transform: capitalize; }
  .oe-net em.st-active { background: #dcfce7; color: #15803d; } .oe-net em.st-pending { background: #fef3c7; color: #b45309; } .oe-net em.st-paused { background: #fee2e2; color: #b91c1c; }
  .oe-netgrid { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; font-size: 12px; }
  .oe-netgrid span { color: var(--muted); } .oe-netgrid b { font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .oe-warn { margin-top: 8px; font-size: 11.5px; color: #b45309; background: #fffbeb; border-radius: 8px; padding: 6px 9px; }
  .oe-imgwrap { display: grid; place-items: center; border-radius: 12px; padding: 14px; margin-bottom: 10px; background: radial-gradient(120% 90% at 50% 15%, #f8fbff, #eef2f7); }
  .oe-img { height: 190px; display: grid; place-items: center; font-size: 12px; }
  .oe-img img { max-height: 190px; max-width: 100%; object-fit: contain; filter: drop-shadow(0 10px 16px rgba(15,23,42,.2)); }
  .oe-links { display: flex; flex-direction: column; gap: 8px; }
  .oe-link { display: grid; grid-template-columns: 1fr auto; gap: 2px 8px; align-items: center; background: var(--bg); border: 1px solid var(--line); border-radius: 10px; padding: 8px 10px; }
  .oe-link span { grid-column: 1 / -1; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
  .oe-link code { font: 500 11.5px ui-monospace, Menlo, monospace; word-break: break-all; }
  .oe-foot { display: flex; align-items: center; gap: 8px; padding: 12px 22px; border-top: 1px solid var(--line); }
  .oe-foot .grow { flex: 1; }
  .oe-diff:not(:empty) { padding: 10px 22px; border-top: 1px solid var(--line); background: #fffbeb; font-size: 12.5px; display: grid; gap: 4px; max-height: 150px; overflow: auto; }
  .oe-diff b { color: #b45309; } .oe-diff div { display: flex; gap: 6px; align-items: baseline; flex-wrap: wrap; } .oe-diff div span { font-weight: 600; min-width: 120px; }
  .oe-diff s { color: #b91c1c; opacity: .8; font-family: ui-monospace, monospace; font-size: 11.5px; } .oe-diff em { color: #15803d; font-style: normal; font-family: ui-monospace, monospace; font-size: 11.5px; }
  body.dark .oe-diff:not(:empty) { background: rgba(245,158,11,.08); }
  #ofm-save:disabled { opacity: .45; cursor: not-allowed; }
  .ofc2-flash { box-shadow: 0 0 0 3px #22c55e !important; position: relative; } .ofc2-upd { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); background: #16a34a; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 99px; z-index: 3; }
  .oe-foot .pbtn, .oe-foot .tool-btn { height: 36px; padding: 0 16px; font-size: 13px; border-radius: 10px; }
  /* ---- Offer detail panel ---- */
  .of-drawer { width: 480px; padding: 0 0 24px; }
  .ofp-hero { position: relative; height: 230px; display: grid; place-items: center; background: radial-gradient(120% 90% at 50% 15%, color-mix(in srgb, var(--c) 14%, #fff), color-mix(in srgb, var(--c) 32%, #e2e8f0)); }
  .ofp-hero img { max-height: 190px; max-width: 70%; object-fit: contain; filter: drop-shadow(0 12px 18px rgba(15,23,42,.22)); }
  .ofp-x { position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,.8); }
  .ofp-title { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; padding: 14px 18px 4px; }
  .ofp-title h3 { margin: 8px 0 2px; font-size: 19px; }
  .ofp-title .mono { font-size: 11px; }
  .ofp-tags { display: flex; flex-wrap: wrap; gap: 6px; padding: 6px 18px; }
  .ofp-actions { display: flex; gap: 8px; padding: 8px 18px 4px; }
  .ofp-actions .pbtn, .ofp-actions .tool-btn { height: 32px; }
  .of-drawer .dsec { margin: 0 18px; }
  .dlink { display: flex; align-items: center; gap: 6px; min-width: 0; max-width: 72%; }
  .dlink code { font: 500 11px ui-monospace, Menlo, monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ofc2 { cursor: pointer; }

  /* ---- Topbar: search palette, theme, account ---- */
  .tb-avb { border: 0; cursor: pointer; font: inherit; color: #fff; }
  .tb-pop { width: 260px; }
  .tb-sw { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 8px; }
  .tb-sw button { display: flex; align-items: center; gap: 8px; border: 1px solid transparent; background: none; color: var(--text); padding: 7px 8px; border-radius: 9px; cursor: pointer; font: 500 12.5px Inter, sans-serif; }
  .tb-sw button:hover { background: var(--bg); } .tb-sw button.on { border-color: var(--line); background: var(--bg); }
  .tb-sw i { width: 18px; height: 18px; border-radius: 50%; flex: none; box-shadow: inset 0 0 0 2px rgba(255,255,255,.35); }
  .tb-sw button.on i { box-shadow: 0 0 0 2px var(--card), 0 0 0 4px currentColor; }
  .tb-acct { width: 230px; } .tb-acct .nt-head span { font-size: 11.5px; color: var(--muted); }
  .tb-acct a { display: flex; align-items: center; gap: 10px; padding: 9px 14px; font-size: 13px; color: var(--text); text-decoration: none; }
  .tb-acct a:hover { background: var(--bg); } .tb-acct a svg { color: var(--muted); }
  .tb-acct a.out { border-top: 1px solid var(--line); color: #dc2626; } .tb-acct a.out svg { color: #dc2626; }
  .tb-search { position: fixed; inset: 0; background: rgba(15,23,42,.4); display: none; justify-content: center; align-items: flex-start; padding: 12vh 16px 16px; z-index: 200; }
  .tb-search.open { display: flex; }
  .tb-box { width: 620px; max-width: 100%; background: var(--card); border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 24px 60px rgba(15,23,42,.3); overflow: hidden; animation: lbIn .15s ease; }
  .tb-in { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-bottom: 1px solid var(--line); } .tb-in svg { color: var(--muted); width: 18px; height: 18px; }
  .tb-in input { flex: 1; border: 0; outline: none; background: none; color: var(--text); font: 400 15px Inter, sans-serif; }
  .tb-res { max-height: 52vh; overflow: auto; padding: 6px; }
  .tb-g { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); padding: 10px 10px 4px; }
  .tb-it { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; cursor: pointer; }
  .tb-it.on, .tb-it:hover { background: var(--blue-soft); }
  .tb-it img { width: 26px; height: 26px; object-fit: contain; border-radius: 6px; background: var(--bg); }
  .tb-it i { width: 10px; height: 10px; border-radius: 50%; margin: 0 8px; flex: none; } .tb-it i.pg { background: var(--line); border-radius: 3px; }
  .tb-it b { font-size: 13px; font-weight: 600; } .tb-it small { margin-left: auto; font-size: 11.5px; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 50%; }
  .tb-foot { display: flex; gap: 14px; padding: 8px 16px; border-top: 1px solid var(--line); font-size: 11px; color: var(--muted); }

  /* ---- Dashboard ---- */
  body[data-route="dashboard"] #page-title, body[data-route="dashboard"] #crumbs { display: none; }
  .db { display: flex; flex-direction: column; gap: 16px; max-width: 1440px; margin: 6px auto 0; transition: opacity .2s; }
  .db.loading { opacity: .55; }
  .db-top { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
  .db-top h2 { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -.01em; }
  .db-top p { margin: 3px 0 0; color: var(--muted); font-size: 12.5px; }
  .db-clock { display: flex; align-items: center; gap: 14px; padding: 8px 14px 8px 12px; border-radius: 12px; background: linear-gradient(135deg, #0f172a, #1e293b); color: #fff; box-shadow: 0 4px 14px rgba(15,23,42,.18); border: 1px solid rgba(255,255,255,.06); }
  .db-clock .l { display: flex; flex-direction: column; gap: 3px; }
  .db-clock .z { display: flex; align-items: center; gap: 5px; font-size: 10px; font-weight: 800; letter-spacing: .1em; color: #cbd5e1; }
  .db-clock .z i { width: 7px; height: 7px; border-radius: 50%; background: #22c55e; box-shadow: 0 0 0 0 rgba(34,197,94,.6); animation: dbPulse 2s infinite; }
  .db-clock .z em { font-style: normal; font-weight: 700; color: #64748b; letter-spacing: .04em; }
  .db-clock .l > span:last-child { font-size: 11px; color: #e2e8f0; }
  .db-clock .t { display: flex; align-items: baseline; font-variant-numeric: tabular-nums; font-family: ui-monospace, Menlo, monospace; }
  .db-clock .t b { font-size: 22px; font-weight: 800; letter-spacing: .02em; line-height: 1; }
  .db-clock .t span { font-size: 13px; font-weight: 700; color: #4ade80; margin-left: 1px; }
  .db-clock .t small { font-size: 10.5px; font-weight: 700; color: #94a3b8; margin-left: 5px; font-family: Inter, sans-serif; }
  @keyframes dbPulse { 0% { box-shadow: 0 0 0 0 rgba(34,197,94,.55); } 70% { box-shadow: 0 0 0 7px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
  #db-top { max-height: 560px; overflow: auto; }
  .db-offt thead th { position: sticky; top: 0; background: var(--card); z-index: 1; }
  .db-offt tfoot td { position: sticky; bottom: 0; background: var(--card); border-top: 2px solid var(--line); border-bottom: 0; }
  .db-clk { min-width: 170px; }
  .db-clk > div { display: flex; align-items: baseline; gap: 6px; margin-bottom: 4px; font-variant-numeric: tabular-nums; }
  .db-clk em { font-style: normal; color: var(--muted); font-size: 11px; } .db-clk small { color: var(--muted); font-size: 10.5px; margin-left: auto; }
  .db-clk i { display: block; height: 5px; background: var(--bg); border-radius: 999px; overflow: hidden; }
  .db-clk u { display: block; height: 100%; background: var(--blue); border-radius: 999px; }
  .db-filter { align-self: flex-start; display: flex; gap: 3px; padding: 4px; background: var(--card); border: 1px solid var(--line); border-radius: 6px; flex-wrap: wrap; }
  .db-filter button { height: 32px; padding: 0 13px; border: 0; border-radius: 4px; background: transparent; color: var(--muted); font: 600 12.5px Inter, sans-serif; cursor: pointer; }
  .db-filter button:hover { color: var(--text); }
  .db-filter button.on { background: var(--brand-grad); color: #fff; box-shadow: 0 4px 12px rgba(0,84,222,.25); }
  .db-coll > header { cursor: pointer; user-select: none; }
  .db-tg { margin-left: auto; border: 1px solid var(--line); background: var(--card); color: var(--muted); width: 26px; height: 26px; border-radius: 8px; cursor: pointer; font-size: 13px; transition: transform .15s; align-self: center; }
  /* Folds open and shut with an animation; shut, the card is a slim bar. Shut by default. */
  .db-coll { transition: padding .3s ease; }
  .db-coll > header { transition: margin .3s ease; }
  .db-coll #db-chart { max-height: 1200px; overflow: hidden; opacity: 1; transition: max-height .4s ease, opacity .3s ease; }
  .db-coll.shut { padding-top: 7px; padding-bottom: 7px; border-radius: 12px; }
  .db-coll.shut > header { align-items: center; } .db-coll.shut > header b { font-size: 13px; } .db-coll.shut > header small { font-size: 11px; }
  .db-coll .db-tg { width: 22px; height: 22px; border: none; background: transparent; font-size: 12px; border-radius: 6px; }
  .db-coll .db-tg:hover, .db-coll > header:hover .db-tg { background: var(--bg); color: var(--text); }
  .db-coll.shut #db-chart { max-height: 0; opacity: 0; }
  .db-coll.shut .db-tg { transform: rotate(-90deg); } .db-coll.shut > header { margin-bottom: 0; }
  .db-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; align-items: stretch; }
  .db-kpis .db-bal { display: flex; flex-direction: column; } .db-kpis .db-bal .db-spark { margin-top: auto; } .db-kpis .db-bal > b { margin-bottom: 4px; } .db-kpis .db-bal > div:not(.db-spark) { margin-bottom: 12px; }
  .db-bal { position: relative; }
  .db-spark { position: relative; margin-top: 8px; height: 50px; } .db-spark svg { width: 100%; height: 50px; display: block; overflow: visible; }
  .db-sdot { position: absolute; width: 9px; height: 9px; margin: -4.5px 0 0 -4.5px; border-radius: 50%; background: #16a34a; border: 2px solid var(--card); box-shadow: 0 0 0 1px #16a34a; cursor: pointer; transition: transform .12s; }
  .db-sdot:hover { transform: scale(1.5); }
  .db-sparkt { position: absolute; transform: translate(-50%, calc(-100% - 8px)); background: #0f172a; color: #e2e8f0; font-size: 10.5px; line-height: 1.35; padding: 4px 7px; border-radius: 6px; white-space: nowrap; z-index: 5; pointer-events: none; box-shadow: 0 4px 10px rgba(15,23,42,.2); }
  .db-sparkt b { color: #4ade80; margin-right: 3px; } .db-sparkt small { display: block; color: #94a3b8; font-size: 9.5px; }
  .db-kpi .db-sparkt b { display: inline; font-size: 11px; font-weight: 700; line-height: 1.3; letter-spacing: 0; margin: 0 3px 0 0; color: #4ade80; }
  .db-kpi .db-sparkt small { display: block; font-size: 9.5px; font-weight: 500; line-height: 1.3; margin: 0; color: #94a3b8; text-transform: none; letter-spacing: 0; }
  .db-kpi .db-sparkt { font-size: 10.5px; font-weight: 500; padding: 4px 7px; }
  .db-bal .db-balr { display: grid; gap: 5px; margin-top: 8px; }
  .db-bal .db-balr > div { display: grid; grid-template-columns: minmax(0, 1fr) 46px auto; align-items: center; gap: 6px; font-size: 11px; }
  .db-bal .db-balr span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); }
  .db-bal .db-balr i { height: 5px; border-radius: 99px; background: var(--bg); overflow: hidden; } .db-bal .db-balr u { display: block; height: 100%; background: #16a34a; border-radius: 99px; }
  .db-bal .db-balr em { font-style: normal; font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; min-width: 44px; }
  .db-kpi { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px; min-width: 0; }
  .db-kpi small { display: block; font-size: 11.5px; color: var(--muted); font-weight: 600; }
  .db-kpi b { display: block; font-size: 24px; font-weight: 700; letter-spacing: -.02em; margin: 6px 0 6px; font-variant-numeric: tabular-nums; }
  .db-kpi > div { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--muted); min-width: 0; }
  .db-kpi > div > span:last-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .db-d { font-weight: 700; font-size: 11px; padding: 1px 6px; border-radius: 6px; flex: none; }
  .db-d.up { background: var(--green-soft); color: var(--green-ink); } .db-d.down { background: var(--red-soft); color: #b91c1c; } .db-d.flat { background: var(--bg); color: var(--muted); }
  body.dark .db-d.down { color: #fca5a5; }
  .db-vs { grid-column: 1 / -1; font-size: 11px; color: var(--muted); margin-top: -4px; text-align: right; }
  .db-row { display: grid; gap: 16px; align-items: start; }
  .db-row.r32 { align-items: stretch; } .db-row.r32 > .db-card { display: flex; flex-direction: column; } .db-row.r32 #db-conv { flex: 1; display: flex; flex-direction: column; } .db-row.r32 #db-conv .db-more { margin-top: auto; }
  .db-row.r21 { grid-template-columns: 2fr 1fr; } .db-row.r32 { grid-template-columns: 3fr 2fr; }
  .db-card { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 16px 18px; min-width: 0; }
  .db-card > header { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
  .db-card > header b { font-size: 14px; } .db-card > header small { color: var(--muted); font-size: 11.5px; }
  .db-card > header a { margin-left: auto; font-size: 12px; color: var(--blue); text-decoration: none; font-weight: 600; }
  .db-card > header .db-rf { width: 26px; height: 26px; align-self: center; border: 1px solid var(--line); background: var(--card); } .db-card > header .db-rf svg { width: 14px; height: 14px; }
  .db-scroll { max-height: 384px; overflow: auto; }
  #db-chart { position: relative; display: flex; flex-direction: column; gap: 18px; }
  .db-chh { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
  .db-chh b { font-size: 12.5px; } .db-chh span { font-size: 11.5px; color: var(--muted); }
  .db-plot { position: relative; height: 120px; border-bottom: 1px solid var(--line); background: linear-gradient(var(--line) 1px, transparent 1px) 0 0 / 100% 50%; }
  .db-ymax { position: absolute; top: -2px; left: 0; font-size: 10px; color: var(--muted); background: var(--card); padding-right: 4px; z-index: 1; }
  .db-col { position: absolute; bottom: 0; top: 0; display: flex; align-items: flex-end; justify-content: center; padding: 0 1px; cursor: default; }
  .db-col i { display: block; width: 100%; max-width: 26px; min-height: 0; border-radius: 4px 4px 0 0; transition: opacity .15s; }
  .db-offt tr.db-sec td { padding: 14px 6px 6px; border-bottom: none; }
  .db-offt tr.db-sec + tr td { border-top: none; }
  .db-offt tr.db-sec:not(:first-child) td { padding-top: 22px; background: linear-gradient(to right, #94a3b8 55%, transparent 0) 0 8px / 10px 2px repeat-x; }
  .db-offt tr.db-sec span { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
  .db-offt tr.db-sec em { font-style: normal; font-size: 10.5px; font-weight: 700; margin-left: 6px; padding: 1px 7px; border-radius: 99px; background: var(--bg); color: var(--muted); }
  .db-offt tr.db-sec.week span { color: #b45309; } .db-offt tr.db-sec.ready span { color: #1d4ed8; } .db-offt tr.db-sec.active span { color: #15803d; }
  .db-ev { display: block; font-size: 10.5px; color: var(--muted); font-weight: 500; white-space: nowrap; }
  .db-stk { display: flex; flex-direction: column-reverse; width: 100%; max-width: 26px; border-radius: 4px 4px 0 0; overflow: hidden; }
  .db-stk i { display: block; width: 100%; max-width: none; min-height: 2px; border-radius: 0; }
  .db-stk i + i { box-shadow: 0 1px 0 var(--card); }
  .db-lg { display: inline-flex; gap: 12px; margin-left: 14px; margin-right: auto; } .db-lg em { font-style: normal; display: inline-flex; align-items: center; gap: 5px; color: var(--muted); font-size: 11.5px; }
  .db-lg i { width: 9px; height: 9px; border-radius: 2px; display: inline-block; }
  .db-col:hover i { opacity: .75; } .db-col:hover { background: color-mix(in srgb, var(--blue) 6%, transparent); }
  .db-xax { position: relative; height: 32px; }
  .db-xax small { display: block; font-size: 9.5px; opacity: .75; margin-top: 1px; }
  .db-xax span { position: absolute; top: 4px; transform: translateX(-50%); font-size: 10px; color: var(--muted); white-space: nowrap; text-align: center; line-height: 1.2; }
  .db-tip { position: absolute; display: none; pointer-events: none; z-index: 5; background: #0f172a; color: #fff; font-size: 11.5px; padding: 6px 9px; border-radius: 8px; white-space: nowrap; box-shadow: 0 6px 16px rgba(0,0,0,.2); }
  .db-al { display: flex; gap: 9px; align-items: flex-start; font-size: 12.5px; padding: 9px 10px; border-radius: 10px; margin-bottom: 6px; background: var(--bg); }
  .db-al.bad { background: var(--red-soft); } .db-al.warn { background: var(--amber-soft); }
  .db-al > span { flex: none; }
  .db-empty { color: var(--muted); font-size: 12.5px; text-align: center; padding: 22px 0; }
  .db-tblwrap { overflow-x: auto; }
  .db-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  .db-tbl th { text-align: left; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 700; padding: 6px 8px; border-bottom: 1px solid var(--line); white-space: nowrap; }
  .db-tbl td { padding: 8px; border-bottom: 1px solid var(--line); white-space: nowrap; }
  .db-tbl tr:last-child td { border-bottom: 0; }
  .db-tbl .n { text-align: right; font-variant-numeric: tabular-nums; } .db-tbl td.ok { color: var(--green-ink); font-weight: 600; }
  .db-of { display: flex; align-items: center; gap: 9px; } .db-of b { font-weight: 600; } .db-of small { display: block; font-size: 11px; color: var(--muted); }
  .db-img { width: 30px; height: 30px; border-radius: 8px; object-fit: contain; background: var(--bg); flex: none; }
  .db-img.ph { display: grid; place-items: center; color: #fff; font-size: 10.5px; font-weight: 700; }
  .db-li { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--line); }
  .db-li:last-child { border-bottom: 0; }
  .db-li .g { flex: 1; min-width: 0; } .db-li .g b { display: block; font-size: 12.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .db-li .g small { font-size: 11px; color: var(--muted); }
  .db-li .r { text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 3px; } .db-li .r b { font-size: 13px; }
  .db-favs { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
  .db-fr { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: stretch; }
  .db-fr > .db-card { min-width: 0; }
  #db-ready.db-favs { grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
  .db-rdw { grid-column: 1 / -1; display: flex; align-items: center; gap: 8px; padding: 6px 2px 0; font-size: 12px; }
  .db-rdw:not(:first-child) { margin-top: 10px; padding-top: 14px; border-top: 2px dashed var(--line); }
  .db-rdw b { text-transform: uppercase; letter-spacing: .06em; font-size: 11.5px; color: #64748b; } .db-rdw.nx b { color: #1d4ed8; }
  .db-rdw span { color: var(--muted); } .db-rdw em { font-style: normal; font-size: 10.5px; font-weight: 700; padding: 1px 7px; border-radius: 99px; background: var(--bg); color: var(--muted); }
  /* Narrow boxes: title and link on one line, the subtitle below them. */
  .db-card > header { flex-wrap: wrap; row-gap: 2px; }
  .db-card > header b, .db-card > header a { white-space: nowrap; }
  .db-fr .db-card > header small { order: 3; flex-basis: 100%; }
  .db-wk { margin-left: auto; align-self: flex-start; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--bg); color: var(--muted); white-space: nowrap; }
  .db-wk.nx { background: var(--blue-soft); color: var(--blue); }
  .db-cl { display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
  .db-cl > div { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 7px 10px; font-size: 12.5px; }
  .db-cl > div + div { border-top: 1px solid var(--line); }
  .db-cl span { font-weight: 600; } .db-cl small { display: block; font-weight: 400; font-size: 11px; color: var(--muted); }
  .db-cl i { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-style: normal; font-weight: 800; font-size: 12px; flex: none; }
  .db-cl .ok i { background: var(--green-soft); color: var(--green-ink); } .db-cl .warn i { background: var(--amber-soft); color: var(--amber-ink); } .db-cl .no i { background: var(--red-soft); color: #b91c1c; }
  .db-rdy { font-size: 12px; font-weight: 700; text-align: center; border-radius: 9px; padding: 6px; }
  .db-rdy.ok { background: var(--green-soft); color: var(--green-ink); } .db-rdy.no { background: var(--amber-soft); color: var(--amber-ink); }
  .db-ck { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 999px; }
  .db-ck.ok { background: var(--green-soft); color: var(--green-ink); } .db-ck.warn { background: var(--amber-soft); color: var(--amber-ink); } .db-ck.no { background: var(--red-soft); color: #b91c1c; }
  body.dark .db-ck.no { color: #fca5a5; }
  @media (max-width: 960px) { .db-fr { grid-template-columns: 1fr !important; } .db-fr > .db-card { min-width: 0; } }
  .db-fv { border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; display: flex; flex-direction: column; gap: 10px; }
  .db-fvh { display: flex; align-items: center; gap: 10px; } .db-fvh .db-img { width: 38px; height: 38px; }
  .db-fvh b { display: block; font-size: 13px; } .db-fvh small { font-size: 11px; color: var(--muted); }
  .db-fvn { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
  .db-fvn > div { background: var(--bg); border-radius: 10px; padding: 7px 9px; }
  .db-fvn small { display: block; font-size: 10px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
  .db-fvn b { font-size: 17px; font-variant-numeric: tabular-nums; } .db-fvn span { font-size: 11px; color: var(--muted); margin-left: 3px; }
  .ck-manf { display: grid; grid-template-columns: 110px 100px 1fr auto; gap: 6px; } .ck-manf select, .ck-manf input { padding: 7px 8px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); font: inherit; font-size: 13px; min-width: 0; }
  @media (max-width: 560px) { .ck-manf { grid-template-columns: 1fr 1fr; } }
  .db-fvn > div { min-width: 0; }
  .db-cap > div { display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 4px; } .db-cap span { color: var(--muted); }
  .db-cap i { display: block; height: 6px; border-radius: 999px; background: var(--bg); overflow: hidden; }
  .db-cap em { display: block; height: 100%; border-radius: 999px; background: var(--blue); }
  .db-cap em.near { background: var(--amber); } .db-cap em.full { background: var(--red); }
  .db-fvf { font-size: 11px; color: var(--muted); }
  @media (max-width: 1200px) { .db-kpis { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 960px) { .db-row.r21, .db-row.r32 { grid-template-columns: 1fr; } }
  @media (max-width: 600px) { .db-kpis { grid-template-columns: repeat(2, 1fr); } .db-kpi b { font-size: 20px; } .db-filter { width: 100%; } .db-filter button { flex: 1; padding: 0 8px; } }

  /* ---- Clicks ---- */
  body[data-route="clicks"] #page-title, body[data-route="clicks"] #crumbs { display: none; }
  .ck-bar { display: flex; flex-direction: column; gap: 10px; }
  .ck-f { display: flex; gap: 8px; flex-wrap: wrap; }
  .ck-f .ofsel { height: 36px; } .ck-f select { min-width: 170px; } .ck-f input { flex: 1; min-width: 220px; }
  .ck-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
  .ck-bd { padding-bottom: 12px; }
  .ck-br { padding: 5px 6px; margin: 0 -6px; border-radius: 8px; }
  .ck-br[data-bf] { cursor: pointer; } .ck-br[data-bf]:hover { background: var(--bg); }
  .ck-bt { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; margin-bottom: 4px; }
  .ck-bt span { display: flex; align-items: center; gap: 6px; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .ck-bt span svg { width: 14px; height: 14px; flex: none; color: var(--muted); }
  .ck-bt b { font-variant-numeric: tabular-nums; font-weight: 600; white-space: nowrap; } .ck-bt em { font-style: normal; color: var(--muted); font-weight: 500; margin-left: 6px; font-size: 11px; }
  .ck-br > i { display: block; height: 6px; background: var(--bg); border-radius: 999px; overflow: hidden; }
  .ck-br > i u { display: block; height: 100%; background: var(--blue); border-radius: 999px; }
  .ck-pg { margin-left: auto; display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--muted); }
  .ck-pgfoot { display: flex; justify-content: flex-end; align-items: center; gap: 8px; font-size: 12px; color: var(--muted); padding-top: 10px; }
  .ck-pgfoot:empty { display: none; }
  .ck-tbl tbody tr { cursor: pointer; } .ck-tbl tbody tr:hover td { background: var(--bg); }
  .ck-tbl td { vertical-align: middle; }
  .br-ic { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 8px; cursor: help; vertical-align: middle; }
  .br-ic svg { width: 22px; height: 22px; display: block; }
  .br-ic:hover { background: var(--bg); }
  .db-tc b { display: block; font-weight: 500; white-space: nowrap; } .db-tc small { display: block; font-size: 11px; color: var(--muted); opacity: .8; white-space: nowrap; }
  .db-rc { max-height: 620px; overflow: auto; border-radius: 10px; }
  .db-rc thead th { position: sticky; top: 0; background: var(--card); z-index: 1; }
  .db-rc td.wrap { white-space: normal; min-width: 150px; }
  .db-ip { max-width: 190px; } .db-ip > span, .db-ip > small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .db-more { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 10px; height: 36px; border: 1px dashed var(--line); border-radius: 10px; background: none; color: var(--blue); font: 600 12.5px Inter, sans-serif; cursor: pointer; }
  .db-more:hover { background: var(--blue-soft); border-color: transparent; } .db-more span { color: var(--muted); font-weight: 500; font-size: 11.5px; }
  .db-cv { display: inline-flex; align-items: center; gap: 5px; border: 0; border-radius: 999px; padding: 3px 10px 3px 6px; font: 700 11.5px Inter, sans-serif; cursor: pointer; white-space: nowrap; }
  .db-cv svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
  .db-cv:hover { filter: brightness(.95); box-shadow: 0 0 0 2px var(--card), 0 0 0 3px currentColor; }
  .cv-clk { display: flex; align-items: center; gap: 10px; font-size: 12.5px; background: var(--blue-soft); border-radius: 12px; padding: 8px 12px; }
  .cv-clk .mini { margin-left: auto; }
  .cv-nc { display: block; font-size: 10px; font-weight: 700; color: var(--amber-ink); text-transform: uppercase; letter-spacing: .04em; }
  .ck-via b { display: block; font-weight: 500; font-size: 12.5px; } .ck-via small { display: block; font-size: 11px; color: var(--muted); }
  .ck-dev { display: flex; align-items: center; gap: 7px; } .ck-dev svg { width: 15px; height: 15px; color: var(--muted); flex: none; }
  .ck-dev small, .ck-sm { display: block; font-size: 11px; color: var(--muted); }
  .ck-drawer { width: 480px; }
  .ck-dh { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-bottom: 10px; }
  .ck-dh b { font-size: 15px; } .ck-dh small { display: block; font-size: 11.5px; color: var(--muted); }
  .ck-dhb { display: flex; gap: 6px; flex-shrink: 0; } .ck-cpall .i { width: 15px; height: 15px; } .ck-cpall.ok { color: #15803d; border-color: #86efac; background: #f0fdf4; }
  .ck-dh .db-img { width: 40px; height: 40px; }
  .ck-dres { display: flex; gap: 6px; flex-wrap: wrap; padding-bottom: 6px; }
  .ck-drawer .drow > span:last-child { text-align: right; min-width: 0; }
  .ck-wrap { word-break: break-all; }
  .ck-drawer a { color: var(--blue); text-decoration: none; }
  .ck-ua { font: 500 11.5px/1.5 ui-monospace, Menlo, monospace; background: var(--bg); border-radius: 8px; padding: 8px 10px; word-break: break-all; }
  @media (max-width: 1100px) { .ck-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 700px) { .ck-grid { grid-template-columns: 1fr; } .ck-f select, .ck-f input { flex: 1 1 100%; } }

  /* ---- Conversions ---- */
  body[data-route="conversions"] #page-title, body[data-route="conversions"] #crumbs { display: none; }
  .cv-note { font-size: 12.5px; background: var(--amber-soft); color: var(--amber-ink); border-radius: 12px; padding: 10px 14px; }
  .cv-big { display: flex; align-items: center; gap: 10px; padding: 4px 0 10px; } .cv-big b { font-size: 24px; letter-spacing: -.02em; }
  .cv-tl { display: flex; flex-direction: column; gap: 0; }
  .cv-tl > div { display: flex; gap: 10px; position: relative; padding: 0 0 12px 0; }
  .cv-tl > div:not(:last-child)::before { content: ''; position: absolute; left: 4px; top: 12px; bottom: 0; width: 2px; background: var(--line); }
  .cv-tl i { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; flex: none; }
  .cv-tl i.st-approved { background: #22c55e; } .cv-tl i.st-pending { background: #f59e0b; } .cv-tl i.st-rejected { background: #ef4444; }
  .cv-tl span { font-size: 12.5px; } .cv-tl b { text-transform: capitalize; } .cv-tl small { display: block; font-size: 11px; color: var(--muted); }
  @media (min-width: 1101px) { .cv .ck-grid { grid-template-columns: repeat(4, 1fr); } }

  /* ---- Settings, Domains, FB pages, Postback URLs ---- */
  body[data-route="settings"] #page-title, body[data-route="settings"] #crumbs, body[data-route="domains"] #page-title, body[data-route="domains"] #crumbs,
  body[data-route="fb-pages"] #page-title, body[data-route="fb-pages"] #crumbs, body[data-route="postback-urls"] #page-title, body[data-route="postback-urls"] #crumbs { display: none; }
  .db-top .pbtn { height: 38px; padding: 0 16px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px; }
  .db-top .pbtn svg { width: 15px; height: 15px; }
  #db-fun:empty { display: none; }
  .ck-via .ck-aff { display: inline-block; margin-top: 2px; font-size: 10.5px; font-weight: 700; color: #fff; background: #0054de; border-radius: 6px; padding: 0 6px; }
  .db-frow { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; } .db-src button.on { background: var(--blue) !important; color: #fff !important; }
  .nav-badge { margin-left: auto; background: #f59e0b; color: #fff; font-size: 10.5px; font-weight: 700; border-radius: 99px; padding: 1px 7px; }
  .af-view { margin-bottom: 2px; } .af-otbl tr.af-off td { opacity: .55; } .af-ti { display: flex; gap: 6px; } .af-ti input { min-width: 140px; padding: 5px 8px; border: 1px solid var(--line); border-radius: 7px; background: var(--card); color: inherit; }
  .af-sw { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12px; } .af-sw input { display: none; } .af-sw span { width: 34px; height: 19px; border-radius: 99px; background: #cbd5e1; position: relative; transition: background .2s; } .af-sw span::after { content: ''; position: absolute; top: 2px; left: 2px; width: 15px; height: 15px; border-radius: 50%; background: #fff; transition: left .2s; } .af-sw input:checked + span { background: #16a34a; } .af-sw input:checked + span::after { left: 17px; } .af-sw input:disabled + span { opacity: .4; }
  .af-as { border: 1px solid var(--line); border-radius: 11px; padding: 9px 11px; margin-bottom: 8px; } .af-as.off { opacity: .6; } .af-as1 b { display: block; font-size: 13px; } .af-as1 small { color: var(--muted); font-size: 11.5px; } .af-as2 { display: flex; gap: 6px; margin-top: 7px; }
  .af-ed { display: flex; align-items: center; gap: 6px; margin-top: 8px; flex-wrap: wrap; } .af-ed input { width: 90px; padding: 5px 7px; border: 1px solid var(--line); border-radius: 7px; background: var(--card); color: inherit; }
  .af-new { border: 1px dashed var(--line); border-radius: 11px; padding: 10px 11px; } .af-new select { width: 100%; margin-bottom: 8px; } .af-nr { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; } .af-nr label { font-size: 11px; color: var(--muted); } .af-nr input { width: 100%; margin-top: 3px; padding: 6px 8px; border: 1px solid var(--line); border-radius: 7px; background: var(--card); color: inherit; }
  .af-nb { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 9px; font-size: 12px; }
  .af-prow td { padding-top: 0 !important; border-top: 0 !important; } .af-po { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; color: var(--muted); background: var(--bg, #f1f5f9); border-radius: 8px; padding: 3px 4px 3px 9px; margin: 0 6px 4px 0; }
  .af-tr { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; } .af-tr label { font-size: 11px; color: var(--muted); display: flex; flex-direction: column; gap: 3px; } .af-tr select { min-width: 120px; }
  .af-modal.open { display: flex; align-items: flex-start; justify-content: center; padding: 40px 16px; overflow-y: auto; }
  .af-modal .drawer { position: relative; inset: auto; width: 980px; max-width: 100%; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 30px 80px -20px rgba(15,23,42,.45); padding: 20px 22px 22px; overflow: visible; animation: lbIn .15s ease; }
  .af-modal .ck-dh { padding-bottom: 6px; } .af-modal .cv-big { padding: 0 0 12px; border-bottom: 1px solid var(--line); margin-bottom: 14px; }
  .af-grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 14px; align-items: start; } .af-col { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
  .af-modal .dsec { border: 1px solid var(--line); border-radius: 10px; padding: 12px 14px; background: var(--card); }
  .af-modal .dsec h4 { margin-bottom: 10px; }
  @media (max-width: 860px) { .af-grid { grid-template-columns: 1fr; } }
  .af-spin { display: inline-block; width: 9px; height: 9px; border: 2px solid var(--blue); border-right-color: transparent; border-radius: 50%; animation: afspin .8s linear infinite; vertical-align: -1px; } @keyframes afspin { to { transform: rotate(360deg); } }
  .af-steps { margin: 0 0 8px; padding-left: 18px; font-size: 12px; color: var(--muted); line-height: 1.6; } .af-code { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 8px; padding: 8px 10px; border: 1px dashed var(--blue); border-radius: 8px; background: var(--blue-soft); } .af-code .mono { font-size: 15px; font-weight: 700; color: var(--blue); }
  /* Affiliate profile popup */
  .af-modal .drawer { padding: 0 !important; background: #f5f7fb; overflow: hidden; }
  body.dark .af-modal .drawer { background: var(--bg); }
  .af-modal .ck-dh { background: var(--card); padding: 20px 24px 12px; margin: 0; align-items: center; }
  .af-modal .ck-dh .af-av { width: 52px; height: 52px; font-size: 17px; border-radius: 12px; }
  .af-modal .ck-dh b { font-size: 18px; letter-spacing: -.01em; } .af-modal .ck-dh small { font-size: 12.5px; margin-top: 2px; }
  .af-modal .cv-big { background: var(--card); padding: 0 24px 14px !important; margin: 0 !important; gap: 8px; }
  .af-modal .cv-big .status { font-size: 12px; padding: 3px 10px; }
  .af-sum { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); background: var(--card); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
  .af-sum > div { padding: 11px 24px; border-right: 1px solid var(--line); min-width: 0; } .af-sum > div:last-child { border-right: 0; }
  .af-sum small { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); font-weight: 600; } .af-sum b { display: block; font-size: 13.5px; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .af-modal #af-msg { padding: 0 24px; } .af-modal #af-msg:empty { display: none; } .af-modal > .drawer > .oe-warn { margin: 12px 24px 0; }
  .af-modal .af-grid { padding: 18px 24px 24px; gap: 16px; } .af-modal .af-col { gap: 16px; }
  .af-modal .dsec { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px !important; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
  .af-modal .dsec h4 { font-size: 11.5px; color: var(--side-head, #0b1533); letter-spacing: .07em; margin: 0 0 12px; padding-bottom: 10px; border-bottom: 1px solid var(--line); }
  .af-modal .drow { display: grid; grid-template-columns: 130px minmax(0, 1fr); gap: 12px; padding: 7px 0; border-bottom: 1px dashed var(--line); font-size: 13px; align-items: baseline; }
  .af-modal .drow:last-child { border-bottom: 0; } .af-modal .drow > span:first-child { font-size: 12.5px; } .af-modal .drow > span:last-child { text-align: right; word-break: break-word; font-weight: 500; }
  .af-modal select, .af-modal input[type=number], .af-modal input[type=text], .af-modal textarea { height: 36px; padding: 0 12px; border: 1px solid #d5dbe5; border-radius: 8px; background-color: var(--card); color: var(--text); font: 13px Inter, sans-serif; outline: none; transition: border-color .15s, box-shadow .15s; }
  .af-modal select { appearance: none; -webkit-appearance: none; padding-right: 34px; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 11px center; cursor: pointer; }
  .af-modal textarea { height: auto; padding: 10px 12px; resize: vertical; width: 100%; }
  .af-modal select:focus, .af-modal input:focus, .af-modal textarea:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(0,84,222,.12); }
  .af-modal .af-tr { gap: 12px; } .af-modal .af-tr label { font-size: 11.5px; font-weight: 600; gap: 5px; } .af-modal .af-tr select { min-width: 140px; }
  .af-modal .af-new { border: 1px dashed #c8d3e4; border-radius: 10px; padding: 14px; background: #fafcff; } body.dark .af-modal .af-new { background: transparent; }
  .af-modal .af-new select { width: 100%; margin-bottom: 12px; } .af-modal .af-nr { gap: 10px; } .af-modal .af-nr label { font-size: 11.5px; font-weight: 600; } .af-modal .af-nr input { width: 100%; margin-top: 5px; }
  .af-modal .af-as { border-radius: 10px; padding: 12px 14px; } .af-modal .af-ed input { width: 100px; height: 32px; }
  .af-modal .mini { height: 30px; padding: 0 12px; border-radius: 6px; font-weight: 600; } .af-modal .pbtn { height: 34px; padding: 0 16px; }
  @media (max-width: 860px) { .af-sum { grid-template-columns: repeat(2, minmax(0, 1fr)); } .af-sum > div { border-bottom: 1px solid var(--line); } }
  .nav-badge.rq { background: #0054de; margin-left: 4px; } .nav-badge + .nav-badge { margin-left: 4px; }
  .af-rqt input.af-ri { width: 90px; height: 32px; padding: 0 8px; border: 1px solid #d5dbe5; border-radius: 7px; background: var(--card); color: inherit; }
  .af-rqd { margin-top: 14px; padding-top: 10px; border-top: 1px solid var(--line); font-size: 12px; color: var(--muted); display: flex; flex-direction: column; gap: 4px; } .af-rqd b { color: var(--text); } .af-rqd i { font-style: normal; }
  .af-preq { border: 1px solid #fcd34d; background: #fffbeb; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; display: flex; flex-direction: column; gap: 3px; font-size: 12.5px; } .af-preq b { color: #92400e; } .af-preq small { color: var(--muted); }
  .af-tsel { display: flex; gap: 6px; } .af-tsel select { height: 32px; padding: 0 28px 0 8px; border: 1px solid #d5dbe5; border-radius: 7px; background: var(--card); color: inherit; font-size: 12.5px; }
  .af-nt { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 10px; flex-wrap: wrap; } .af-nt span { font-size: 11.5px; font-weight: 600; color: var(--muted); }
  .af-pbf { display: flex; flex-direction: column; gap: 10px; } .af-pbf label { font-size: 11.5px; font-weight: 600; color: var(--muted); display: flex; flex-direction: column; gap: 5px; } .af-pbf input { width: 100%; font-family: ui-monospace, monospace !important; font-size: 12px !important; }
  .af-pbb { display: flex; gap: 8px; flex-wrap: wrap; } .af-ok { color: #15803d; font-size: 12.5px; font-weight: 600; padding: 4px 0; }
  .cn-off { display: flex; flex-direction: column; gap: 5px; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 14px; } .cn-off select { height: 38px; padding: 0 12px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); font-size: 13px; max-width: 520px; }
  .cn-info { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid var(--line); border-radius: 10px; margin-bottom: 12px; font-size: 13px; }
  .cn-head, .cn-row { display: grid; grid-template-columns: minmax(140px, 1fr) 28px minmax(220px, 1.4fr) 32px; gap: 8px; align-items: center; } .cn-head { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin-bottom: 6px; }
  .cn-row { margin-bottom: 8px; } .cn-row input, .cn-row select { height: 36px; padding: 0 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); font-size: 13px; width: 100%; } .cn-row input[data-f="key"] { font-family: ui-monospace, monospace; }
  .cn-v { display: flex; gap: 6px; } .cn-arr { text-align: center; color: var(--muted); font-weight: 700; }
  .cn-prev { margin-top: 14px; } .cn-prev small { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin-bottom: 5px; }
  .cn-prev code { display: block; padding: 10px 12px; border-radius: 8px; background: #010b20; color: #cbd5e1; font-size: 12.5px; word-break: break-all; } .cn-prev .k { color: #60a5fa; font-weight: 600; } .cn-prev .m { color: #fbbf24; font-weight: 600; } .cn-prev .b { color: #cbd5e1; }
  .cn-act { display: flex; align-items: center; gap: 8px; margin-top: 14px; } .cn-chip { display: inline-block; margin: 0 6px 4px 0; padding: 3px 8px; border-radius: 6px; background: var(--bg); font-size: 12px; } .cn-chip b { font-family: ui-monospace, monospace; }
  .af-tabs { margin: 0; } .af-n { font-size: 11px; opacity: .7; margin-left: 2px; } .af-q { margin-left: auto; min-width: 220px; padding: 7px 10px; border: 1px solid var(--line); border-radius: 9px; background: var(--card); color: inherit; }
  .af-tbl tbody tr { cursor: pointer; } .af-tbl tbody tr:hover { background: var(--blue-soft, #eff6ff); }
  .af-av { display: flex; align-items: center; justify-content: center; background: #0054de; color: #fff; font-weight: 700; font-size: 13px; border-radius: 10px; }
  .af-pw { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 12px 14px !important; } .af-pwv { font-size: 20px; font-weight: 700; letter-spacing: .06em; margin: 4px 0 8px; user-select: all; }
  .st-key { display: flex; gap: 6px; } .st-key input { flex: 1; min-width: 0; font-family: ui-monospace, monospace; font-size: 12px; }
  .st-kex > div { display: flex; align-items: center; gap: 8px; padding: 5px 0; border-bottom: 1px dashed var(--line); min-width: 0; } .st-kex small { flex: none; width: 150px; color: var(--muted); } .st-kex a { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11.5px; color: var(--blue); }
  .db-li { position: relative; }
  .db-cdel { position: absolute; right: 0; top: 50%; transform: translateY(-50%); display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid #fecaca; border-radius: 8px; background: var(--card); color: #dc2626; cursor: pointer; padding: 0; opacity: 0; pointer-events: none; transition: opacity .15s; }
  .db-cdel svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
  .db-li:hover .db-cdel { opacity: 1; pointer-events: auto; } .db-cdel:hover { background: #fee2e2; }
  @media (hover: none) { .db-cdel { opacity: .8; pointer-events: auto; } }
  .db-rv { font-style: normal; color: #b45309; font-weight: 600; } .cv-rvw { margin: 0 0 12px; } .cve-of { width: 100%; margin-bottom: 8px; }
  .db-funk .db-kpi.e b { color: #1d4ed8; } .db-funk .db-kpi.d b { color: #dc2626; }
  .db-funu { font-style: normal; font-weight: 600; color: #b45309; }
  @media (max-width: 600px) { #db-fun.db-funk { grid-template-columns: repeat(2, 1fr) !important; } }
  .db-kpi b.ok { color: var(--green-ink); } .db-kpi b.warn { color: var(--amber-ink); } .db-kpi b.bad { color: #dc2626; }
  .sp-k4 { grid-template-columns: repeat(4, 1fr); }
  .sp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
  .sp-f { display: flex; flex-direction: column; gap: 5px; font-size: 12.5px; font-weight: 600; margin-bottom: 14px; }
  .sp-f:last-child { margin-bottom: 0; }
  .sp-f input, .sp-f select { height: 38px; border: 1px solid var(--line); border-radius: 10px; padding: 0 11px; background: var(--card); color: var(--text); font: 400 13px Inter, sans-serif; }
  .sp-f input:focus, .sp-f select:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px var(--blue-soft); }
  .sp-f small { font-weight: 400; color: var(--muted); font-size: 11.5px; }
  .sp-ro { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; padding: 9px 0; border-top: 1px solid var(--line); } .sp-ro span { color: var(--muted); }
  .sp-save { margin-top: 16px; }
  .sp-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px; }
  .sp-card { display: flex; flex-direction: column; gap: 12px; } .sp-card.off { opacity: .6; }
  .sp-ch { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
  .sp-ch b { font-size: 14.5px; } .sp-ch small { display: block; font-size: 11.5px; color: var(--muted); margin-top: 2px; }
  .sp-kv { display: grid; grid-template-columns: auto 1fr; gap: 6px 14px; font-size: 12.5px; } .sp-kv > span { color: var(--muted); } .sp-kv > b { font-weight: 500; min-width: 0; }
  .sp-warn { color: #dc2626; font-weight: 600; }
  .sp-tags { display: flex; flex-wrap: wrap; gap: 5px; } .sp-tags span, .sp-tag { display: inline-block; font-size: 11px; background: var(--bg); border: 1px solid var(--line); border-radius: 999px; padding: 2px 9px; margin: 1px 0; white-space: nowrap; }
  .sp-note { font-size: 12px; color: var(--muted); background: var(--bg); border-radius: 8px; padding: 7px 10px; }
  .sp-act { display: flex; gap: 6px; justify-content: flex-end; border-top: 1px solid var(--line); padding-top: 10px; margin-top: auto; } .sp-act a.mini { text-decoration: none; }
  .sp-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; } .sp-bar .grow { flex: 1; } .sp-bar .ofsel { height: 36px; }
  .sp-tbl td { white-space: normal; vertical-align: top; } .sp-tbl td b { font-weight: 600; } .sp-tbl a { color: var(--blue); text-decoration: none; }
  .sp-tbl td.acts { white-space: nowrap; text-align: right; }
  .sp-pbl { display: flex; flex-direction: column; gap: 12px; }
  .sp-pb { border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; display: flex; flex-direction: column; gap: 10px; }
  .sp-pbf { display: flex; align-items: center; gap: 8px; font-size: 12px; flex-wrap: wrap; } .sp-pbf .grow { flex: 1; } .sp-pbf a.mini { text-decoration: none; }
  .sp-hint { font-size: 11.5px; color: var(--muted); }
  body[data-route="activity"] #page-title, body[data-route="activity"] #crumbs { display: none; }
  .al-day { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); padding: 14px 4px 6px; }
  .al-day:first-child { padding-top: 0; }
  .al-row { border: 1px solid var(--line); border-radius: 12px; margin-bottom: 6px; cursor: pointer; border-left: 3px solid var(--blue); }
  .al-row.created { border-left-color: #22c55e; } .al-row.deleted { border-left-color: #ef4444; }
  .al-row:hover { background: var(--bg); }
  .al-top { display: flex; align-items: center; gap: 10px; padding: 9px 12px; }
  .al-ic { font-size: 16px; width: 24px; text-align: center; flex: none; }
  .al-main { flex: 1; min-width: 0; } .al-main b { font-size: 13px; font-weight: 500; } .al-main b span { font-weight: 700; }
  .al-main small { display: block; font-size: 11.5px; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .al-auto { font-size: 10.5px; font-weight: 700; background: var(--bg); color: var(--muted); border-radius: 999px; padding: 2px 8px; }
  .al-when { text-align: right; font-size: 12px; flex: none; }
  .al-det { display: none; padding: 0 12px 12px 46px; cursor: default; } .al-row.open .al-det { display: block; }
  .al-det td { white-space: normal; word-break: break-word; vertical-align: top; }
  .al-from .mono { color: #b91c1c; text-decoration: line-through; text-decoration-color: rgba(185,28,28,.4); } .al-to .mono { color: var(--green-ink); }
  .al-meta { font-size: 11px; color: var(--muted); margin-top: 8px; }
  .mgrid label small { font-weight: 400; font-size: 11px; }
  @media (max-width: 900px) { .sp-grid { grid-template-columns: 1fr; } .sp-k4 { grid-template-columns: repeat(2, 1fr); } }

  /* ---- Link Builder ---- */
  body[data-route="link-builder"] #page-title, body[data-route="link-builder"] #crumbs { display: none; }
  .lb { display: flex; flex-direction: column; gap: 18px; max-width: 860px; margin: 6px auto 0; }
  .lb .oe-box { padding: 18px 22px 22px; border-radius: 16px; box-shadow: 0 1px 2px rgba(15,23,42,.04); transition: opacity .2s; }
  .lb .oe-box > header { padding-bottom: 14px; margin-bottom: 16px; }
  .lb .oe-box > header .grow { flex: 1; }
  .lb .oe-n { width: 30px; height: 30px; border-radius: 10px; font-size: 13px; }
  .lb .oe-box.done .oe-n { background: #dcfce7; color: #15803d; }
  .lb .oe-box.off { opacity: .55; pointer-events: none; }
  .lb-hero { text-align: center; padding: 10px 0 2px; }
  .lb-hero .ico { width: 48px; height: 48px; border-radius: 14px; margin: 0 auto 10px; display: grid; place-items: center; background: linear-gradient(135deg, var(--blue), #6366f1); color: #fff; box-shadow: 0 8px 20px rgba(59,130,246,.3); }
  .lb-hero .ico svg { width: 24px; height: 24px; stroke: #fff; }
  .lb-hero h2 { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -.01em; }
  .lb-hero p { margin: 4px 0 0; color: var(--muted); font-size: 13px; }
  .lb-steps { display: flex; align-items: center; justify-content: center; gap: 0; margin: 4px auto 2px; }
  .lb-steps .st { display: flex; align-items: center; gap: 7px; font-size: 12px; font-weight: 600; color: var(--muted); white-space: nowrap; }
  .lb-steps .st i { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; font-style: normal; font-size: 11.5px; font-weight: 700; background: var(--card); border: 1.5px solid var(--line); color: var(--muted); }
  .lb-steps .st.done { color: var(--text); } .lb-steps .st.done i { background: #22c55e; border-color: #22c55e; color: #fff; }
  .lb-steps .st.now { color: var(--blue); } .lb-steps .st.now i { border-color: var(--blue); color: var(--blue); background: var(--blue-soft); }
  .lb-steps .ln { width: 46px; height: 2px; background: var(--line); margin: 0 10px; border-radius: 2px; }
  .lb-steps .ln.done { background: #22c55e; }
  .lb-head { display: grid; grid-template-columns: 1fr 34px 1fr 34px; gap: 8px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); margin-bottom: 6px; }
  .lb-row { display: grid; grid-template-columns: 1fr 34px 1fr 34px; gap: 8px; align-items: center; margin-bottom: 8px; }
  .lb-row input, .lb-row select, .lb-pb input { height: 38px; border: 1px solid var(--line); border-radius: 10px; padding: 0 11px; background: var(--card); color: var(--text); font: 500 12.5px ui-monospace, Menlo, monospace; min-width: 0; width: 100%; }
  .lb-row input:focus, .lb-row select:focus, .lb-pb input:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px var(--blue-soft); }
  .lb-row input.bad { border-color: #f87171; }
  .lb-eq { color: var(--muted); font-weight: 700; text-align: center; }
  .lb-row .del { height: 34px; width: 34px; padding: 0; justify-content: center; }
  .lb-add { display: flex; gap: 8px; align-items: center; margin-top: 4px; }
  .lb-url { display: flex; flex-direction: column; gap: 10px; }
  .lb-urlbox { background: var(--bg); border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; }
  .lb-urlbox > div { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
  .lb-urlbox > div span { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
  .lb-urlbox code { display: block; font: 500 12px/1.6 ui-monospace, Menlo, monospace; word-break: break-all; }
  .lb-urlbox code .k { color: var(--blue); } .lb-urlbox code .m { color: #b45309; } .lb-urlbox code .b { color: var(--muted); }
  .lb-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 8px; margin-top: 4px; }
  .lb-info > div { background: var(--bg); border: 1px dashed var(--line); border-radius: 10px; padding: 8px 10px; font-size: 12.5px; min-width: 0; }
  .lb-info small { display: block; font-size: 10.5px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
  .lb-info b { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }
  .lb-tbl { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 4px; }
  .lb-tbl th { text-align: left; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 700; padding: 6px 8px; border-bottom: 1px solid var(--line); }
  .lb-tbl td { padding: 6px 8px; border-bottom: 1px solid var(--line); }
  .lb-tbl td.mono, .lb-pb .mono { font: 500 12px ui-monospace, Menlo, monospace; }
  .lb-ok { margin-top: 8px; font-size: 11.5px; color: #15803d; background: #f0fdf4; border-radius: 8px; padding: 6px 9px; }
  .lb-pb { display: flex; flex-direction: column; gap: 8px; }
  .lb-phead { grid-template-columns: 1fr 34px 1fr; margin-bottom: 0; }
  .lb-prow { display: grid; grid-template-columns: 1fr 34px 1fr; gap: 8px; align-items: center; }
  .lb-our { height: 38px; display: flex; align-items: center; gap: 8px; padding: 0 11px; border-radius: 10px; background: var(--bg); border: 1px solid var(--line); min-width: 0; cursor: not-allowed; user-select: all; }
  .lb-our code { font: 600 12.5px ui-monospace, Menlo, monospace; color: var(--text); }
  .lb-our small { margin-left: auto; font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .lb-our small em { color: #dc2626; font-style: normal; }
  .lb-our::before { content: ''; width: 11px; height: 11px; flex: none; opacity: .45; background: currentColor; -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M7 11V7a5 5 0 0 1 10 0v4h1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1zm2 0h6V7a3 3 0 0 0-6 0z'/%3E%3C/svg%3E") center/contain no-repeat; }
  .lb-prow.req input { border-color: color-mix(in srgb, var(--blue) 35%, var(--line)); }
  .lb-prow input:not(:placeholder-shown) { background: var(--blue-soft); }
  .lb-hide { display: none !important; }
  .lb-tabs { display: flex; justify-content: center; gap: 4px; margin: 2px auto 0; padding: 4px; background: var(--card); border: 1px solid var(--line); border-radius: 14px; width: max-content; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
  .lb-tabs button { display: inline-flex; align-items: center; gap: 7px; height: 36px; padding: 0 18px; border: 0; border-radius: 10px; background: transparent; color: var(--muted); font: 600 13px Inter, sans-serif; cursor: pointer; transition: background .15s, color .15s; }
  .lb-tabs button svg { width: 15px; height: 15px; }
  .lb-tabs button:hover { color: var(--text); }
  .lb-tabs button.on { background: var(--blue); color: #fff; box-shadow: 0 4px 12px rgba(59,130,246,.3); }
  .lb-tc { font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; display: inline-grid; place-items: center; background: var(--bg); color: var(--muted); }
  .lb-tc:empty { display: none; }
  .lb-tabs button.on .lb-tc { background: rgba(255,255,255,.25); color: #fff; }
  .lb-pane { display: flex; flex-direction: column; gap: 18px; }
  .lb-pane[style*="none"] { display: none !important; }
  #lb-msg a { color: var(--blue); font-weight: 600; }
  #lb-s4 { animation: lbIn .3s ease; }
  @keyframes lbIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
  .lb-next { margin-top: 4px; font-size: 12px; color: var(--muted); text-align: center; border: 1px dashed var(--line); border-radius: 10px; padding: 10px; }
  .lb-grp { border: 1px solid var(--line); border-radius: 12px; padding: 12px 14px 14px; margin-bottom: 10px; }
  .lb-gh { display: flex; align-items: baseline; gap: 8px; margin-bottom: 10px; list-style: none; }
  .lb-gh::-webkit-details-marker { display: none; }
  .lb-gh b { font-size: 12.5px; } .lb-gh small { font-size: 11.5px; color: var(--muted); }
  details.lb-grp > summary { cursor: pointer; margin-bottom: 0; }
  details.lb-grp > summary::before { content: '▸'; color: var(--muted); font-size: 11px; transition: transform .15s; display: inline-block; }
  details.lb-grp[open] > summary::before { transform: rotate(90deg); }
  details.lb-grp[open] > summary { margin-bottom: 10px; }
  .lb-cnt { font-size: 10.5px; font-weight: 700; color: var(--green-ink); background: var(--green-soft); border-radius: 999px; padding: 1px 7px; margin-left: 4px; }
  .lb-cnt:empty { display: none; }
  .lb-hq { height: 32px; border: 1px solid var(--line); border-radius: 9px; padding: 0 10px; background: var(--card); color: var(--text); font: 400 12.5px Inter, sans-serif; width: 200px; }
  .lb-hist .oe-n { background: var(--green-soft); color: var(--green-ink); }
  .lb-hist .oe-n svg { width: 15px; height: 15px; }
  #lb-hist { display: flex; flex-direction: column; gap: 12px; }
  .lb-hi { border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; }
  .lb-hi.flash { animation: lbFlash 2s ease; }
  @keyframes lbFlash { 0%, 40% { border-color: #22c55e; box-shadow: 0 0 0 3px var(--green-soft); } }
  .lb-hi-top { display: flex; align-items: center; gap: 10px; }
  .lb-hi-top > i { width: 10px; height: 10px; border-radius: 50%; flex: none; }
  .lb-hi-top .grow { flex: 1; min-width: 0; }
  .lb-hi-top b { display: block; font-size: 13.5px; } .lb-hi-top small { display: block; font-size: 11.5px; color: var(--muted); }
  .lb-hi-tags { display: flex; flex-wrap: wrap; gap: 6px; }
  .lb-hi-tags span { font-size: 11px; background: var(--bg); border: 1px solid var(--line); border-radius: 999px; padding: 2px 9px; }
  .lb-hi-tags span.pb { background: var(--blue-soft); color: var(--blue); border-color: transparent; font-weight: 600; }
  .lb-hi .lb-urlbox { padding: 8px 10px; } .lb-hi .lb-urlbox code { font-size: 11.5px; }
  @media (max-width: 760px) { .lb-hq { width: 130px; } }
  .lb-save { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; position: sticky; bottom: 16px; background: color-mix(in srgb, var(--card) 92%, transparent); backdrop-filter: blur(8px); border: 1px solid var(--line); border-radius: 16px; padding: 10px 12px 10px 18px; box-shadow: 0 10px 30px rgba(15,23,42,.12); }
  .lb-editing { margin-top: 10px; font-size: 12.5px; background: var(--amber-soft); color: var(--amber-ink); border-radius: 10px; padding: 8px 12px; }
  .lb-all { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); cursor: pointer; white-space: nowrap; }
  .lb-all input { accent-color: var(--blue); }
  .lb-save .pbtn { height: 38px; padding: 0 20px; border-radius: 4px; }
  .lb-save .grow { flex: 1; }
  @media (max-width: 640px) {
    .lb-steps .st span { display: none; } .lb-steps .ln { width: 28px; margin: 0 6px; }
    .lb .oe-box { padding: 14px 14px 16px; }
    .lb-head { display: none; }
    .lb-row { grid-template-columns: 1fr 1fr 34px; } .lb-row .lb-eq { display: none; }
    .lb-prow, .lb-phead { grid-template-columns: 1fr 1fr; } .lb-prow .lb-eq, .lb-phead span:nth-child(2) { display: none; } .lb-phead { display: grid; }
    .lb-our small { display: none; }
  }

  .plo { display: flex; align-items: center; gap: 10px; }
  .plo img { width: 34px; height: 44px; object-fit: contain; flex: none; }
  .plo-ph { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center; color: #fff; font-weight: 700; font-size: 12px; flex: none; }
  .plm { background: var(--card); border-radius: 16px; width: 1180px; max-width: 100%; height: 92vh; display: flex; flex-direction: column; overflow: hidden; }
  .plm-head { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-bottom: 1px solid var(--line); font-size: 13px; }
  .plm-head .grow { flex: 1; }
  .plm-frame { flex: 1; overflow: auto; background: var(--bg); display: flex; justify-content: center; padding: 14px; }
  .plm-frame iframe { border: 1px solid var(--line); background: #fff; border-radius: 10px; height: 100%; min-height: 600px; max-width: 100%; }
  /* ===== Favourites conversion cards: copied as-is from the reference tool (conversion-cards.html) ===== */
  .db-cc { --border: #e2e8f0; --text: #1e293b; --muted: #64748b; --accent: #2563eb; --panel: #fff; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif; color: var(--text); }
  .db-cc * { box-sizing: border-box; }
  .conv-live { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #ef4444; margin-left: 8px; flex-shrink: 0; animation: convLiveBlink 1.4s ease-in-out infinite; }
.net-dot { width: 4px; height: 4px; border-radius: 50%; background: #cbd5e1; flex-shrink: 0; margin: 0 5px; display: inline-block; vertical-align: middle; }
.conv-grid {
    display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px;
  }
.conv-card {
    position: relative; overflow: hidden; background: #fff;
    border: 1px solid var(--border); border-radius: 14px;
    box-shadow: 0 1px 3px rgba(15,23,42,0.05); transition: all 0.18s ease;
    
    display: flex; flex-direction: column; height: 100%;
  }
.conv-card::before { content:''; position:absolute; top:0; left:0; right:0; height:4px; background: linear-gradient(90deg,#16a34a,#22c55e,#4ade80); }
.conv-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,23,42,0.12); border-color: #cbd5e1; }
.conv-card-head {
    display: flex; align-items: center; gap: 11px; padding: 15px 16px 13px;
    border-bottom: 1px solid #f1f5f9;
  }
.conv-offer-meta { flex: 1; min-width: 0; }
.conv-offer-name { font-size: 15px; font-weight: 800; color: var(--text); line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv-offer-net { font-size: 11.5px; color: var(--muted); font-weight: 500; margin-top: 2px; }
.conv-rm {
    position: absolute; top: 10px; right: 10px; z-index: 3; width: 26px; height: 26px; padding: 0;
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
    border-radius: 8px; border: 1px solid rgba(255,255,255,0.18); background: rgba(255,255,255,0.08); color: #cbd5e1;
    opacity: 0; transition: all .12s;
  }
.conv-card:hover .conv-rm { opacity: 1; }
.conv-rm:hover { background: #dc2626; border-color: #ef4444; color: #fff; }
.conv-rm svg { width: 14px; height: 14px; }
.conv-card-body { padding: 14px 16px 16px; display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.conv-net-totals {
    display: flex; align-items: flex-end; justify-content: space-between; gap: 12px;
    padding: 12px 16px; margin: 0; background: linear-gradient(180deg,#f8fafc,#fff);
    border-bottom: 1px solid #f1f5f9;
  }
.conv-metric-value.cap-reached, .cob-metrics .cap-reached { color: #dc2626; }
.conv-cap-bars {
    display: flex; flex-direction: column; gap: 8px;
    padding: 12px 16px 14px; border-top: 1px solid #f1f5f9;
  }
.conv-cap-bar-head {
    display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700;
    color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px;
  }
.conv-cap-bar-track { height: 6px; border-radius: 999px; background: #eef1f6; overflow: hidden; }
.conv-cap-bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #f59e0b, #d97706); transition: width 0.2s ease; }
.conv-cap-bar.thr .conv-cap-bar-fill { background: linear-gradient(90deg, #3b82f6, #1d4ed8); }
.conv-cap-bar.reached .conv-cap-bar-fill { background: linear-gradient(90deg, #f87171, #dc2626); }
.conv-cap-bar.reached .conv-cap-bar-head span:last-child { color: #dc2626; }
.conv-cap-bar-note { margin-top: 5px; font-size: 11px; color: #475569; font-weight: 500; }
.conv-cap-bar-note b { font-weight: 800; color: #b45309; }
.cob .conv-cap-bars { padding: 8px 0 0; border-top: none; gap: 6px; }
.cob .conv-cap-bar-head { font-size: 9.5px; }
.cob .conv-cap-bar-track { height: 4px; }
.cob .conv-cap-bar-note { font-size: 10px; }
.conv-card-head { gap: 8px 12px; padding: 15px 16px 13px; align-items: center; flex-wrap: wrap; }
.conv-card-head .conv-offer-meta { flex: 1 1 170px; }
.conv-card-head .conv-offer-name { white-space: normal; overflow-wrap: anywhere; }
.conv-net-head { flex-wrap: wrap; row-gap: 8px; }
.conv-net-head .conv-net-meta { flex: 1 1 170px; min-width: 0; }
.conv-offer-name { font-size: 16px; }
.conv-offer-net, .conv-net-sub { display: flex; align-items: center; flex-wrap: wrap; margin-top: 4px; }
.cnet-i { display: inline-flex; align-items: center; gap: 4px; }
.cnet-i svg { width: 13px; height: 13px; color: #94a3b8; flex-shrink: 0; }
.conv-terms {
    flex-shrink: 0; display: flex; align-items: center; gap: 8px; padding: 6px 11px;
    border-radius: 10px; background: #f0fdf4; border: 1.5px solid #86efac; color: #16a34a;
  }
.conv-terms svg { width: 20px; height: 20px; flex-shrink: 0; }
.conv-terms span { display: block; font-size: 9.5px; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #166534; }
.conv-terms b { display: block; font-size: 13px; font-weight: 800; color: #14532d; line-height: 1.2; white-space: nowrap; max-width: 240px; overflow: hidden; text-overflow: ellipsis; }
.conv-tiles { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 10px; padding: 14px 16px; border-bottom: 1px solid #f1f5f9; }
.conv-tile { border-radius: 12px; padding: 10px 12px; min-width: 0; }
.conv-tile-k { display: flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 700; white-space: nowrap; min-width: 0; }
.conv-tile-k span { overflow: hidden; text-overflow: ellipsis; }
.conv-tile-k svg { width: 17px; height: 17px; flex-shrink: 0; }
.conv-tile-v { font-size: 20px; font-weight: 800; margin-top: 4px; color: var(--text); font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv-tile.conv { background: #eff6ff; }
.conv-tile.conv .conv-tile-k { color: #1e40af; }
.conv-tile.conv svg { color: #2563eb; }
.conv-tile.payout { background: #fffbeb; }
.conv-tile.payout .conv-tile-k { color: #92400e; }
.conv-tile.payout svg { color: #d97706; }
.conv-tile.cap { background: #f8fafc; }
.conv-tile.cap .conv-tile-k { color: #475569; }
.conv-tile.rev { background: #f0fdf4; }
.conv-tile.rev .conv-tile-k, .conv-tile.rev .conv-tile-v { color: #15803d; }
.conv-tile.rev svg { color: #16a34a; }
.conv-tile-v.cap-reached { color: #dc2626; }
.conv-offer-block .conv-cap-bar-head { font-size: 12px; color: var(--text); }
.conv-cap-bar-head .ccb-k { display: inline-flex; align-items: center; gap: 6px; }
.conv-cap-bar-head .ccb-k svg { width: 15px; height: 15px; color: #64748b; }
.conv-cap-bar-note {
    display: flex; align-items: center; gap: 8px; margin-top: 8px; padding: 8px 10px;
    border-radius: 9px; background: #f0fdf4; color: #334155; font-size: 12px;
  }
.conv-cap-bar-note svg { width: 16px; height: 16px; color: #16a34a; flex-shrink: 0; }
.conv-cap-bar-note b { color: #15803d; }
.cob .conv-cap-bar-note { padding: 5px 8px; font-size: 10.5px; margin-top: 5px; }
.cob .conv-cap-bar-note svg { width: 13px; height: 13px; }
.cob .conv-cap-bar-head .ccb-k svg { width: 12px; height: 12px; }
.conv-card::before, .conv-card.multi::before { display: none; }
.conv-card .conv-card-head, .conv-card .conv-net-head { background: linear-gradient(180deg, #1e293b, #0f172a); border-bottom-color: #0f172a; }
.conv-card .conv-card-head .conv-offer-name, .conv-card .conv-net-head .conv-net-name { color: #f1f5f9; }
.conv-card .conv-card-head .conv-offer-net, .conv-card .conv-net-head .conv-net-sub { color: #94a3b8; }
.conv-card .conv-card-head .cnet-i svg, .conv-card .conv-net-head .cnet-i svg { color: #64748b; }
.conv-card .conv-card-head .conv-terms, .conv-card .conv-net-head .conv-terms { background: rgba(34,197,94,0.10); border-color: rgba(74,222,128,0.45); color: #4ade80; }
.conv-card .conv-card-head .conv-terms span, .conv-card .conv-net-head .conv-terms span { color: #86efac; }
.conv-card .conv-card-head .conv-terms b, .conv-card .conv-net-head .conv-terms b { color: #dcfce7; }
.conv-card .conv-card-head .conv-fb, .conv-card .conv-card-head .conv-add, .conv-card .conv-card-head .conv-del {
    background: rgba(255,255,255,0.06); border-color: rgba(255,255,255,0.16); color: #cbd5e1;
  }
.conv-card .conv-card-head .conv-fb.on { background: rgba(59,130,246,0.18); border-color: rgba(147,197,253,0.5); color: #93c5fd; }
.conv-net-head { position: relative; }
.conv-offer-name:has(.conv-live-dot), .cob-name:has(.conv-live-dot) { display: flex; align-items: center; gap: 7px; min-width: 0; }
.conv-offer-name .cname-t, .cob-name .cname-t { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
@keyframes convCtxIn { from { opacity: 0; transform: scale(0.96); } to { opacity: 1; transform: scale(1); } }
@keyframes convLiveBlink { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }
@keyframes convLivePing { 0% { transform: scale(1); opacity: 0.6; } 100% { transform: scale(2.6); opacity: 0; } }
.conv-card.conv-dragging { opacity: .35; }
.conv-card.conv-drop-target { box-shadow: 0 0 0 3px #3b82f6; }
.conv-grid > .conv-card[draggable="true"] { cursor: grab; }
@media (max-width: 1700px) {
  .conv-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
@media (max-width: 1200px) {
  .conv-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 900px) {
  .conv-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
  .conv-grid { grid-template-columns: 1fr; }
}
.conv-card-head { padding: 12px 12px 10px; gap: 8px 10px; }
.conv-offer-name { font-size: 14.5px; }
.conv-card-head .conv-offer-meta, .conv-net-head .conv-net-meta { flex: 1 1 0; }
.conv-card-head .conv-terms, .conv-net-head .conv-terms { order: 3; flex: 1 1 100%; padding: 5px 9px; gap: 7px; }
.conv-terms svg { width: 17px; height: 17px; }
.conv-terms b { max-width: none; font-size: 12.5px; }
.conv-tiles { gap: 6px; padding: 10px 12px; }
.conv-tile { padding: 7px 8px; border-radius: 10px; }
.conv-tile-k { font-size: 10.5px; gap: 4px; }
.conv-tile-k svg { width: 13px; height: 13px; }
.conv-tile-v { font-size: 17px; margin-top: 2px; }
.conv-week { padding: 10px 12px; }
.conv-cap-bars { padding: 10px 12px 12px; }
.conv-cap-bar-note { padding: 6px 8px; font-size: 11px; }
.conv-week { padding: 12px 16px 14px; border-top: 1px solid #f1f5f9; }
.conv-week-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; }
.cw-day {
    position: relative; text-align: center; padding: 6px 2px 5px; border-radius: 8px;
    background: #f8fafc; border: 1px solid #eef2f7; cursor: pointer;
    transition: all 0.12s;
  }
.cw-day:hover { background: #eff6ff; border-color: #93c5fd; transform: translateY(-1px); }
.cw-day.has { background: #f0fdf4; border-color: #bbf7d0; }
.cw-day.has:hover { background: #dcfce7; }
.cw-day.today { border-color: #93c5fd; box-shadow: 0 0 0 2px rgba(37,99,235,0.12); }
.cw-dow { font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.03em; }
.cw-day.today .cw-dow { color: var(--accent); }
.cw-num { font-size: 15px; font-weight: 800; color: #cbd5e1; margin-top: 2px; font-variant-numeric: tabular-nums; }
.cw-day.has .cw-num { color: #15803d; }
.cw-plus {
    position: absolute; top: 2px; right: 4px; font-size: 12px; font-weight: 800;
    color: var(--accent); opacity: 0; transition: opacity 0.12s; line-height: 1;
  }
.cw-day:hover .cw-plus { opacity: 1; }
.cw-day.cw-extra { background: #fffbeb; border-color: #fde68a; }
.cw-day.cw-extra:hover { background: #fef3c7; border-color: #fcd34d; }
.cw-day.cw-extra .cw-dow { color: #b45309; }
.cw-day.cw-extra .cw-num { color: #d97706; }
.cw-day.cw-extra.has { background: #fef3c7; border-color: #fcd34d; }
.cw-day.cw-extra.has .cw-num { color: #b45309; }
.conv-offer-divider { height: 1px; background: linear-gradient(90deg, transparent, #e2e8f0, transparent); margin: 2px 0; }
.conv-card.multi::before { background: linear-gradient(90deg, #6366f1, #8b5cf6, #ec4899); }
.conv-net-head {
    display: flex; align-items: center; gap: 11px; padding: 12px 16px;
    background: linear-gradient(135deg, #eff6ff, #faf5ff);
    border-bottom: 1px solid #e2e8f0;
  }
.conv-net-logo {
    width: 36px; height: 36px; flex-shrink: 0; border-radius: 10px;
    background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 800; box-shadow: 0 4px 10px rgba(79,70,229,0.28);
  }
.conv-net-meta { flex: 1; min-width: 0; }
.conv-net-name { font-size: 15px; font-weight: 800; color: #1e293b; letter-spacing: -0.01em; }
.conv-net-sub { font-size: 11.5px; color: var(--muted); font-weight: 500; margin-top: 1px; }
.conv-card .conv-card-head, .conv-card .conv-net-head { padding: 12px 12px 12px; gap: 8px 10px; align-items: flex-start; }
.conv-card .conv-offer-name, .conv-card .conv-net-name { font-size: 15px; line-height: 1.25; letter-spacing: -0.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.conv-card .conv-offer-net, .conv-card .conv-net-sub { flex-wrap: nowrap; white-space: nowrap; overflow: hidden; margin-top: 4px; font-size: 11.5px; line-height: 1.35; }
.conv-card .conv-offer-net .cnet-i, .conv-card .conv-net-sub .cnet-i { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
.conv-net-count {
    flex-shrink: 0; background: var(--accent); color: #fff;
    padding: 4px 11px; border-radius: 999px; font-size: 11px; font-weight: 800;
  }
.cob { padding: 11px 16px 12px; }
.conv-card.multi .cob + .cob { border-top: 1px dashed #e5e9f0; }
.cob-sibling { border-left: 3px solid var(--accent-sib); padding-left: 13px; background: color-mix(in srgb, var(--accent-sib) 5%, transparent); }
.cob-sibling .cob-name { color: var(--accent-sib); }
.cob-adj { border-left: 3px dashed #d97706; padding-left: 13px; background: color-mix(in srgb, #d97706 5%, transparent); }
.cob-adj .cob-name { color: #b45309; }
.conv-offer-sibling { border-left: 3px solid var(--accent-sib); }
.conv-offer-sibling .conv-offer-name { color: var(--accent-sib); }
.cob-row { display: flex; align-items: center; gap: 11px; margin-bottom: 9px; }
.cob-logo {
    width: 32px; height: 32px; flex-shrink: 0; border-radius: 8px;
    background-image: linear-gradient(135deg, rgba(255,255,255,0.22), rgba(0,0,0,0.14));
    color: #fff; display: inline-flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 800; box-shadow: 0 3px 7px rgba(15,23,42,0.16);
  }
.cob-info { flex: 1; min-width: 0; }
.cob-name { font-size: 14px; font-weight: 800; color: var(--text); line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cob-metrics { font-size: 11.5px; color: var(--muted); font-weight: 500; margin-top: 2px; }
.cob-metrics b { color: #334155; font-weight: 800; }
.cob-rev { text-align: right; flex-shrink: 0; }
.cob-rev-label { font-size: 9px; font-weight: 800; color: #16a34a; text-transform: uppercase; letter-spacing: 0.05em; }
.cob-rev-val { font-size: 16px; font-weight: 800; color: #15803d; line-height: 1.05; font-variant-numeric: tabular-nums; }
.cob-del {
    flex-shrink: 0; width: 28px; height: 28px; padding: 6px; border-radius: 7px;
    background: #fff; border: 1px solid var(--border); color: #cbd5e1; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; transition: all 0.12s;
  }
.cob-del:hover { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
.cob-del svg { width: 13px; height: 13px; }
.cob-week { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.cw-day.sm { padding: 4px 1px 3px; }
.cw-day.sm .cw-dow { font-size: 9px; }
.cw-day.sm .cw-num { font-size: 13px; margin-top: 1px; }
.cw-day.sm .cw-plus { font-size: 10px; top: 1px; right: 3px; }
.conv-week-foot { margin-top: 9px; font-size: 12px; font-weight: 600; color: #b45309; }
.conv-week-foot b { font-weight: 800; }
.conv-week-foot.reached { color: #15803d; }
@keyframes connBlinkOk  { 0%, 100% { opacity: 1; } 50% { opacity: .25; } }
@keyframes connBlinkBad { 0% { opacity: 1; } 100% { opacity: .15; } }
@keyframes nyClockPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }
.conv-grid { align-items: stretch; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); }
.db-fr.solo .conv-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
.cc-img { width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; background: #fff; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(15,23,42,.18); }
.cc-img img { width: 100%; height: 100%; object-fit: contain; padding: 3px; }
.cc-img b { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 13px; font-weight: 800; }
.cc-img.sm { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #eef2f7; box-shadow: none; }
.conv-card .conv-card-head { flex-wrap: wrap; }
.db-cc .cw-day[data-mc] { cursor: pointer; } .db-cc .cw-day[data-mc]:hover { border-color: #93c5fd; background: #eff6ff; }
.db-cc .cw-day.later { opacity: .55; }
.db-cc .conv-cap-bars.cc-net { margin-top: auto; border-top: 1px solid #f1f5f9; padding: 10px; }
.db-cc .cc-net .conv-cap-bar-note { margin-top: 6px; padding: 5px 8px; font-size: 10.5px; } .db-cc .cc-net .conv-cap-bar-note svg { width: 12px; height: 12px; }
.mc { background: var(--card); color: var(--text); border-radius: 14px; width: min(560px, 100%); max-height: 90vh; overflow: auto; padding: 16px 18px; display: grid; gap: 8px; box-shadow: 0 20px 50px rgba(15,23,42,.3); }
.mc-h { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 4px; } .mc-h b { font-size: 15px; } .mc-h small { display: block; color: var(--muted); margin-top: 2px; }
.mc-l { display: grid; gap: 4px; font-size: 12px; font-weight: 600; color: var(--text); }
.mc-in { padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--card); color: var(--text); font: inherit; font-size: 13px; font-weight: 400; }
.mc-list { border: 1px solid var(--line); border-radius: 10px; max-height: 240px; overflow: auto; }
.mc-c { display: flex; gap: 10px; align-items: flex-start; padding: 8px 10px; border-bottom: 1px solid var(--line); cursor: pointer; font-size: 12.5px; } .mc-c:hover { background: var(--bg); }
.mc-c small { display: block; color: var(--muted); font-size: 11.5px; margin-top: 2px; } .mc-c.on { background: var(--blue-soft); }
.mc-r { width: 14px; height: 14px; border-radius: 50%; border: 2px solid #cbd5e1; flex: none; margin-top: 2px; } .mc-c.on .mc-r { border-color: var(--blue); background: radial-gradient(circle, var(--blue) 45%, transparent 50%); }
.mc-pad { padding: 10px; font-size: 12.5px; }
.mc-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.mc-f { display: flex; align-items: center; gap: 8px; margin-top: 6px; } .mc-f #mc-msg { flex: 1; font-size: 12px; }
/* Sleeker cards: bigger pictures, smaller and lighter text, less padding. */
.db-cc .cc-img { width: 58px; height: 58px; border-radius: 12px; }
.db-cc .cc-img.sm { width: 44px; height: 44px; border-radius: 10px; }
.db-cc .conv-card { border-radius: 12px; box-shadow: none; }
.db-cc .conv-card:hover { transform: none; box-shadow: 0 4px 14px rgba(15,23,42,.08); }
.db-cc .conv-card .conv-card-head, .db-cc .conv-card .conv-net-head { padding: 10px; gap: 10px; }
.db-cc .conv-card .conv-offer-name, .db-cc .conv-card .conv-net-name { font-size: 13px; font-weight: 700; }
.db-cc .conv-card .conv-offer-net, .db-cc .conv-card .conv-net-sub { font-size: 10.5px; margin-top: 3px; }
.db-cc .cnet-i svg { width: 11px; height: 11px; }
.db-cc .conv-tiles { padding: 8px 10px; gap: 5px; }
.db-cc .conv-tile { padding: 6px 7px; border-radius: 8px; }
.db-cc .conv-tile-k { font-size: 9.5px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
.db-cc .conv-tile-k svg { width: 11px; height: 11px; }
.db-cc .conv-tile-v { font-size: 14px; font-weight: 700; margin-top: 1px; }
.db-cc .conv-week { padding: 8px 10px; }
.db-cc .conv-week-grid, .db-cc .cob-week { gap: 3px; }
.db-cc .cw-day { padding: 4px 0 3px; border-radius: 6px; cursor: default; }
.db-cc .cw-day:hover { transform: none; background: #f8fafc; border-color: #eef2f7; }
.db-cc .cw-day.has:hover { background: #f0fdf4; border-color: #bbf7d0; }
.db-cc .cw-dow { font-size: 8.5px; font-weight: 700; }
.db-cc .cw-num { font-size: 12px; font-weight: 700; margin-top: 1px; }
.db-cc .cw-day.sm .cw-num { font-size: 11px; }
.db-cc .conv-cap-bars { padding: 8px 10px 10px; }
.db-cc .conv-cap-bar-head, .db-cc .conv-offer-block .conv-cap-bar-head { font-size: 9.5px; font-weight: 600; color: var(--muted); }
.db-cc .conv-cap-bar-head .ccb-k svg { width: 11px; height: 11px; }
.db-cc .conv-cap-bar-track { height: 4px; }
.db-cc .cob { padding: 9px 10px 10px; }
.db-cc .cob-row { gap: 9px; margin-bottom: 7px; }
.db-cc .cob-name { font-size: 12px; font-weight: 700; }
.db-cc .cob-metrics { font-size: 10.5px; } .db-cc .cob-metrics b { font-weight: 700; }
.db-cc .cob-rev-label { font-size: 8px; font-weight: 700; } .db-cc .cob-rev-val { font-size: 13px; font-weight: 700; }
@media (max-width: 1150px) { .db-fr.solo .conv-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 1000px) { .db-fr.solo .conv-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 640px) { .db-fr.solo .conv-grid { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs><linearGradient id="br-ig" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#FFD600"/><stop offset=".5" stop-color="#FF0069"/><stop offset="1" stop-color="#7638FA"/></linearGradient></defs></svg>
<aside class="side">
  <div class="brand"><img class="brand-logo" src="/images/brand/logo-900.png" alt="TopNotchAds"></div>
  <div class="side-scroll">
    <a class="nav-item" href="#dashboard" data-route="dashboard"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>Dashboard</a>

    <div class="side-head">CAMPAIGNS</div>
    <a class="nav-item" href="#networks" data-route="networks"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><line x1="12" y1="7.5" x2="6.2" y2="16.8"/><line x1="12" y1="7.5" x2="17.8" y2="16.8"/><line x1="7.5" y1="19" x2="16.5" y2="19"/></svg>Networks</a>
    <a class="nav-item" href="#identities" data-route="identities"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Identities</a>
    <a class="nav-item" href="#offers" data-route="offers"><svg class="i" viewBox="0 0 24 24"><path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>Offers</a>
    <a class="nav-item" href="#link-builder" data-route="link-builder"><svg class="i" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg>Link Builder</a>
    <a class="nav-item" href="#prelanders" data-route="prelanders"><svg class="i" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="12" y2="16"/></svg>Pre-landers</a>

    <div class="side-head">TRACKING</div>
    <a class="nav-item" href="#clicks" data-route="clicks"><svg class="i" viewBox="0 0 24 24"><path d="M9 9l11 4-5 2-2 5z"/><path d="M5 3v3M3 5h3M8 4l1 2M4 8l2 1"/></svg>Clicks</a>
    <a class="nav-item" href="#conversions" data-route="conversions"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/></svg>Conversions</a>
    <a class="nav-item" href="#postback-urls" data-route="postback-urls"><svg class="i" viewBox="0 0 24 24"><path d="M4 12h12"/><polyline points="12 8 16 12 12 16"/><path d="M20 5v14"/></svg>Postback URLs</a>
    <a class="nav-item" href="#domains" data-route="domains"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="3" y1="12" x2="21" y2="12"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18"/></svg>Domains</a>

    <div class="side-head">TOPNOTCHADS</div>
    <a class="nav-item" href="#affiliates" data-route="affiliates"><svg class="i" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 14.5a5 5 0 0 1 6 5.5"/></svg>Affiliates<span class="nav-badge" id="af-badge" hidden title="Signups waiting"></span><span class="nav-badge rq" id="af-badge2" hidden title="Offer requests waiting"></span></a>
    <a class="nav-item" href="#connectors" data-route="connectors"><svg class="i" viewBox="0 0 24 24"><path d="M9 7H6a3 3 0 0 0 0 6h3"/><path d="M15 7h3a3 3 0 0 1 0 6h-3"/><line x1="8" y1="10" x2="16" y2="10"/><path d="M12 14v6"/></svg>Connectors</a>

    <div class="side-head">ACCOUNTS</div>
    <a class="nav-item" href="#fb-pages" data-route="fb-pages"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M15 8h-2a2 2 0 0 0-2 2v11"/><line x1="9" y1="13" x2="15" y2="13"/></svg>FB Pages / Ad Accounts</a>

    <div class="side-head">TOOLS</div>
    <a class="nav-item" href="#settings" data-route="settings"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>Settings</a>
    <a class="nav-item" href="#activity" data-route="activity"><svg class="i" viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>Activity log</a>
  </div>
  <div class="side-user">
    <div class="avatar" id="side-av" style="background:var(--blue)">SA</div>
    <div class="who"><b id="side-name">Sadaqat A.</b><span>Admin</span></div>
    <a href="/logout.php" title="Log out"><svg class="i" viewBox="0 0 24 24"><path d="M10 4H5v16h5"/><polyline points="15 8 19 12 15 16"/><line x1="19" y1="12" x2="9" y2="12"/></svg></a>
  </div>
</aside>
<div class="scrim" onclick="document.body.classList.remove('side-open')"></div>

<div class="main">
  <div class="topbar">
    <button class="icon-btn" onclick="toggleSide()" title="Menu"><svg class="i" viewBox="0 0 24 24"><line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><line x1="4" y1="6" x2="4.01" y2="6"/><line x1="4" y1="12" x2="4.01" y2="12"/><line x1="4" y1="18" x2="4.01" y2="18"/></svg></button>
    <button class="icon-btn" title="Search (⌘K)" onclick="TB.open()"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg></button>
    <span class="kbd" style="cursor:pointer" onclick="TB.open()" title="Search">⌘K</span>
    <div class="grow"></div>
    <button class="icon-btn" onclick="toggleDark()" title="Dark mode"><svg class="i" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></button>
    <div class="nt-wrap"><button class="icon-btn" title="Theme colour" onclick="TB.pop('tb-theme', event)"><svg class="i" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.6 0-1.1-.9-1.4-.9-2.4 0-1 .8-1.5 1.8-1.5H17a4 4 0 0 0 4-4c0-4.7-4-8.5-9-8.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="14.5" cy="7" r="1"/></svg></button>
      <div class="nt-panel tb-pop" id="tb-theme"><div class="nt-head"><b>Theme colour</b><span>Saved on this browser</span></div><div class="tb-sw"><button type="button" data-c="#0054de" title="TopNotchAds"><i style="background:#0054de"></i><span>Brand</span></button><button type="button" data-c="#6366f1" title="Indigo"><i style="background:#6366f1"></i><span>Indigo</span></button><button type="button" data-c="#8b5cf6" title="Violet"><i style="background:#8b5cf6"></i><span>Violet</span></button><button type="button" data-c="#0d9488" title="Teal"><i style="background:#0d9488"></i><span>Teal</span></button><button type="button" data-c="#10b981" title="Emerald"><i style="background:#10b981"></i><span>Emerald</span></button><button type="button" data-c="#e11d48" title="Rose"><i style="background:#e11d48"></i><span>Rose</span></button><button type="button" data-c="#ea580c" title="Orange"><i style="background:#ea580c"></i><span>Orange</span></button><button type="button" data-c="#475569" title="Slate"><i style="background:#475569"></i><span>Slate</span></button></div></div></div>
    <div class="nt-wrap"><button class="icon-btn" id="nt-btn" title="Notifications" onclick="NT.toggle(event)"><svg class="i" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4z"/><path d="M10 21h4"/></svg><span class="badge-dot" id="nt-badge" style="display:none"></span></button>
      <div class="nt-panel" id="nt-panel"><div class="nt-head"><b>Notifications</b><span id="nt-count"></span></div><div class="nt-list" id="nt-list"><div class="db-empty">Loading…</div></div></div></div>
    <div class="nt-wrap"><button class="avatar tb-avb" id="tb-av" style="background:var(--blue)" onclick="TB.pop('tb-acct', event)" title="Account">SA</button>
      <div class="nt-panel tb-pop tb-acct" id="tb-acct"><div class="nt-head"><div><b id="tb-name">Sadaqat</b><span style="display:block">Admin</span></div></div>
        <a href="#settings" onclick="TB.closePops()"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg>Settings</a>
        <a href="#" onclick="toggleDark();TB.closePops();return false"><svg class="i" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><span id="tb-dark">Dark mode</span></a>
        <a href="#" onclick="TB.open();return false"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>Search<span class="kbd" style="margin-left:auto">⌘K</span></a>
        <a href="/logout.php" class="out"><svg class="i" viewBox="0 0 24 24"><path d="M10 4H5v16h5"/><polyline points="15 8 19 12 15 16"/><line x1="19" y1="12" x2="9" y2="12"/></svg>Log out</a></div></div>
  </div>
  <div class="tb-search" id="tb-search"><div class="tb-box"><div class="tb-in"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg><input id="tb-q" placeholder="Search pages, offers, networks, identities, domains…" autocomplete="off"><span class="kbd">Esc</span></div><div class="tb-res" id="tb-res"></div><div class="tb-foot"><span>↑↓ move</span><span>↵ open</span><span>⌘K toggle</span></div></div></div>

  <div class="content">
    <div class="page-title" id="page-title">Dashboard</div>
    <div class="crumbs" id="crumbs">TopNotchAds / Overview / Dashboard</div>
    <div id="view"></div>
  </div>
</div>

<div class="mback" id="nw-modal" onclick="if(event.target===this) NW.close()">
  <div class="mbox">
    <div class="mhead"><b id="nwm-title">Add Network</b><button class="icon-btn" onclick="NW.close()">✕</button></div>
    <div class="mgrid">
      <label>Network name *<input id="nwm-name" placeholder="e.g. ClickStack"></label>
      <label>Identity<input id="nwm-identity" placeholder="e.g. Ryan Foster"></label>
      <label>Payment terms<select id="nwm-terms"></select></label>
      <label>Min payout / threshold<input id="nwm-payout" placeholder="$1000"></label>
      <label>Account email<input id="nwm-email"></label>
      <label>Payment method<select id="nwm-method"></select></label>
      <label>FB page <span class="opt">optional</span><input id="nwm-fb"></label>
      <label>Tracker domain <span class="opt">optional</span><input id="nwm-tracker" placeholder="e.g. risingmax.net"></label>
      <label>State<select id="nwm-state" onchange="document.getElementById('nwm-since-wrap').style.display=this.value==='pending'?'':'none'"><option value="active">Active</option><option value="pending">Active but pending</option><option value="paused">Paused</option></select></label>
      <label id="nwm-since-wrap">Pending since<input id="nwm-since" type="date"></label>
      <label>Color <span class="opt">offer cards</span><input id="nwm-color" type="color" oninput="this.dataset.touched='1'"></label>
      <label class="full">Notes<textarea id="nwm-notes" rows="3"></textarea></label>
    </div>
    <div class="mfoot"><button class="tool-btn solid" onclick="NW.close()">Cancel</button><button class="pbtn" onclick="NW.save()">Save Network</button></div>
  </div>
</div>

<div class="mback" id="id-modal" onclick="if(event.target===this) ID.closeEdit()">
  <div class="idm">
    <div class="idm-hero">
      <button class="icon-btn idm-x" onclick="ID.closeEdit()" title="Close">✕</button>
      <label class="idm-avwrap" title="Upload picture">
        <span id="idm-av"></span>
        <span class="idm-cam"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
        <input type="file" accept="image/*" hidden onchange="ID.pickFile(this)">
      </label>
      <div class="idm-hero-txt">
        <div class="idm-kicker" id="idm-title">Edit Identity</div>
        <input id="idm-name" class="idm-nameinput" placeholder="Full name" oninput="if(!ID.avatarUri) ID.setAvatar('')">
        <div class="idm-statusseg" id="idm-statusseg">
          <button type="button" data-v="active"><i></i>Active</button><button type="button" data-v="paused"><i></i>Paused</button>
        </div>
        <button type="button" class="idm-link" onclick="ID.setAvatar('')">Remove picture</button>
      </div>
    </div>

    <div class="idm-body">
      <div class="idm-sec">
        <div class="idm-sechead">Contact</div>
        <div class="idm-field full"><span class="idm-lbl">Emails <em>press Enter after each</em></span><div class="chips" id="idm-emails" data-ph="name@example.com"></div></div>
        <div class="idm-field full"><span class="idm-lbl">Telegram <em>the picture is pulled automatically</em></span>
          <div class="pfx"><span>t.me/</span><input id="idm-tg" placeholder="username" onchange="ID.fetchTg()" onblur="ID.fetchTg()"></div>
          <span class="idm-hint" id="idm-tgmsg"></span></div>
        <div class="idm-field"><span class="idm-lbl">Phone <em>US</em></span><div class="pfx"><span>🇺🇸</span><input id="idm-phone" placeholder="+1 (555) 123-4567" inputmode="tel" oninput="this.value=ID.usPhone(this.value)"></div></div>
        <div class="idm-field"><span class="idm-lbl">Phone provider</span><input id="idm-provider" list="idm-providers" placeholder="e.g. Google Voice">
          <datalist id="idm-providers"><option>Google Voice</option><option>TextNow</option><option>T-Mobile</option><option>Verizon</option><option>AT&amp;T</option><option>Mint Mobile</option><option>Twilio</option><option>Hushed</option><option>Burner</option><option>TextFree</option></datalist></div>
      </div>

      <div class="idm-sec">
        <div class="idm-sechead">Work</div>
        <div class="idm-field full"><span class="idm-lbl">Media buyer ID</span><input id="idm-mb" class="mono-in" placeholder="e.g. RF_SA_US_934831"></div>
        <div class="idm-field"><span class="idm-lbl">Domains</span><div class="chips" id="idm-domains" data-ph="risingmax.net"></div></div>
        <div class="idm-field"><span class="idm-lbl">FB pages</span><div class="chips" id="idm-fb" data-ph="Daily Wellness"></div></div>
      </div>

      <div class="idm-sec">
        <div class="idm-sechead">Notes</div>
        <div class="idm-field full"><textarea id="idm-notes" rows="3" placeholder="Anything worth remembering about this account…"></textarea></div>
      </div>
    </div>

    <div class="idm-foot"><button class="tool-btn solid" onclick="ID.closeEdit()">Cancel</button><button class="pbtn" onclick="ID.save()">Save Identity</button></div>
  </div>
</div>

<div class="mback" id="of-modal" onclick="if(event.target===this) OF.close()" oninput="OF.dirty()" onchange="OF.dirty()">
  <div class="oe">
    <div class="oe-head">
      <div><div class="idm-kicker" id="ofm-title">Add Offer</div><div class="oe-sub">Everything about this offer in one place. Fields marked * are required.</div></div>
      <button class="icon-btn" onclick="OF.close()" title="Close">✕</button>
    </div>
    <div class="oe-body">
      <div class="oe-col">
        <section class="oe-box">
          <header><span class="oe-n">1</span><div><b>Basics</b><small>Name and where traffic goes</small></div></header>
          <div class="oe-grid">
            <label class="full">Offer name *<input id="ofm-name" placeholder="e.g. Forest Green Farms CBD" oninput="OF.preview()"></label>
            <label>Unique ID *<input id="ofm-id" class="mono-in" placeholder="forestgreenfarmscbd" oninput="OF.preview()"><small>Used in the traffic link. Can't change later.</small></label>
            <label>Domain<select id="ofm-domain" onchange="OF.preview()"><option>moneywise2026.com</option><option>mindframemedia.in</option><option>risingmax.net</option><option>trk.supplynutraplus.com</option><option value="direct">Direct (no domain)</option></select><small>Which of our domains the link is built on.</small></label>
            <div class="full oe-chain"><div class="oe-chain-h"><button type="button" class="tgl" id="ofm-fwd-on" onclick="OF.chainOpen=!OF.chainOpen;if(!OF.chainOpen)OF.chainTo='';OF.drawChain()"><span></span></button><b>Redirect entire offer</b><small>When on, all traffic on this offer's links goes to the offer you pick, with every parameter</small></div><div id="ofm-chain"></div></div>
            <div class="full oe-chain oe-aff" id="ofm-affw"><div class="oe-chain-h"><button type="button" class="tgl" id="ofm-aff-on" onclick="OF.toggleAff()"><span></span></button><b>Active for all affiliates</b><small id="ofm-affs">TopNotchAds: shows this offer in every affiliate's All Offers list. Saved at once.</small></div></div>
            <label class="full" id="ofm-linkw">Destination link *<input id="ofm-link" class="mono-in" placeholder="https://… the network's tracking link" oninput="OF.preview()"><small>Leave out network macros like {click_id}; our traffic link adds them.</small></label>
            <div class="full oe-var" id="ofm-varw"><div class="oe-var-h"><b>Landing pages</b><div class="oe-seg" id="ofm-vm"><button type="button" data-vm="0">Simple</button><button type="button" data-vm="1">Variations</button></div></div>
              <small class="muted" id="ofm-vsub">One landing page: the Destination link above.</small><div id="ofm-vars"></div></div>
          </div>
        </section>

        <section class="oe-box">
          <header><span class="oe-n">2</span><div><b>Network &amp; identity</b><small>Paused networks aren't listed</small></div></header>
          <div class="oe-grid">
            <label class="full">Network · identity<select id="ofm-net" onchange="OF.netInfo()"></select></label>
            <div class="full oe-info" id="ofm-netinfo"></div>
          </div>
        </section>

        <section class="oe-box">
          <header><span class="oe-n">3</span><div><b>Status &amp; launch</b><small>Which section the offer sits in</small></div></header>
          <div class="oe-grid">
            <label>Status<select id="ofm-stage"></select><small>This week = Favourites. Ready = launch on that Monday.</small></label>
            <label>Pre-lander<select id="ofm-pl" onchange="OF.preview()"><option value="">None</option><option value="needed">Pending (to be built)</option><option value="live">Live</option></select><small>Live adds a ?prelander=1 link.</small></label>
          </div>
        </section>

        <section class="oe-box">
          <header><span class="oe-n">4</span><div><b>Payout &amp; limits</b><small>What the network pays and allows</small></div></header>
          <div class="oe-grid three">
            <label>Payout<input id="ofm-payout" placeholder="$150"></label>
            <label>Conversion rate<input id="ofm-cr" placeholder="6-12%"></label>
            <label>Daily cap<input id="ofm-daily" type="number" min="0" placeholder="3"></label>
            <label>Weekly cap<input id="ofm-weekly" type="number" min="0" placeholder="—"></label>
            <label>Weekly threshold<input id="ofm-th" type="number" min="0" step="any" placeholder="1000"></label>
            <label>Threshold in<select id="ofm-thtype"><option value="conversions">Conversions</option><option value="balance">Balance ($)</option></select></label>
          </div>
        </section>
      </div>

      <div class="oe-col oe-side">
        <section class="oe-box">
          <header><span class="oe-n">5</span><div><b>Product image</b><small>Shown big on the card</small></div></header>
          <div class="oe-imgwrap"><div class="oe-img" id="ofm-img"></div></div>
          <div class="pimg-btns">
            <button type="button" class="pbtn" onclick="OF.findImages()">Find on offer site</button>
            <label class="tool-btn solid" style="cursor:pointer;margin:0">Upload<input type="file" accept="image/*" hidden onchange="OF.uploadImage(this)"></label>
            <button type="button" class="tool-btn" onclick="OF.clearImage()">Remove</button>
          </div>
          <div class="pfx" style="margin-top:8px"><span>Link</span><input id="ofm-imgurl" placeholder="Paste image address, press Enter" onkeydown="if(event.key==='Enter'){event.preventDefault();OF.saveImageUrl()}"><button type="button" class="mini" style="margin-right:6px" onclick="OF.saveImageUrl()">Use</button></div>
          <span class="idm-hint" id="ofm-imgmsg"></span>
          <div class="pimg-grid" id="ofm-cands"></div>
        </section>

        <section class="oe-box">
          <header><span class="oe-n">6</span><div><b>Traffic links</b><small>Live preview, copy when saved</small></div></header>
          <div id="ofm-links" class="oe-links"></div>
        </section>
      </div>
    </div>
    <div class="oe-diff" id="ofm-diff"></div>
    <div class="oe-foot"><span class="oe-sub" id="ofm-meta"></span><span class="grow"></span><button class="tool-btn solid" id="ofm-discard" onclick="OF.discard()" style="display:none">Discard changes</button><button class="tool-btn solid" onclick="OF.close()">Cancel</button><button class="pbtn" id="ofm-save" onclick="OF.save()">Save Offer</button></div>
  </div>
</div>

<script>
// ---------- Page projections: layout of each tab with sample data. Nothing is saved yet. ----------
const $ = id => document.getElementById(id);
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
const I = {
  search: '<svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>',
  plus: '<svg class="i" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
  copy: '<svg class="i" viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>',
  eye: '<svg class="i" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
  filter: '<svg class="i" viewBox="0 0 24 24"><polygon points="3 4 21 4 14 12 14 19 10 21 10 12"/></svg>',
};
const chip = (label, value, tone) => `<div class="kpi"><span>${label}</span><b class="${tone || ''}">${value}</b></div>`;
const kpis = arr => `<div class="kpis">${arr.join('')}</div>`;
const toolbar = (ph, extra) => `<div class="tools"><label class="search">${I.search}<input placeholder="${ph}"></label>${extra || ''}</div>`;
const btn = (label, cls) => `<button class="tool-btn ${cls || ''}">${label}</button>`;
const primary = label => `<button class="pbtn">${I.plus}${label}</button>`;
const pill = (txt, tone) => `<span class="status st-${tone}">${txt}</span>`;
const dot = c => `<span class="ndot" style="background:${c}"></span>`;
const table = (cols, rows) => `<div class="card"><div class="table-wrap"><table><thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead><tbody>${rows.map(r => `<tr>${r.map(c => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody></table></div></div>`;
const mono = t => `<code class="mono">${esc(t)}</code>`;
const copyBtn = () => `<button class="mini">${I.copy}</button>`;

const NETS = [['Mobidea', 'Ryan Foster', '#7c3aed'], ['MobPlus', 'Ryan Foster', '#0891b2'], ['Ad BRT', 'Ryan Foster', '#4f46e5'], ['ClickStack', 'Rajpurohit', '#b45309'], ['VIP Response', 'Rajpurohit', '#15803d'], ['Coastal Vista', 'Ryan Foster', '#65a30d']];

const VIEWS = {
  dashboard: { group: 'Overview', title: 'Dashboard', live: true, render: () => DB.html(), mount: () => DB.mount() },

  offers: { group: 'Campaigns', title: 'Offers', live: true, render: () => OF.html(), mount: () => OF.mount() },

  networks: { group: 'Campaigns', title: 'Networks', live: true, render: () => NW.html(), mount: () => NW.mount() },

  prelanders: { group: 'Campaigns', title: 'Pre-landers', live: true, render: () => PL.html(), mount: () => PL.mount() },

  'link-builder': { group: 'Campaigns', title: 'Link Builder', live: true, render: () => LB.html(), mount: () => LB.mount() },

  clicks: { group: 'Tracking', title: 'Clicks', live: true, render: () => CK.html(), mount: () => CK.mount() },

  conversions: { group: 'Tracking', title: 'Conversions', live: true, render: () => CV.html(), mount: () => CV.mount() },

  'postback-urls': { group: 'Tracking', title: 'Postback URLs', live: true, render: () => PU.html(), mount: () => PU.mount() },

  domains: { group: 'Tracking', title: 'Domains', live: true, render: () => DM.html(), mount: () => DM.mount() },

  identities: { group: 'Campaigns', title: 'Identities', live: true, render: () => ID.html(), mount: () => ID.mount() },

  'fb-pages': { group: 'Accounts', title: 'FB Pages / Ad Accounts', live: true, render: () => FBP.html(), mount: () => FBP.mount() },

  connectors: { group: 'TopNotchAds', title: 'Connectors', live: true, render: () => CN.html(), mount: () => CN.mount() },
  affiliates: { group: 'TopNotchAds', title: 'Affiliates', live: true, render: () => AF.html(), mount: () => AF.mount() },

  settings: { group: 'Tools', title: 'Settings', live: true, render: () => ST.html(), mount: () => ST.mount() },
  activity: { group: 'Tools', title: 'Activity log', live: true, render: () => AL.html(), mount: () => AL.mount() },
};


// ---------- Networks (live: networks-api.php, same data as the old Networks page) ----------
const NW = {
  list: [], loaded: false, q: '', state: '', ident: '', editingId: null, clone: false,
  TERMS: ['Weekly Net-0', 'Weekly Net-1', 'Weekly Net-2', 'Weekly Net-3', 'Weekly Net-4', 'Weekly Net-5', 'Weekly Net-6', 'Weekly Net-7', 'Monthly Net-7', 'Monthly Net-15', 'Monthly Net-30'],
  METHODS: ['Wire', 'ACH', 'USDT'],
  FB: '<svg class="mi" viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#1877F2"/><path fill="#fff" d="M13.4 19v-6h2l.3-2.4h-2.3V9.1c0-.7.2-1.2 1.2-1.2h1.2V5.8c-.2 0-1-.1-1.8-.1-1.8 0-3 1.1-3 3.1v1.8h-2V13h2v6h2.4z"/></svg>',
  TRK: '<svg class="mi" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
  METHOD_TONE: { wire: ['#eff6ff', '#1d4ed8', '#bfdbfe'], ach: ['#f5f3ff', '#6d28d9', '#ddd6fe'], usdt: ['#ecfdf5', '#047857', '#a7f3d0'] },

  state_(n) { return n.enabled === false ? 'paused' : (n.pendingSince ? 'pending' : 'active'); },
  today() { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
  fmtDate(ymd) { const [y, m, d] = ymd.split('-').map(Number); return new Date(y, m - 1, d).toLocaleDateString(undefined, { day: 'numeric', month: 'short' }); },
  daysSince(ymd) { const [y, m, d] = ymd.split('-').map(Number); const n = new Date(); return Math.round((new Date(n.getFullYear(), n.getMonth(), n.getDate()) - new Date(y, m - 1, d)) / 86400000); },

  async api(body) {
    const r = await fetch('networks-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    if (!r.ok) { const e = await r.json().catch(() => ({})); throw new Error(e.error || ('HTTP ' + r.status)); }
    return r.json();
  },
  async load() {
    const r = await fetch('networks-api.php?raw=1');
    this.list = r.ok ? await r.json() : [];
    this.loaded = true;
    this.draw();
  },

  html() {
    return `<div id="nw-kpis" class="kpis"></div>
      <div class="tools nw-tools">
        <label class="search">${I.search}<input id="nw-q" placeholder="Search name, identity, email, FB page, notes…" value="${esc(this.q)}"></label>
        <div class="seg" id="nw-state">${[['active', 'Active'], ['pending', 'Pending'], ['', 'All']].map(([v, l]) => `<button data-v="${v}" class="${v === this.state ? 'on' : ''}">${l}</button>`).join('')}</div>
        <select id="nw-ident" class="fsel"><option value="">All identities</option></select>
        <span class="grow"></span>
        <button class="pbtn" id="nw-add">${I.plus}Add Network</button>
      </div>
      <div class="card"><div class="table-wrap"><table class="nw-table">
        <thead><tr><th>State</th><th>Network</th><th>Identity</th><th>Payment Terms</th><th>Min Payout</th><th>FB Page / Tracker</th><th>Notes</th><th></th></tr></thead>
        <tbody id="nw-rows"><tr><td colspan="8" class="muted" style="text-align:center;padding:24px">Loading…</td></tr></tbody>
      </table></div></div>`;
  },
  mount() {
    $('nw-q').oninput = e => { this.q = e.target.value; this.draw(); };
    $('nw-state').onclick = e => {
      const b = e.target.closest('button'); if (!b) return;
      this.state = b.dataset.v;
      $('nw-state').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
      this.draw();
    };
    $('nw-ident').onchange = e => { this.ident = e.target.value; this.draw(); };
    $('nw-add').onclick = () => this.open(null, false);
    this.load();
  },

  pills(v) {
    const list = String(v || '').split(/[,/]/).map(x => x.trim()).filter(Boolean);
    return list.length ? '<div class="pm-pills">' + list.map(m => { const c = this.METHOD_TONE[m.toLowerCase()] || ['#f1f5f9', '#475569', '#e2e8f0']; return `<span class="pm" style="background:${c[0]};color:${c[1]};border-color:${c[2]}">${esc(m)}</span>`; }).join('') + '</div>' : '';
  },

  draw() {
    if (!$('nw-rows')) return;
    const L = this.list.filter(n => !n.deleted);
    // identity filter options
    const idents = [...new Set(L.map(n => (n.identity || '').trim()).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    const sel = $('nw-ident');
    sel.innerHTML = '<option value="">All identities</option>' + idents.map(i => `<option${i === this.ident ? ' selected' : ''}>${esc(i)}</option>`).join('');
    const cnt = { active: 0, pending: 0, paused: 0 };
    L.forEach(n => cnt[this.state_(n)]++);
    $('nw-kpis').innerHTML = chip('Networks', L.length) + chip('Active', cnt.active, 'ok') + chip('Pending', cnt.pending, 'warn') + chip('Paused', cnt.paused);

    const q = this.q.trim().toLowerCase(), RANK = { active: 0, pending: 1, paused: 2 };
    const rows = L.filter(n => (!this.state || this.state_(n) === this.state) && (!this.ident || (n.identity || '').trim() === this.ident)
        && (!q || [n.name, n.identity, n.email, n.paymentTerms, n.fbPage, n.trackerDomain, n.notes].some(v => (v || '').toLowerCase().includes(q))))
      .sort((a, b) => RANK[this.state_(a)] - RANK[this.state_(b)] || (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' }) || (a.identity || '').localeCompare(b.identity || '', undefined, { sensitivity: 'base' }));

    $('nw-rows').innerHTML = rows.map(n => {
      const st = this.state_(n), id = esc(n.id);
      const label = st === 'pending' ? `<span class="stl warn sm">since ${esc(this.fmtDate(n.pendingSince))} · ${this.daysSince(n.pendingSince)}d</span>` : '';
      const dd = `<select class="stsel ${st}" data-state="${id}">` + ['active', 'pending', 'paused'].map(x => `<option value="${x}"${x === st ? ' selected' : ''}>${x[0].toUpperCase() + x.slice(1)}</option>`).join('') + '</select>';
      const meta = (n.fbPage || n.trackerDomain) ? (n.fbPage ? `<div class="meta-line" title="FB Page">${NW.FB}${esc(n.fbPage)}</div>` : '') + (n.trackerDomain ? `<div class="meta-line" title="Tracker Domain">${NW.TRK}${esc(n.trackerDomain)}</div>` : '') : '<span class="muted">—</span>';
      return `<tr class="${st === 'paused' ? 'dim' : ''}">
        <td class="keep">${dd}${label}</td>
        <td><span class="ndot" style="background:${esc(n.color || '#94a3b8')}"></span><b>${esc(n.name)}</b></td>
        <td><b>${esc(n.identity || '—')}</b>${n.email ? `<div class="muted sm-email">${esc(n.email)}</div>` : ''}</td>
        <td>${n.paymentTerms ? esc(n.paymentTerms) : '<span class="muted">—</span>'}${this.pills(n.paymentMethods)}</td>
        <td><b>${esc(n.minPayout || '—')}</b></td>
        <td>${meta}</td>
        <td class="notes">${n.notes ? esc(n.notes).replace(/\n/g, '<br>') : '<span class="muted">—</span>'}</td>
        <td class="keep acts"><button class="mini" data-edit="${id}" title="Edit">Edit</button><button class="mini" data-clone="${id}" title="Clone with another identity">${I.copy}</button><button class="mini del" data-del="${id}" title="Delete">✕</button></td>
      </tr>`;
    }).join('') || `<tr><td colspan="8" class="muted" style="text-align:center;padding:24px">${this.loaded ? 'No networks match.' : 'Loading…'}</td></tr>`;

    $('nw-rows').onclick = e => {
      const t = e.target.closest('button'); if (!t) return;
      if (t.dataset.cycle) this.cycle(t.dataset.cycle);
      else if (t.dataset.edit) this.open(this.find(t.dataset.edit), false);
      else if (t.dataset.clone) this.open(this.find(t.dataset.clone), true);
      else if (t.dataset.del) this.del(t.dataset.del);
    };
    $('nw-rows').onchange = e => { const t = e.target; if (t.dataset && t.dataset.state) this.setState(t.dataset.state, t.value); };
  },
  find(id) { return this.list.find(n => n.id === id); },

  async setState(id, want) {
    const n = this.find(id); if (!n || this.state_(n) === want) return;
    const prev = { enabled: n.enabled, pendingSince: n.pendingSince };
    const next = want === 'pending' ? { enabled: true, pendingSince: this.today() } : want === 'paused' ? { enabled: false, pendingSince: '' } : { enabled: true, pendingSince: '' };
    Object.assign(n, next); this.draw();
    try { await this.api({ _action: 'update', id, ...next }); } catch (e) { Object.assign(n, prev); this.draw(); alert('Failed: ' + e.message); }
  },
  async del(id) {
    const n = this.find(id);
    if (!n || !confirm('Delete network "' + n.name + (n.identity ? ' · ' + n.identity : '') + '"?')) return;
    try { await this.api({ _action: 'delete', id }); await this.load(); } catch (e) { alert('Delete failed: ' + e.message); }
  },

  // ---- add / edit / clone modal ----
  selectWithLegacy(sel, options, value) {
    sel.innerHTML = '<option value="">— select —</option>' + options.map(o => `<option>${esc(o)}</option>`).join('')
      + (value && !options.includes(value) ? `<option>${esc(value)}</option>` : '');
    sel.value = value || '';
  },
  open(n, clone) {
    this.editingId = n && !clone ? n.id : null; this.clone = !!clone;
    $('nwm-title').textContent = clone ? 'Clone Network' : n ? 'Edit Network' : 'Add Network';
    $('nwm-name').value = n ? n.name || '' : '';
    $('nwm-identity').value = n && !clone ? n.identity || '' : '';
    this.selectWithLegacy($('nwm-terms'), this.TERMS, n ? n.paymentTerms : '');
    $('nwm-payout').value = n ? n.minPayout || '' : '';
    $('nwm-email').value = n ? n.email || '' : '';
    this.selectWithLegacy($('nwm-method'), this.METHODS, n ? n.paymentMethods : '');
    $('nwm-color').value = (n && !clone && n.color) || '#94a3b8';
    $('nwm-color').dataset.touched = '';
    $('nwm-fb').value = n ? n.fbPage || '' : '';
    $('nwm-tracker').value = n ? n.trackerDomain || '' : '';
    $('nwm-state').value = n ? this.state_(n) : 'active';
    $('nwm-since').value = (n && n.pendingSince) || this.today();
    $('nwm-since-wrap').style.display = $('nwm-state').value === 'pending' ? '' : 'none';
    $('nwm-notes').value = n ? n.notes || '' : '';
    $('nw-modal').classList.add('open');
    (clone ? $('nwm-identity') : $('nwm-name')).focus();
  },
  close() { $('nw-modal').classList.remove('open'); },
  async save() {
    const name = $('nwm-name').value.trim();
    if (!name) { alert('Network name required'); return; }
    if (this.clone && !$('nwm-identity').value.trim()) { alert('Enter the account holder identity for the clone'); $('nwm-identity').focus(); return; }
    const st = $('nwm-state').value;
    const body = {
      _action: this.editingId ? 'update' : 'create', id: this.editingId,
      name, identity: $('nwm-identity').value, paymentTerms: $('nwm-terms').value, minPayout: $('nwm-payout').value,
      email: $('nwm-email').value, paymentMethods: $('nwm-method').value, fbPage: $('nwm-fb').value, trackerDomain: $('nwm-tracker').value,
      enabled: st !== 'paused', pendingSince: st === 'pending' ? ($('nwm-since').value || this.today()) : '', notes: $('nwm-notes').value,
    };
    // A new network gets an unused color from the server unless one was picked.
    if (this.editingId || $('nwm-color').dataset.touched) body.color = $('nwm-color').value;
    if (this.clone) { const src = this.list.find(n => n.name === name); if (src && src.status) body.status = src.status; }
    try { await this.api(body); this.close(); await this.load(); } catch (e) { alert('Save failed: ' + e.message); }
  },
};

// ---------- Identities (live: identities-api.php + networks, offers, clicks, conversions) ----------
const ID = {
  list: [], nets: [], offers: [], conv: [], clicks: { week: {}, month: {}, all: {} },
  q: '', status: '', open_: null, editing: null, loaded: false,
  lc: v => (v || '').toLowerCase().trim(),
  initials: n => (n || '?').split(/\s+/).map(x => x[0]).join('').slice(0, 2).toUpperCase(),
  ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
  ranges() {
    const t = new Date(); t.setHours(0, 0, 0, 0);
    const mon = new Date(t); mon.setDate(t.getDate() - ((t.getDay() + 6) % 7));
    const m1 = new Date(t.getFullYear(), t.getMonth(), 1);
    return { today: this.ymd(t), week: this.ymd(mon), month: this.ymd(m1) };
  },
  netState: n => n.enabled === false ? 'paused' : (n.pendingSince ? 'pending' : 'active'),

  async load() {
    const r = this.ranges();
    const get = u => fetch(u).then(x => x.ok ? x.json() : null).catch(() => null);
    const [ids, nets, offers, sw, sm, sa, pb] = await Promise.all([
      get('identities-api.php'), get('networks-api.php?raw=1'), get('offers-api.php'),
      get('stats-api.php?from=' + r.week + '&to=' + r.today), get('stats-api.php?from=' + r.month + '&to=' + r.today), get('stats-api.php?from=2020-01-01&to=' + r.today),
      get('postbacks-api.php?from=2020-01-01&to=' + r.today)]);
    this.list = ids || []; this.nets = (nets || []).filter(n => !n.deleted); this.offers = (offers || []).filter(o => !o.deleted);
    const byOffer = d => Object.fromEntries(((d && d.offers) || []).map(o => [o.offerId, o.valid]));
    this.clicks = { week: byOffer(sw), month: byOffer(sm), all: byOffer(sa) };
    this.conv = (pb && pb.conversions) || [];
    this.loaded = true;
    this.draw();
    if (this.open_) this.showPanel(this.open_);
  },
  netsOf(name) { return this.nets.filter(n => this.lc(n.identity) === this.lc(name)); },
  offersOf(name) { return this.offers.filter(o => this.lc(o.account) === this.lc(name)); },
  perf(name, from) {
    const ids = new Set(this.offersOf(name).map(o => o.id));
    const key = from === 'week' ? 'week' : from === 'month' ? 'month' : 'all';
    const clicks = [...ids].reduce((s, id) => s + (this.clicks[key][id] || 0), 0);
    const r = this.ranges(), since = key === 'all' ? '' : r[key];
    const cs = this.conv.filter(c => {
      const oid = (c.click && c.click.offerId) || c.offerId;
      return ids.has(oid) && (!since || (c.firstTs || c.ts || '').slice(0, 10) >= since);
    });
    const n = st => cs.filter(c => c.status === st).length;
    return { clicks, sales: cs.length, approved: n('approved'), pending: n('pending') + n('hold') };
  },
  emailsOf(p) { return p.emails && p.emails.length ? p.emails : [...new Set(this.netsOf(p.name).map(n => n.email).concat(this.offersOf(p.name).map(o => o.accountEmail)).filter(Boolean))]; },
  avatar(p, size) { return p.avatar ? `<img class="idav" style="width:${size}px;height:${size}px" src="${p.avatar}" alt="">` : `<span class="idav ini" style="width:${size}px;height:${size}px;font-size:${Math.round(size / 2.6)}px">${esc(this.initials(p.name))}</span>`; },
  money: v => '$' + Math.round(v).toLocaleString('en-US'),

  html() {
    return `<div id="id-kpis" class="kpis"></div>
      <div class="tools nw-tools">
        <label class="search">${I.search}<input id="id-q" placeholder="Search name, email, network…" value="${esc(this.q)}"></label>
        <div class="seg" id="id-status">${[['active', 'Active'], ['paused', 'Paused'], ['', 'All']].map(([v, l]) => `<button data-v="${v}" class="${v === this.status ? 'on' : ''}">${l}</button>`).join('')}</div>
        <span class="grow"></span>
        <button class="pbtn" id="id-add">${I.plus}Add Identity</button>
      </div>
      <div class="cards" id="id-cards"><div class="muted">Loading…</div></div>
      <div class="drawer-back" id="id-drawer" onclick="if(event.target===this) ID.closePanel()"><div class="drawer" id="id-panel"></div></div>`;
  },
  mount() {
    $('id-q').oninput = e => { this.q = e.target.value; this.draw(); };
    $('id-status').onclick = e => { const b = e.target.closest('button'); if (!b) return; this.status = b.dataset.v; $('id-status').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); this.draw(); };
    $('id-add').onclick = () => this.edit(null);
    $('id-cards').onchange = e => { const t = e.target; if (t.dataset && t.dataset.status) this.setStatus(t.dataset.status, t.value); };
    $('id-cards').onclick = e => { const c = e.target.closest('[data-open]'); if (c && !e.target.closest('button, select, [data-copy]')) this.showPanel(c.dataset.open); const b = e.target.closest('[data-copy]'); if (b) this.copy(b.dataset.copy, b); const ed = e.target.closest('[data-edit]'); if (ed) this.edit(this.find(ed.dataset.edit)); };
    this.load();
  },

  draw() {
    if (!$('id-cards')) return;
    const q = this.lc(this.q);
    const rows = this.list.filter(p => (!this.status || (p.status || 'active') === this.status)
      && (!q || [p.name, ...this.emailsOf(p), ...this.netsOf(p.name).map(n => n.name), p.telegram, p.mediaBuyerId].some(v => this.lc(v).includes(q))));
    $('id-kpis').innerHTML = chip('Identities', this.list.length) + chip('Active', this.list.filter(p => (p.status || 'active') === 'active').length, 'ok')
      + chip('Paused', this.list.filter(p => p.status === 'paused').length, 'warn');

    const card = p => {
      const nets = this.netsOf(p.name), cnt = { active: 0, pending: 0, paused: 0 };
      nets.forEach(n => cnt[this.netState(n)]++);
      const live = this.offersOf(p.name).filter(o => o.enabled !== false).length;
      const pl = this.offersOf(p.name).filter(o => o.enabled !== false && o.prelander === 'live').length, em = this.emailsOf(p)[0] || '';
      const st = p.status || 'active';
      const icNet = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="6" cy="15" r="2.5"/><circle cx="12" cy="7" r="2.5"/><circle cx="18" cy="15" r="2.5"/><path d="M8 13.5l2.6-4.2M13.4 9.3l2.6 4.2"/></svg>';
      const icOff = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 4h6a2 2 0 0 1 2 2v1h2a2 2 0 0 1 2 2v3H3V9a2 2 0 0 1 2-2h2V6a2 2 0 0 1 2-2zm0 3h6V6H9z"/><path d="M3 13.5h7v1.5h4v-1.5h7V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>';
      const icCal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2.5"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M7.5 14h1M11.5 14h1M15.5 14h1M7.5 17.5h1M11.5 17.5h1"/></svg>';
      const icClock = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>';
      const icPause = '<svg viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>';
      const icBars = '<svg viewBox="0 0 24 24" fill="currentColor"><rect x="4" y="13" width="4" height="7" rx="1"/><rect x="10" y="9" width="4" height="11" rx="1"/><rect x="16" y="4" width="4" height="16" rx="1"/></svg>';
      return `<div class="idcard2" data-open="${esc(p.name)}">
        <span class="blob tl"></span><span class="blob br"></span>
        <button class="idedit" data-edit="${esc(p.name)}" title="Edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></button>
        <select class="idst ${st}" data-status="${esc(p.name)}" title="Change status"><option value="active"${st === 'active' ? ' selected' : ''}>● Active</option><option value="paused"${st === 'paused' ? ' selected' : ''}>● Paused</option></select>
        <div class="idring">${this.avatar(p, 82)}</div>
        <div class="idn">${esc(p.name)}</div>
        <div class="ide">${esc(em || 'no email yet')}</div>
        ${(p.phone || p.telegram) ? `<div class="idph">${p.phone ? `<span class="cp" data-copy="${esc(p.phone)}" title="Copy number">${esc(p.phone)}</span>` : ''}${p.telegram ? `<span class="cp tg" data-copy="@${esc(p.telegram.replace(/^@/, ''))}" title="Copy Telegram username">@${esc(p.telegram.replace(/^@/, ''))}</span><button type="button" class="tg-rf" title="Refresh profile photo from Telegram" onclick="ID.refreshDp(event, ${esc(JSON.stringify(p.name))}, this)"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><polyline points="20 4 20 11 13 11"/></svg></button>` : ''}</div>` : ''}
        <div class="idstats">
          <div><span class="ic" style="color:#334155">${icNet}</span><b>${cnt.active}</b><small>Networks</small></div>
          <div><span class="ic" style="color:#3b82f6">${icOff}</span><b>${live}</b><small>Offers</small></div>
          <div><span class="ic" style="color:#16a34a">${icCal}</span><b>${pl}</b><small>Pre-landers</small></div>
        </div>
        <div class="idsub">
          <span>${icClock}${cnt.pending} Pending</span><span>${icPause}${cnt.paused} Paused</span>
        </div>
        ${(() => {
          // Running networks (Active + Pending) first; Paused ones below a line.
          // Dot = the network's own color. Three compartments by state.
          const pill = n => `<span><i style="background:${esc(n.color || '#94a3b8')}"></i>${esc(n.name)}</span>`;
          if (!nets.length) return '<div class="idtags"><span class="muted">No networks</span></div>';
          return [['active', 'Active', '#16a34a'], ['pending', 'Pending', '#d97706'], ['paused', 'Paused', '#dc2626']].map(([st, label, c]) => {
            const list = nets.filter(n => this.netState(n) === st);
            return `<div class="idnets"><div class="idnets-h" style="color:${c}">${label} <b>${list.length}</b></div><div class="idtags">${list.map(pill).join('') || '<span class="muted none">None</span>'}</div></div>`;
          }).join('');
        })()}
        ${p.mediaBuyerId ? `<div class="idmb"><span class="muted">Media buyer ID</span> <span class="mono">${esc(p.mediaBuyerId)}</span> <button class="mini" data-copy="${esc(p.mediaBuyerId)}">${I.copy}</button></div>` : ''}
      </div>`;
    };
    // Active identities on top; paused ones in their own section below.
    const act = rows.filter(p => (p.status || 'active') === 'active'), pau = rows.filter(p => p.status === 'paused');
    const head = (t, n, cls) => `<div class="idgroup ${cls}"><span>${t}</span><b>${n}</b></div>`;
    let out = '';
    if (act.length) out += (pau.length ? head('Active', act.length, 'ok') : '') + act.map(card).join('');
    if (pau.length) out += head('Paused', pau.length, 'off') + pau.map(card).join('');
    $('id-cards').innerHTML = out || `<div class="muted">${this.loaded ? 'No identities match.' : 'Loading…'}</div>`;
  },
  find(name) { return this.list.find(p => this.lc(p.name) === this.lc(name)); },
  copy(text, btn) {
    navigator.clipboard.writeText(text).catch(() => {});
    if (!btn) return;
    if (btn.classList.contains('cp')) { btn.classList.add('copied'); setTimeout(() => btn.classList.remove('copied'), 1000); return; }
    const o = btn.innerHTML; btn.innerHTML = '✓'; setTimeout(() => btn.innerHTML = o, 1000);
  },

  // ---- detail panel ----
  // ↻ next to the Telegram username: pull the current Telegram photo and save it as the avatar.
  async refreshDp(e, name, btn) {
    e.stopPropagation(); e.preventDefault();
    if (btn.classList.contains('spin')) return;
    btn.classList.remove('bad', 'ok'); btn.classList.add('spin'); btn.title = 'Pulling the photo from Telegram…';
    try {
      const r = await this.post({ _action: 'tgrefresh', name });
      const p = this.find(name); if (p) p.avatar = r.avatar;
      btn.classList.remove('spin'); btn.classList.add('ok'); btn.title = 'Photo updated';
      setTimeout(() => { this.draw(); if (this.open_ && this.lc(this.open_) === this.lc(name)) this.showPanel(name); }, 500);
    } catch (err) {
      btn.classList.remove('spin'); btn.classList.add('bad'); btn.title = 'Not updated: ' + err.message;
      setTimeout(() => btn.classList.remove('bad'), 4000);
    }
  },
  showPanel(name) {
    const p = this.find(name); if (!p) return;
    this.open_ = p.name;
    const nets = this.netsOf(p.name), offers = this.offersOf(p.name);
    const per = k => { const x = this.perf(p.name, k); return `<div class="pcell"><span>${{ week: 'This week', month: 'This month', all: 'All time' }[k]}</span><b>${x.sales} sales</b><small>${x.clicks} clicks · ${x.approved} approved · ${x.pending} pending</small></div>`; };
    const pillSt = st => `<span class="status st-${st === 'active' ? 'approved' : st === 'pending' ? 'pending' : 'rejected'}">${st}</span>`;
    const tg = (p.telegram || '').replace(/^@/, '');
    $('id-panel').innerHTML = `
      <div class="dhead">${this.avatar(p, 52)}<div class="idname"><b style="font-size:16px">${esc(p.name)}</b><span class="muted">${esc((p.status || 'active'))}</span></div>
        <button class="mini" onclick="ID.edit(ID.find(${esc(JSON.stringify(p.name))}))">Edit</button><button class="icon-btn" onclick="ID.closePanel()">✕</button></div>
      <div class="dsec"><h4>Profile</h4>
        ${this.emailsOf(p).map(e => `<div class="drow"><span class="muted">Email</span><span>${esc(e)} <button class="mini" data-copy="${esc(e)}">${I.copy}</button></span></div>`).join('') || '<div class="drow"><span class="muted">Email</span><span class="muted">—</span></div>'}
        <div class="drow"><span class="muted">Telegram</span><span>${tg ? `<a href="https://t.me/${esc(tg)}" target="_blank">@${esc(tg)}</a> <button type="button" class="tg-rf" title="Refresh profile photo from Telegram" onclick="ID.refreshDp(event, ${esc(JSON.stringify(p.name))}, this)"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><polyline points="20 4 20 11 13 11"/></svg></button> <button class="mini" data-copy="@${esc(tg)}">${I.copy}</button>` : '<span class="muted">—</span>'}</span></div>
        <div class="drow"><span class="muted">Phone</span><span>${p.phone ? esc(p.phone) + (p.phoneProvider ? ` <span class="tag">${esc(p.phoneProvider)}</span>` : '') + ` <button class="mini" data-copy="${esc(p.phone)}">${I.copy}</button>` : '<span class="muted">—</span>'}</span></div>
        <div class="drow"><span class="muted">Media buyer ID</span><span class="mono">${p.mediaBuyerId ? esc(p.mediaBuyerId) + ` <button class="mini" data-copy="${esc(p.mediaBuyerId)}">${I.copy}</button>` : '—'}</span></div>
      </div>
      ${(() => { const row = n => `<div class="drow"><span><span class="ndot" style="background:${esc(n.color || '#94a3b8')}"></span>${esc(n.name)}</span><span>${esc(n.paymentTerms || '')} ${pillSt(this.netState(n))}</span></div>`;
        return [['active', 'Active'], ['pending', 'Pending'], ['paused', 'Paused']].map(([st, label]) => { const l = nets.filter(n => this.netState(n) === st);
          return `<div class="dsec"><h4>Networks · ${label} (${l.length})</h4>${l.map(row).join('') || '<div class="muted">None</div>'}</div>`; }).join(''); })()}
      <div class="dsec"><h4>Offers (${offers.length})</h4>${offers.map(o => {
          const dom = o.domain || 'moneywise2026.com', link = dom === 'direct' ? (o.link || '') : 'https://' + dom + offerPrefix(dom) + o.id;
          return `<div class="drow"><span>${o.enabled === false ? '<span class="muted">' + esc(o.name) + ' (off)</span>' : esc(o.name)}${o.prelander ? ` <span class="ndot" title="Pre-lander ${o.prelander === 'live' ? 'live' : 'pending'}" style="background:${o.prelander === 'live' ? '#22c55e' : '#f59e0b'}"></span>` : ''}</span><span><button class="mini" data-copy="${esc(link)}">${I.copy}Link</button></span></div>`; }).join('') || '<div class="muted">None</div>'}</div>
      <div class="dsec"><h4>Domains / FB Pages</h4>
        <div class="tags">${(p.domains || []).map(d => `<span class="tag">🌐 ${esc(d)}</span>`).join('')}${(p.fbPages || []).map(d => `<span class="tag">📘 ${esc(d)}</span>`).join('') || ((p.domains || []).length ? '' : '<span class="muted">None added</span>')}</div></div>
      <div class="dsec"><h4>Notes</h4><div class="notesbox">${p.notes ? esc(p.notes).replace(/\n/g, '<br>') : '<span class="muted">No notes</span>'}</div></div>
      <div class="dsec dact"><button class="tool-btn" onclick="ID.pause(${esc(JSON.stringify(p.name))})">Pause identity</button><span class="muted" style="font-size:11px">Pauses all ${nets.length} networks of ${esc(p.name)}; their offers stop forwarding.</span></div>`;
    $('id-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) this.copy(b.dataset.copy, b); };
    $('id-drawer').classList.add('open');
  },
  closePanel() { this.open_ = null; $('id-drawer').classList.remove('open'); },

  async post(body) {
    const r = await fetch('identities-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status));
    return j;
  },
  async setStatus(name, status) {
    const p = this.find(name); if (!p) return;
    const prev = p.status; p.status = status; this.draw();
    try { await this.post({ _action: 'status', name, status }); }
    catch (e) { p.status = prev; this.draw(); alert('Failed: ' + e.message); }
  },
  async pause(name) {
    const n = this.netsOf(name).filter(x => x.enabled !== false).length;
    if (!confirm('Pause ' + name + '? ' + n + ' network(s) will be set to Paused and their offers stop forwarding.')) return;
    try { const r = await this.post({ _action: 'pause', name }); alert('Paused ' + r.pausedNetworks + ' network(s).'); await this.load(); } catch (e) { alert('Failed: ' + e.message); }
  },

  // ---- add / edit ----
  edit(p) {
    this.editing = p ? p.name : null;
    $('idm-title').textContent = p ? 'Edit Identity' : 'Add Identity';
    $('idm-name').value = p ? p.name : '';
    this.chipsSet('idm-emails', p ? this.emailsOf(p) : []);
    $('idm-tg').value = p ? (p.telegram || '').replace(/^@/, '') : '';
    $('idm-phone').value = p ? p.phone || '' : '';
    $('idm-provider').value = p ? p.phoneProvider || '' : '';
    this.lastTg = p ? (p.telegram || '') : '';
    this.setEditStatus(p ? p.status || 'active' : 'active');
    $('idm-mb').value = p ? p.mediaBuyerId || '' : '';
    this.chipsSet('idm-domains', p ? p.domains || [] : []);
    this.chipsSet('idm-fb', p ? p.fbPages || [] : []);
    $('idm-notes').value = p ? p.notes || '' : '';
    this.setAvatar(p ? p.avatar || '' : '');
    $('idm-tgmsg').textContent = '';
    $('id-modal').classList.add('open');
    $('idm-name').focus();
  },
  setAvatar(uri) { this.avatarUri = uri; $('idm-av').innerHTML = uri ? `<img class="idav" style="width:88px;height:88px" src="${uri}">` : `<span class="idav ini" style="width:88px;height:88px;font-size:30px">${esc(this.initials($('idm-name').value || '?'))}</span>`; },
  closeEdit() { $('id-modal').classList.remove('open'); },
  setEditStatus(v) { this.editStatus = v; $('idm-statusseg').querySelectorAll('button').forEach(b => { b.className = b.dataset.v === v ? 'on ' + v : ''; b.onclick = () => this.setEditStatus(b.dataset.v); }); },
  // Chip inputs: type and press Enter or comma; Backspace on an empty box removes the last chip.
  chipsSet(id, arr) {
    const box = $(id);
    box.innerHTML = '';
    (arr || []).forEach(v => this.chipAdd(box, v));
    const inp = document.createElement('input');
    inp.placeholder = box.dataset.ph || '';
    inp.onkeydown = e => {
      if ((e.key === 'Enter' || e.key === ',' || e.key === 'Tab') && inp.value.trim()) { e.preventDefault(); this.chipAdd(box, inp.value); inp.value = ''; }
      else if (e.key === 'Backspace' && !inp.value) { const last = box.querySelectorAll('.chip'); if (last.length) last[last.length - 1].remove(); }
    };
    inp.onblur = () => { if (inp.value.trim()) { this.chipAdd(box, inp.value); inp.value = ''; } };
    inp.onpaste = () => setTimeout(() => { const parts = inp.value.split(/[,\n]/); if (parts.length > 1) { parts.forEach(x => this.chipAdd(box, x)); inp.value = ''; } }, 0);
    box.appendChild(inp);
    box.onclick = e => { if (e.target === box) inp.focus(); };
  },
  chipAdd(box, v) {
    v = String(v).trim().replace(/,$/, ''); if (!v) return;
    if ([...box.querySelectorAll('.chip')].some(c => c.dataset.v.toLowerCase() === v.toLowerCase())) return;
    const c = document.createElement('span'); c.className = 'chip'; c.dataset.v = v;
    c.innerHTML = esc(v) + '<button type="button" title="Remove">×</button>';
    c.querySelector('button').onclick = () => c.remove();
    const inp = box.querySelector('input'); box.insertBefore(c, inp || null);
  },
  chipsGet(id) { const box = $(id); const extra = (box.querySelector('input') || {}).value || ''; return [...box.querySelectorAll('.chip')].map(c => c.dataset.v).concat(extra.trim() ? [extra.trim()] : []); },
  pickFile(input) {
    const f = input.files && input.files[0]; if (!f) return;
    const img = new Image(), rd = new FileReader();
    rd.onload = () => { img.onload = () => {
      // Shrink to a 160px square so the saved picture stays small.
      const c = document.createElement('canvas'), S = 160; c.width = c.height = S;
      const k = Math.max(S / img.width, S / img.height), w = img.width * k, h = img.height * k;
      c.getContext('2d').drawImage(img, (S - w) / 2, (S - h) / 2, w, h);
      this.setAvatar(c.toDataURL('image/jpeg', 0.85));
    }; img.src = rd.result; };
    rd.readAsDataURL(f); input.value = '';
  },
  // US phone as +1 (XXX) XXX-XXXX while typing.
  usPhone(v) {
    let t = String(v).trim();
    if (t.startsWith('+1')) t = t.slice(2); // our own prefix, not part of the number
    let d = t.replace(/\D/g, '');
    if (d.length > 10 && d[0] === '1') d = d.slice(1);
    d = d.slice(0, 10);
    if (!d) return '';
    let out = '+1 (' + d.slice(0, 3);
    if (d.length >= 3) out += ')';
    if (d.length > 3) out += ' ' + d.slice(3, 6);
    if (d.length > 6) out += '-' + d.slice(6);
    return out;
  },
  // Telegram username or link entered: pull the public profile photo automatically.
  async fetchTg() {
    const v = $('idm-tg').value.trim();
    if (!v || v === this.lastTg) return;
    this.lastTg = v;
    $('idm-tgmsg').textContent = 'Getting the picture from Telegram…';
    try {
      const r = await this.post({ _action: 'tgfetch', telegram: v });
      $('idm-tg').value = r.username;
      this.lastTg = $('idm-tg').value;
      if (r.avatar) this.setAvatar(r.avatar);
      $('idm-tgmsg').textContent = r.avatar ? '✓ Picture added from Telegram' : (r.found ? '@' + r.username + ' has no public picture' : 'No public Telegram profile for @' + r.username);
    } catch (e) { $('idm-tgmsg').textContent = 'Could not fetch: ' + e.message; }
  },
  async save() {
    const name = $('idm-name').value.trim();
    if (!name) { alert('Name required'); return; }
    if (this.editing && this.lc(this.editing) !== this.lc(name)) {
      if (!confirm('Rename "' + this.editing + '" to "' + name + '"? Every network and offer using the old name will be renamed too.')) return;
    }
    try {
      await this.post({ _action: 'save', originalName: this.editing || '', name, emails: this.chipsGet('idm-emails'), telegram: $('idm-tg').value.trim(),
        phone: $('idm-phone').value.trim(), phoneProvider: $('idm-provider').value.trim(), status: this.editStatus, mediaBuyerId: $('idm-mb').value.trim(),
        domains: this.chipsGet('idm-domains'), fbPages: this.chipsGet('idm-fb'), notes: $('idm-notes').value, avatar: this.avatarUri || '' });
      this.closeEdit();
      if (this.open_ && this.editing && this.lc(this.open_) === this.lc(this.editing)) this.open_ = name;
      await this.load();
    } catch (e) { alert('Save failed: ' + e.message); }
  },
};

// ---------- Offers (live: offers-api.php + networks) ----------
const OF = {
  list: [], nets: [], loaded: false, q: '', net: '', ident: '', dom: '', showOff: false, editingId: null,
  DOMAINS: ['moneywise2026.com', 'mindframemedia.in', 'risingmax.net', 'trk.supplynutraplus.com', 'direct'],
  lc: v => (v || '').toLowerCase().trim(),
  ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); },
  monday(offsetWeeks) { const t = new Date(); t.setHours(0, 0, 0, 0); t.setDate(t.getDate() - ((t.getDay() + 6) % 7) + 7 * (offsetWeeks || 0)); return this.ymd(t); },
  fmtWeek(ymd) { const [y, m, d] = ymd.split('-').map(Number); return new Date(y, m - 1, d).toLocaleDateString(undefined, { day: 'numeric', month: 'short' }); },
  netState: n => n.enabled === false ? 'paused' : (n.pendingSince ? 'pending' : 'active'),
  netOf(o) {
    const same = this.nets.filter(n => this.lc(n.name) === this.lc(o.network));
    return same.filter(n => this.lc(n.identity) === this.lc(o.account)).sort((a, b) => (a.enabled === false) - (b.enabled === false))[0] || (same.length === 1 ? same[0] : null);
  },
  path(o) { const d = o.domain || 'moneywise2026.com'; return d === 'direct' ? (o.link || '') : d + offerPrefix(d) + o.id; },
  link(o, v) { if ((o.domain || '') === 'direct') return o.link || ''; return 'https://' + this.path(o) + (v === 'pre' ? '?prelander=1' : v === 'direct' ? '?prelander=0' : ''); },

  async api(body) {
    const r = await fetch('offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status));
    return j;
  },
  async load() {
    const [o, n, af] = await Promise.all([fetch('offers-api.php').then(r => r.json()).catch(() => []), fetch('networks-api.php?raw=1').then(r => r.json()).catch(() => []),
      fetch('aff-offers-api.php').then(r => r.json()).catch(() => null)]);
    this.list = (o || []).filter(x => !x.deleted); this.nets = (n || []).filter(x => !x.deleted);
    // TopNotchAds: which offers are active for all affiliates (the small "Affiliates" switch on each card).
    this.aff = {}; ((af && af.offers) || []).forEach(x => { this.aff[x.id] = x; });
    this.loaded = true; this.fillFilters(); this.draw();
  },

  html() {
    return `<div id="of-kpis" class="kpis"></div>
      <div class="tools nw-tools">
        <label class="search">${I.search}<input id="of-q" placeholder="Search offer, key, link…" value="${esc(this.q)}"></label>
        <select id="of-net" class="fsel"><option value="">All networks</option></select>
        <select id="of-ident" class="fsel"><option value="">All identities</option></select>
        <select id="of-dom" class="fsel"><option value="">All domains</option>${this.DOMAINS.map(d => `<option>${d}</option>`).join('')}</select>
        <label class="ofchk"><input type="checkbox" id="of-off"${this.showOff ? ' checked' : ''}> Show disabled</label>
        <span class="grow"></span>
        <button class="pbtn" id="of-add">${I.plus}Add Offer</button>
      </div>
      <div id="of-sections"><div class="muted">Loading…</div></div>
      <div class="drawer-back" id="of-drawer" onclick="if(event.target===this) OF.closePanel()"><div class="drawer of-drawer" id="of-panel"></div></div>`;
  },
  mount() {
    $('of-q').oninput = e => { this.q = e.target.value; this.draw(); };
    $('of-net').onchange = e => { this.net = e.target.value; this.draw(); };
    $('of-ident').onchange = e => { this.ident = e.target.value; this.draw(); };
    $('of-dom').value = this.dom; $('of-dom').onchange = e => { this.dom = e.target.value; this.draw(); };
    $('of-off').onchange = e => { this.showOff = e.target.checked; this.draw(); };
    $('of-add').onclick = () => this.open(null, false);
    const sec = $('of-sections');
    sec.onclick = e => {
      const b = e.target.closest('[data-act]');
      if (!b) { const c = e.target.closest('[data-card]'); if (c && !e.target.closest('select, button, input, a')) this.showPanel(c.dataset.card); return; }
      const id = b.dataset.id, o = this.find(id);
      ({ aff: () => this.affCard(id, b), toggle: () => this.toggle(id), star: () => this.star(id), edit: () => this.open(o, false), clone: () => this.open(o, true), del: () => this.del(id),
         copy: () => this.copy(this.link(o, b.dataset.v), b), dest: () => this.copy(o.link || '', b) })[b.dataset.act]();
    };
    sec.onchange = e => { const t = e.target; if (t.dataset.stage) this.setStage(t.dataset.stage, t.value); };
    this.load();
  },
  fillFilters() {
    const live = this.nets;
    const names = [...new Set(live.map(n => n.name))].sort((a, b) => a.localeCompare(b));
    const ids = [...new Set(live.map(n => (n.identity || '').trim()).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    $('of-net').innerHTML = '<option value="">All networks</option>' + names.map(n => `<option${n === this.net ? ' selected' : ''}>${esc(n)}</option>`).join('');
    $('of-ident').innerHTML = '<option value="">All identities</option>' + ids.map(n => `<option${n === this.ident ? ' selected' : ''}>${esc(n)}</option>`).join('');
  },
  find(id) { return this.list.find(o => o.id === id); },
  copy(text, btn) { navigator.clipboard.writeText(text).catch(() => {}); if (btn) { btn.classList.add('ok'); setTimeout(() => btn.classList.remove('ok'), 900); } },

  // Offers whose network is Paused go in their own section at the bottom, so nothing disappears.
  paused(o) { const n = this.netOf(o); return !!(n && this.netState(n) === 'paused'); },
  visible() {
    const q = this.lc(this.q);
    return this.list.filter(o => {
      if (!this.showOff && o.enabled === false) return false;
      if (this.net && this.lc(o.network) !== this.lc(this.net)) return false;
      if (this.ident && this.lc(o.account) !== this.lc(this.ident)) return false;
      if (this.dom && (o.domain || 'moneywise2026.com') !== this.dom) return false;
      return !q || [o.name, o.id, o.link, o.network, o.account].some(v => this.lc(v).includes(q));
    });
  },
  draw() {
    if (!$('of-sections')) return;
    const shown = this.visible(), next = this.monday(1);
    const all = shown.filter(o => !this.paused(o)), held = shown.filter(o => this.paused(o)).sort((a, b) => this.lc(a.network).localeCompare(this.lc(b.network)) || this.lc(a.name).localeCompare(this.lc(b.name)));
    const byNet = (a, b) => this.lc(a.network).localeCompare(this.lc(b.network)) || this.lc(a.name).localeCompare(this.lc(b.name));
    const fav = all.filter(o => this.kind(o) === 'fav').sort(byNet);
    const ready = all.filter(o => this.kind(o) === 'ready').sort((a, b) => (a.readyWeek || '9').localeCompare(b.readyWeek || '9') || byNet(a, b));
    const rest = all.filter(o => this.kind(o) === 'active').sort(byNet);
    const liveCount = this.list.filter(o => o.enabled !== false).length;
    $('of-kpis').innerHTML = chip('Offers shown', all.length) + chip('Favourites', fav.length, 'warn') + chip('Ready to launch', ready.length, 'info')
      + chip('Live (enabled)', liveCount) + chip('Pre-lander live', this.list.filter(o => o.prelander === 'live').length, 'ok');
    const sec = (key, title, sub, items) => `<div class="ofsec ${key}"><div class="ofsec-h"><b>${title}</b><span>${sub}</span><em>${items.length}</em></div>
      <div class="ofgrid">${items.map(o => this.card(o)).join('') || '<div class="muted ofnone">No offers here.</div>'}</div></div>`;
    $('of-sections').innerHTML = sec('fav', '★ Favourites', 'Running this week', fav)
      // One Ready box per launch week: Next week, then the week after, and so on. A week with no offer is skipped
      // (Next week always shows, so there is a place to drop offers).
      + (() => { const weeks = [...new Set([next, ...ready.map(o => o.readyWeek || next)])].sort();
          return weeks.map(w => { const items = ready.filter(o => (o.readyWeek || next) === w);
            if (!items.length && w !== next) return '';
            return sec('ready', w === next ? 'Next Week' : w === this.monday(2) ? 'Week After Next' : 'Ready · Week of ' + this.fmtWeek(w), 'Launches Monday ' + this.fmtWeek(w), items); }).join(''); })()
      + sec('active', 'Active', 'All other offers of Active and Pending networks', rest)
      + (held.length ? sec('held', 'Paused networks', 'These offers are hidden from the sections above because their network is Paused. Set the network to Active or Pending on the Networks page.', held) : '');
  },
  // Favourite = starred (the same star the old Offers page uses); Ready = stage 'ready'; else Active.
  kind(o) { return o.priority ? 'fav' : o.stage === 'ready' ? 'ready' : 'active'; },
  stageVal(o) { const k = this.kind(o); return k === 'fav' ? 'fav' : k === 'ready' ? 'ready:' + (o.readyWeek || this.monday(1)) : ''; },
  stageOpts(val) {
    const w1 = this.monday(1), w2 = this.monday(2);
    const opts = [['fav', 'This week'], ['ready:' + w1, 'Ready · ' + this.fmtWeek(w1)], ['ready:' + w2, 'Ready · ' + this.fmtWeek(w2)]];
    if (val && val.startsWith('ready:') && !opts.some(x => x[0] === val)) opts.push([val, 'Ready · ' + this.fmtWeek(val.slice(6))]);
    opts.push(['', 'Active']);
    return opts;
  },
  stageSelect(o) {
    const val = this.stageVal(o), opts = this.stageOpts(val);
    const cls = { fav: 'fav', ready: 'ready', active: 'other' }[this.kind(o)];
    return `<select class="stagesel ${cls}" data-stage="${esc(o.id)}" title="Quick status">${opts.map(([v, l]) => `<option value="${v}"${v === val ? ' selected' : ''}>${l}</option>`).join('')}</select>`;
  },
  card(o) {
    const n = this.netOf(o), color = (n && n.color) || '#94a3b8', off = o.enabled === false;
    const ns = n ? this.netState(n) : '';
    const meta = [o.dailyCap != null && o.dailyCap !== '' ? 'Cap ' + esc(o.dailyCap) + '/day' : '', o.cap != null && o.cap !== '' ? 'Cap ' + esc(o.cap) + '/week' : '',
      o.weeklyThreshold != null && o.weeklyThreshold !== '' ? 'Threshold ' + (o.weeklyThresholdType === 'balance' ? '$' + esc(o.weeklyThreshold) : esc(o.weeklyThreshold) + ' conv') + '/week' : ''].filter(Boolean).join(' · ');
    const pre = o.prelander && (o.domain || '') !== 'direct';
    const id = esc(o.id);
    const ini = (o.name || '?').replace(/[^A-Za-z ]/g, '').split(/\s+/).map(x => x[0]).join('').slice(0, 2).toUpperCase();
    const icBars = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="5" y1="20" x2="5" y2="12"/><line x1="10" y1="20" x2="10" y2="8"/><line x1="15" y1="20" x2="15" y2="4"/><line x1="20" y1="20" x2="20" y2="10"/></svg>';
    const icLink = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg>';
    const icPen = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>';
    return `<div class="ofc2${off ? ' off' : ''}" data-card="${id}" style="--c:${esc(color)}">
      <div class="ofc2-hero">
        ${o.image ? `<img src="${esc(o.image)}" alt="" loading="lazy">` : `<span class="ofc2-ph">${esc(ini || '—')}</span>`}
        ${pre ? `<span class="ofc2-pl"><i style="background:${o.prelander === 'live' ? '#22c55e' : '#f59e0b'}"></i>Pre-lander ${o.prelander === 'live' ? 'live' : 'pending'}</span>` : ''}
      </div>
      <div class="ofc2-body">
        <div class="ofc2-top"><span class="ofc2-rib">${esc(o.network || 'No network')}${o.account ? ' · ' + esc(o.account) : ''}</span>${ns === 'pending' ? '<span class="ofc2-np">pending</span>' : ''}<span class="grow"></span>${this.stageSelect(o)}</div>
        <div class="ofc2-head"><b>${esc(o.name)}</b><span class="ofc2-po">${esc(o.payout || '—')}</span></div>
        <div class="ofc2-ctl">
          <button class="tgl${off ? '' : ' on'}" data-act="toggle" data-id="${id}" title="${off ? 'Disabled · click to enable' : 'Enabled · click to disable'}"><span></span></button>
          ${(() => { const a = (this.aff || {})[o.id]; if (!a) return ''; const on = !a.hidden, ok = a.runs && a.payout > 0 && a.trackable;
            return `<button type="button" class="ofc2-aff${on ? ' on' : ''}" data-act="aff" data-id="${id}" ${ok || on ? '' : 'disabled'} title="${esc(on ? 'Active for all affiliates · click to turn off' : ok ? 'Not shown to affiliates · click to make it active for all affiliates' : !a.payout ? 'Set a payout first' : !a.trackable ? 'Its link has no click id parameter' : 'Offer or network is off')}"><i></i>Affiliates</button>`; })()}
          <span class="grow"></span>
          <button class="ofc2-btn" data-act="edit" data-id="${id}">${icPen}Edit</button>
          <button class="ofc2-btn ic" data-act="clone" data-id="${id}" title="Clone">${I.copy}</button>
          <button class="ofc2-btn ic del" data-act="del" data-id="${id}" title="Delete">✕</button>
        </div>
        ${meta ? `<div class="ofc2-meta">${icBars}${meta}</div>` : ''}
        ${o.forwardTo ? `<div class="ofc2-meta ofc2-chain" title="Traffic on this offer's links is served by ${esc(o.forwardTo)}">↪ Redirecting all traffic to <b>${esc((this.find(o.forwardTo) || {}).name || o.forwardTo)}</b></div>` : ''}
        <div class="ofc2-lnk">${icLink}<span>${esc(this.path(o))}</span>${pre ? `<button class="mini" data-act="copy" data-v="pre" data-id="${id}">${I.copy}Pre</button><button class="mini" data-act="copy" data-v="direct" data-id="${id}">${I.copy}Direct</button>` : `<button class="mini" data-act="copy" data-v="" data-id="${id}">${I.copy}</button>`}</div>
      </div>
    </div>`;
  },

  stageFields(v) { return v === 'fav' ? { priority: true, stage: '', readyWeek: '' } : v.startsWith('ready:') ? { priority: false, stage: 'ready', readyWeek: v.slice(6) } : { priority: false, stage: '', readyWeek: '' }; },
  async setStage(id, v) {
    const o = this.find(id); if (!o) return;
    const n = this.netOf(o);
    if (v === 'fav' && n && this.netState(n) !== 'active') { alert('This offer\'s network is ' + this.netState(n) + ', so it can\'t be a Favourite yet. Mark it Ready to Launch instead.'); this.draw(); return; }
    const prev = { priority: !!o.priority, stage: o.stage || '', readyWeek: o.readyWeek || '' };
    const next = this.stageFields(v);
    Object.assign(o, next); this.draw();
    try { await this.api({ _action: 'update', id, ...next }); } catch (e) { Object.assign(o, prev); this.draw(); alert('Failed: ' + e.message); }
  },
  async toggle(id) {
    const o = this.find(id); if (!o) return;
    const next = o.enabled === false; o.enabled = next; this.draw();
    try { await this.api({ _action: 'update', id, enabled: next }); } catch (e) { o.enabled = !next; this.draw(); alert('Failed: ' + e.message); }
  },
  star(id) { const o = this.find(id); if (o) this.setStage(id, o.priority ? '' : 'fav'); },
  async del(id) {
    const o = this.find(id);
    if (!o || !confirm('Delete offer "' + o.name + '"? Its traffic link stops working.')) return;
    try { await this.api({ _action: 'delete', id }); await this.load(); } catch (e) { alert('Delete failed: ' + e.message); }
  },

  async affCard(id, b) {
    const a = (this.aff || {})[id]; if (!a) return;
    b.disabled = true;
    try {
      const r = await fetch('aff-offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'visibility', offerId: id, hidden: !a.hidden, title: a.title || '' }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      a.hidden = !a.hidden; b.classList.toggle('on', !a.hidden);
      b.title = !a.hidden ? 'Active for all affiliates · click to turn off' : 'Not shown to affiliates · click to make it active for all affiliates';
    } catch (e) { alert('Not saved: ' + e.message); }
    b.disabled = false;
  },
  // "Active for all affiliates" (TopNotchAds marketplace): saved at once in aff-offers-api.php, apart from Update Offer.
  async affLoad() {
    const btn = $('ofm-aff-on'), sub = $('ofm-affs'); if (!btn) return;
    btn.classList.remove('on'); this.affRow = null;
    if (!this.editingId) { btn.disabled = true; sub.textContent = 'Save the offer first, then you can make it active for affiliates.'; return; }
    btn.disabled = true; sub.textContent = 'Loading…';
    try {
      const d = await (await fetch('aff-offers-api.php')).json(), r = (d.offers || []).find(x => x.id === this.editingId);
      if (!r || this.editingId !== (r && r.id)) { sub.textContent = 'Not available for this offer.'; return; }
      this.affRow = r; btn.classList.toggle('on', !r.hidden); btn.disabled = false;
      if (this.aff) this.aff[r.id] = r;
      sub.textContent = !r.payout ? 'Set a payout first: affiliates see their CPA from it.' : !r.trackable ? "Its link has no click id parameter (Link Builder), so affiliates' sales could not be matched."
        : !r.runs ? 'The offer or its network is off right now.' : r.hidden ? "TopNotchAds: off. Turn on to show it in every affiliate's All Offers list." : `TopNotchAds: on · affiliates see it as "${r.title || r.name}" · ${r.affiliates} running it.`;
    } catch (e) { sub.textContent = 'Could not load: ' + e.message; }
  },
  async toggleAff() {
    const r = this.affRow, btn = $('ofm-aff-on'); if (!r) return;
    const on = !btn.classList.contains('on'); btn.disabled = true;
    try {
      const res = await fetch('aff-offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'visibility', offerId: r.id, hidden: !on, title: r.title || '' }) });
      const j = await res.json().catch(() => ({})); if (!res.ok) throw new Error(j.error || 'HTTP ' + res.status);
    } catch (e) { alert('Not saved: ' + e.message); }
    await this.affLoad(); if (this.loaded) this.draw();
  },

  // ---- add / edit / clone ----
  open(o, clone) {
    this.editingId = o && !clone ? o.id : null;
    $('ofm-title').textContent = clone ? 'Clone Offer' : o ? 'Edit Offer' : 'Add Offer';
    const usable = this.nets.filter(n => this.netState(n) !== 'paused' || (o && n === this.netOf(o)));
    const cur = o ? this.netOf(o) : null;
    $('ofm-net').innerHTML = '<option value="">— select network —</option>' + usable.sort((a, b) => (a.name + a.identity).localeCompare(b.name + b.identity))
      .map(n => `<option value="${esc(n.id)}"${cur === n ? ' selected' : ''}>${esc(n.name)} · ${esc(n.identity || '—')}${this.netState(n) === 'pending' ? ' (pending)' : this.netState(n) === 'paused' ? ' (paused)' : ''}</option>`).join('');
    $('ofm-name').value = o ? o.name || '' : '';
    $('ofm-id').value = o ? (clone ? this.unusedId(o.id) : o.id) : '';
    $('ofm-id').readOnly = !!(o && !clone);
    APP.ensureOpt($('ofm-domain'), o ? o.domain || 'moneywise2026.com' : (APP.settings.defaultDomain || 'risingmax.net'));
    $('ofm-link').value = o ? o.link || '' : '';
    $('ofm-payout').value = o ? o.payout || '' : '';
    $('ofm-cr').value = o ? o.conversionRate || '' : '';
    $('ofm-daily').value = o && o.dailyCap != null ? o.dailyCap : '';
    $('ofm-weekly').value = o && o.cap != null ? o.cap : '';
    $('ofm-th').value = o && o.weeklyThreshold != null ? o.weeklyThreshold : '';
    $('ofm-thtype').value = o && o.weeklyThresholdType === 'balance' ? 'balance' : 'conversions';
    $('ofm-pl').value = o && o.prelander ? (clone ? 'needed' : o.prelander) : '';
    this.chainTo = o && !clone ? o.forwardTo || '' : ''; this.chainOpen = !!this.chainTo; this.drawChain();
    this.affLoad();
    this.vars = o && o.variations ? o.variations.map(x => ({ name: x.name, link: x.link })) : []; this.varOn = !!(o && o.variations && o.variations.length);
    $('ofm-vm').onclick = e => { const b = e.target.closest('[data-vm]'); if (!b) return; this.varOn = b.dataset.vm === '1'; this.drawVars(); };
    this.drawVars();
    const w1 = this.monday(1), w2 = this.monday(2);
    const sv = o && !clone ? this.stageVal(o) : 'ready:' + w1;
    $('ofm-stage').innerHTML = this.stageOpts(sv).map(([v, l]) => `<option value="${v}">${l}</option>`).join('');
    $('ofm-stage').value = sv;
    if ($('ofm-stage').selectedIndex < 0) $('ofm-stage').value = '';
    this.showImage(o && !clone ? o.image || '' : '');
    this.netInfo(); this.preview();
    $('ofm-meta').textContent = o && !clone ? 'Created ' + (o.createdAt ? new Date(o.createdAt).toLocaleDateString() : '—') + ' · last change ' + (o.updatedAt ? new Date(o.updatedAt).toLocaleDateString() : '—') : '';
    $('ofm-cands').innerHTML = ''; $('ofm-imgurl').value = '';
    $('ofm-imgmsg').textContent = this.editingId ? '' : 'Save the offer first, then add its picture.';
    this.editObj = o && !clone ? o : null;
    this.saved = this.editingId ? this.snap() : null; this.dirty();
    $('of-modal').classList.add('open');
    (clone ? $('ofm-id') : $('ofm-name')).focus();
  },
  // Variations (DTC, Simple, CBD, ME…): each its own final link; traffic links pick one with variant=<key>.
  // The Destination link above stays the default (used when a link has no variant).
  varKey(name, used) { let k = String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 24) || 'v'; let b = k, i = 2; while (used.has(k)) k = b + '-' + i++; used.add(k); return k; },
  drawVars() {
    const on = !!this.varOn, box = $('ofm-vars');
    document.querySelectorAll('#ofm-vm [data-vm]').forEach(b => b.classList.toggle('on', (b.dataset.vm === '1') === on));
    $('ofm-vsub').textContent = on ? 'Each variation has its own final link; links always pick one of them (the first one when none is named).' : 'One landing page: the Destination link above.';
    // With variations there is no separate Destination link: the first variation is the offer's link.
    $('ofm-linkw').style.display = on ? 'none' : '';
    if (!on) { if (!$('ofm-link').value.trim() && this.vars[0] && this.vars[0].link) $('ofm-link').value = this.vars[0].link; box.innerHTML = ''; this.dirty && this.dirty(); return; }
    if (!this.vars.length) this.vars = [{ name: '', link: $('ofm-link').value.trim() }];
    box.innerHTML = this.vars.map((v, i) => `<div class="oe-vrow" data-vi="${i}"><input data-vf="name" placeholder="Name, e.g. DTC" value="${esc(v.name)}"><input data-vf="link" class="mono-in" placeholder="https://… final link of this variation" value="${esc(v.link)}"><button type="button" class="ofc2-btn ic del" data-vdel="${i}" title="Remove">✕</button></div>`).join('')
      + `<button type="button" class="tool-btn" id="ofm-vadd">${I.plus}Add variation</button>`;
    box.oninput = e => { const r = e.target.closest('[data-vi]'); if (r) { this.vars[+r.dataset.vi][e.target.dataset.vf] = e.target.value; this.dirty && this.dirty(); } };
    box.onclick = e => { const d = e.target.closest('[data-vdel]'); if (d) { this.vars.splice(+d.dataset.vdel, 1); this.drawVars(); } if (e.target.closest('#ofm-vadd')) { this.vars.push({ name: '', link: '' }); this.drawVars(); } };
    this.dirty && this.dirty();
  },
  varsClean() {
    if (!this.varOn) return [];
    const used = new Set(), out = [];
    (this.vars || []).forEach(v => { const name = (v.name || '').trim(), link = (v.link || '').trim(); if (!name && !link) return;
      const old = (this.editObj && (this.editObj.variations || []).find(x => x.name === name)) || null;
      out.push({ key: old && !used.has(old.key) ? (used.add(old.key), old.key) : this.varKey(name, used), name, link }); });
    return out;
  },
  // Edit mode: what the form shows now, by field, to compare with the saved offer.
  snap() {
    const v = id => ($(id).value || '').trim(), t = id => { const e = $(id); return e.selectedIndex >= 0 ? e.options[e.selectedIndex].text : ''; };
    return { 'Name': v('ofm-name'), 'Domain': v('ofm-domain'), 'Destination link': this.chainOpen || this.varOn ? this.saved && this.saved['Destination link'] || v('ofm-link') : v('ofm-link'), 'Network': t('ofm-net'),
      'Payout': v('ofm-payout'), 'Conversion rate': v('ofm-cr'), 'Daily cap': v('ofm-daily'), 'Weekly cap': v('ofm-weekly'), 'Weekly threshold': v('ofm-th'), 'Threshold in': t('ofm-thtype'),
      'Pre-lander': t('ofm-pl'), 'Status': t('ofm-stage'), 'Variations': this.varOn ? (this.vars || []).filter(x => x.name || x.link).map(x => (x.name || '?') + ' → ' + (x.link || '?')).join(' | ') || 'on (none yet)' : 'off', 'Redirect entire offer': this.chainOpen ? (this.chainTo ? 'to ' + ((this.find(this.chainTo) || {}).name || this.chainTo) : 'on (no offer picked)') : 'off' };
  },
  // Edit mode: "Update Offer" works only when something changed, and the changes are listed above it.
  dirty() {
    const btn = $('ofm-save'), box = $('ofm-diff'); if (!btn || !box) return;
    if (!this.saved) { btn.textContent = 'Save Offer'; btn.disabled = false; box.innerHTML = ''; $('ofm-discard').style.display = 'none'; return; }
    const now = this.snap(), short = x => x.length > 60 ? x.slice(0, 57) + '…' : x;
    const ch = Object.keys(now).filter(k => now[k] !== this.saved[k]);
    btn.textContent = 'Update Offer'; btn.disabled = !ch.length; $('ofm-discard').style.display = ch.length ? '' : 'none';
    box.innerHTML = ch.length ? `<b>${ch.length} change${ch.length > 1 ? 's' : ''} to update</b>` + ch.map(k => `<div><span>${esc(k)}</span><s title="${esc(this.saved[k])}">${esc(short(this.saved[k] || '—'))}</s> → <em title="${esc(now[k])}">${esc(short(now[k] || '—'))}</em></div>`).join('')
      : '<span class="muted">No changes yet. Edit any field, for example the Destination link, then Update Offer.</span>';
  },
  discard() { if (this.editObj) this.open(this.editObj, false); },
  close() { $('of-modal').classList.remove('open'); },

  // ---- live preview inside the edit form ----
  formOffer() {
    return { id: this.editingId || $('ofm-id').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g, ''), domain: $('ofm-domain').value, link: $('ofm-link').value.trim(), prelander: $('ofm-pl').value };
  },
  preview() {
    if (!$('ofm-links')) return;
    const f = this.formOffer();
    if (!f.id && f.domain !== 'direct') { $('ofm-links').innerHTML = '<div class="muted">Enter a Unique ID to see the links.</div>'; return; }
    const rows = f.domain === 'direct' ? [['Direct (destination)', f.link || '—']]
      : f.prelander ? [['With pre-lander', this.link(f, 'pre')], ['Direct (no pre-lander)', this.link(f, 'direct')]] : [['Traffic link', this.link(f, '')]];
    $('ofm-links').innerHTML = rows.map(([k, v]) => `<div class="oe-link"><span>${k}</span><code>${esc(v)}</code><button type="button" class="mini" onclick="OF.copy(${esc(JSON.stringify(v))}, this)">${I.copy}</button></div>`).join('')
      + (f.link ? `<div class="oe-link"><span>Destination</span><code>${esc(f.link)}</code><button type="button" class="mini" onclick="OF.copy(${esc(JSON.stringify(f.link))}, this)">${I.copy}</button></div>` : '');
  },
  netInfo() {
    const n = this.nets.find(x => x.id === $('ofm-net').value);
    if (!n) { $('ofm-netinfo').innerHTML = '<span class="muted">No network chosen. The offer will show "No network".</span>'; return; }
    const st = this.netState(n);
    $('ofm-netinfo').innerHTML = `<div class="oe-net"><i style="background:${esc(n.color || '#94a3b8')}"></i><b>${esc(n.name)}</b><span>· ${esc(n.identity || '—')}</span><em class="st-${st}">${st}</em></div>
      <div class="oe-netgrid"><span>Email</span><b>${esc(n.email || '—')}</b><span>Payment terms</span><b>${esc(n.paymentTerms || '—')}</b><span>Min payout</span><b>${esc(n.minPayout || '—')}</b><span>FB page</span><b>${esc(n.fbPage || '—')}</b></div>
      ${st === 'pending' ? '<div class="oe-warn">Pending network: this offer can be Ready to Launch, not This week.</div>' : ''}`;
  },

  // ---- detail panel ----
  async showPanel(id) {
    const o = this.find(id); if (!o) return;
    this.panelId = id;
    const n = this.netOf(o), color = (n && n.color) || '#94a3b8', ns = n ? this.netState(n) : '';
    const kind = this.kind(o), kindLbl = { fav: '★ This week', ready: 'Ready · ' + (o.readyWeek ? this.fmtWeek(o.readyWeek) : ''), active: 'Active' }[kind];
    const pre = o.prelander && (o.domain || '') !== 'direct';
    const linkRow = (k, v) => v ? `<div class="drow"><span class="muted">${k}</span><span class="dlink"><code>${esc(v)}</code><button class="mini" data-copy="${esc(v)}">${I.copy}</button></span></div>` : '';
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v}</span></div>`;
    const th = o.weeklyThreshold != null && o.weeklyThreshold !== '' ? (o.weeklyThresholdType === 'balance' ? '$' + esc(o.weeklyThreshold) : esc(o.weeklyThreshold) + ' conversions') : '—';
    $('of-panel').innerHTML = `
      <div class="ofp-hero" style="--c:${esc(color)}">
        <button class="icon-btn ofp-x" onclick="OF.closePanel()">✕</button>
        ${o.image ? `<img src="${esc(o.image)}" alt="">` : `<span class="ofc2-ph">${esc((o.name || '?').slice(0, 2).toUpperCase())}</span>`}
      </div>
      <div class="ofp-title"><div><span class="ofc2-rib" style="--c:${esc(color)};background:${esc(color)}">${esc(o.network || 'No network')}${o.account ? ' · ' + esc(o.account) : ''}</span>
        <h3>${esc(o.name)}</h3><span class="muted mono">${esc(o.id)}</span></div><span class="ofc2-po">${esc(o.payout || '—')}</span></div>
      <div class="ofp-tags"><span class="status st-${kind === 'fav' ? 'pending' : kind === 'ready' ? 'info' : 'approved'}">${kindLbl}</span>
        <span class="status st-${o.enabled === false ? 'rejected' : 'approved'}">${o.enabled === false ? 'Disabled' : 'Enabled'}</span>
        ${ns ? `<span class="status st-${ns === 'active' ? 'approved' : ns === 'pending' ? 'pending' : 'rejected'}">Network ${ns}</span>` : ''}
        ${pre ? `<span class="status st-${o.prelander === 'live' ? 'approved' : 'pending'}">Pre-lander ${o.prelander === 'live' ? 'live' : 'pending'}</span>` : ''}</div>
      <div class="ofp-actions"><button class="pbtn" onclick="OF.closePanel();OF.open(OF.find(${esc(JSON.stringify(o.id))}), false)">Edit offer</button><button class="tool-btn solid" onclick="OF.closePanel();OF.open(OF.find(${esc(JSON.stringify(o.id))}), true)">Clone</button></div>
      <div class="dsec"><h4>Links</h4>
        ${pre ? linkRow('With pre-lander', this.link(o, 'pre')) + linkRow('Direct', this.link(o, 'direct')) : linkRow('Traffic link', this.link(o, ''))}
        ${linkRow('Destination', o.link || '')}</div>
      <div class="dsec"><h4>Today</h4><div class="pgrid" id="ofp-today"><div class="pcell"><span>Clicks</span><b>…</b></div><div class="pcell"><span>Valid (US)</span><b>…</b></div><div class="pcell"><span>Blocked</span><b>…</b></div></div><div class="muted" id="ofp-last" style="font-size:11.5px;margin-top:6px"></div></div>
      <div class="dsec"><h4>Payout &amp; limits</h4>${kv('Payout', esc(o.payout || '—'))}${kv('Conversion rate', esc(o.conversionRate || '—'))}${kv('Daily cap', o.dailyCap != null && o.dailyCap !== '' ? esc(o.dailyCap) + ' / day' : '—')}${kv('Weekly cap', o.cap != null && o.cap !== '' ? esc(o.cap) + ' / week' : '—')}${kv('Weekly threshold', th)}</div>
      <div class="dsec"><h4>Network</h4>${n ? kv('Network', `<span class="ndot" style="background:${esc(color)}"></span>${esc(n.name)} · ${esc(n.identity || '—')}`) + kv('State', esc(ns)) + kv('Email', esc(n.email || '—')) + kv('Payment terms', esc(n.paymentTerms || '—')) + kv('Min payout', esc(n.minPayout || '—')) : '<div class="muted">This offer\'s network isn\'t on the Networks page.</div>'}</div>
      <div class="dsec"><h4>Details</h4>${kv('Domain', esc(o.domain || 'moneywise2026.com'))}${kv('Created', o.createdAt ? new Date(o.createdAt).toLocaleString() : '—')}${kv('Last change', o.updatedAt ? new Date(o.updatedAt).toLocaleString() : '—')}</div>`;
    $('of-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) this.copy(b.dataset.copy, b); };
    $('of-drawer').classList.add('open');
    // Today's clicks for this offer (tracking only).
    try {
      const t = this.ymd(new Date());
      const d = await fetch('stats-api.php?from=' + t + '&to=' + t).then(r => r.json());
      if (this.panelId !== id) return;
      const row = (d.offers || []).find(x => x.offerId === id) || { total: 0, valid: 0 };
      const last = (d.clicks || []).find(c => c.offerId === id);
      $('ofp-today').innerHTML = `<div class="pcell"><span>Clicks</span><b>${row.total}</b></div><div class="pcell"><span>Valid (US)</span><b>${row.valid}</b></div><div class="pcell"><span>Blocked</span><b>${row.total - row.valid}</b></div>`;
      $('ofp-last').textContent = last ? 'Last click ' + new Date(last.ts).toLocaleTimeString() + ' · ' + (last.city || '') + (last.region ? ', ' + last.region : '') : 'No clicks today yet.';
    } catch (_) {}
  },
  closePanel() { this.panelId = null; const d = $('of-drawer'); if (d) d.classList.remove('open'); },
  showImage(src) { $('ofm-img').innerHTML = src ? `<img src="${esc(src)}" alt="">` : '<span class="muted">No picture yet</span>'; },
  async imgApi(body) {
    const r = await fetch('offer-image.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status));
    return j;
  },
  imageSaved(path) { const o = this.find(this.editingId); if (o) o.image = path; this.showImage(path); this.draw(); },
  async findImages() {
    if (!this.editingId) { $('ofm-imgmsg').textContent = 'Save the offer first, then add its picture.'; return; }
    $('ofm-imgmsg').textContent = 'Opening the offer site…'; $('ofm-cands').innerHTML = '';
    try {
      const r = await this.imgApi({ _action: 'candidates', id: this.editingId });
      if (!r.candidates.length) { $('ofm-imgmsg').textContent = 'No images found on ' + r.finalUrl; return; }
      $('ofm-imgmsg').textContent = 'Click the bottle picture to use it:';
      $('ofm-cands').innerHTML = r.candidates.map(c => `<button type="button" class="pimg-c${c.score > 2 ? ' best' : ''}" data-url="${esc(c.url)}" title="${esc(c.url)}"><img src="${esc(c.url)}" alt="" loading="lazy" onerror="this.parentNode.remove()"></button>`).join('');
      $('ofm-cands').onclick = async e => {
        const b = e.target.closest('[data-url]'); if (!b) return;
        $('ofm-imgmsg').textContent = 'Saving…';
        try { const s = await this.imgApi({ _action: 'save', id: this.editingId, url: b.dataset.url }); this.imageSaved(s.image); $('ofm-imgmsg').textContent = '✓ Picture saved'; $('ofm-cands').innerHTML = ''; }
        catch (err) { $('ofm-imgmsg').textContent = 'Could not save: ' + err.message; }
      };
    } catch (e) { $('ofm-imgmsg').textContent = 'Could not open the site: ' + e.message; }
  },
  uploadImage(input) {
    const f = input.files && input.files[0]; input.value = '';
    if (!f) return;
    if (!this.editingId) { $('ofm-imgmsg').textContent = 'Save the offer first, then add its picture.'; return; }
    const rd = new FileReader();
    rd.onload = async () => {
      $('ofm-imgmsg').textContent = 'Saving…';
      try { const s = await this.imgApi({ _action: 'save', id: this.editingId, data: rd.result }); this.imageSaved(s.image); $('ofm-imgmsg').textContent = '✓ Picture saved'; }
      catch (err) { $('ofm-imgmsg').textContent = 'Could not save: ' + err.message; }
    };
    rd.readAsDataURL(f);
  },
  async saveImageUrl() {
    const url = $('ofm-imgurl').value.trim();
    if (!url) return;
    if (!this.editingId) { $('ofm-imgmsg').textContent = 'Save the offer first, then add its picture.'; return; }
    if (!/^https?:\/\//i.test(url)) { $('ofm-imgmsg').textContent = 'Paste a full link starting with https://'; return; }
    $('ofm-imgmsg').textContent = 'Saving…';
    try { const s = await this.imgApi({ _action: 'save', id: this.editingId, url }); this.imageSaved(s.image); $('ofm-imgurl').value = ''; $('ofm-imgmsg').textContent = '✓ Picture saved'; }
    catch (e) { $('ofm-imgmsg').textContent = 'Could not save: ' + e.message; }
  },
  async clearImage() {
    if (!this.editingId) return;
    try { await this.imgApi({ _action: 'clear', id: this.editingId }); this.imageSaved(''); $('ofm-imgmsg').textContent = 'Picture removed'; } catch (e) { alert('Failed: ' + e.message); }
  },
  flash(id, text) {
    const c = document.querySelector(`[data-card="${CSS.escape(id)}"]`); if (!c) return;
    c.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); c.classList.add('ofc2-flash'); c.insertAdjacentHTML('beforeend', `<span class="ofc2-upd">${esc(text)}</span>`);
    setTimeout(() => { c.classList.remove('ofc2-flash'); const t = c.querySelector('.ofc2-upd'); if (t) t.remove(); }, 2200);
  },
  // "Redirect entire offer": toggle on, pick the next offer; the redirect then serves that offer for this offer's links.
  drawChain() {
    const box = $('ofm-chain'); if (!box) return;
    $('ofm-fwd-on').classList.toggle('on', !!this.chainOpen);
    // While the whole offer is redirected its own destination link isn't used: shown disabled.
    const lk = $('ofm-link'); lk.disabled = !!this.chainOpen; lk.closest('label').classList.toggle('oe-off', !!this.chainOpen);
    lk.title = this.chainOpen ? 'Not used while Redirect entire offer is on' : '';
    if (!this.chainOpen) { box.innerHTML = ''; this.dirty(); return; }
    const self = this.editingId, byName = (a, b) => (a.name || '').localeCompare(b.name || '');
    // Grouped like the Offers page: This week, Ready by launch week, Active, then paused networks and disabled offers.
    const groups = new Map(), add = (g, x) => { if (!groups.has(g)) groups.set(g, []); groups.get(g).push(x); };
    const rest = this.list.filter(x => x.id !== self);
    rest.filter(x => x.enabled !== false && !this.paused(x) && this.kind(x) === 'fav').sort(byName).forEach(x => add('★ This week', x));
    rest.filter(x => x.enabled !== false && !this.paused(x) && this.kind(x) === 'ready').sort((a, b) => (a.readyWeek || '9').localeCompare(b.readyWeek || '9') || byName(a, b))
      .forEach(x => add((x.readyWeek || this.monday(1)) === this.monday(1) ? 'Next week (' + this.fmtWeek(this.monday(1)) + ')' : 'Ready · ' + this.fmtWeek(x.readyWeek), x));
    rest.filter(x => x.enabled !== false && !this.paused(x) && this.kind(x) === 'active').sort(byName).forEach(x => add('Active', x));
    rest.filter(x => x.enabled !== false && this.paused(x)).sort(byName).forEach(x => add('Paused networks', x));
    rest.filter(x => x.enabled === false).sort(byName).forEach(x => add('Disabled', x));
    const opts = [...groups].map(([g, l]) => `<optgroup label="${esc(g)}">${l.map(x => `<option value="${esc(x.id)}"${x.id === this.chainTo ? ' selected' : ''}>${esc(x.name || x.id)} · ${esc(x.network || '—')}</option>`).join('')}</optgroup>`).join('');
    const path = id => { const out = []; let cur = id; const seen = new Set([self]); while (cur && !seen.has(cur)) { seen.add(cur); const x = this.find(cur); if (!x) break; out.push(x.name || x.id); cur = x.forwardTo; } return out; };
    box.innerHTML = `<label class="oe-chain-sel">Next offer<select id="ofm-fwd" onchange="OF.chainTo=this.value;OF.drawChain()"><option value="">— choose offer —</option>${opts}</select>
      <small>${this.chainTo ? 'All traffic: ' + esc([($('ofm-name').value || self || 'this offer'), ...path(this.chainTo)].join(' → ')) + '. Same parameters, no extra hop.' : 'Pick the offer that should get all of this offer\'s traffic.'}</small></label>`;
    this.dirty();
  },
  unusedId(base) { const t = new Set(this.list.map(o => o.id)); let i = 2; while (t.has(base + '_' + i)) i++; return base + '_' + i; },
  async save() {
    const name = $('ofm-name').value.trim(), link = $('ofm-link').value.trim();
    const id = this.editingId || $('ofm-id').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
    if (!name) { alert('Offer name required'); return; }
    if (!id) { alert('Unique ID required'); return; }
    if (!link && !this.chainOpen && !this.varOn) { alert('Destination link required'); return; }
    const n = this.nets.find(x => x.id === $('ofm-net').value);
    const num = v => v === '' ? null : Number(v);
    const st = $('ofm-stage').value;
    const body = {
      _action: this.editingId ? 'update' : 'create', id, name, link, domain: $('ofm-domain').value,
      network: n ? n.name : '', account: n ? n.identity || '' : '', accountEmail: n ? n.email || '' : '',
      payout: $('ofm-payout').value.trim(), conversionRate: $('ofm-cr').value.trim(),
      dailyCap: num($('ofm-daily').value), cap: num($('ofm-weekly').value), weeklyThreshold: num($('ofm-th').value), weeklyThresholdType: $('ofm-thtype').value,
      prelander: $('ofm-pl').value, ...this.stageFields(st),
      forwardTo: this.chainOpen && $('ofm-fwd') ? $('ofm-fwd').value : '',
      variations: this.varsClean(),
    };
    if (this.varOn) {
      if (!body.variations.length) { alert('Variations is on: add at least one variation (name and final link), or switch to Simple.'); return; }
      const bad = body.variations.find(v => !v.name || !/^https?:\/\//i.test(v.link)); if (bad) { alert('Every variation needs a name and a link starting with http(s)://'); return; }
      body.link = body.variations[0].link;   // the offer's own link = first variation (links without a variant go there)
    }
    if (this.chainOpen && !body.forwardTo) { alert('Redirect entire offer is on: pick the next offer, or turn it off.'); return; }
    if (body.forwardTo && body.forwardTo === id) { alert('An offer can\'t send traffic to itself.'); return; }
    if (body.priority && n && this.netState(n) !== 'active') { alert('A Favourite needs an Active network. Choose Ready to Launch for a pending network.'); return; }
    try {
      const was = this.saved, res = await this.api(body); this.close(); await this.load();
      if (!was && res && res.lbCopiedFrom) this.flash(id, 'Link Builder set from ' + ((this.find(res.lbCopiedFrom) || {}).name || res.lbCopiedFrom));
      if (was) this.flash(id, 'Updated ✓');
      // Say why a just-saved offer isn't on screen instead of letting it look lost.
      const o = this.find(id); if (!o) return;
      const why = [];
      if (!this.showOff && o.enabled === false) why.push('it is disabled (tick Show disabled)');
      if (this.net && this.lc(o.network) !== this.lc(this.net)) why.push('the network filter is ' + this.net);
      if (this.ident && this.lc(o.account) !== this.lc(this.ident)) why.push('the identity filter is ' + this.ident);
      if (this.dom && (o.domain || 'moneywise2026.com') !== this.dom) why.push('the domain filter is ' + this.dom);
      if (this.q) why.push('the search box has "' + this.q + '"');
      if (why.length) alert('Saved. "' + o.name + '" is not shown because ' + why.join(', ') + '.');
      else if (this.paused(o)) { alert('Saved. "' + o.name + '" is under Paused networks at the bottom, because its network ' + o.network + ' is Paused.'); }
    } catch (e) { alert('Save failed: ' + e.message); }
  },
};


// ---------- Pre-landers (live: prelanders-api.php; status saved on the offer) ----------
const PL = {
  list: [], q: '', f: '', loaded: false,
  lc: v => (v || '').toLowerCase().trim(),
  async load() { const r = await fetch('prelanders-api.php'); this.list = r.ok ? await r.json() : []; this.loaded = true; this.draw(); },
  html() {
    return `<div id="pl-kpis" class="kpis"></div>
      <div class="tools nw-tools">
        <label class="search">${I.search}<input id="pl-q" placeholder="Search offer, network, article title…" value="${esc(this.q)}"></label>
        <div class="seg" id="pl-f">${[['', 'All'], ['live', 'Live'], ['pending', 'Pending']].map(([v, l]) => `<button data-v="${v}" class="${v === this.f ? 'on' : ''}">${l}</button>`).join('')}</div>
      </div>
      <div class="card"><div class="table-wrap"><table class="nw-table">
        <thead><tr><th>Offer</th><th>Article</th><th>Status</th><th>Page</th><th></th></tr></thead>
        <tbody id="pl-rows"><tr><td colspan="5" class="muted" style="text-align:center;padding:24px">Loading…</td></tr></tbody>
      </table></div></div>
      <div class="mback" id="pl-modal" onclick="if(event.target===this) PL.closePreview()">
        <div class="plm"><div class="plm-head"><b id="plm-title">Preview</b><span class="grow"></span>
          <div class="seg"><button class="on" id="plm-m" onclick="PL.width(390)">Mobile</button><button id="plm-d" onclick="PL.width(1100)">Desktop</button></div>
          <button class="icon-btn" onclick="PL.closePreview()">✕</button></div>
          <div class="plm-frame"><iframe id="plm-if" title="Pre-lander preview"></iframe></div></div></div>`;
  },
  mount() {
    $('pl-q').oninput = e => { this.q = e.target.value; this.draw(); };
    $('pl-f').onclick = e => { const b = e.target.closest('button'); if (!b) return; this.f = b.dataset.v; $('pl-f').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); this.draw(); };
    $('pl-rows').onclick = e => {
      const b = e.target.closest('[data-act]'); if (!b) return;
      const o = this.list.find(x => x.id === b.dataset.id); if (!o) return;
      if (b.dataset.act === 'preview') this.preview(o);
      else { navigator.clipboard.writeText(b.dataset.act === 'pre' ? o.preLink : o.directLink).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); }
    };
    $('pl-rows').onchange = e => { const t = e.target; if (t.dataset && t.dataset.status) this.setStatus(t.dataset.status, t.value); };
    this.load();
  },
  draw() {
    if (!$('pl-rows')) return;
    const L = this.list, q = this.lc(this.q);
    const rows = L.filter(o => (!this.f || o.status === this.f) && (!q || [o.name, o.id, o.network, o.identity, o.title, o.masthead].some(v => this.lc(v).includes(q))));
    $('pl-kpis').innerHTML = chip('Pre-landers', L.length) + chip('Live', L.filter(o => o.status === 'live').length, 'ok')
      + chip('Pending', L.filter(o => o.status === 'pending').length, 'warn') + chip('Page not built', L.filter(o => !o.built).length, 'bad');
    $('pl-rows').innerHTML = rows.map(o => {
      const id = esc(o.id), dir = o.domain === 'direct';
      return `<tr class="${o.enabled ? '' : 'dim'}">
        <td><div class="plo">${o.image ? `<img src="${esc(o.image)}" alt="">` : `<span class="plo-ph" style="background:${esc(o.color)}">${esc((o.name || '?').slice(0, 2).toUpperCase())}</span>`}
          <div><b>${esc(o.name)}</b><div class="muted" style="font-size:11.5px"><span class="ndot" style="background:${esc(o.color)}"></span>${esc(o.network || 'No network')}${o.identity ? ' · ' + esc(o.identity) : ''}</div></div></div></td>
        <td class="notes">${o.built ? `<b style="color:var(--text);font-weight:600">${esc(o.title)}</b><div class="muted" style="font-size:11.5px">${esc(o.masthead)}</div>` : '<span class="muted">—</span>'}</td>
        <td><select class="stsel ${o.status === 'live' ? 'active' : 'pending'}" data-status="${id}"><option value="live"${o.status === 'live' ? ' selected' : ''}>Live</option><option value="needed"${o.status === 'pending' ? ' selected' : ''}>Pending</option></select></td>
        <td>${o.built ? `<span class="status st-approved">Built</span><div class="muted" style="font-size:11px;margin-top:2px">${new Date(o.builtAt).toLocaleDateString()}</div>` : '<span class="status st-rejected">Not built</span>'}</td>
        <td class="acts">${o.built ? `<button class="mini" data-act="preview" data-id="${id}">${I.eye}Preview</button>` : ''}${dir ? '<span class="muted" style="font-size:11px">direct domain</span>' : `<button class="mini" data-act="pre" data-id="${id}">${I.copy}Pre</button><button class="mini" data-act="direct" data-id="${id}">${I.copy}Direct</button>`}</td>
      </tr>`;
    }).join('') || `<tr><td colspan="5" class="muted" style="text-align:center;padding:24px">${this.loaded ? 'No pre-landers match. Turn on the Pre-lander switch on an offer to see it here.' : 'Loading…'}</td></tr>`;
  },
  async setStatus(id, v) {
    const o = this.list.find(x => x.id === id); if (!o) return;
    const prev = o.status; o.status = v === 'live' ? 'live' : 'pending'; this.draw();
    try {
      const r = await fetch('offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ _action: 'update', id, prelander: v }) });
      if (!r.ok) throw new Error('HTTP ' + r.status);
    } catch (e) { o.status = prev; this.draw(); alert('Failed: ' + e.message); }
  },
  preview(o) { $('plm-title').textContent = o.name + (o.title ? ' · ' + o.title : ''); $('plm-if').src = 'prelander-preview.php?id=' + encodeURIComponent(o.id); this.width(390); $('pl-modal').classList.add('open'); },
  width(w) { $('plm-if').style.width = w + 'px'; $('plm-m').classList.toggle('on', w === 390); $('plm-d').classList.toggle('on', w !== 390); },
  closePreview() { $('pl-modal').classList.remove('open'); $('plm-if').src = 'about:blank'; },
};

// ---------- Notifications (topbar bell): the dashboard's alerts, refreshed every 5 minutes ----------
const NT = {
  list: [], timer: null,
  IC: { bad: '⛔', warn: '⚠️', info: 'ℹ️' },
  async load() {
    let al = null;
    try { const r = await fetch('dashboard-api.php?range=today'); if (r.ok) al = (await r.json()).alerts || []; } catch (e) {}
    // TopNotchAds: signups waiting for approval and password reset requests, also as the Affiliates menu badge.
    try {
      const r = await fetch('affiliates-api.php');
      if (r.ok) {
        const l = (await r.json()).affiliates || [], p = l.filter(a => a.status === 'pending').length, rr = l.filter(a => a.resetRequestedAt).length, b = $('af-badge');
        if (b) { b.hidden = !p; b.textContent = p; }
        // Kept apart, so the Dashboard's own alert list (NT.set) never wipes them.
        this.affAl = [];
        if (p) this.affAl.push({ level: 'warn', kind: 'affiliate', text: `${p} affiliate signup${p > 1 ? 's' : ''} waiting for approval`, route: 'affiliates' });
        try { const o = await (await fetch('aff-offers-api.php')).json(), q = (o.requests || []).filter(x => x.status === 'pending').length, b2 = $('af-badge2');
          if (b2) { b2.hidden = !q; b2.textContent = q; }
          if (q) this.affAl.push({ level: 'warn', kind: 'affiliate', text: `${q} offer request${q > 1 ? 's' : ''} from affiliates waiting`, route: 'affiliates' }); } catch (e) {}
        if (rr) this.affAl.push({ level: 'info', kind: 'affiliate', text: `${rr} affiliate password reset request${rr > 1 ? 's' : ''}`, route: 'affiliates' });
      }
    } catch (e) {}
    this.set(al || this.base || []);
  },
  set(list) {
    this.base = list;
    list = [...(this.affAl || []), ...list];
    this.list = list;
    const n = list.length, bad = list.filter(a => a.level === 'bad').length;
    const b = $('nt-badge'); b.style.display = n ? '' : 'none'; b.textContent = n > 99 ? '99+' : n; b.classList.toggle('bad', bad > 0);
    $('nt-count').textContent = n ? n + ' to look at' : '';
    $('nt-list').innerHTML = list.map(a => `<div class="db-al ${a.level}"${a.route ? ` data-route="${esc(a.route)}" style="cursor:pointer"` : ''}><span>${this.IC[a.level] || 'ℹ️'}</span><div>${esc(a.text)}</div></div>`).join('')
      || '<div class="db-empty">✓ All clear. Nothing needs attention.</div>';
  },
  toggle(e) { e.stopPropagation(); const p = $('nt-panel'); p.classList.toggle('open'); $('nt-btn').classList.toggle('on', p.classList.contains('open')); },
  close() { $('nt-panel').classList.remove('open'); $('nt-btn').classList.remove('on'); },
  init() {
    $('nt-panel').onclick = e => { e.stopPropagation(); const r = e.target.closest('[data-route]'); if (r) { location.hash = r.dataset.route; this.close(); } };
    document.addEventListener('click', () => this.close());
    document.addEventListener('keydown', e => { if (e.key === 'Escape') this.close(); });
    this.load(); this.timer = setInterval(() => this.load(), 5 * 60 * 1000);
  },
};

// ---------- Dashboard (live: dashboard-api.php, all in New York time) ----------
const DB = {
  range: 'today', data: null, seq: 0,
  RANGES: [['today', 'Today'], ['yesterday', 'Yesterday'], ['this_week', 'This week'], ['last_week', 'Last week'], ['7d', '7 days'], ['30d', '30 days']],
  PREV: { today: 'yesterday', yesterday: 'day before', this_week: 'last week, same time', last_week: 'week before', '7d': 'previous 7 days', '30d': 'previous 30 days' },
  TZ: 'America/New_York',
  money: v => '$' + (Math.round(v * 100) / 100).toLocaleString('en-US', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }),
  num: v => Number(v || 0).toLocaleString('en-US'),
  ny(iso, opt) { return new Date(iso).toLocaleString('en-US', { timeZone: this.TZ, ...opt }); },
  // Chart slot label: hour "12 AM" / "2 PM" or day "Dec 4"; long form for tooltips.
  slot(k, byDay, long) {
    if (byDay) return this.ny(k + 'T12:00:00Z', long ? { weekday: 'short', month: 'short', day: 'numeric' } : { month: 'short', day: 'numeric' });
    const h = +k; return (h % 12 || 12) + (long ? ':00' : '') + (h < 12 ? ' AM' : ' PM');
  },
  // Pakistan time of an hour slot of a one-day chart (d.from is 12:00 AM New York that day).
  slotPk(k, d, long) {
    const t = new Date(new Date(d.from).getTime() + (+k) * 3600e3);
    return t.toLocaleString('en-US', { timeZone: 'Asia/Karachi', hour: 'numeric', ...(long ? { minute: '2-digit' } : {}) }) + ' PKT';
  },
  // X-axis label: NY on top, PKT below for hourly charts.
  axis(k, d) { return d.byDay ? esc(this.slot(k, true)) : `${esc(this.slot(k, false))}<small>${esc(this.slotPk(k, d))}</small>`; },
  // Tooltip time: "2:00 PM NY · 12:00 AM PKT" (or the day).
  tipTime(k, d) { return d.byDay ? this.slot(k, true, true) : this.slot(k, false, true) + ' NY · ' + this.slotPk(k, d, true); },
  hover(box) {
    const tipEl = document.createElement('div'); tipEl.className = 'db-tip'; box.appendChild(tipEl); box.style.position = 'relative';
    box.onmousemove = e => { const c = e.target.closest('.db-col'); if (!c) { tipEl.style.display = 'none'; return; } tipEl.textContent = c.dataset.tip; tipEl.style.display = 'block'; const r = box.getBoundingClientRect(); tipEl.style.left = Math.max(0, Math.min(e.clientX - r.left + 12, r.width - tipEl.offsetWidth)) + 'px'; tipEl.style.top = (e.clientY - r.top + 14) + 'px'; };
    box.onmouseleave = () => { tipEl.style.display = 'none'; };
  },
  pk(iso) {
    const o = { timeZone: 'Asia/Karachi' }, same = new Date().toLocaleDateString('en-US', o) === new Date(iso).toLocaleDateString('en-US', o);
    return new Date(iso).toLocaleString('en-US', { ...o, ...(same ? {} : { month: 'short', day: 'numeric' }), hour: 'numeric', minute: '2-digit' }) + ' PKT';
  },
  // Time cell: New York on top, Pakistan below in a light colour.
  tcell(iso) { return `<span class="db-tc"><b>${esc(this.time(iso))}</b><small>${esc(this.pk(iso))}</small></span>`; },
  // Under an hour old: "12 sec ago" / "11 min ago", counting live; after that the clock time.
  ago(iso) { const s = Math.max(0, Math.floor((Date.now() - new Date(iso)) / 1000)); return s < 60 ? s + ' sec ago' : s < 3600 ? Math.floor(s / 60) + ' min ago' : null; },
  rtcell(iso) {
    const a = this.ago(iso); if (!a) return this.tcell(iso);
    return `<span class="db-tc" data-ago="${esc(iso)}" title="${esc(this.time(iso) + ' NY · ' + this.pk(iso))}"><b>${esc(a)}</b><small>${esc(this.time(iso))} · ${esc(this.pk(iso))}</small></span>`;
  },
  tickAgo() {
    if (this.agoTimer) return;
    this.agoTimer = setInterval(() => document.querySelectorAll('[data-ago]').forEach(el => {
      const a = this.ago(el.dataset.ago);
      if (a) el.firstElementChild.textContent = a; else el.outerHTML = this.tcell(el.dataset.ago);
    }), 1000);
  },
  async refreshClicks(btn) {
    btn.classList.add('spin');
    try { await this.recentClicks(this.seq); } finally { btn.classList.remove('spin'); }
  },
  // Result of a click: a received conversion postback wins over Redirected / Pre-lander; it opens that conversion.
  result(c) {
    if (c.conversion) {
      const v = c.conversion, amt = v.payout ? (v.currency && v.currency !== 'USD' ? v.payout + ' ' + v.currency : this.money(v.payout)) : '';
      return `<button type="button" class="db-cv st-${v.status === 'declined' ? 'rejected' : v.status === 'approved' ? 'approved' : 'pending'}" data-cv="${esc(c.s2)}" title="Conversion postback received (${esc(v.status)}). Open its details">`
        + `<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="7.5 12.5 10.5 15.5 16.5 9"/></svg>Conv.${amt ? ' ' + esc(amt) : ''}</button>`;
    }
    return this.status(c);
  },
  // Redirected / Pre-lander / Bot / Blocked, without the conversion.
  status(c) {
    if (c.bot) return `<span class="status st-bot" title="${esc(c.bot)}: redirected so ad review works, but not counted as a click">🤖 ${esc(c.bot)}</span>`;
    return c.valid ? `<span class="status st-approved">${c.prelander ? 'Pre-lander' : 'Redirected'}</span>` : `<span class="status st-rejected">${esc(CK.REASON[c.reason] || c.reason || 'Blocked')}</span>`;
  },
  time(iso) {
    const d = new Date(iso), today = this.ny(new Date().toISOString(), { dateStyle: 'medium' }) === this.ny(iso, { dateStyle: 'medium' });
    return today ? this.ny(iso, { hour: 'numeric', minute: '2-digit' }) : this.ny(iso, { month: 'short', day: 'numeric' }) + ', ' + this.ny(iso, { hour: 'numeric', minute: '2-digit' });
  },
  html() {
    const h = +this.ny(new Date().toISOString(), { hour: 'numeric', hour12: false }) % 24;
    return `<div class="db">
      <div class="db-top">
        <div><h2 id="db-hi">Good ${h < 12 ? 'morning' : h < 17 ? 'afternoon' : 'evening'}, ${esc(APP.name())}</h2><p id="db-sub">New York time</p></div>
        <div class="db-clock" title="Live New York time"><div class="l"><span class="z"><i></i>NEW YORK <em id="db-ctz">EST</em></span><span id="db-cdate"></span></div><div class="t"><b id="db-chm">--:--</b><span id="db-cs">:--</span><small id="db-cap">AM</small></div></div>
      </div>
      <div class="db-frow"><div class="db-filter" id="db-filter">${this.RANGES.map(([k, l]) => `<button type="button" data-r="${k}">${l}</button>`).join('')}</div>
        <div class="db-filter db-src" id="db-src" title="Whose traffic: ours, TopNotchAds affiliates', or both">${[['', 'All traffic'], ['own', 'Own'], ['aff', 'Affiliates']].map(([k, l]) => `<button type="button" data-s="${k}" class="${(this.source || '') === k ? 'on' : ''}">${l}</button>`).join('')}</div></div>
      <div class="db-kpis" id="db-kpis"></div>
      <div id="db-fun"></div>
      <section class="db-card db-coll${localStorage.getItem('mw-db-chart') === '1' ? '' : ' shut'}" id="db-chcard"><header onclick="DB.toggleChart()" title="Show or hide the graphs"><b>Activity</b><small id="db-chsub"></small><button type="button" class="db-tg" aria-label="Show or hide graphs">▾</button></header><div id="db-chart"></div></section>
      <div class="db-row r32">
        <section class="db-card"><header><b>Offers</b><small>This Week first · most valid clicks first</small></header><div id="db-top" class="db-tblwrap"></div></section>
        <section class="db-card"><header><b>Latest conversions</b><a href="#conversions">All →</a></header><div id="db-conv"></div></section>
      </div>
      <div class="db-fr" id="db-fr">
        <section class="db-card"><header><b>★ This Week</b><small>Running this week (Mon–Sun, NY) against caps</small><a href="#offers">Offers →</a></header><div id="db-fav" class="conv-grid db-cc"></div></section>
        <section class="db-card" id="db-rdcard"><header><b>🚀 Ready to launch</b><small id="db-rdsub">Next week</small></header><div id="db-ready" class="db-favs"></div></section>
      </div>
      <section class="db-card"><header><b>Recent clicks</b><small>Latest 10 in the range</small><a href="#clicks" onclick="CK.range=DB.range">All clicks →</a><button type="button" class="tg-rf db-rf" title="Refresh: load the latest clicks" onclick="DB.refreshClicks(this)"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 1 0-2.3 5.7"/><polyline points="20 4 20 11 13 11"/></svg></button></header><div id="db-clicks" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section>
    </div>`;
  },
  // Live New York clock; stops by itself once the Dashboard is left.
  tick() {
    if (!$('db-chm')) { clearInterval(this.timer); this.timer = null; return; }
    const now = new Date(), parts = {};
    new Intl.DateTimeFormat('en-US', { timeZone: this.TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZoneName: 'short', weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })
      .formatToParts(now).forEach(x => parts[x.type] = x.value);
    $('db-chm').textContent = parts.hour + ':' + parts.minute;
    $('db-cs').textContent = ':' + parts.second;
    $('db-cap').textContent = (parts.dayPeriod || '').toUpperCase();
    $('db-ctz').textContent = parts.timeZoneName || '';
    $('db-cdate').textContent = parts.weekday + ', ' + parts.month + ' ' + parts.day + ', ' + parts.year;
    const h = +new Intl.DateTimeFormat('en-US', { timeZone: this.TZ, hour: 'numeric', hourCycle: 'h23' }).format(now);
    $('db-hi').textContent = 'Good ' + (h < 12 ? 'morning' : h < 17 ? 'afternoon' : 'evening') + ', ' + APP.name();
  },
  mount() {
    clearInterval(this.timer); this.tick(); this.timer = setInterval(() => this.tick(), 1000);
    $('db-filter').onclick = e => { const b = e.target.closest('[data-r]'); if (b) { this.range = b.dataset.r; this.load(); } };
    $('db-src').onclick = e => { const b = e.target.closest('[data-s]'); if (!b) return; this.source = b.dataset.s; document.querySelectorAll('#db-src [data-s]').forEach(x => x.classList.toggle('on', x === b)); this.load(); };
    this.load();
  },
  async load() {
    document.querySelectorAll('#db-filter [data-r]').forEach(b => b.classList.toggle('on', b.dataset.r === this.range));
    document.querySelector('.db').classList.add('loading');
    const my = ++this.seq;
    try {
      const r = await fetch('dashboard-api.php?range=' + this.range + (this.source ? '&source=' + this.source : ''));
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      if (my !== this.seq || !$('db-kpis')) return;
      this.data = d; this.draw();
      this.recentClicks(my);
    } catch (e) { if ($('db-kpis')) $('db-kpis').innerHTML = `<div class="oe-warn">Could not load the dashboard: ${esc(e.message)}</div>`; }
    const el = document.querySelector('.db'); if (el) el.classList.remove('loading');
  },
  draw() {
    const d = this.data, t = d.totals, p = d.prev;
    const fmtD = (iso, end) => { const x = new Date(new Date(iso).getTime() - (end ? 1000 : 0)); return this.ny(x.toISOString(), { weekday: 'short', month: 'short', day: 'numeric' }); };
    const a = fmtD(d.from), b = fmtD(d.to, true);
    $('db-sub').textContent = (a === b ? a : a + ' – ' + b) + ' · New York time (now ' + this.ny(d.now, { hour: 'numeric', minute: '2-digit' }) + ')';
    // KPI tiles with change vs the previous period of the same length.
    const delta = (c, q, inv) => {
      if (!q && !c) return '<span class="db-d flat">—</span>';
      if (!q) return '<span class="db-d up">new</span>';
      const pc = Math.round((c - q) / q * 100), up = pc >= 0;
      return `<span class="db-d ${pc === 0 ? 'flat' : (up !== !!inv) ? 'up' : 'down'}">${pc === 0 ? '0%' : (up ? '▲ ' : '▼ ') + Math.abs(pc) + '%'}</span>`;
    };
    const blocked = Object.entries(d.blockedReasons || {}).map(([k, v]) => k + ' ' + v).join(', ');
    const tiles = [
      ['Clicks (valid US)', this.num(t.valid), delta(t.valid, p.valid), `<span title="${esc(blocked)}">${this.num(t.blocked)} blocked</span> · <span title="Facebook crawler, bots and data-center visits: redirected, not counted">${this.num(t.bots || 0)} bots</span>`],
      // Big number = approved conversions; approved and pending counts below.
      ['Conversions', this.num(t.approved), delta(t.approved, p.approved), `${t.approved} approved · ${t.pending} pending${t.declined ? ' · ' + t.declined + ' declined' : ''}`],
      ['Conversion rate', t.cr + '%', delta(t.cr, p.cr), 'conversions ÷ valid clicks'],
    ];
    // Balance card (in place of Declined): this week's approved revenue, then one bar per offer.
    // Balance follows the range: approved revenue per offer in it (This week keeps its running offers listed at $0).
    const wk = d.range === 'this_week', rLabel = (this.RANGES.find(r => r[0] === d.range) || [, ''])[1];
    const wb = wk ? (d.weekBalance || []) : (d.topOffers || []).filter(o => o.approvedUsd > 0).map(o => ({ id: o.id, name: o.name, amount: o.approvedUsd })), wbMax = Math.max(1, ...wb.map(o => o.amount)), wbTot = wb.reduce((a, o) => a + o.amount, 0);
    // Small line under a card: one dot per offer of this week, its height by that offer's value; hover a dot for it.
    // Same offers, same order (by name) on every card, so the dots line up card to card.
    // This week / Today: this week's offers. Other ranges: the offers that had clicks or sales in the range.
    const lineOffers = (wk || d.range === 'today') ? (d.favourites || []) : (d.topOffers || []).filter(o => o.exists && (o.valid || o.approved)).slice(0, 12);
    const weekOffers = lineOffers.map(f => {
      const tr = (d.topOffers || []).find(x => x.id === f.id) || {}, b = wb.find(x => x.id === f.id) || {};
      return { name: f.name, sub: [f.network, f.account].filter(Boolean).join(' · '), valid: tr.valid || 0, approved: tr.approved || 0, amount: b.amount || 0, cr: +tr.cr || 0 };
    }).sort((a, b) => a.name.localeCompare(b.name));
    const spark = (key, fmt) => {
      const line = weekOffers, n = line.length; if (!n) return '';
      const vmax = Math.max(1, ...line.map(o => o[key])), W = 300, H = 50, X = i => n > 1 ? 8 + i * (W - 16) / (n - 1) : W / 2, Y = v => H - 6 - v / vmax * (H - 14);
      const pts = line.map((o, i) => X(i) + ',' + Y(o[key])).join(' ');
      return `<div class="db-spark"><svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none">
        ${n > 1 ? `<polygon points="${X(0)},${H - 2} ${pts} ${X(n - 1)},${H - 2}" fill="rgba(22,163,74,.10)"/><polyline points="${pts}" fill="none" stroke="#16a34a" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>` : ''}
        </svg>${line.map((o, i) => `<span class="db-sdot" style="left:${X(i) / W * 100}%;top:${Y(o[key]) / H * 100}%" data-tip="${esc(o.name)}|${esc(fmt(o[key]))}|${esc(o.sub)}"></span>`).join('')}
        <div class="db-sparkt" hidden></div></div>`;
    };
    const bal = `<div class="db-kpi db-bal"><small>Balance · ${esc(rLabel.toLowerCase())}</small><b>${this.money(wbTot)}</b>${spark('amount', v => this.money(v)) || `<div class="muted" style="font-size:12px;margin-top:6px">No offers ${wk ? 'running this week' : 'in this range'}.</div>`}</div>`;
    const sparkFor = [spark('valid', v => this.num(v) + ' clicks'), spark('approved', v => this.num(v) + ' approved')], crSpark = spark('cr', v => v + '%');
    setTimeout(() => document.querySelectorAll('#db-kpis .db-spark').forEach(box => {
      const tip = box.querySelector('.db-sparkt');
      box.querySelectorAll('.db-sdot').forEach(dt => {
        dt.onmouseenter = () => { const [nm, am, nw] = dt.dataset.tip.split('|'); tip.innerHTML = `<b>${esc(am)}</b> ${esc(nm)}${nw ? `<small>${esc(nw)}</small>` : ''}`; tip.hidden = false; tip.style.left = dt.style.left; tip.style.top = dt.style.top; };
        dt.onmouseleave = () => { tip.hidden = true; };
      });
    }));
    $('db-kpis').innerHTML = tiles.slice(0, 2).map(([l, v, dl, s], i) => `<div class="db-kpi db-bal"><small>${l}</small><b>${v}</b><div>${dl}<span>${s}</span></div>${sparkFor[i]}</div>`).join('') + bal
      + tiles.slice(2).map(([l, v, dl, s]) => `<div class="db-kpi db-bal"><small>${l}</small><b>${v}</b><div>${dl}<span>${s}</span></div>${crSpark}</div>`).join('')
      + `<div class="db-vs">${d.convFrom && new Date(d.convFrom) > new Date(new Date(d.from).getTime() - 30 * 86400000) ? `Conversions count from ${esc(this.ny(d.convFrom, { weekday: 'short', month: 'short', day: 'numeric' }))}, 12:00 AM NY${new Date(d.convFrom) > new Date(d.now) ? ' (not started yet)' : ''}. ` : ''}Change is against the ${esc(this.PREV[d.range])}.</div>`;
    this.funnel();
    this.chart(); if (!this.source) NT.set(d.alerts || []); this.top(); this.ready(); this.conv(); this.favs();
  },
  // Partials row under the KPIs, from event postbacks (offers whose network sends them): Form filled (event=lead),
  // Bundle selected (event=bundle), any other event, and Declined sales of those offers. Hidden when no event came in the range.
  funnel() {
    const box = $('db-fun'); if (!box) return;
    const ev = (this.data.events || {}), m = ev.matched || {}, keys = Object.keys(m);
    if (!keys.length && !ev.unmatched) { box.innerHTML = ''; return; }
    const ORDER = ['lead', 'prospect', 'bundle', 'checkout'], NAME = { lead: 'Form filled', prospect: 'Form filled', bundle: 'Bundle selected', checkout: 'Checkout' };
    for (const k of ['lead', 'bundle']) if (!(k in m)) m[k] = 0;
    const ks = Object.keys(m).sort((a, b) => ((ORDER.indexOf(a) + 1) || 99) - ((ORDER.indexOf(b) + 1) || 99) || a.localeCompare(b));
    const ids = new Set(ev.offers || []), offs = (this.data.topOffers || []).filter(o => ids.has(o.id));
    const clicks = offs.reduce((a, o) => a + (o.valid || 0), 0), declined = offs.reduce((a, o) => a + (o.declined || 0), 0);
    const pct = v => clicks ? (Math.round(v / clicks * 1000) / 10) + '% of clicks' : '';
    const names = offs.map(o => o.name).join(', ');
    const tiles = [...ks.map(k => [NAME[k] || k[0].toUpperCase() + k.slice(1), m[k], 'e']), ['Declined', declined, 'd']];
    box.className = 'db-kpis db-funk'; box.style.gridTemplateColumns = `repeat(${Math.min(tiles.length, 4)}, 1fr)`;
    box.innerHTML = tiles.map(([l, v, k], i) => `<div class="db-kpi ${k}" title="${esc(names ? 'Offers: ' + names : '')}"><small>${esc(l)}</small><b>${this.num(v)}</b><div><span>${pct(v) || (k === 'd' ? 'declined sales' : 'from postbacks')}${i === 0 && ev.unmatched ? ` · <em class="db-funu" title="Event postbacks whose click id matched none of our clicks (tests or lost clicks)">${ev.unmatched} not matched</em>` : ''}</span></div></div>`).join('');
  },
  // Activity graphs fold away; the choice is remembered in this browser.
  toggleChart() { const c = $('db-chcard'), shut = !c.classList.contains('shut'); c.classList.toggle('shut', shut); localStorage.setItem('mw-db-chart', shut ? '0' : '1'); },
  // Two small charts on the same time axis (clicks, conversions): one scale each, never a dual axis.
  chart() {
    const d = this.data, s = d.series;
    const lab = k => this.axis(k, d);
    const tip = x => this.tipTime(x.key, d);
    // Stacked bars: each part of a bar has its own colour, named in the legend.
    const one = (parts, title, fmt) => {
      const tot = x => parts.reduce((a, p) => a + (x[p.key] || 0), 0);
      const max = Math.max(1, ...s.map(tot)), W = 100 / s.length;
      const every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
      const legend = parts.map(p => `<em><i style="background:${p.color}"></i>${p.label} ${fmt(s.reduce((a, x) => a + (x[p.key] || 0), 0))}</em>`).join('');
      return `<div class="db-ch"><div class="db-chh"><b>${title}</b><span class="db-lg">${legend}</span><span>peak ${fmt(Math.max(...s.map(tot)))}</span></div>
        <div class="db-plot"><span class="db-ymax">${fmt(max)}</span>
        ${s.map((x, i) => `<div class="db-col" style="left:${i * W}%;width:${W}%" data-tip="${esc(tip(x) + ': ' + parts.map(p => (x[p.key] || 0) + ' ' + p.label.toLowerCase()).join(' · '))}"><span class="db-stk" style="height:${tot(x) / max * 100}%">${parts.map(p => x[p.key] ? `<i style="flex:${x[p.key]};background:${p.color}"></i>` : '').join('')}</span></div>`).join('')}
        </div><div class="db-xax">${s.map((x, i) => `<span style="left:${(i + .5) * W}%">${i % every === 0 ? lab(x.key) : ''}</span>`).join('')}</div></div>`;
    };
    $('db-chsub').textContent = d.byDay ? 'Per day' : 'Per hour';
    // Green = good (valid / approved), red = the rest (invalid / pending). Declined never shows up, so it is left out.
    $('db-chart').innerHTML = one([{ key: 'valid', label: 'Valid', color: '#16a34a' }, { key: 'invalid', label: 'Invalid', color: '#f87171' }], 'Clicks', v => this.num(v))
      + one([{ key: 'approved', label: 'Approved', color: '#16a34a' }, { key: 'pending', label: 'Pending', color: '#f87171' }], 'Conversions', v => this.num(v));
    const tipEl = document.createElement('div'); tipEl.className = 'db-tip'; $('db-chart').appendChild(tipEl);
    $('db-chart').onmousemove = e => { const c = e.target.closest('.db-col'); if (!c) { tipEl.style.display = 'none'; return; } tipEl.textContent = c.dataset.tip; tipEl.style.display = 'block'; const r = $('db-chart').getBoundingClientRect(); tipEl.style.left = Math.min(e.clientX - r.left + 12, r.width - tipEl.offsetWidth) + 'px'; tipEl.style.top = (e.clientY - r.top + 14) + 'px'; };
    $('db-chart').onmouseleave = () => { tipEl.style.display = 'none'; };
  },
  dot(o) { return o.image ? `<img class="db-img" src="${esc(o.image)}" alt="" loading="lazy">` : `<span class="db-img ph" style="background:${esc(o.color || '#94a3b8')}">${esc((o.name || '?').slice(0, 2).toUpperCase())}</span>`; },
  // Every offer with a click or conversion; the valid clicks add up to the Clicks tile.
  top() {
    // This Week first; "Load more" reveals the other sections (Ready, Active). Shares and totals are of the offers shown.
    const all = this.data.topOffers || [], wk = all.filter(o => o.kind === 'week'), rest = all.length - wk.length;
    const l = this.offAll || !wk.length ? all : wk, max = Math.max(1, ...l.map(o => o.valid)), t = { valid: l.reduce((a, o) => a + o.valid, 0) };
    const dup = {}; l.forEach(o => { dup[o.name] = (dup[o.name] || 0) + 1; });
    const sum = k => l.reduce((a, o) => a + (o[k] || 0), 0);
    const V = sum('valid'), BL = sum('blocked'), BT = sum('bots'), C = sum('conv');
    $('db-top').innerHTML = l.length ? `<table class="db-tbl db-offt"><thead><tr><th>Offer</th><th>Valid clicks</th><th class="n">Conv</th><th class="n">Approved</th><th class="n">Pending</th><th class="n">CR</th></tr></thead><tbody>
      ${(() => {
        // Sections like the Offers page, split by a dotted line: This Week, Ready (one per launch week), Active. Empty ones are skipped.
        const wk = d => d ? new Date(d + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' }) : '';
        const groups = [['week', '★ This Week', l.filter(o => o.kind === 'week')]];
        [...new Set(l.filter(o => o.kind === 'ready').map(o => o.readyWeek || ''))].sort().forEach(w => groups.push(['ready', (!w || w === this.data.nextMonday ? 'Next week' : 'Week of') + ' · ' + wk(w || this.data.nextMonday), l.filter(o => o.kind === 'ready' && (o.readyWeek || '') === w)]));
        groups.push(['active', 'Active', l.filter(o => o.kind !== 'week' && o.kind !== 'ready')]);
        return groups.filter(g => g[2].length).map(([k, label, rows]) => `<tr class="db-sec ${k}"><td colspan="6"><span>${esc(label)}</span><em>${rows.length}</em></td></tr>` + rows.map(o => `<tr><td><div class="db-of">${this.dot(o)}<div><b>${esc(o.name)}</b><small>${o.exists ? esc(o.network || '—') + (dup[o.name] > 1 ? ' · ' + esc(o.id) : '') : 'not an offer (wrong link)'}</small></div></div></td>
        <td class="db-clk"><div><b>${this.num(o.valid)}</b><em>${t.valid ? Math.round(o.valid / t.valid * 100) : 0}%</em>${o.blocked || o.bots ? `<small>${[o.blocked ? '+' + this.num(o.blocked) + ' blocked' : '', o.bots ? '+' + this.num(o.bots) + ' bots' : ''].filter(Boolean).join(' · ')}</small>` : ''}</div><i><u style="width:${o.valid / max * 100}%"></u></i></td>
        <td class="n">${this.num(o.conv)}${o.events && Object.keys(o.events).length ? `<small class="db-ev">${Object.entries(o.events).map(([k, v]) => this.num(v) + ' ' + esc(k)).join(' · ')}</small>` : ''}</td><td class="n ok">${this.num(o.approved)}</td><td class="n">${this.num(o.pending)}</td><td class="n">${o.cr}%</td></tr>`).join('')).join('');
      })()}</tbody>
      <tfoot><tr><td><b>Total</b><small class="ck-sm">${l.length} offer${l.length === 1 ? '' : 's'}</small></td><td class="db-clk"><div><b>${this.num(V)}</b>${BL || BT ? `<small>${BL ? '+ ' + this.num(BL) + ' blocked ' : ''}${BT ? '+ ' + this.num(BT) + ' bots ' : ''}= ${this.num(V + BL + BT)} all</small>` : ''}</div></td>
        <td class="n"><b>${this.num(C)}</b></td><td class="n ok"><b>${this.num(sum('approved'))}</b></td><td class="n"><b>${this.num(sum('pending'))}</b></td><td class="n"><b>${V ? Math.round(C / V * 10000) / 100 : 0}%</b></td></tr></tfoot></table>`
      : '<div class="db-empty">No clicks or conversions for this week\'s offers in this range.</div>';
    if (rest && wk.length) $('db-top').insertAdjacentHTML('beforeend', `<button type="button" class="db-more" onclick="DB.offAll=!DB.offAll;DB.top()">${this.offAll ? 'Show less <span>only This Week</span>' : `Load more <span>${rest} more offer${rest === 1 ? '' : 's'} in Next weeks and Active</span>`}</button>`);
  },
  conv() {
    const all = this.data.latestConversions || [], shown = this.convShown || 8, l = all.slice(0, shown);   // 8 at first, Load more adds 8
    $('db-conv').onclick = async e => {
      const del = e.target.closest('[data-cdel]');
      if (del) {
        e.stopPropagation(); const c = l[+del.dataset.cdel];
        // Unchecked (needs review) ones go in one click; a counted conversion asks first.
        if (!c.review && !confirm(`Delete this ${c.status} conversion of ${c.name} (${this.money(c.payout)})? It stops counting everywhere.`)) return;
        del.disabled = true; del.closest('.db-li').style.opacity = '.4';
        try {
          const r = await fetch('manual-conversion-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ delete: true, txid: c.txid || '', clickid: c.clickid || '', ts: c.ts }) });
          const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
          this.data.latestConversions = (this.data.latestConversions || []).filter(x => x !== c); this.conv();
          if (!c.review) this.load();
        } catch (err) { alert('Delete failed: ' + err.message); del.disabled = false; del.closest('.db-li').style.opacity = ''; }
        return;
      }
      const it = e.target.closest('[data-ci]'); if (it) { const c = l[+it.dataset.ci]; CV.pop(c.clickid, c.txid); }
    };
    $('db-conv').innerHTML = l.map((c, i) => `<div class="db-li db-li-btn" data-ci="${i}" title="Open this conversion">${this.dot(c)}<div class="g"><b>${esc(c.name)}</b><small>${esc(this.time(c.ts))}${c.city ? ' · ' + esc(c.city) + (c.region ? ', ' + esc(c.region) : '') : ''}${c.review ? ' · <em class="db-rv">needs review · not counted</em>' : (c.matched ? '' : ' · not matched to a click') + (c.counted === false ? ' · not counted yet' : '')}</small></div><div class="r"><b>${this.money(c.payout)}</b>${c.review ? '<span class="status st-pending" title="Matched no click: open it to check, set the offer and status">review</span>' : `<span class="status st-${c.status === 'approved' ? 'approved' : c.status === 'declined' ? 'rejected' : 'pending'}">${esc(c.status)}</span>`}</div><button type="button" class="db-cdel" data-cdel="${i}" title="Delete this conversion${c.review ? '' : ' (asks first)'}"><svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg></button><div hidden></div></div>`).join('')
      || '<div class="db-empty">No conversions in this range.</div>';
    if (all.length > shown) $('db-conv').insertAdjacentHTML('beforeend', `<button type="button" class="db-more" onclick="DB.convShown=(DB.convShown||8)+8;DB.conv()">Load more <span>${all.length - shown} more</span></button>`);
    else if (shown > 8) $('db-conv').insertAdjacentHTML('beforeend', `<button type="button" class="db-more" onclick="DB.convShown=8;DB.conv()">Show less</button>`);
  },
  // Recent clicks: 10 at first, "Show more" adds 10 (next pages load as needed); scrolls inside its box.
  async recentClicks(my, more) {
    try {
      if (!more) { this.rc = { rows: [], shown: 10, page: 0, pages: 1 }; }
      const rc = this.rc;
      if (rc.shown > rc.rows.length && rc.page < rc.pages) {
        const r = await fetch('clicks-api.php?' + new URLSearchParams({ range: this.range, page: rc.page + 1 })); if (!r.ok) throw new Error('HTTP ' + r.status);
        const d = await r.json(); if (my !== this.seq || !$('db-clicks')) return;
        rc.rows = rc.rows.concat(d.rows || []); rc.page = d.page; rc.pages = d.pages; rc.total = d.matched;
      }
      const l = rc.rows.slice(0, rc.shown);
      const body = l.map((c, i) => `<tr data-ck="${i}">
        <td>${this.rtcell(c.ts)}</td><td><div class="db-of">${this.dot({ name: c.offerName, image: c.image, color: c.color })}<b>${esc(c.offerName)}</b></div></td><td>${CK.via(c)}</td>
        <td class="wrap">${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}${c.zip ? ` <span class="muted">${esc(c.zip)}</span>` : ''}</td>
        <td>${c.ua ? `<span class="ck-dev">${CK.DEV[c.device] || CK.DEV.Unknown}<span>${esc(c.model || c.device)}<small>${esc(c.os)}</small></span></span>` : '<span class="muted">—</span>'}</td>
        <td>${CK.brIcon(c)}</td><td class="db-ip"><span class="mono" title="${esc(c.ip)}">${esc(c.ip)}</span>${c.isp ? `<small class="ck-sm" title="${esc(c.isp)}">${esc(c.isp)}</small>` : ''}</td>
        <td>${this.result(c)}</td></tr>`).join('');
      const left = (rc.total || rc.rows.length) - l.length;
      this.tickAgo();
      $('db-clicks').innerHTML = l.length ? `<div class="db-rc"><table class="db-tbl ck-tbl"><thead><tr><th>Time</th><th>Offer</th><th>Via</th><th>Location</th><th>Device</th><th>Browser</th><th>IP / ISP</th><th>Result</th></tr></thead><tbody>${body}</tbody></table></div>`
        + (left > 0 ? `<button type="button" class="db-more" id="db-more">Show more <span>${this.num(Math.min(10, left))} of ${this.num(left)} left</span></button>` : '')
        : '<div class="db-empty">No clicks in this range.</div>';
      $('db-clicks').onclick = e => {
        const cv = e.target.closest('[data-cv]'); if (cv) { e.stopPropagation(); CV.pop(cv.dataset.cv); return; }
        if (e.target.closest('#db-more')) { const box = $('db-clicks').querySelector('.db-rc'), top = box ? box.scrollTop : 0; rc.shown += 10; this.recentClicks(my, true).then(() => { const b2 = $('db-clicks').querySelector('.db-rc'); if (b2) b2.scrollTop = top + 200; }); return; }
        const tr = e.target.closest('tr[data-ck]'); if (tr) CK.show(rc.rows[+tr.dataset.ck]);
      };
    } catch (e) { if ($('db-clicks')) $('db-clicks').innerHTML = `<div class="db-empty">Could not load clicks: ${esc(e.message)}</div>`; }
  },
  // Offers set "Ready" for a launch week, with a launch checklist. Both boxes share the row by their number of offers.
  ready() {
    const d = this.data, l = d.ready || [], f = (d.favourites || []).length;
    const wk = iso => new Date(iso + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', timeZone: 'UTC' });
    $('db-rdsub').textContent = 'Next week starts ' + wk(d.nextMonday) + (l.length ? ' · ' + l.length + ' offer' + (l.length === 1 ? '' : 's') : '');
    // No offer set Ready: the box is hidden and Favourites take the whole row.
    $('db-rdcard').style.display = l.length ? '' : 'none';
    $('db-fr').classList.add('solo');   // This Week full width, Ready to launch stacked below it
    $('db-fr').style.gridTemplateColumns = '1fr';
    // Launch checklist: one row per item, the label on the left and ✓ / ! / ✕ in one column on the right.
    const items = o => [
      ['Link & postback', o.linkSet ? 'ok' : 'no', o.linkSet ? 'Set in Link Builder' : 'Not set up in Link Builder'],
      ['Pre-lander', o.prelander === 'needed' ? 'warn' : 'ok', o.prelander === 'live' ? 'Live' : o.prelander === 'needed' ? 'Still pending' : 'Not used'],
      ['Network', o.netState === 'active' ? 'ok' : o.netState === 'pending' ? 'warn' : 'no', o.netState ? o.netState[0].toUpperCase() + o.netState.slice(1) : 'Not found'],
    ];
    const mark = { ok: '✓', warn: '!', no: '✕' };
    const card = o => { const it = items(o), left = it.filter(x => x[1] !== 'ok').length; return `<div class="db-fv">
        <div class="db-fvh">${this.dot(o)}<div><b>${esc(o.name)}</b><small>${esc(o.network || '—')}${o.account ? ' · ' + esc(o.account) : ''}</small></div>
</div>
        <div class="db-cl">${it.map(([k, st, v]) => `<div class="${st}"><span>${esc(k)}<small>${esc(v)}</small></span><i>${mark[st]}</i></div>`).join('')}</div>
        <div class="db-rdy ${left ? 'no' : 'ok'}">${left ? `${left} thing${left === 1 ? '' : 's'} left before launch` : '✓ Ready to launch'}</div>
        <div class="db-fvf">${[o.payout ? 'Payout ' + esc(o.payout) : '', o.dailyCap != null ? 'Cap ' + esc(o.dailyCap) + '/day' : '', o.cap != null ? 'Cap ' + esc(o.cap) + '/week' : '', esc(o.domain)].filter(Boolean).join(' · ')}</div>
      </div>`; };
    // One group per launch week, like the Offers page: Next week, Week after next, later weeks.
    const weeks = [...new Set(l.map(o => o.readyWeek || d.nextMonday))].sort();
    const after = (() => { const x = new Date(d.nextMonday + 'T12:00:00Z'); x.setUTCDate(x.getUTCDate() + 7); return x.toISOString().slice(0, 10); })();
    $('db-ready').innerHTML = weeks.map(w => { const g = l.filter(o => (o.readyWeek || d.nextMonday) === w);
      return `<div class="db-rdw${w === d.nextMonday ? ' nx' : ''}"><b>${w === d.nextMonday ? 'Next week' : w === after ? 'Week after next' : 'Week of'}</b><span>Mon, ${esc(wk(w).replace(/^\w+, /, ''))}</span><em>${g.length}</em></div>` + g.map(card).join(''); }).join('')
      || '<div class="db-empty">No offer is set Ready. Pick a launch week on the Offers page.</div>';
  },
  // Favourites: the conversion cards of the reference tool (conversion-cards.html), same markup and classes.
  // One card per network + identity; 1 offer = full layout, 2+ = header, totals and one block per offer.
  // Counts are approved conversions this NY week (Mon to Sun); no "E" cell.
  cc: {
    num(p) { const m = String(p || '').match(/[\d]+(?:\.[\d]+)?/); return m ? parseFloat(m[0]) : 0; },
    cur(p) { const s = String(p || ''); return s.includes('€') ? '€' : s.includes('£') ? '£' : '$'; },
    money(c, a) { return c + (+a || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
    svg(b) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + b + '</svg>'; },
    get I() { const v = this.svg.bind(this); return {
      calendar: v('<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>'),
      building: v('<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01"/>'),
      user: v('<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'),
      target: v('<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>'),
      coins: v('<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v4c0 1.66 2.69 3 6 3s6-1.34 6-3V7"/><path d="M9 14v3c0 1.66 2.69 3 6 3s6-1.34 6-3v-4c0-1.66-2.69-3-6-3"/>'),
      chart: v('<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>'),
      layers: v('<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>'),
      flag: v('<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>'),
      bars: v('<line x1="6" y1="20" x2="6" y2="14"/><line x1="12" y1="20" x2="12" y2="9"/><line x1="18" y1="20" x2="18" y2="4"/>'),
      grid: v('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'),
    }; },
    // Removed on request: live dot and the weekly threshold bar.
    live() { return ''; },
    // Offer picture: bottle on a white tile (initials when there is none).
    img(o, cls) { return `<span class="${cls}">${o.image ? `<img src="${esc(o.image)}" alt="" loading="lazy">` : `<b style="background:${esc(o.color || '#94a3b8')}">${esc((o.name || '?').slice(0, 2).toUpperCase())}</b>`}</span>`; },
    terms(t) { return t ? `<div class="conv-terms" title="Payment terms: ${esc(t)}">${this.I.calendar}<div><span>Payment Terms</span><b>${esc(t)}</b></div></div>` : ''; },
    tiles(list) {
      return `<div class="conv-tiles">${list.map(t => `<div class="conv-tile ${t.cls}" title="${esc(t.full || t.label)}">
        <div class="conv-tile-k">${t.icon}<span>${esc(t.label)}</span></div>
        <div class="conv-tile-v${t.reached ? ' cap-reached' : ''}">${esc(t.value)}</div>
      </div>`).join('')}</div>`;
    },
    capBars(o) {
      const I = this.I, cur = this.cur(o.payout), bars = [], total = o.weekAppr || 0, revenue = o.weekUsd || 0;
      if (o.dailyCap != null) {
        const have = o.todayAppr || 0, pct = Math.min(100, Math.round(have / o.dailyCap * 100)), reached = have >= o.dailyCap;
        bars.push(`<div class="conv-cap-bar${reached ? ' reached' : ''}">
          <div class="conv-cap-bar-head"><span class="ccb-k">${I.layers}Daily Cap</span><span>${have} / ${esc(o.dailyCap)}</span></div>
          <div class="conv-cap-bar-track"><div class="conv-cap-bar-fill" style="width:${pct}%"></div></div>
        </div>`);
      }
      return bars.length ? `<div class="conv-cap-bars">${bars.join('')}</div>` : '';
    },
    // Network threshold at the end of each card: this week's revenue (or approved sales) of all its offers against the threshold.
    netBar(ids) {
      const I = this.I, o = ids.find(x => x.threshold != null); if (!o) return '';
      const isBal = o.thresholdType === 'balance', cur = this.cur(o.payout);
      const have = ids.reduce((a, x) => a + (isBal ? (x.weekUsd || 0) : (x.weekAppr || 0)), 0), thr = o.threshold;
      const pct = Math.min(100, Math.round(have / thr * 100)), reached = have >= thr, remaining = Math.max(0, thr - have);
      const pays = ids.map(x => this.num(x.payout)).filter(Boolean), avg = pays.length ? pays.reduce((a, b) => a + b, 0) / pays.length : 0;
      const more = isBal ? (avg > 0 ? Math.ceil(remaining / avg) : 0) : remaining;
      const note = reached ? `<div class="conv-cap-bar-note">${I.bars}<span><b>Threshold reached</b> · ${esc(isBal ? this.money(cur, have) : have)} this week</span></div>`
        : `<div class="conv-cap-bar-note">${I.bars}<span>≈ <b>${more}</b> more sale${more === 1 ? '' : 's'}${isBal ? ` · <b>${esc(this.money(cur, remaining))}</b> to go` : ' to go'}</span></div>`;
      return `<div class="conv-cap-bars cc-net"><div class="conv-cap-bar thr${reached ? ' reached' : ''}">
        <div class="conv-cap-bar-head"><span class="ccb-k">${I.flag}Weekly Threshold</span><span>${esc(isBal ? this.money(cur, have) : have)} / ${esc(isBal ? this.money(cur, thr) : thr)}</span></div>
        <div class="conv-cap-bar-track"><div class="conv-cap-bar-fill" style="width:${pct}%"></div></div>${note}</div></div>`;
    },
    week(o, sm) {
      const today = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(DB.ny(new Date().toISOString(), { weekday: 'short' })), d = o.weekDays || [];
      const mon = new Date((DB.data.nextMonday || '') + 'T12:00:00Z'); mon.setUTCDate(mon.getUTCDate() - 7);
      const dateOf = i => { const x = new Date(mon); x.setUTCDate(mon.getUTCDate() + i); return x.toISOString().slice(0, 10); };
      return ['M', 'T', 'W', 'T', 'F', 'S', 'S'].map((l, i) => { const n = d[i] || 0, later = i > today;
        return `<div class="cw-day${sm ? ' sm' : ''}${i === today ? ' today' : ''}${n ? ' has' : ''}${later ? ' later' : ''}"${later ? '' : ` data-mc="${esc(o.id)}|${dateOf(i)}"`} title="${['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][i]} (NY): ${n} approved${later ? '' : '. Click to mark a missed conversion'}"><div class="cw-dow">${l}</div><div class="cw-num">${n}</div>${later ? '' : '<div class="cw-plus">+</div>'}</div>`; }).join('');
    },
    section(o) {
      const I = this.I, cur = this.cur(o.payout), net = [o.network ? `<span class="cnet-i">${I.building}${esc(o.network)}</span>` : '', o.account ? `<span class="cnet-i">${I.user}${esc(o.account)}</span>` : ''].filter(Boolean).join('<span class="net-dot"></span>');
      return `<div class="conv-offer-block" data-offer-id="${esc(o.id)}">
        <div class="conv-card-head">
          <div class="conv-offer-meta"><div class="conv-offer-name"><span class="cname-t">${esc(o.name)}</span>${this.live(o)}</div>${net ? `<div class="conv-offer-net">${net}</div>` : ''}</div>
          ${this.terms(o.paymentTerms)}
        </div>
        ${this.tiles([
          { cls: 'conv', icon: I.target, label: 'Conv.', full: 'Approved conversions this week', value: String(o.weekAppr || 0) },
          { cls: 'payout', icon: I.coins, label: 'Payout', value: this.money(cur, this.num(o.payout)) },
          ...(o.cap != null ? [{ cls: 'cap', icon: I.layers, label: 'Cap', full: 'Weekly Cap', value: (o.weekAppr || 0) + '/' + o.cap, reached: (o.weekAppr || 0) >= o.cap }] : []),
          { cls: 'rev', icon: I.chart, label: 'Revenue', value: this.money(cur, o.weekUsd || 0) },
        ])}
        <div class="conv-week"><div class="conv-week-grid">${this.week(o)}</div></div>
        ${this.capBars(o)}
      </div>`;
    },
    head(first, n) {
      const I = this.I;
      return `<div class="conv-net-head">
        <div class="conv-net-meta"><div class="conv-net-name">${esc(first.network)}</div>${first.account ? `<div class="conv-net-sub"><span class="cnet-i">${I.user}${esc(first.account)}</span><span class="net-dot"></span><span class="cnet-i">${n} offers</span></div>` : `<div class="conv-net-sub"><span class="cnet-i">${n} offers</span></div>`}</div>
        ${this.terms(first.paymentTerms)}
      </div>`;
    },
    compact(o) {
      const cur = this.cur(o.payout), total = o.weekAppr || 0;
      return `<div class="cob" data-offer-id="${esc(o.id)}">
        <div class="cob-row">
          <div class="cob-info"><div class="cob-name"><span class="cname-t">${esc(o.name)}</span>${this.live(o)}</div><div class="cob-metrics"><b>${total}</b> conv · payout <b>${esc(this.money(cur, this.num(o.payout)))}</b>${o.cap != null ? ` · cap <b class="${total >= o.cap ? 'cap-reached' : ''}">${total}/${esc(o.cap)}</b>` : ''}</div></div>
          <div class="cob-rev"><div class="cob-rev-label">Revenue</div><div class="cob-rev-val">${esc(this.money(cur, o.weekUsd || 0))}</div></div>
        </div>
        <div class="cob-week">${this.week(o, true)}</div>
        ${this.capBars(o)}
      </div>`;
    },
  },
  favs() {
    const l = this.data.favourites || [], C = this.cc, groups = new Map();
    l.forEach(o => { const k = (o.network || '').toLowerCase() + '::' + (o.account || '').toLowerCase(); if (!groups.has(k)) groups.set(k, []); groups.get(k).push(o); });
    // Busiest network first (clicks today), the order the list already has inside a network.
    const list = [...groups.values()].sort((a, b) => b.reduce((s, o) => s + o.todayValid, 0) - a.reduce((s, o) => s + o.todayValid, 0));
    $('db-fav').innerHTML = list.map(ids => {
      const first = ids[0];
      const body = ids.length > 1
        ? C.head(first, ids.length) + C.tiles([
            { cls: 'conv', icon: C.I.target, label: 'Conv.', full: 'Approved conversions this week', value: String(ids.reduce((s, o) => s + (o.weekAppr || 0), 0)) },
            { cls: 'payout', icon: C.I.grid, label: 'Offers', value: String(ids.length) },
            { cls: 'rev', icon: C.I.chart, label: 'Revenue', full: 'Total Revenue', value: C.money(C.cur(first.payout), ids.reduce((s, o) => s + (o.weekUsd || 0), 0)) },
          ]) + ids.map(o => C.compact(o)).join('')
        : C.section(first);
      return `<div class="conv-card${ids.length > 1 ? ' multi' : ''}">${body}${C.netBar(ids)}</div>`;
    }).join('') || '<div class="db-empty">No favourite offers. Star offers on the Offers page.</div>';
    $('db-fav').onclick = e => { const c = e.target.closest('[data-mc]'); if (!c) return; const [id, day] = c.dataset.mc.split('|'); this.mcOpen(l.find(o => o.id === id), day); };
  },
  // Missed postback: mark a conversion on a day. A click of that offer and day can be picked (optional, searchable).
  mcOpen(o, day) {
    if (!o) return;
    document.querySelectorAll('#mc-modal').forEach(m => m.remove());
    const dn = new Date(day + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', timeZone: 'UTC' });
    document.body.insertAdjacentHTML('beforeend', `<div class="mback open" id="mc-modal" onclick="if(event.target===this) this.remove()"><div class="mc">
      <div class="mc-h"><div><b>Mark a conversion</b><small>${esc(o.name)} · ${esc(o.network || '')} · ${esc(dn)} (NY)</small></div><button class="icon-btn" onclick="document.getElementById('mc-modal').remove()">✕</button></div>
      <label class="mc-l">Click <span class="muted">(optional · this day and the 30 days before, newest first)</span></label>
      <input id="mc-q" class="mc-in" placeholder="Search IP, ISP, state, city, zip or click id…">
      <div id="mc-list" class="mc-list"><div class="muted mc-pad">Loading clicks…</div></div>
      <div class="mc-row"><label class="mc-l">Amount ($)<input id="mc-amt" class="mc-in" type="number" step="any" min="0" value="${esc(this.cc.num(o.payout) || '')}"></label>
        <label class="mc-l">Status<select id="mc-st" class="mc-in"><option value="approved">Approved</option><option value="pending">Pending</option></select></label></div>
      <label class="mc-l">Note <span class="muted">(optional)</span><input id="mc-note" class="mc-in" placeholder="e.g. AM confirmed on Telegram"></label>
      <div class="mc-f"><span id="mc-msg" class="muted"></span><button class="tool-btn solid" onclick="document.getElementById('mc-modal').remove()">Cancel</button><button class="pbtn" id="mc-save">Mark conversion</button></div>
    </div></div>`);
    this.mc = { o, day, pick: '', rows: [] };
    const load = async () => {
      const q = $('mc-q').value.trim();
      try {
        const r = await fetch('clicks-api.php?' + new URLSearchParams({ until: day, offer: o.id, q })); const d = await r.json();
        if (!$('mc-list')) return;
        this.mc.rows = (d.rows || []).filter(c => c.s2);
        this.mcList();
      } catch (e) { if ($('mc-list')) $('mc-list').innerHTML = '<div class="muted mc-pad">Could not load clicks.</div>'; }
    };
    let t; $('mc-q').oninput = () => { clearTimeout(t); t = setTimeout(load, 300); };
    $('mc-list').onclick = e => { const r = e.target.closest('[data-pick]'); if (!r) return; this.mc.pick = this.mc.pick === r.dataset.pick ? '' : r.dataset.pick; this.mcList(); };
    $('mc-save').onclick = () => this.mcSave();
    load();
  },
  mcList() {
    const m = this.mc, l = m.rows;
    $('mc-list').innerHTML = (l.length ? l.map(c => `<div class="mc-c${c.s2 === m.pick ? ' on' : ''}" data-pick="${esc(c.s2)}">
        <span class="mc-r"></span>
        <div><b>${esc(this.ny(c.ts, { month: 'short', day: 'numeric' }) + ', ' + this.ny(c.ts, { hour: 'numeric', minute: '2-digit' }))}</b> <span class="muted">${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}${c.zip ? ' ' + esc(c.zip) : ''}</span>
        <small><span class="mono">${esc(c.ip)}</span> · ${esc(c.isp || '—')} · ${esc(c.model || c.device || '—')}${c.conversion ? ' · <b style="color:#15803d">has conv.</b>' : ''}${c.valid ? '' : ' · <span style="color:#dc2626">' + esc(c.bot || 'blocked') + '</span>'}</small></div></div>`).join('')
      : '<div class="muted mc-pad">No clicks found on this day or the 30 days before it. You can still mark the conversion without a click.</div>')
      + `<div class="mc-pad muted" style="font-size:11.5px">${m.pick ? 'Click selected. Tap it again to unselect.' : 'No click selected: the conversion is saved for the offer and day only.'}</div>`;
  },
  async mcSave() {
    const m = this.mc, amt = $('mc-amt').value.trim(), btn = $('mc-save');
    btn.disabled = true; $('mc-msg').textContent = 'Saving…';
    try {
      const body = m.pick ? { clickid: m.pick, date: m.day } : { offerId: m.o.id, date: m.day };
      Object.assign(body, { status: $('mc-st').value, payout: amt, note: $('mc-note').value.trim() });
      const r = await fetch('manual-conversion-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      $('mc-modal').remove(); this.load();
    } catch (e) { $('mc-msg').textContent = 'Failed: ' + e.message; btn.disabled = false; }
  },

};

// ---------- Clicks (live: clicks-api.php, all in New York time) ----------
const CK = {
  range: 'today', offer: '', status: '', q: '', page: 1, data: null, rows: [], seq: 0, qTimer: null,
  STATUS: [['', 'All clicks'], ['valid', 'Valid (US)'], ['blocked', 'Blocked'], ['bot', 'Bots (redirected)'], ['prelander', 'Saw pre-lander'], ['converted', 'Converted']],
  REASON: { 'non-us-ip': 'Non-US IP', 'geo-lookup-failed': 'Geo lookup failed', 'offer-not-found': 'Offer not found', 'offer-disabled': 'Offer disabled', 'network-disabled': 'Network disabled' },
  DEV: {
    Mobile: '<svg class="i" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg>',
    Tablet: '<svg class="i" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="11" y1="17" x2="13" y2="17"/></svg>',
    Desktop: '<svg class="i" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="13" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
    Bot: '<svg class="i" viewBox="0 0 24 24"><rect x="4" y="8" width="16" height="12" rx="2"/><line x1="12" y1="4" x2="12" y2="8"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/></svg>',
    Unknown: '<svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
  },
  // Browser shown as an icon; the full details (browser, app, OS, model) on hover.
  BR: {
    facebook: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0866FF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z"/></g></svg>',
    instagram: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="url(#br-ig)"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077"/></g></svg>',
    messenger: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0084FF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C5.24 0 0 4.952 0 11.64c0 3.499 1.434 6.521 3.769 8.61a.96.96 0 0 1 .323.683l.065 2.135a.96.96 0 0 0 1.347.85l2.381-1.053a.96.96 0 0 1 .641-.046A13 13 0 0 0 12 23.28c6.76 0 12-4.952 12-11.64S18.76 0 12 0m6.806 7.44c.522-.03.971.567.63 1.094l-4.178 6.457a.707.707 0 0 1-.977.208l-3.87-2.504a.44.44 0 0 0-.49.007l-4.363 3.01c-.637.438-1.415-.317-.995-.966l4.179-6.457a.706.706 0 0 1 .977-.21l3.87 2.505c.15.097.344.094.491-.007l4.362-3.008a.7.7 0 0 1 .364-.13"/></g></svg>',
    safari: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#006CFF"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0zm-.004.953h.006c.063 0 .113.05.113.113v1.842c0 .063-.05.113-.113.113h-.006a.112.112 0 0 1-.113-.113V1.066c0-.063.05-.113.113-.113zm-.941.041c.056.001.104.046.11.104l.077.918a.112.112 0 0 1-.101.12h-.01a.11.11 0 0 1-.12-.1l-.08-.919a.112.112 0 0 1 .102-.12h.01l.012-.003zm1.892 0H12.965a.113.113 0 0 1 .103.121l-.08.92a.111.111 0 0 1-.12.102h-.009a.111.111 0 0 1-.101-.121l.078-.92a.112.112 0 0 1 .111-.102zm-2.838.123a.11.11 0 0 1 .106.092l.32 1.818c.01.06-.03.119-.09.13l-.01.001a.111.111 0 0 1-.128-.09l-.32-1.818a.111.111 0 0 1 .09-.129l.01-.002a.103.103 0 0 1 .022-.002zm3.784.002h.021l.008.002c.061.01.102.07.092.131l-.32 1.814c-.011.062-.07.101-.132.09h-.005a.113.113 0 0 1-.092-.13l.32-1.815a.111.111 0 0 1 .108-.092zm-4.715.203c.048.002.09.035.103.084l.239.893a.112.112 0 0 1-.079.139l-.005.001a.114.114 0 0 1-.14-.08l-.237-.894a.11.11 0 0 1 .078-.137l.006-.002a.123.123 0 0 1 .035-.004zm5.644 0a.11.11 0 0 1 .033.004l.006.002c.06.016.097.079.08.139l-.24.892a.112.112 0 0 1-.137.08l-.005-.002a.114.114 0 0 1-.08-.138l.24-.893a.112.112 0 0 1 .103-.084zm-6.562.285a.11.11 0 0 1 .107.073L9 3.42a.107.107 0 0 1-.064.139l-.012.005a.11.11 0 0 1-.14-.066L8.15 1.76a.11.11 0 0 1 .065-.14l.014-.005a.106.106 0 0 1 .03-.008zm7.469.002c.014 0 .028.001.042.006l.012.006c.057.02.087.082.067.139l-.633 1.738a.11.11 0 0 1-.14.066l-.013-.003A.11.11 0 0 1 15 3.42l.633-1.738a.108.108 0 0 1 .096-.073zm-8.352.366a.112.112 0 0 1 .105.064l.393.838a.112.112 0 0 1-.055.148l-.008.004a.11.11 0 0 1-.146-.054l-.395-.838a.112.112 0 0 1 .055-.149l.008-.004a.11.11 0 0 1 .043-.01zm9.246 0a.11.11 0 0 1 .043.01l.006.003a.11.11 0 0 1 .053.149l-.391.838a.112.112 0 0 1-.148.054l-.006-.002a.112.112 0 0 1-.055-.148l.393-.84a.112.112 0 0 1 .105-.064zm-10.092.44c.04-.002.08.018.102.056l.922 1.597a.113.113 0 0 1-.041.155l-.006.002a.113.113 0 0 1-.154-.041l-.922-1.598a.113.113 0 0 1 .04-.154l.007-.002a.11.11 0 0 1 .052-.016zm10.94.001c.018 0 .035.004.052.014l.004.002a.114.114 0 0 1 .041.156l-.923 1.596a.114.114 0 0 1-.157.04l-.004-.001a.112.112 0 0 1-.04-.155l.925-1.595a.113.113 0 0 1 .102-.057zM5.729 2.93a.11.11 0 0 1 .093.047l.532.753a.114.114 0 0 1-.028.159l-.004.002a.114.114 0 0 1-.158-.028l-.531-.752a.114.114 0 0 1 .027-.158l.006-.002a.113.113 0 0 1 .063-.021zm12.542 0a.11.11 0 0 1 .063.02l.006.003a.112.112 0 0 1 .027.156l-.531.756a.112.112 0 0 1-.156.028l-.006-.004a.112.112 0 0 1-.028-.157l.532-.755a.11.11 0 0 1 .093-.047zm.747.578a.11.11 0 0 1 .08.027l.006.004c.047.04.053.111.013.158L17.932 5.11a.11.11 0 0 1-.157.016l-.005-.006a.11.11 0 0 1-.014-.156l1.185-1.414a.114.114 0 0 1 .077-.041zM4.984 3.51a.11.11 0 0 1 .077.039L6.244 4.96a.112.112 0 0 1-.014.158l-.003.004a.112.112 0 0 1-.159-.014L4.883 3.697a.112.112 0 0 1 .013-.158l.006-.004a.111.111 0 0 1 .082-.025zm-.714.64c.027 0 .055.01.076.032l.658.66a.107.107 0 0 1 0 .152l-.01.01a.107.107 0 0 1-.152 0l-.66-.658a.11.11 0 0 1 0-.155l.01-.01a.111.111 0 0 1 .078-.03zm15.462 0c.028 0 .055.01.077.032l.007.007a.109.109 0 0 1 0 .155l-.658.66a.109.109 0 0 1-.154 0l-.008-.008a.109.109 0 0 1 0-.154l.658-.66a.11.11 0 0 1 .078-.032zm.707.66c.038 0 .071.02.092.075a.112.112 0 0 1-.023.117l-7.606 8.08c-3.084 2.024-6.149 4.04-9.222 6.05-.078.051-.17.082-.211-.028a.112.112 0 0 1 .023-.118l7.594-8.08c3.084-2.023 6.161-4.039 9.234-6.049a.247.247 0 0 1 .12-.046zm-16.824.045a.109.109 0 0 1 .08.026l1.416 1.187a.11.11 0 0 1 .014.157l-.006.005a.11.11 0 0 1-.156.014L3.549 5.057a.109.109 0 0 1-.014-.155l.006-.007a.108.108 0 0 1 .074-.04zm17.336.756c.036 0 .072.017.094.05l.004.003a.114.114 0 0 1-.028.158l-.753.53a.112.112 0 0 1-.157-.028l-.004-.004a.114.114 0 0 1 .028-.158l.754-.53a.113.113 0 0 1 .062-.02zm-17.904.002c.02 0 .042.007.06.02l.76.531c.05.035.06.103.026.152l-.006.01a.109.109 0 0 1-.153.026l-.76-.532a.109.109 0 0 1-.025-.152l.006-.01a.108.108 0 0 1 .092-.045zm-.512.803c.018 0 .036.006.053.016l1.596.923a.111.111 0 0 1 .04.153l-.003.006a.111.111 0 0 1-.153.04L2.473 6.63a.111.111 0 0 1-.041-.152l.004-.006a.11.11 0 0 1 .1-.055zm18.932 0a.11.11 0 0 1 .1.055l.001.004a.113.113 0 0 1-.04.154l-1.596.926a.113.113 0 0 1-.155-.041l-.002-.004a.113.113 0 0 1 .041-.155l1.596-.925a.115.115 0 0 1 .055-.014zm-19.373.846c.014 0 .029.003.043.01l.838.392a.11.11 0 0 1 .052.147l-.004.01a.11.11 0 0 1-.146.052l-.838-.393a.11.11 0 0 1-.053-.146l.004-.01a.109.109 0 0 1 .104-.062zm19.81.002a.11.11 0 0 1 .106.062l.002.008a.11.11 0 0 1-.053.146l-.838.393a.11.11 0 0 1-.146-.053l-.004-.008a.11.11 0 0 1 .052-.146l.838-.393a.11.11 0 0 1 .043-.01zm-20.183.88c.014 0 .028.001.043.006l1.732.631a.112.112 0 0 1 .067.145l-.002.006a.11.11 0 0 1-.143.066l-1.732-.63a.113.113 0 0 1-.069-.145l.002-.004a.115.115 0 0 1 .102-.074zm20.549 0a.113.113 0 0 1 .11.075l.003.004a.115.115 0 0 1-.069.146l-1.732.629a.112.112 0 0 1-.145-.066l-.001-.006a.113.113 0 0 1 .068-.145l1.732-.63a.11.11 0 0 1 .034-.006zm-20.836.909a.11.11 0 0 1 .033.004l.892.24c.06.016.096.077.08.137l-.002.007a.11.11 0 0 1-.136.079l-.895-.239a.113.113 0 0 1-.078-.138l.002-.006a.113.113 0 0 1 .104-.084zm21.13.002a.115.115 0 0 1 .106.084v.004a.112.112 0 0 1-.078.138l-.893.239a.112.112 0 0 1-.138-.079v-.005a.112.112 0 0 1 .078-.14l.892-.237a.11.11 0 0 1 .033-.004zm-21.335.93.023.001 1.814.323c.062.01.101.069.09.13v.006a.111.111 0 0 1-.13.09l-1.815-.322a.113.113 0 0 1-.092-.131l.002-.006a.11.11 0 0 1 .108-.092zm21.519.001h.022c.052.002.1.038.109.092v.006c.01.062-.03.12-.092.13l-1.814.321a.113.113 0 0 1-.131-.092v-.005a.113.113 0 0 1 .092-.131l1.814-.32zm-21.644.944h.011l.922.084a.11.11 0 0 1 .102.119l-.002.01a.11.11 0 0 1-.121.1l-.922-.083a.11.11 0 0 1-.1-.12v-.009a.111.111 0 0 1 .11-.101zm21.779.002h.012c.056 0 .106.043.11.101v.008a.111.111 0 0 1-.1.121l-.923.08a.111.111 0 0 1-.12-.101v-.008a.111.111 0 0 1 .1-.121l.92-.08zm-11.82.73L6.091 16.95c2.02-1.324 4.039-2.646 6.066-3.976l-1.095-1.31zm11.87.219c.063 0 .114.05.114.113v.004c0 .063-.05.113-.113.113l-1.844.004a.113.113 0 0 1-.113-.113v-.004c0-.063.05-.113.113-.113l1.844-.004zm-21.869.002h1.844c.062 0 .112.05.112.111v.008c0 .062-.05.111-.112.111H1.064a.111.111 0 0 1-.11-.111v-.008c0-.061.049-.111.11-.111zm.952.875h.011a.11.11 0 0 1 .11.101v.006a.111.111 0 0 1-.102.121l-.922.08a.11.11 0 0 1-.119-.101l-.002-.006a.111.111 0 0 1 .102-.121l.922-.08zm19.955 0h.011l.922.08a.11.11 0 0 1 .102.119v.008a.112.112 0 0 1-.121.101l-.922-.08a.11.11 0 0 1-.102-.119v-.008a.111.111 0 0 1 .11-.101zm-18.924.705c.053.001.098.04.107.094l.002.004c.011.061-.03.12-.092.13l-1.812.32a.113.113 0 0 1-.13-.091v-.004a.115.115 0 0 1 .09-.133l1.811-.318a.117.117 0 0 1 .024-.002zm17.902 0c.008 0 .016 0 .024.002l1.816.32c.061.011.1.07.09.131v.004a.113.113 0 0 1-.131.092l-1.816-.32a.112.112 0 0 1-.09-.131v-.004a.113.113 0 0 1 .107-.094zM2.332 14.477a.11.11 0 0 1 .104.082l.002.005c.016.06-.02.121-.08.137l-.891.24a.112.112 0 0 1-.137-.08l-.002-.006a.112.112 0 0 1 .08-.136l.89-.239a.112.112 0 0 1 .034-.003zm19.332 0c.011 0 .024 0 .035.003l.893.239c.06.016.096.077.08.136l-.002.006a.111.111 0 0 1-.137.078l-.894-.238a.111.111 0 0 1-.078-.137l.002-.005a.109.109 0 0 1 .101-.082zm-18.213.517a.11.11 0 0 1 .11.074l.002.004a.112.112 0 0 1-.067.145l-1.732.63a.113.113 0 0 1-.145-.068l-.002-.004a.113.113 0 0 1 .069-.144L3.418 15a.11.11 0 0 1 .033-.006zm17.086 0c.015 0 .029 0 .043.006l1.734.63a.111.111 0 0 1 .067.143l-.002.008a.111.111 0 0 1-.143.067l-1.734-.631a.111.111 0 0 1-.066-.143l.002-.008a.111.111 0 0 1 .1-.072zM2.92 16.117a.109.109 0 0 1 .103.063l.004.01a.108.108 0 0 1-.052.144l-.838.393a.11.11 0 0 1-.147-.055l-.004-.008a.11.11 0 0 1 .053-.146l.838-.391a.112.112 0 0 1 .043-.01zm18.158 0a.11.11 0 0 1 .043.01l.838.39c.056.027.08.093.055.149l-.002.004a.112.112 0 0 1-.149.055l-.838-.391a.112.112 0 0 1-.054-.148l.002-.004a.112.112 0 0 1 .105-.065zm-16.957.315c.04-.001.078.02.1.056l.004.004a.11.11 0 0 1-.041.153l-1.596.921a.113.113 0 0 1-.154-.04l-.002-.005a.113.113 0 0 1 .04-.154l1.596-.922a.109.109 0 0 1 .053-.013zm15.756 0c.018 0 .036.004.053.013l1.597.924a.11.11 0 0 1 .041.152l-.002.004a.11.11 0 0 1-.152.041l-1.598-.921a.113.113 0 0 1-.04-.155l.001-.002a.111.111 0 0 1 .1-.056zm.328 1.193a.11.11 0 0 1 .06.021l.758.534c.05.035.061.102.026.152l-.004.008a.111.111 0 0 1-.154.027l-.756-.535a.109.109 0 0 1-.028-.152l.006-.008a.11.11 0 0 1 .092-.047zm-16.412.002c.035 0 .072.016.094.047l.004.008a.109.109 0 0 1-.028.152l-.756.531a.108.108 0 0 1-.152-.025l-.006-.008a.109.109 0 0 1 .028-.152l.755-.534a.107.107 0 0 1 .061-.019zm15.162.102a.112.112 0 0 1 .082.025l1.414 1.187a.11.11 0 0 1 .014.157l-.004.004a.113.113 0 0 1-.158.013L18.89 17.93a.11.11 0 0 1-.014-.157l.004-.005a.108.108 0 0 1 .074-.04zm-12.812 1.12a.11.11 0 0 1 .08.026l.007.008a.11.11 0 0 1 .014.154L5.06 20.451a.11.11 0 0 1-.155.012l-.008-.006a.11.11 0 0 1-.013-.154l1.185-1.414a.11.11 0 0 1 .075-.04zm11.703 0c.032 0 .065.015.088.042l1.181 1.41c.04.048.035.12-.013.16l-.002.002a.114.114 0 0 1-.16-.014l-1.182-1.41a.114.114 0 0 1 .013-.16l.002-.002a.115.115 0 0 1 .073-.027zm-12.928.114c.027 0 .054.01.074.031l.014.012a.107.107 0 0 1 0 .15l-.662.66a.105.105 0 0 1-.149 0l-.011-.011a.105.105 0 0 1 0-.149l.66-.662a.105.105 0 0 1 .074-.031zm14.164 0c.027 0 .053.01.074.031l.66.662a.106.106 0 0 1 0 .15l-.011.012a.106.106 0 0 1-.15-.002l-.66-.66a.106.106 0 0 1 .001-.15l.01-.012a.108.108 0 0 1 .076-.031zm-11.627.797c.018 0 .034.006.05.015l.007.004a.11.11 0 0 1 .04.15l-.921 1.598a.11.11 0 0 1-.15.041l-.008-.004a.111.111 0 0 1-.04-.152l.922-1.596a.113.113 0 0 1 .1-.056zm9.088.002a.11.11 0 0 1 .1.054l.925 1.596a.113.113 0 0 1-.04.154h-.005a.11.11 0 0 1-.152-.039l-.926-1.595a.113.113 0 0 1 .041-.155l.004-.002a.108.108 0 0 1 .053-.013zm-10.285.324c.021 0 .043.008.062.021l.004.002c.051.036.063.106.028.157l-.53.755a.112.112 0 0 1-.156.028l-.004-.002a.112.112 0 0 1-.027-.156l.53-.756a.113.113 0 0 1 .093-.05zm11.484.002c.036 0 .072.015.094.047l.53.756c.035.05.023.12-.028.156l-.004.002a.112.112 0 0 1-.156-.028l-.53-.755a.112.112 0 0 1 .028-.157l.004-.002a.112.112 0 0 1 .062-.02zm-8.863.342a.11.11 0 0 1 .043.006l.012.005c.056.02.084.081.064.137l-.633 1.74a.105.105 0 0 1-.136.063l-.014-.004a.106.106 0 0 1-.065-.137l.633-1.74a.107.107 0 0 1 .096-.07zm6.232 0a.107.107 0 0 1 .106.07l.633 1.738a.107.107 0 0 1-.065.137l-.015.006a.107.107 0 0 1-.137-.065L15 20.578a.107.107 0 0 1 .064-.137l.014-.005a.117.117 0 0 1 .033-.006zm-4.695.41c.008 0 .014 0 .021.002l.006.002c.062.01.101.067.09.129l-.318 1.812a.113.113 0 0 1-.131.092l-.004-.002a.111.111 0 0 1-.092-.129l.32-1.812a.113.113 0 0 1 .108-.094zm3.146.002c.008-.002.015 0 .022 0a.111.111 0 0 1 .107.092l.32 1.812c.012.061-.03.12-.091.131l-.004.002a.113.113 0 0 1-.13-.092l-.321-1.812a.113.113 0 0 1 .092-.131l.005-.002zm-5.79.119a.11.11 0 0 1 .042.01l.004.002a.114.114 0 0 1 .055.15l-.393.834a.112.112 0 0 1-.148.055l-.004-.002a.112.112 0 0 1-.055-.149l.393-.836a.112.112 0 0 1 .105-.064zm8.458 0a.108.108 0 0 1 .104.062l.39.84a.11.11 0 0 1-.052.147l-.008.004a.11.11 0 0 1-.146-.055l-.391-.838a.11.11 0 0 1 .053-.146l.008-.004a.11.11 0 0 1 .042-.01zm-4.236.018H12c.063 0 .115.05.115.113l.002 1.84c0 .063-.05.113-.113.113h-.006a.113.113 0 0 1-.113-.113l-.004-1.838c0-.063.05-.115.113-.115zm-2.592.578c.011 0 .022 0 .034.004l.005.002c.06.016.095.077.079.136l-.24.893a.111.111 0 0 1-.137.078l-.006-.002a.111.111 0 0 1-.078-.137l.24-.89a.113.113 0 0 1 .103-.084zm5.196.002a.11.11 0 0 1 .103.082l.24.89a.11.11 0 0 1-.078.137l-.006.002a.11.11 0 0 1-.136-.078l-.24-.89a.11.11 0 0 1 .078-.138l.005-.002a.112.112 0 0 1 .034-.003zm-3.475.302h.01l.008.002c.061.006.107.06.101.121l-.08.92a.112.112 0 0 1-.121.102h-.008a.11.11 0 0 1-.1-.121l.08-.922a.111.111 0 0 1 .11-.102zm1.736 0h.02a.11.11 0 0 1 .107.102l.08.924a.11.11 0 0 1-.101.119l-.008.002a.11.11 0 0 1-.12-.102l-.08-.924a.112.112 0 0 1 .102-.12z"/></g></svg>',
    chrome: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#4285F4"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C8.21 0 4.831 1.757 2.632 4.501l3.953 6.848A5.454 5.454 0 0 1 12 6.545h10.691A12 12 0 0 0 12 0zM1.931 5.47A11.943 11.943 0 0 0 0 12c0 6.012 4.42 10.991 10.189 11.864l3.953-6.847a5.45 5.45 0 0 1-6.865-2.29zm13.342 2.166a5.446 5.446 0 0 1 1.45 7.09l.002.001h-.002l-5.344 9.257c.206.01.413.016.621.016 6.627 0 12-5.373 12-12 0-1.54-.29-3.011-.818-4.364zM12 16.364a4.364 4.364 0 1 1 0-8.728 4.364 4.364 0 0 1 0 8.728Z"/></g></svg>',
    samsung: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#1428A0"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M19.8166 10.2808l.0459 2.6934h-.023l-.7793-2.6934h-1.2837v3.3925h.8481l-.0458-2.785h.023l.8366 2.785h1.2264v-3.3925zm-16.149 0l-.6418 3.427h.9284l.4699-3.1175h.0229l.4585 3.1174h.9169l-.6304-3.4269zm5.1805 0l-.424 2.6132h-.023l-.424-2.6132H6.5788l-.0688 3.427h.8596l.023-3.0832h.0114l.573 3.0831h.8711l.5731-3.083h.023l.0228 3.083h.8596l-.0802-3.4269zm-7.2664 2.4527c.0343.0802.0229.1949.0114.2522-.0229.1146-.1031.2292-.3324.2292-.2177 0-.3438-.126-.3438-.3095v-.3323H0v.2636c0 .7679.6074.9971 1.2493.9971.6189 0 1.1346-.2178 1.2149-.7794.0458-.298.0114-.4928 0-.5616-.1605-.722-1.467-.9283-1.5588-1.3295-.0114-.0688-.0114-.1375 0-.1834.023-.1146.1032-.2292.3095-.2292.2063 0 .321.126.321.3095v.2063h.8595v-.2407c0-.745-.6762-.8596-1.1576-.8596-.6074 0-1.1117.2063-1.2034.7564-.023.149-.0344.2866.0114.4585.1376.7106 1.364.9169 1.5358 1.3524m11.152 0c.0343.0803.0228.1834.0114.2522-.023.1146-.1032.2292-.3324.2292-.2178 0-.3438-.126-.3438-.3095v-.3323h-.917v.2636c0 .7564.596.9857 1.2379.9857.6189 0 1.1232-.2063 1.2034-.7794.0459-.298.0115-.4814 0-.5616-.1375-.7106-1.4327-.9284-1.5243-1.318-.0115-.0688-.0115-.1376 0-.1835.0229-.1146.1031-.2292.3094-.2292.1948 0 .321.126.321.3095v.2063h.848v-.2407c0-.745-.6647-.8596-1.146-.8596-.6075 0-1.1004.1948-1.192.7564-.023.149-.023.2866.0114.4585.1376.7106 1.341.9054 1.513 1.3524m2.8882.4585c.2407 0 .3094-.1605.3323-.2522.0115-.0343.0115-.0917.0115-.126v-2.533h.871v2.4642c0 .0688 0 .1948-.0114.2292-.0573.6419-.5616.8482-1.192.8482-.6303 0-1.1346-.2063-1.192-.8482 0-.0344-.0114-.1604-.0114-.2292v-2.4642h.871v2.533c0 .0458 0 .0916.0115.126 0 .0917.0688.2522.3095.2522m7.1518-.0344c.2522 0 .3324-.1605.3553-.2522.0115-.0343.0115-.0917.0115-.126v-.4929h-.3553v-.5043H24v.917c0 .0687 0 .1145-.0115.2292-.0573.6303-.596.8481-1.2034.8481-.6075 0-1.1461-.2178-1.2034-.8481-.0115-.1147-.0115-.1605-.0115-.2293v-1.444c0-.0574.0115-.172.0115-.2293.0802-.6419.596-.8482 1.2034-.8482s1.1347.2063 1.2034.8482c.0115.1031.0115.2292.0115.2292v.1146h-.8596v-.1948s0-.0803-.0115-.1261c-.0114-.0802-.0802-.2521-.3438-.2521-.2521 0-.321.1604-.3438.2521-.0115.0458-.0115.1032-.0115.1605v1.5702c0 .0458 0 .0916.0115.126 0 .0917.0917.2522.3323.2522"/></g></svg>',
    edge: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0C8ED9"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M21.86 17.86q.14 0 .25.12.1.13.1.25t-.11.33l-.32.46-.43.53-.44.5q-.21.25-.38.42l-.22.23q-.58.53-1.34 1.04-.76.51-1.6.91-.86.4-1.74.64t-1.67.24q-.9 0-1.69-.28-.8-.28-1.48-.78-.68-.5-1.22-1.17-.53-.66-.92-1.44-.38-.77-.58-1.6-.2-.83-.2-1.67 0-1 .32-1.96.33-.97.87-1.8.14.95.55 1.77.41.82 1.02 1.5.6.68 1.38 1.21.78.54 1.64.9.86.36 1.77.56.92.2 1.8.2 1.12 0 2.18-.24 1.06-.23 2.06-.72l.2-.1.2-.05zm-15.5-1.27q0 1.1.27 2.15.27 1.06.78 2.03.51.96 1.24 1.77.74.82 1.66 1.4-1.47-.2-2.8-.74-1.33-.55-2.48-1.37-1.15-.83-2.08-1.9-.92-1.07-1.58-2.33T.36 14.94Q0 13.54 0 12.06q0-.81.32-1.49.31-.68.83-1.23.53-.55 1.2-.96.66-.4 1.35-.66.74-.27 1.5-.39.78-.12 1.55-.12.7 0 1.42.1.72.12 1.4.35.68.23 1.32.57.63.35 1.16.83-.35 0-.7.07-.33.07-.65.23v-.02q-.63.28-1.2.74-.57.46-1.05 1.04-.48.58-.87 1.26-.38.67-.65 1.39-.27.71-.42 1.44-.15.72-.15 1.38zM11.96.06q1.7 0 3.33.39 1.63.38 3.07 1.15 1.43.77 2.62 1.93 1.18 1.16 1.98 2.7.49.94.76 1.96.28 1 .28 2.08 0 .89-.23 1.7-.24.8-.69 1.48-.45.68-1.1 1.22-.64.53-1.45.88-.54.24-1.11.36-.58.13-1.16.13-.42 0-.97-.03-.54-.03-1.1-.12-.55-.1-1.05-.28-.5-.19-.84-.5-.12-.09-.23-.24-.1-.16-.1-.33 0-.15.16-.35.16-.2.35-.5.2-.28.36-.68.16-.4.16-.95 0-1.06-.4-1.96-.4-.91-1.06-1.64-.66-.74-1.52-1.28-.86-.55-1.79-.89-.84-.3-1.72-.44-.87-.14-1.76-.14-1.55 0-3.06.45T.94 7.55q.71-1.74 1.81-3.13 1.1-1.38 2.52-2.35Q6.68 1.1 8.37.58q1.7-.52 3.58-.52Z"/></g></svg>',
    firefox: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FF7139"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M8.824 7.287c.008 0 .004 0 0 0zm-2.8-1.4c.006 0 .003 0 0 0zm16.754 2.161c-.505-1.215-1.53-2.528-2.333-2.943.654 1.283 1.033 2.57 1.177 3.53l.002.02c-1.314-3.278-3.544-4.6-5.366-7.477-.091-.147-.184-.292-.273-.446a3.545 3.545 0 01-.13-.24 2.118 2.118 0 01-.172-.46.03.03 0 00-.027-.03.038.038 0 00-.021 0l-.006.001a.037.037 0 00-.01.005L15.624 0c-2.585 1.515-3.657 4.168-3.932 5.856a6.197 6.197 0 00-2.305.587.297.297 0 00-.147.37c.057.162.24.24.396.17a5.622 5.622 0 012.008-.523l.067-.005a5.847 5.847 0 011.957.222l.095.03a5.816 5.816 0 01.616.228c.08.036.16.073.238.112l.107.055a5.835 5.835 0 01.368.211 5.953 5.953 0 012.034 2.104c-.62-.437-1.733-.868-2.803-.681 4.183 2.09 3.06 9.292-2.737 9.02a5.164 5.164 0 01-1.513-.292 4.42 4.42 0 01-.538-.232c-1.42-.735-2.593-2.121-2.74-3.806 0 0 .537-2 3.845-2 .357 0 1.38-.998 1.398-1.287-.005-.095-2.029-.9-2.817-1.677-.422-.416-.622-.616-.8-.767a3.47 3.47 0 00-.301-.227 5.388 5.388 0 01-.032-2.842c-1.195.544-2.124 1.403-2.8 2.163h-.006c-.46-.584-.428-2.51-.402-2.913-.006-.025-.343.176-.389.206-.406.29-.787.616-1.136.974-.397.403-.76.839-1.085 1.303a9.816 9.816 0 00-1.562 3.52c-.003.013-.11.487-.19 1.073-.013.09-.026.181-.037.272a7.8 7.8 0 00-.069.667l-.002.034-.023.387-.001.06C.386 18.795 5.593 24 12.016 24c5.752 0 10.527-4.176 11.463-9.661.02-.149.035-.298.052-.448.232-1.994-.025-4.09-.753-5.844z"/></g></svg>',
    opera: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FF1B2D"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M8.051 5.238c-1.328 1.566-2.186 3.883-2.246 6.48v.564c.061 2.598.918 4.912 2.246 6.479 1.721 2.236 4.279 3.654 7.139 3.654 1.756 0 3.4-.537 4.807-1.471C17.879 22.846 15.074 24 12 24c-.192 0-.383-.004-.57-.014C5.064 23.689 0 18.436 0 12 0 5.371 5.373 0 12 0h.045c3.055.012 5.84 1.166 7.953 3.055-1.408-.93-3.051-1.471-4.81-1.471-2.858 0-5.417 1.42-7.14 3.654h.003zM24 12c0 3.556-1.545 6.748-4.002 8.945-3.078 1.5-5.946.451-6.896-.205 3.023-.664 5.307-4.32 5.307-8.74 0-4.422-2.283-8.075-5.307-8.74.949-.654 3.818-1.703 6.896-.205C22.455 5.25 24 8.445 24 12z"/></g></svg>',
    tiktok: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#000000"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></g></svg>',
    snapchat: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FFFC00"/><g transform="translate(4.5 4.5) scale(.625)" fill="#000"><path d="M12.206.793c.99 0 4.347.276 5.93 3.821.529 1.193.403 3.219.299 4.847l-.003.06c-.012.18-.022.345-.03.51.075.045.203.09.401.09.3-.016.659-.12 1.033-.301.165-.088.344-.104.464-.104.182 0 .359.029.509.09.45.149.734.479.734.838.015.449-.39.839-1.213 1.168-.089.029-.209.075-.344.119-.45.135-1.139.36-1.333.81-.09.224-.061.524.12.868l.015.015c.06.136 1.526 3.475 4.791 4.014.255.044.435.27.42.509 0 .075-.015.149-.045.225-.24.569-1.273.988-3.146 1.271-.059.091-.12.375-.164.57-.029.179-.074.36-.134.553-.076.271-.27.405-.555.405h-.03c-.135 0-.313-.031-.538-.074-.36-.075-.765-.135-1.273-.135-.3 0-.599.015-.913.074-.6.104-1.123.464-1.723.884-.853.599-1.826 1.288-3.294 1.288-.06 0-.119-.015-.18-.015h-.149c-1.468 0-2.427-.675-3.279-1.288-.599-.42-1.107-.779-1.707-.884-.314-.045-.629-.074-.928-.074-.54 0-.958.089-1.272.149-.211.043-.391.074-.54.074-.374 0-.523-.224-.583-.42-.061-.192-.09-.389-.135-.567-.046-.181-.105-.494-.166-.57-1.918-.222-2.95-.642-3.189-1.226-.031-.063-.052-.15-.055-.225-.015-.243.165-.465.42-.509 3.264-.54 4.73-3.879 4.791-4.02l.016-.029c.18-.345.224-.645.119-.869-.195-.434-.884-.658-1.332-.809-.121-.029-.24-.074-.346-.119-1.107-.435-1.257-.93-1.197-1.273.09-.479.674-.793 1.168-.793.146 0 .27.029.383.074.42.194.789.3 1.104.3.234 0 .384-.06.465-.105l-.046-.569c-.098-1.626-.225-3.651.307-4.837C7.392 1.077 10.739.807 11.727.807l.419-.015h.06z"/></g></svg>',
    pinterest: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#E60023"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/></g></svg>',
    google: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#4285F4"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></g></svg>',
    webview: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#3DDC84"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M18.4395 5.5586c-.675 1.1664-1.352 2.3318-2.0274 3.498-.0366-.0155-.0742-.0286-.1113-.043-1.8249-.6957-3.484-.8-4.42-.787-1.8551.0185-3.3544.4643-4.2597.8203-.084-.1494-1.7526-3.021-2.0215-3.4864a1.1451 1.1451 0 0 0-.1406-.1914c-.3312-.364-.9054-.4859-1.379-.203-.475.282-.7136.9361-.3886 1.5019 1.9466 3.3696-.0966-.2158 1.9473 3.3593.0172.031-.4946.2642-1.3926 1.0177C2.8987 12.176.452 14.772 0 18.9902h24c-.119-1.1108-.3686-2.099-.7461-3.0683-.7438-1.9118-1.8435-3.2928-2.7402-4.1836a12.1048 12.1048 0 0 0-2.1309-1.6875c.6594-1.122 1.312-2.2559 1.9649-3.3848.2077-.3615.1886-.7956-.0079-1.1191a1.1001 1.1001 0 0 0-.8515-.5332c-.5225-.0536-.9392.3128-1.0488.5449zm-.0391 8.461c.3944.5926.324 1.3306-.1563 1.6503-.4799.3197-1.188.0985-1.582-.4941-.3944-.5927-.324-1.3307.1563-1.6504.4727-.315 1.1812-.1086 1.582.4941zM7.207 13.5273c.4803.3197.5506 1.0577.1563 1.6504-.394.5926-1.1038.8138-1.584.4941-.48-.3197-.5503-1.0577-.1563-1.6504.4008-.6021 1.1087-.8106 1.584-.4941z"/></g></svg>',
    brave: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FB542B"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M15.68 0l2.096 2.38s1.84-.512 2.709.358c.868.87 1.584 1.638 1.584 1.638l-.562 1.381.715 2.047s-2.104 7.98-2.35 8.955c-.486 1.919-.818 2.66-2.198 3.633-1.38.972-3.884 2.66-4.293 2.916-.409.256-.92.692-1.38.692-.46 0-.97-.436-1.38-.692a185.796 185.796 0 01-4.293-2.916c-1.38-.973-1.712-1.714-2.197-3.633-.247-.975-2.351-8.955-2.351-8.955l.715-2.047-.562-1.381s.716-.768 1.585-1.638c.868-.87 2.708-.358 2.708-.358L8.321 0h7.36zm-3.679 14.936c-.14 0-1.038.317-1.758.69-.72.373-1.242.637-1.409.742-.167.104-.065.301.087.409.152.107 2.194 1.69 2.393 1.866.198.175.489.464.687.464.198 0 .49-.29.688-.464.198-.175 2.24-1.759 2.392-1.866.152-.108.254-.305.087-.41-.167-.104-.689-.368-1.41-.741-.72-.373-1.617-.69-1.757-.69zm0-11.278s-.409.001-1.022.206-1.278.46-1.584.46c-.307 0-2.581-.434-2.581-.434S4.119 7.152 4.119 7.849c0 .697.339.881.68 1.243l2.02 2.149c.192.203.59.511.356 1.066-.235.555-.58 1.26-.196 1.977.384.716 1.042 1.194 1.464 1.115.421-.08 1.412-.598 1.776-.834.364-.237 1.518-1.19 1.518-1.554 0-.365-1.193-1.02-1.413-1.168-.22-.15-1.226-.725-1.247-.95-.02-.227-.012-.293.284-.851.297-.559.831-1.304.742-1.8-.089-.495-.95-.753-1.565-.986-.615-.232-1.799-.671-1.947-.74-.148-.068-.11-.133.339-.175.448-.043 1.719-.212 2.292-.052.573.16 1.552.403 1.632.532.079.13.149.134.067.579-.081.445-.5 2.581-.541 2.96-.04.38-.12.63.288.724.409.094 1.097.256 1.333.256s.924-.162 1.333-.256c.408-.093.329-.344.288-.723-.04-.38-.46-2.516-.541-2.961-.082-.445-.012-.45.067-.579.08-.129 1.059-.372 1.632-.532.573-.16 1.845.009 2.292.052.449.042.487.107.339.175-.148.069-1.332.508-1.947.74-.615.233-1.476.49-1.565.986-.09.496.445 1.241.742 1.8.297.558.304.624.284.85-.02.226-1.026.802-1.247.95-.22.15-1.413.804-1.413 1.169 0 .364 1.154 1.317 1.518 1.554.364.236 1.355.755 1.776.834.422.079 1.08-.4 1.464-1.115.384-.716.039-1.422-.195-1.977-.235-.555.163-.863.355-1.066l2.02-2.149c.341-.362.68-.546.68-1.243 0-.697-2.695-3.96-2.695-3.96s-2.274.436-2.58.436c-.307 0-.972-.256-1.585-.461-.613-.205-1.022-.206-1.022-.206z"/></g></svg>',
    duckduckgo: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#DE5833"/><g transform="translate(4.5 4.5) scale(.625)" fill="#fff"><path d="M12 0C5.37 0 0 5.37 0 12s5.37 12 12 12 12-5.37 12-12S18.63 0 12 0zm0 .984C18.083.984 23.016 5.916 23.016 12S18.084 23.016 12 23.016.984 18.084.984 12C.984 5.917 5.916.984 12 .984zm0 .938C6.434 1.922 1.922 6.434 1.922 12c0 4.437 2.867 8.205 6.85 9.55-.237-.82-.776-2.753-1.6-6.052-1.184-4.741-2.064-8.606 2.379-9.813.047-.011.064-.064.03-.093-.514-.467-1.382-.548-2.233-.38a.06.06 0 0 1-.07-.058c0-.011 0-.023.011-.035.205-.286.572-.507.822-.64a1.843 1.843 0 0 0-.607-.335c-.059-.022-.059-.12-.006-.144.006-.006.012-.012.024-.012 1.749-.233 3.586.292 4.49 1.448.011.011.023.017.035.023 2.968.635 3.509 4.837 3.328 5.998a9.607 9.607 0 0 0 2.346-.576c.746-.286 1.008-.222 1.101-.053.1.193-.018.513-.28.81-.496.567-1.393 1.01-2.974 1.137-.546.044-1.029.024-1.445.006-.789-.035-1.339-.059-1.633.39-.192.298-.041.998 1.487 1.22 1.09.157 2.078.047 2.798-.034.643-.07 1.073-.118 1.172.069.21.402-.996 1.207-3.066 1.224-.158 0-.315-.006-.467-.011-1.283-.065-2.227-.414-2.816-.735a.094.094 0 0 1-.035-.017c-.105-.059-.31.045-.188.267.07.134.444.478 1.004.776-.058.466.087 1.184.338 2l.088-.016c.041-.009.087-.019.134-.025.507-.082.775.012.926.175.717-.536 1.913-1.294 2.03-1.154.583.694.66 2.332.53 2.99-.004.012-.017.024-.04.035-.274.117-1.783-.296-1.783-.511-.059-1.075-.26-1.173-.493-1.225h-.156c.006.006.012.018.018.03l.052.12c.093.257.24 1.063.13 1.26-.112.199-.835.297-1.284.303-.443.006-.543-.158-.637-.408-.07-.204-.103-.675-.103-.95a.857.857 0 0 1 .012-.216c-.134.058-.333.193-.397.281-.017.262-.017.682.123 1.149.07.221-1.518 1.164-1.74.99-.227-.181-.634-1.952-.459-2.67-.187.017-.338.075-.42.191-.367.508.093 2.933.582 3.248.257.169 1.54-.553 2.176-1.095.105.145.305.158.553.158.326-.012.782-.06 1.103-.158.192.45.423.972.613 1.388 4.47-1.032 7.803-5.037 7.803-9.82 0-5.566-4.512-10.078-10.078-10.078zm1.791 5.646c-.42 0-.678.146-.795.332-.023.047.047.094.094.07.14-.075.357-.161.701-.156.328.006.516.09.67.159l.023.01c.041.017.088-.03.059-.065-.134-.18-.332-.35-.752-.35zm-5.078.198a1.24 1.24 0 0 0-.522.082c-.454.169-.67.526-.67.76 0 .051.112.057.141.011.081-.123.21-.31.617-.478.408-.17.73-.146.951-.094.047.012.083-.041.041-.07a.989.989 0 0 0-.558-.211zm5.434 1.423a.651.651 0 0 0-.655.647.652.652 0 0 0 1.307 0 .646.646 0 0 0-.652-.647zm.283.262h.008a.17.17 0 0 1 .17.17c0 .093-.077.17-.17.17a.17.17 0 0 1-.17-.17c0-.09.072-.165.162-.17zm-5.358.076a.752.752 0 0 0-.758.758c0 .42.338.758.758.758s.758-.337.758-.758a.756.756 0 0 0-.758-.758zm.328.303h.01c.112 0 .2.089.2.2 0 .11-.088.197-.2.197a.195.195 0 0 1-.197-.198c0-.107.082-.194.187-.199z"/></g></svg>',
    other: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#94a3b8"/><circle cx="12" cy="12" r="6.5" fill="none" stroke="#fff" stroke-width="1.5"/><path d="M5.5 12h13M12 5.5c2 2 2 11 0 13M12 5.5c-2 2-2 11 0 13" stroke="#fff" stroke-width="1.3" fill="none"/></svg>',
  },
  // Which of our domains the click came in on, and the offer's identity · network.
  via(c) {
    const host = (c.host || '').replace(/^www\./, '') || (c.offerDomain && c.offerDomain !== 'direct' ? c.offerDomain : '') || '';
    return `<span class="ck-via"><b>${host ? esc(host) : '<span class="muted">—</span>'}</b><small>${esc([c.account, c.network].filter(Boolean).join(' · ') || '—')}</small>${c.chainFrom ? `<small class="ofc2-chain" title="Came in on ${esc(c.chainFrom)}'s link and was redirected to this offer (Redirect entire offer)">↪ from ${esc(c.chainFrom)}</small>` : ''}${c.aff ? `<small class="ck-aff" title="TopNotchAds affiliate #${c.aff.id}${c.aff.clickId ? ' · their click id ' + esc(c.aff.clickId) : ''}">TNA · ${esc(c.aff.name || '#' + c.aff.id)}</small>` : ''}</span>`;
  },
  brKey(c) {
    const a = (c.app || '').toLowerCase(), b = (c.browser || '').toLowerCase();
    if (a === 'facebook') return 'facebook'; if (a === 'instagram') return 'instagram'; if (a === 'messenger') return 'messenger';
    if (a === 'tiktok') return 'tiktok'; if (a === 'snapchat') return 'snapchat'; if (a === 'pinterest') return 'pinterest'; if (a === 'google app') return 'google';
    for (const k of ['safari', 'chrome', 'samsung', 'edge', 'firefox', 'opera', 'brave', 'duckduckgo']) if (b.startsWith(k)) return k;
    if (b.includes('webview')) return 'webview';
    return 'other';
  },
  brIcon(c) {
    if (!c || !c.ua) return '<span class="muted">—</span>';
    const tip = [c.browser, c.app ? 'opened in the ' + c.app + ' app' : '', c.os, c.model, c.device].filter(Boolean).join(' · ');
    return `<span class="br-ic" title="${esc(tip)}" data-tip="${esc(tip)}">${this.BR[this.brKey(c)]}</span>`;
  },
  html() {
    return `<div class="db ck">
      <div class="db-top"><div><h2>Clicks</h2><p id="ck-sub">New York time</p></div></div>
      <div class="ck-bar">
        <div class="db-filter" id="ck-range">${DB.RANGES.map(([k, l]) => `<button type="button" data-r="${k}">${l}</button>`).join('')}</div>
        <div class="ck-f">
          <select id="ck-offer" class="ofsel"><option value="">All offers</option></select>
          <select id="ck-status" class="ofsel">${this.STATUS.map(([k, l]) => `<option value="${k}">${l}</option>`).join('')}</select>
          <input id="ck-q" class="ofsel" placeholder="Search IP, city, state, zip, ISP, device, click id…">
        </div>
      </div>
      <div class="db-kpis" id="ck-kpis"></div>
      <section class="db-card"><header><b>Clicks over time</b><small id="ck-chsub"></small></header><div id="ck-chart"></div></section>
      <div class="ck-grid" id="ck-bd"></div>
      <section class="db-card"><header><b>All clicks</b><small id="ck-count"></small><span class="ck-pg" id="ck-pg"></span></header>
        <div class="db-tblwrap"><table class="db-tbl ck-tbl"><thead><tr><th>Time (NY)</th><th>Offer</th><th>Via</th><th>Location</th><th>Device</th><th>Browser</th><th>IP / ISP</th><th>Placement</th><th>Result</th><th>Conversion</th></tr></thead><tbody id="ck-rows"></tbody></table></div>
        <div class="ck-pgfoot" id="ck-pg2"></div>
      </section>
      <div class="drawer-back" id="ck-drawer" onclick="if(event.target===this) CK.close()"><div class="drawer ck-drawer" id="ck-panel"></div></div>
    </div>`;
  },
  mount() {
    $('ck-range').onclick = e => { const b = e.target.closest('[data-r]'); if (b) { this.range = b.dataset.r; this.page = 1; this.load(); } };
    $('ck-offer').onchange = e => { this.offer = e.target.value; this.page = 1; this.load(); };
    $('ck-status').onchange = e => { this.status = e.target.value; this.page = 1; this.load(); };
    $('ck-q').value = this.q; $('ck-status').value = this.status;
    $('ck-q').oninput = e => { clearTimeout(this.qTimer); this.qTimer = setTimeout(() => { this.q = e.target.value.trim(); this.page = 1; this.load(); }, 300); };
    $('ck-rows').onclick = e => { const cv = e.target.closest('[data-cv]'); if (cv) { CV.pop(cv.dataset.cv); return; } const tr = e.target.closest('tr[data-i]'); if (tr) this.open(+tr.dataset.i); };
    document.querySelector('.ck').addEventListener('click', e => {
      const p = e.target.closest('[data-pg]'); if (p && !p.disabled) { this.page = +p.dataset.pg; this.load(true); }
      const f = e.target.closest('[data-bf]'); if (f) { if (f.dataset.bf === 'offer') { this.offer = f.dataset.v; $('ck-offer').value = this.offer; } else { $('ck-q').value = this.q = f.dataset.v; } this.page = 1; this.load(); }
    });
    this.load();
  },
  async load(rowsOnly) {
    document.querySelectorAll('#ck-range [data-r]').forEach(b => b.classList.toggle('on', b.dataset.r === this.range));
    const el = document.querySelector('.ck'); el.classList.add('loading');
    const my = ++this.seq;
    try {
      const u = 'clicks-api.php?' + new URLSearchParams({ range: this.range, offer: this.offer, status: this.status, q: this.q, page: this.page });
      const r = await fetch(u); if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      if (my !== this.seq || !$('ck-kpis')) return;
      this.data = d; this.rows = d.rows || [];
      if (!rowsOnly) this.draw();
      this.table();
      if (rowsOnly) document.querySelector('.ck-tbl').scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) { if ($('ck-kpis')) $('ck-kpis').innerHTML = `<div class="oe-warn">Could not load clicks: ${esc(e.message)}</div>`; }
    const el2 = document.querySelector('.ck'); if (el2) el2.classList.remove('loading');
  },
  draw() {
    const d = this.data, t = d.totals;
    const fmtD = (iso, end) => DB.ny(new Date(new Date(iso).getTime() - (end ? 1000 : 0)).toISOString(), { weekday: 'short', month: 'short', day: 'numeric' });
    const a = fmtD(d.from), b = fmtD(d.to, true);
    $('ck-sub').textContent = (a === b ? a : a + ' – ' + b) + ' · New York time';
    const sel = $('ck-offer'); if (sel.options.length <= 1) { sel.innerHTML = '<option value="">All offers</option>' + (d.offers || []).map(o => `<option value="${esc(o.id)}">${esc(o.name)}</option>`).join(''); sel.value = this.offer; }
    const pc = (v, of) => of ? Math.round(v / of * 100) + '%' : '—';
    const tiles = [
      ['Total clicks', DB.num(t.total), DB.num(t.uniqueIps) + ' unique IPs'],
      ['Valid (US)', DB.num(t.valid), pc(t.valid, t.total) + ' of total'],
      ['Blocked', DB.num(t.blocked), pc(t.blocked, t.total) + ' of total'],
      ['Bots', DB.num(t.bots || 0), 'redirected, not counted'],
      ['Saw pre-lander', DB.num(t.prelander), pc(t.prelander, t.valid) + ' of valid'],
      ['Converted', DB.num(t.converted), pc(t.converted, t.valid) + ' of valid'],
    ];
    $('ck-kpis').innerHTML = tiles.map(([l, v, s]) => `<div class="db-kpi"><small>${l}</small><b>${v}</b><div><span>${s}</span></div></div>`).join('');
    // Chart: valid clicks per hour/day, blocked in the tooltip (one measure, one axis).
    const s = d.series, max = Math.max(1, ...s.map(x => x.valid)), W = 100 / s.length, every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
    const lab = k => DB.axis(k, d);
    const tip = x => DB.tipTime(x.key, d) + `: ${DB.num(x.valid)} valid · ${DB.num(x.blocked)} blocked`;
    $('ck-chsub').textContent = (d.byDay ? 'Valid clicks per day' : 'Valid clicks per hour') + ' · hover for blocked';
    $('ck-chart').innerHTML = `<div class="db-ch"><div class="db-plot" style="height:150px"><span class="db-ymax">${DB.num(max)}</span>${s.map((x, i) => `<div class="db-col" style="left:${i * W}%;width:${W}%" data-tip="${esc(tip(x))}"><i style="height:${x.valid / max * 100}%;background:var(--blue)"></i></div>`).join('')}</div>
      <div class="db-xax">${s.map((x, i) => `<span style="left:${(i + .5) * W}%">${i % every === 0 ? lab(x.key) : ''}</span>`).join('')}</div></div>`;
    const tipEl = document.createElement('div'); tipEl.className = 'db-tip'; $('ck-chart').appendChild(tipEl); $('ck-chart').style.position = 'relative';
    $('ck-chart').onmousemove = e => { const c = e.target.closest('.db-col'); if (!c) { tipEl.style.display = 'none'; return; } tipEl.textContent = c.dataset.tip; tipEl.style.display = 'block'; const r = $('ck-chart').getBoundingClientRect(); tipEl.style.left = Math.min(e.clientX - r.left + 12, r.width - tipEl.offsetWidth) + 'px'; tipEl.style.top = (e.clientY - r.top + 14) + 'px'; };
    $('ck-chart').onmouseleave = () => { tipEl.style.display = 'none'; };
    // Breakdowns: horizontal bars, click a row to filter.
    const B = d.breakdowns || {};
    const card = (title, key, list, opt = {}) => {
      const tot = list.reduce((a, r) => a + r[1], 0);
      return `<section class="db-card ck-bd"><header><b>${title}</b>${opt.sub ? `<small>${opt.sub}</small>` : ''}</header>${list.length ? list.map(r => {
        const name = opt.label ? opt.label(r) : r[0];
        return `<div class="ck-br"${opt.filter ? ` data-bf="${opt.filter}" data-v="${esc(opt.filter === 'offer' ? r[0] : r[0])}" title="Filter by ${esc(name)}"` : ''}><div class="ck-bt"><span>${opt.icon ? opt.icon(r[0]) : ''}${esc(name)}</span><b>${DB.num(r[1])}<em>${Math.round(r[1] / tot * 100)}%</em></b></div><i><u style="width:${r[1] / list[0][1] * 100}%"></u></i></div>`;
      }).join('') : `<div class="db-empty">${opt.empty || 'No data yet.'}</div>`}</section>`;
    };
    const noUa = 'Recorded for new clicks from now on.';
    $('ck-bd').innerHTML = card('Device', 'device', B.device || [], { icon: k => this.DEV[k] || this.DEV.Unknown, empty: noUa, filter: 'q' })
      + card('Operating system', 'os', B.os || [], { empty: noUa, filter: 'q' })
      + card('Browser', 'browser', B.browser || [], { empty: noUa, filter: 'q' })
      + card('Opened in app', 'app', B.app || [], { sub: 'Ad apps\' in-app browsers', empty: noUa })
      + card('Top states', 'state', B.state || [], { sub: 'Valid clicks', filter: 'q' })
      + card('Offers', 'offer', B.offer || [], { label: r => r[2] || r[0], filter: 'offer' })
      + card('Placement', 'placement', B.placement || [], { sub: 'From the link\'s {ad_placement}', empty: 'No placement in the links yet.', filter: 'q' })
      + card('ISP', 'isp', B.isp || [], { empty: noUa, filter: 'q' })
      + card('Blocked reasons', 'reason', B.reason || [], { label: r => this.REASON[r[0]] || r[0], empty: 'Nothing blocked.' })
      + card('Bots', 'bot', B.bot || [], { sub: 'Redirected, not counted as clicks', empty: 'No bots.' });
  },
  where(c) { return [c.city, c.region].filter(Boolean).join(', ') || c.country || '—'; },
  table() {
    const d = this.data;
    $('ck-count').textContent = DB.num(d.matched) + ' click' + (d.matched === 1 ? '' : 's') + (this.q ? ' matching "' + this.q + '"' : '');
    const pg = `<button class="mini" data-pg="${d.page - 1}"${d.page <= 1 ? ' disabled' : ''}>‹ Prev</button><span>Page ${d.page} of ${d.pages}</span><button class="mini" data-pg="${d.page + 1}"${d.page >= d.pages ? ' disabled' : ''}>Next ›</button>`;
    $('ck-pg').innerHTML = d.pages > 1 ? pg : ''; $('ck-pg2').innerHTML = d.pages > 1 ? pg : '';
    $('ck-rows').innerHTML = this.rows.map((c, i) => `<tr data-i="${i}">
      <td>${DB.tcell(c.ts)}</td>
      <td><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<b>${esc(c.offerName)}</b></div></td>
      <td>${this.via(c)}</td>
      <td>${esc(this.where(c))}${c.zip ? ` <span class="muted">${esc(c.zip)}</span>` : ''}</td>
      <td>${c.ua ? `<span class="ck-dev">${this.DEV[c.device] || this.DEV.Unknown}<span>${esc(c.model || c.device)}<small>${esc(c.os)}</small></span></span>` : '<span class="muted">—</span>'}</td>
      <td>${this.brIcon(c)}</td>
      <td><span class="mono">${esc(c.ip)}</span>${c.isp ? `<small class="ck-sm">${esc(c.isp)}</small>` : ''}</td>
      <td>${c.placement ? esc(c.placement) : '<span class="muted">—</span>'}</td>
      <td>${DB.status(c)}${c.proxy ? ' <span class="status st-pending" title="IP is a proxy or VPN">Proxy</span>' : ''}${c.hosting ? ' <span class="status st-pending" title="IP belongs to a data center">DC</span>' : ''}</td>
      <td>${c.conversion ? DB.result(c) : '<span class="muted">—</span>'}</td>
    </tr>`).join('') || `<tr><td colspan="10"><div class="db-empty">No clicks${this.q || this.offer || this.status ? ' match these filters' : ' in this range'}.</div></td></tr>`;
  },
  open(i) { this.show(this.rows[i]); },
  // Manual conversion for this click (postback missing): saved like a postback, then the page reloads its numbers.
  async addConv(c, btn) {
    const status = $('ckm-st').value, payout = $('ckm-pay').value.trim(), note = $('ckm-note').value.trim();
    if (status === 'approved' && payout === '' && !confirm('No payout entered. Save the approved conversion with $0?')) return;
    btn.disabled = true; $('ckm-msg').textContent = 'Saving…';
    try {
      const r = await fetch('manual-conversion-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ clickid: c.s2, status, payout, note, txid: c.conversion && c.conversion.txid || '' }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      $('ckm-msg').innerHTML = '<b style="color:#15803d">Saved ✓</b> Numbers are updating.';
      setTimeout(() => { this.close(); show(location.hash.slice(1)); }, 700);
    } catch (e) { $('ckm-msg').textContent = 'Failed: ' + e.message; btn.disabled = false; }
  },
  // Click details in a side panel; on other pages (Dashboard) the panel is added for the moment and removed on close.
  show(c) {
    if (!c) return;
    if (!$('ck-drawer')) document.body.insertAdjacentHTML('beforeend', '<div class="drawer-back" id="ck-drawer" data-tmp="1" onclick="if(event.target===this) CK.close()"><div class="drawer ck-drawer" id="ck-panel"></div></div>');
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v === null || v === undefined || v === '' ? '<span class="muted">—</span>' : v}</span></div>`;
    const yn = v => v === null || v === undefined ? null : v ? '<b style="color:#b45309">Yes</b>' : 'No';
    const params = c.params && typeof c.params === 'object' ? Object.entries(c.params) : [];
    const ts = new Date(c.ts);
    $('ck-panel').innerHTML = `
      <div class="ck-dh"><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc([c.account, c.network].filter(Boolean).join(' · ') || '—')} · ${esc(c.offerId)}</small></div></div><div class="ck-dhb"><button class="icon-btn ck-cpall" title="Copy all details of this click" onclick="copyPanel('ck-panel', this)">${I.copy}</button><button class="icon-btn" onclick="CK.close()">✕</button></div></div>
      <div class="ck-dres">${c.bot ? `<span class="status st-bot">🤖 ${esc(c.bot)} · redirected, not counted</span>` : c.valid ? `<span class="status st-approved">${c.prelander ? 'Valid · saw pre-lander' : 'Valid · redirected'}</span>` : `<span class="status st-rejected">Blocked · ${esc(this.REASON[c.reason] || c.reason || '')}</span>`}
        ${c.conversion ? `<span class="status st-${c.conversion.status === 'approved' ? 'approved' : c.conversion.status === 'declined' ? 'rejected' : 'pending'}">Converted · ${esc(c.conversion.status)} ${DB.money(c.conversion.payout)}</span>` : ''}</div>
      ${c.events ? `<div class="dsec"><h4>Funnel</h4>${Object.entries(c.events).map(([k, ts]) => kv(esc(k[0].toUpperCase() + k.slice(1)), '✓ ' + esc(DB.ny(ts, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })) + ' NY')).join('')}${kv('Sale', c.conversion ? '✓ ' + esc(c.conversion.status) : '<span class="muted">not yet</span>')}</div>` : ''}
      <div class="dsec"><h4>When</h4>${kv('New York', esc(DB.ny(c.ts, { dateStyle: 'medium', timeStyle: 'medium' })))}${kv('Pakistan', esc(ts.toLocaleString('en-US', { timeZone: 'Asia/Karachi', dateStyle: 'medium', timeStyle: 'medium' })))}${c.tz ? kv('Visitor\'s time', esc(ts.toLocaleString('en-US', { timeZone: c.tz, timeStyle: 'short' })) + ' <span class="muted">' + esc(c.tz) + '</span>') : ''}</div>
      <div class="dsec"><h4>Device</h4>${c.ua ? kv('Type', esc(c.device)) + kv('Model', esc(c.model)) + kv('OS', esc(c.os)) + kv('Browser', esc(c.browser)) + kv('Opened in app', esc(c.app || 'No (regular browser)')) + kv('Language', esc(c.lang)) : '<div class="muted" style="font-size:12px">Not recorded for this click (device details are saved for new clicks).</div>'}</div>
      <div class="dsec"><h4>Location &amp; network</h4>${kv('City', esc(c.city))}${kv('State', esc(c.region))}${kv('Zip', esc(c.zip))}${kv('Country', esc(c.country))}${kv('IP', `<span class="mono">${esc(c.ip)}</span> <button class="mini" data-copy="${esc(c.ip)}">${I.copy}</button>`)}${kv('ISP', esc(c.isp))}${c.org && c.org !== c.isp ? kv('Organisation', esc(c.org)) : ''}${kv('Mobile data', yn(c.mobile))}${kv('Proxy / VPN', yn(c.proxy))}${kv('Data center', yn(c.hosting))}${c.lat != null ? kv('Map', `<a href="https://www.google.com/maps?q=${encodeURIComponent(c.lat + ',' + c.lon)}" target="_blank" rel="noopener">${esc(c.lat)}, ${esc(c.lon)} ↗</a>`) : ''}</div>
      <div class="dsec"><h4>Tracking</h4>${kv('Click ID', c.s2 ? `<span class="mono ck-wrap">${esc(c.s2)}</span> <button class="mini" data-copy="${esc(c.s2)}">${I.copy}</button>` : null)}${kv('Placement', esc(c.placement))}${kv('Campaign', esc(c.campaign))}${kv('Domain', esc(c.host))}${kv('Came from', c.ref ? `<span class="ck-wrap">${esc(c.ref)}</span>` : null)}</div>
      ${params.length ? `<div class="dsec"><h4>Link parameters</h4>${params.map(([k, v]) => kv(`<span class="mono">${esc(k)}</span>`, `<span class="mono ck-wrap">${esc(v)}</span>`)).join('')}</div>` : ''}
      ${c.conversion ? `<div class="dsec"><h4>Conversion</h4>${kv('Status', esc(c.conversion.status))}${kv('Payout', DB.money(c.conversion.payout))}${kv('Postback', esc(DB.ny(c.conversion.ts, { dateStyle: 'medium', timeStyle: 'short' })) + ' NY')}</div>` : ''}
      <div class="dsec ck-man"><h4>Manual conversion</h4>${c.s2
        ? `<div class="muted" style="font-size:12px;margin-bottom:8px">Postback missing? Add it here. It counts on the Dashboard, Conversions, caps and threshold like a real postback.${c.conversion ? ' This click already has a conversion: saving changes its status.' : ''}</div>
          <div class="ck-manf"><select id="ckm-st"><option value="approved">Approved</option><option value="pending">Pending</option><option value="declined">Declined</option></select>
          <input id="ckm-pay" type="number" step="any" min="0" placeholder="Payout $" value="${c.conversion && c.conversion.payout ? esc(c.conversion.payout) : ''}">
          <input id="ckm-note" placeholder="Note (optional)"><button type="button" class="pbtn" id="ckm-save">${c.conversion ? 'Update conversion' : '+ Add conversion'}</button></div><div id="ckm-msg" class="muted" style="font-size:12px;margin-top:6px"></div>`
        : '<div class="muted" style="font-size:12px">This click has no click id, so a conversion can\'t be tied to it.</div>'}</div>
      ${c.ua ? `<div class="dsec"><h4>User agent</h4><div class="ck-ua">${esc(c.ua)}</div></div>` : ''}`;
    const ms = $('ckm-save'); if (ms) ms.onclick = () => this.addConv(c, ms);
    $('ck-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); } };
    $('ck-drawer').classList.add('open');
  },
  close() { const d = $('ck-drawer'); if (d) { if (d.dataset.tmp) d.remove(); else d.classList.remove('open'); } },
};

// ---------- Conversions (live: conversions-api.php, all in New York time) ----------
const CV = {
  range: 'today', offer: '', network: '', status: '', q: '', page: 1, data: null, rows: [], seq: 0, qTimer: null, click: '',
  // From a click: show that click's conversion (any date) and open its details.
  openClick(cid) { this.click = cid; this.page = 1; if (location.hash === '#conversions') this.load(); else location.hash = 'conversions'; },
  STATUS: [['', 'All statuses'], ['approved', 'Approved'], ['pending', 'Pending'], ['hold', 'Hold'], ['declined', 'Declined'], ['unknown', 'Unknown']],
  tone: s => s === 'approved' ? 'approved' : s === 'declined' ? 'rejected' : 'pending',
  dur(sec) {
    if (sec == null) return '—';
    if (sec < 60) return sec + 's';
    if (sec < 3600) return Math.round(sec / 60) + ' min';
    if (sec < 86400) { const h = Math.floor(sec / 3600), m = Math.round(sec % 3600 / 60); return h + ' h' + (m ? ' ' + m + ' min' : ''); }
    return (sec / 86400).toFixed(1) + ' days';
  },
  html() {
    return `<div class="db ck cv">
      <div class="db-top"><div><h2>Conversions</h2><p id="cv-sub">New York time</p></div></div>
      <div class="ck-bar">
        <div class="db-filter" id="cv-range">${DB.RANGES.map(([k, l]) => `<button type="button" data-r="${k}">${l}</button>`).join('')}</div>
        <div class="ck-f">
          <select id="cv-offer" class="ofsel"><option value="">All offers</option></select>
          <select id="cv-net" class="ofsel"><option value="">All networks</option></select>
          <select id="cv-status" class="ofsel">${this.STATUS.map(([k, l]) => `<option value="${k}">${l}</option>`).join('')}</select>
          <input id="cv-q" class="ofsel" placeholder="Search transaction id, click id, offer, city, state…">
        </div>
      </div>
      <div id="cv-note"></div>
      <div id="cv-clk"></div>
      <div class="db-kpis" id="cv-kpis"></div>
      <section class="db-card"><header><b>Conversions over time</b><small id="cv-chsub"></small></header><div id="cv-chart"></div></section>
      <div class="ck-grid" id="cv-bd"></div>
      <section class="db-card"><header><b>All conversions</b><small id="cv-count"></small><span class="ck-pg" id="cv-pg"></span></header>
        <div class="db-tblwrap"><table class="db-tbl ck-tbl"><thead><tr><th>Time (NY)</th><th>Offer</th><th>Status</th><th class="n">Payout</th><th>Location</th><th>Device</th><th>Placement</th><th>Click → sale</th><th>Transaction</th></tr></thead><tbody id="cv-rows"></tbody></table></div>
        <div class="ck-pgfoot" id="cv-pg2"></div>
      </section>
      <div class="drawer-back" id="cv-drawer" onclick="if(event.target===this) CV.close()"><div class="drawer ck-drawer" id="cv-panel"></div></div>
    </div>`;
  },
  mount() {
    $('cv-range').onclick = e => { const b = e.target.closest('[data-r]'); if (b) { this.range = b.dataset.r; this.click = ''; this.page = 1; this.load(); } };
    $('cv-offer').onchange = e => { this.offer = e.target.value; this.page = 1; this.load(); };
    $('cv-net').onchange = e => { this.network = e.target.value; this.page = 1; this.load(); };
    $('cv-status').onchange = e => { this.status = e.target.value; this.page = 1; this.load(); };
    $('cv-q').value = this.q; $('cv-status').value = this.status;
    $('cv-q').oninput = e => { clearTimeout(this.qTimer); this.qTimer = setTimeout(() => { this.q = e.target.value.trim(); this.page = 1; this.load(); }, 300); };
    $('cv-rows').onclick = e => { const tr = e.target.closest('tr[data-i]'); if (tr) this.open(+tr.dataset.i); };
    document.querySelector('.cv').addEventListener('click', e => {
      const p = e.target.closest('[data-pg]'); if (p && !p.disabled) { this.page = +p.dataset.pg; this.load(true); return; }
      const f = e.target.closest('[data-bf]'); if (!f) return;
      const k = f.dataset.bf, v = f.dataset.v;
      if (k === 'offer') { this.offer = v; $('cv-offer').value = v; } else if (k === 'network') { this.network = v; $('cv-net').value = v; }
      else if (k === 'status') { this.status = v; $('cv-status').value = v; } else { this.q = v; $('cv-q').value = v; }
      this.page = 1; this.load();
    });
    this.load();
  },
  async load(rowsOnly) {
    document.querySelectorAll('#cv-range [data-r]').forEach(b => b.classList.toggle('on', b.dataset.r === this.range));
    const el = document.querySelector('.cv'); el.classList.add('loading');
    const my = ++this.seq;
    try {
      const u = 'conversions-api.php?' + new URLSearchParams({ range: this.range, offer: this.offer, network: this.network, status: this.status, q: this.q, page: this.page, click: this.click });
      const r = await fetch(u); if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      if (my !== this.seq || !$('cv-kpis')) return;
      this.data = d; this.rows = d.rows || [];
      if (!rowsOnly) this.draw();
      this.table();
      $('cv-clk').innerHTML = this.click ? `<div class="cv-clk">Showing the conversion of click <span class="mono">${esc(this.click.length > 24 ? this.click.slice(0, 24) + '…' : this.click)}</span><button class="mini" id="cv-clkx">✕ Show all</button></div>` : '';
      if (this.click) { const x = $('cv-clkx'); if (x) x.onclick = () => { this.click = ''; this.load(); }; if (this.rows.length) this.open(0); }
      if (rowsOnly) document.querySelector('.cv .ck-tbl').scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) { if ($('cv-kpis')) $('cv-kpis').innerHTML = `<div class="oe-warn">Could not load conversions: ${esc(e.message)}</div>`; }
    const el2 = document.querySelector('.cv'); if (el2) el2.classList.remove('loading');
  },
  draw() {
    const d = this.data, t = d.totals;
    const fmtD = (iso, end) => DB.ny(new Date(new Date(iso).getTime() - (end ? 1000 : 0)).toISOString(), { weekday: 'short', month: 'short', day: 'numeric' });
    const a = fmtD(d.from), b = fmtD(d.to, true);
    $('cv-sub').textContent = (a === b ? a : a + ' – ' + b) + ' · New York time';
    const cf = new Date(d.countFrom);
    $('cv-note').innerHTML = cf > new Date(d.from) ? `<div class="cv-note">Conversions count from <b>${esc(DB.ny(d.countFrom, { weekday: 'short', month: 'short', day: 'numeric' }))}, 12:00 AM NY</b>${cf > new Date(d.now) ? ' (not started yet)' : ''}. Postbacks before that are still received and stored, but not shown here.</div>` : '';
    this.offerList = d.offers || this.offerList;
    if ($('cv-offer').options.length <= 1) { $('cv-offer').innerHTML = '<option value="">All offers</option>' + (d.offers || []).map(o => `<option value="${esc(o.id)}">${esc(o.name)}</option>`).join(''); $('cv-offer').value = this.offer; }
    if ($('cv-net').options.length <= 1) { $('cv-net').innerHTML = '<option value="">All networks</option>' + (d.networks || []).map(n => `<option value="${esc(n)}">${esc(n)}</option>`).join(''); $('cv-net').value = this.network; }
    const tiles = [
      ['Conversions', DB.num(t.conv), 'in the range'],
      ['Approved', DB.num(t.approved), 'conversions approved'],
      ['Pending', DB.num(t.pending), 'waiting for approval'],
      ['Approval rate', t.approvalRate == null ? '—' : t.approvalRate + '%', 'approved ÷ (approved + declined)'],
      ['Declined', DB.num(t.declined), 'rejected by the network'],
      ['Matched to a click', t.conv ? Math.round(t.matched / t.conv * 100) + '%' : '—', 'avg click → sale ' + this.dur(t.avgTtc)],
    ];
    $('cv-kpis').innerHTML = tiles.map(([l, v, s]) => `<div class="db-kpi"><small>${l}</small><b>${v}</b><div><span>${s}</span></div></div>`).join('');
    // Chart: conversions per hour/day; payout in the tooltip (one measure, one axis).
    const s = d.series, max = Math.max(1, ...s.map(x => x.conv)), W = 100 / s.length, every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
    const tip = x => DB.tipTime(x.key, d) + `: ${DB.num(x.conv)} conversions (${DB.num(x.approved)} approved)`;
    $('cv-chsub').textContent = (d.byDay ? 'Per day' : 'Per hour') + ' · hover for approved';
    $('cv-chart').innerHTML = `<div class="db-ch"><div class="db-plot" style="height:150px"><span class="db-ymax">${DB.num(max)}</span>${s.map((x, i) => `<div class="db-col" style="left:${i * W}%;width:${W}%" data-tip="${esc(tip(x))}"><i style="height:${x.conv / max * 100}%;background:var(--teal)"></i></div>`).join('')}</div>
      <div class="db-xax">${s.map((x, i) => `<span style="left:${(i + .5) * W}%">${i % every === 0 ? DB.axis(x.key, d) : ''}</span>`).join('')}</div></div>`;
    DB.hover($('cv-chart'));
    const B = d.breakdowns || {};
    const card = (title, list, opt = {}) => {
      const tot = list.reduce((a, r) => a + r[1], 0), big = list.length ? Math.max(...list.map(r => opt.usd ? r[2] : r[1])) || 1 : 1;
      return `<section class="db-card ck-bd"><header><b>${title}</b>${opt.sub ? `<small>${opt.sub}</small>` : ''}</header>${list.length ? list.map(r => {
        const name = opt.label ? opt.label(r) : r[0];
        return `<div class="ck-br"${opt.filter ? ` data-bf="${opt.filter}" data-v="${esc(r[0])}" title="Filter by ${esc(name)}"` : ''}><div class="ck-bt"><span>${esc(name)}</span><b>${opt.usd ? DB.money(r[2]) + `<em>${DB.num(r[1])} conv</em>` : DB.num(r[1]) + `<em>${Math.round(r[1] / tot * 100)}%</em>`}</b></div><i><u style="width:${(opt.usd ? r[2] : r[1]) / big * 100}%${opt.color ? ';background:' + opt.color(r[0]) : ''}"></u></i></div>`;
      }).join('') : `<div class="db-empty">${opt.empty || 'No conversions yet.'}</div>`}</section>`;
    };
    const stColor = k => k === 'approved' ? '#22c55e' : k === 'declined' ? '#ef4444' : '#f59e0b';
    $('cv-bd').innerHTML = card('Status', B.status || [], { label: r => r[0][0].toUpperCase() + r[0].slice(1), filter: 'status', color: stColor })
      + card('Offers', B.offer || [], { label: r => r[3] || r[0], filter: 'offer' })
      + card('Networks', B.network || [], { filter: 'network' })
      + card('Top states', B.state || [], { filter: 'q' })
      + card('Device', B.device || [], { sub: 'Of the matched click', empty: 'Device is known for clicks recorded from Dec 4.' })
      + card('Placement', B.placement || [], { filter: 'q', empty: 'No placement on these conversions.' })
      + card('Click → sale', B.ttc || [], { sub: 'Time from click to conversion', empty: 'No conversion matched to a click.' })
      + card('Goal', B.goal || [], { sub: 'From the postback\'s goal', empty: 'Postbacks send no goal.' });
  },
  table() {
    const d = this.data;
    $('cv-count').textContent = DB.num(d.matchedRows) + ' conversion' + (d.matchedRows === 1 ? '' : 's') + (this.q ? ' matching "' + this.q + '"' : '');
    const pg = `<button class="mini" data-pg="${d.page - 1}"${d.page <= 1 ? ' disabled' : ''}>‹ Prev</button><span>Page ${d.page} of ${d.pages}</span><button class="mini" data-pg="${d.page + 1}"${d.page >= d.pages ? ' disabled' : ''}>Next ›</button>`;
    $('cv-pg').innerHTML = d.pages > 1 ? pg : ''; $('cv-pg2').innerHTML = d.pages > 1 ? pg : '';
    $('cv-rows').innerHTML = this.rows.map((c, i) => `<tr data-i="${i}">
      <td>${DB.tcell(c.ts)}${c.review ? '<small class="cv-nc db-rv" title="Matched no click: not counted until you check it (open it, set offer and status, Update)">needs review</small>' : c.counted === false ? '<small class="cv-nc" title="Before the count start date in Settings: listed, not counted">not counted</small>' : ''}</td>
      <td><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc(c.network || '—')}</small></div></div></td>
      <td><span class="status st-${this.tone(c.status)}">${esc(c.status)}</span>${c.params && c.params.manual ? ' <span class="status st-bot" title="Marked by hand in the CRM (missed postback)">✍ manual</span>' : ''}${c.history.length > 1 ? `<small class="ck-sm">${c.history.length} updates</small>` : ''}</td>
      <td class="n"><b>${DB.money(c.payout)}</b>${c.currency && c.currency !== 'USD' ? ` <span class="muted">${esc(c.currency)}</span>` : ''}</td>
      <td>${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}</td>
      <td>${c.click && c.click.ua ? `<span class="ck-dev">${CK.DEV[c.click.device] || CK.DEV.Unknown}<span>${esc(c.click.model || c.click.device)}<small>${esc(c.click.os)}${c.click.app ? ' · ' + esc(c.click.app) : ''}</small></span></span>` : '<span class="muted">—</span>'}</td>
      <td>${c.placement ? esc(c.placement) : '<span class="muted">—</span>'}</td>
      <td>${c.matched ? esc(this.dur(c.ttc)) : '<span class="status st-pending" title="No click with this click id">Not matched</span>'}</td>
      <td><span class="mono ck-sm" title="${esc(c.txid)}">${esc((c.txid || '—').slice(0, 14))}${(c.txid || '').length > 14 ? '…' : ''}</span></td>
    </tr>`).join('') || `<tr><td colspan="9"><div class="db-empty">No conversions${this.q || this.offer || this.network || this.status ? ' match these filters' : ' in this range'}.</div></td></tr>`;
  },
  open(i) { this.show(this.rows[i]); },
  // One conversion in a side panel, on any page (Dashboard, Clicks): fetched by click id, else transaction id.
  async pop(cid, txid) {
    try {
      const q = cid ? { click: cid } : { range: '30d', q: txid || '' };
      const r = await fetch('conversions-api.php?' + new URLSearchParams(q)); if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json(), row = (d.rows || []).find(x => !txid || x.txid === txid) || (d.rows || [])[0];
      this.offerList = d.offers || this.offerList;
      if (!row) { alert('This conversion could not be found.'); return; }
      this.show(row);
    } catch (e) { alert('Could not load the conversion: ' + e.message); }
  },
  show(c) {
    if (!c) return;
    if (!$('cv-drawer')) document.body.insertAdjacentHTML('beforeend', '<div class="drawer-back" id="cv-drawer" data-tmp="1" onclick="if(event.target===this) CV.close()"><div class="drawer ck-drawer" id="cv-panel"></div></div>');
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v === null || v === undefined || v === '' ? '<span class="muted">—</span>' : v}</span></div>`;
    const cp = (v) => v ? `<span class="mono ck-wrap">${esc(v)}</span> <button class="mini" data-copy="${esc(v)}">${I.copy}</button>` : null;
    const yn = v => v === null || v === undefined ? null : v ? '<b style="color:#b45309">Yes</b>' : 'No';
    const k = c.click, ny = iso => esc(DB.ny(iso, { dateStyle: 'medium', timeStyle: 'medium' }));
    const sent = Object.entries(c.params || {});
    $('cv-panel').innerHTML = `
      <div class="ck-dh"><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc(c.network || '—')} · ${esc(c.offerId || '—')}</small></div></div><div class="ck-dhb"><button class="icon-btn ck-cpall" title="Copy all details of this conversion" onclick="copyPanel('cv-panel', this)">${I.copy}</button><button class="icon-btn" onclick="CV.close()">✕</button></div></div>
      <div class="cv-big"><span class="status st-${this.tone(c.status)}">${esc(c.status)}</span><b>${DB.money(c.payout)}</b>${c.currency ? `<span class="muted">${esc(c.currency)}</span>` : ''}<button type="button" class="mini" id="cve-open" style="margin-left:auto">✎ Edit</button><button type="button" class="mini del" id="cve-del" title="Delete this conversion (a postback fired by mistake, or a wrong manual one)">🗑 Delete</button></div>
      ${c.review ? `<div class="oe-warn cv-rvw"><b>Needs review.</b> This postback matched none of our clicks, so it is not counted anywhere. If it is a real sale, pick its offer and status and press Update; if it is a test, Delete it.</div>` : ''}
      <div class="dsec cve" id="cve"${c.review ? '' : ' hidden'}><h4>${c.review ? 'Check conversion' : 'Edit conversion'}</h4>
        ${c.matched ? '' : `<select id="cve-of" class="cve-of"><option value="">Offer…</option>${(this.offerList || []).map(o => `<option value="${esc(o.id)}"${o.id === c.offerId ? ' selected' : ''}>${esc(o.name)}</option>`).join('')}</select>`}
        <div class="ck-manf"><input id="cve-pay" type="number" step="any" min="0" value="${esc(c.payout)}" placeholder="Payout $"><select id="cve-st">${['approved', 'pending', 'declined'].map(x => `<option value="${x}"${x === c.status ? ' selected' : ''}>${x[0].toUpperCase() + x.slice(1)}</option>`).join('')}</select>
        <input id="cve-note" placeholder="Note (optional)"><button type="button" class="pbtn" id="cve-save">Update</button></div>
        <div id="cve-msg" class="muted" style="font-size:12px;margin-top:6px">Saved as an update in the status history; the conversion keeps its date.</div></div>
      <div class="dsec"><h4>Status history</h4><div class="cv-tl">${c.history.map(h => `<div><i class="st-${this.tone(h.status)}"></i><span><b>${esc(h.status)}</b>${h.payout != null && h.payout !== '' ? ' · ' + esc(DB.money(+h.payout || 0)) : ''}<small>${ny(h.ts)} NY${h.raw && h.raw.toLowerCase() !== h.status ? ' · sent "' + esc(h.raw) + '"' : ''}</small></span></div>`).join('')}</div></div>
      <div class="dsec"><h4>Conversion</h4>${kv('First postback', ny(c.ts) + ' NY')}${kv('Transaction ID', cp(c.txid))}${kv('Click ID', cp(c.clickid))}${kv('Goal', esc(c.goal))}${kv('Placement', esc(c.placement))}${kv('Campaign', esc(c.campaign))}${kv('Click → sale', c.matched ? esc(this.dur(c.ttc)) : null)}</div>
      <div class="dsec"><h4>Sent by the network</h4>${sent.map(([a, b]) => kv(`<span class="mono">${esc(a)}</span>`, `<span class="mono ck-wrap">${esc(typeof b === 'object' ? JSON.stringify(b) : b)}</span>`)).join('') || '<div class="muted">Nothing</div>'}</div>
      ${k ? `<div class="dsec"><h4>The click</h4>${kv('Clicked', ny(k.ts) + ' NY')}${kv('Location', esc([c.city, c.region, c.zip].filter(Boolean).join(', ')))}${kv('IP', cp(k.ip))}${kv('ISP', esc(k.isp))}${kv('Proxy / VPN', yn(k.proxy))}${kv('Data center', yn(k.hosting))}${kv('Saw pre-lander', k.prelander ? 'Yes' : 'No')}${kv('Domain', esc(k.host))}${kv('Came from', k.ref ? `<span class="ck-wrap">${esc(k.ref)}</span>` : null)}</div>
        <div class="dsec"><h4>Device</h4>${k.ua ? kv('Type', esc(k.device)) + kv('Model', esc(k.model)) + kv('OS', esc(k.os)) + kv('Browser', esc(k.browser)) + kv('Opened in app', esc(k.app || 'No (regular browser)')) + kv('Language', esc(k.lang)) : '<div class="muted" style="font-size:12px">Not recorded for this click (device details are saved for clicks from Dec 4).</div>'}</div>
        ${k.params && Object.keys(k.params).length ? `<div class="dsec"><h4>Link parameters</h4>${Object.entries(k.params).map(([a, b]) => kv(`<span class="mono">${esc(a)}</span>`, `<span class="mono ck-wrap">${esc(b)}</span>`)).join('')}</div>` : ''}`
        : `<div class="dsec"><h4>The click</h4><div class="oe-warn">No click with click id <span class="mono">${esc(c.clickid || '(none)')}</span>. The postback's click id macro may be wrong, or the click came before tracking.</div></div>`}`;
    $('cve-del').onclick = async () => {
      if (!confirm(`Delete this ${c.status} conversion of ${c.offerName} (${DB.money(c.payout)})? It stops counting everywhere. A copy is kept in the deleted list.`)) return;
      try {
        const r = await fetch('manual-conversion-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ delete: true, txid: c.txid || '', clickid: c.clickid || '', ts: c.ts }) });
        const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
        this.close(); show(location.hash.slice(1));
      } catch (e) { alert('Delete failed: ' + e.message); }
    };
    if ($('cve-of')) $('cve-of').onchange = () => { const o = (this.offerList || []).find(x => x.id === $('cve-of').value); if (o && o.payout && !+$('cve-pay').value) $('cve-pay').value = String(o.payout).replace(/[^\d.]/g, ''); };
    $('cve-open').onclick = () => { $('cve').hidden = !$('cve').hidden; if (!$('cve').hidden) $('cve-pay').focus(); };
    $('cve-save').onclick = async () => {
      const btn = $('cve-save'), pay = $('cve-pay').value.trim();
      if (pay === '' || isNaN(+pay)) { $('cve-msg').textContent = 'Enter the payout as a number.'; return; }
      const ofId = $('cve-of') ? $('cve-of').value : (c.offerId || '');
      if ($('cve-of') && !ofId && $('cve-st').value !== 'declined') { $('cve-msg').textContent = 'Pick the offer of this sale.'; return; }
      btn.disabled = true; $('cve-msg').textContent = 'Saving…';
      try {
        const r = await fetch('manual-conversion-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ edit: true, txid: c.txid || '', clickid: c.clickid || '', offerId: ofId, status: $('cve-st').value, payout: pay, note: $('cve-note').value.trim() }) });
        const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
        $('cve-msg').innerHTML = '<b style="color:#15803d">Updated ✓</b>';
        setTimeout(() => { this.close(); show(location.hash.slice(1)); }, 600);
      } catch (e) { $('cve-msg').textContent = 'Failed: ' + e.message; btn.disabled = false; }
    };
    $('cv-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); } };
    $('cv-drawer').classList.add('open');
  },
  close() { const d = $('cv-drawer'); if (d) { if (d.dataset.tmp) d.remove(); else d.classList.remove('open'); } },
};

// Copy a side panel (click or conversion) as plain text: title, status, then each section's rows as "Label: value".
function copyPanel(id, btn) {
  const p = $(id); if (!p) return;
  const t = el => (el ? el.innerText : '').replace(/\s+/g, ' ').trim();
  const lines = [t(p.querySelector('.ck-dh .db-of'))];
  const st = p.querySelector('.ck-dres, .cv-big'); if (st) lines.push(t(st).replace(/✎ Edit|🗑 Delete/g, '').trim());
  p.querySelectorAll('.dsec').forEach(sec => {
    if (sec.hidden || sec.closest('[hidden]') || sec.querySelector('input, select')) return;
    const h = t(sec.querySelector('h4')); const rows = [...sec.querySelectorAll('.drow')];
    if (!rows.length && !sec.querySelector('.cv-tl, .oe-warn')) return;
    lines.push('', h.toUpperCase());
    if (rows.length) rows.forEach(r => { const [k, v] = r.children; lines.push(t(k) + ': ' + t(v)); });
    else sec.querySelectorAll('.cv-tl > div, .oe-warn').forEach(x => lines.push(t(x)));
  });
  navigator.clipboard.writeText(lines.join('\n')).then(() => { btn.classList.add('ok'); setTimeout(() => btn.classList.remove('ok'), 1000); }).catch(() => alert('Copy failed'));
}

// ---------- Topbar: search palette (⌘K), theme colour, account menu ----------
const TB = {
  data: null, sel: 0, items: [],
  COLORS: [['Brand', '#0054de'], ['Indigo', '#6366f1'], ['Violet', '#8b5cf6'], ['Teal', '#0d9488'], ['Emerald', '#10b981'], ['Rose', '#e11d48'], ['Orange', '#ea580c'], ['Slate', '#475569']],
  // Theme colour: replaces the blue accent everywhere, remembered on this browser.
  setColor(c, save) {
    const r = document.documentElement.style;
    if (!c || c === '#3b82f6' || c === '#0a63e6' || c === '#0054de') { c = ''; r.removeProperty('--blue'); r.removeProperty('--blue-soft'); }
    else { r.setProperty('--blue', c); r.setProperty('--blue-soft', `color-mix(in srgb, ${c} 12%, var(--card))`); }
    if (save) try { localStorage.setItem('mw-crm-accent', c || ''); } catch (_) {}
    document.querySelectorAll('#tb-theme [data-c]').forEach(b => b.classList.toggle('on', b.dataset.c === (c || '#0054de')));
  },
  pop(id, e) {
    e.stopPropagation();
    ['tb-theme', 'tb-acct'].filter(x => x !== id).forEach(x => $(x).classList.remove('open'));
    NT.close();
    $(id).classList.toggle('open');
    if (id === 'tb-acct') { $('tb-name').textContent = APP.name(); $('tb-dark').textContent = document.body.classList.contains('dark') ? 'Light mode' : 'Dark mode'; }
  },
  closePops() { ['tb-theme', 'tb-acct'].forEach(x => { const el = $(x); if (el) el.classList.remove('open'); }); },
  initials() { const w = (APP.name() || 'SA').trim().split(/\s+/); return (w.length > 1 ? w[0][0] + w[1][0] : w[0].slice(0, 2)).toUpperCase(); },
  // Search palette over pages, offers, networks, identities and domains.
  async open() {
    this.closePops(); NT.close();
    $('tb-search').classList.add('open'); $('tb-q').value = ''; $('tb-q').focus(); this.sel = 0;
    this.render();
    if (!this.data) {
      const get = u => fetch(u).then(r => r.ok ? r.json() : []).catch(() => []);
      const [offers, nets, ids] = await Promise.all([get('offers-api.php'), get('networks-api.php?raw=1'), get('identities-api.php')]);
      this.data = { offers: (offers || []).filter(o => !o.deleted), nets: (nets || []).filter(n => !n.deleted), ids: ids || [] };
      setTimeout(() => { this.data = null; }, 5 * 60 * 1000);
      this.render();
    }
  },
  close() { $('tb-search').classList.remove('open'); },
  render() {
    const q = $('tb-q').value.toLowerCase().trim(), has = (...v) => !q || v.some(x => String(x || '').toLowerCase().includes(q));
    const it = [];
    Object.entries(VIEWS).forEach(([k, v]) => { if (has(v.title, v.group)) it.push({ g: 'Pages', t: v.title, s: v.group, go: () => { location.hash = k; } }); });
    if (q && this.data) {
      this.data.offers.filter(o => has(o.name, o.id, o.network, o.account, o.internalName)).slice(0, 8).forEach(o => it.push({ g: 'Offers', t: o.name, s: [o.network, o.id].filter(Boolean).join(' · '), img: o.image, go: () => this.openWhenReady('offers', () => OF.list && OF.find(o.id), () => OF.showPanel(o.id)) }));
      this.data.nets.filter(n => has(n.name, n.identity, n.email)).slice(0, 6).forEach(n => it.push({ g: 'Networks', t: n.name, s: n.identity || '', dot: n.color, go: () => { location.hash = 'networks'; } }));
      this.data.ids.filter(p => has(p.name, p.telegram, ...(p.emails || []))).slice(0, 6).forEach(p => it.push({ g: 'Identities', t: p.name, s: (p.emails || [])[0] || p.telegram || '', go: () => this.openWhenReady('identities', () => ID.loaded && ID.find(p.name), () => ID.showPanel(p.name)) }));
      APP.domains.filter(d => has(d.domain, d.identity)).slice(0, 4).forEach(d => it.push({ g: 'Domains', t: d.domain, s: d.identity || d.type, go: () => { location.hash = 'domains'; } }));
    }
    this.items = it; if (this.sel >= it.length) this.sel = Math.max(0, it.length - 1);
    let last = '';
    $('tb-res').innerHTML = it.map((x, i) => (x.g !== last ? `<div class="tb-g">${(last = x.g)}</div>` : '')
      + `<div class="tb-it${i === this.sel ? ' on' : ''}" data-i="${i}">${x.img ? `<img src="${esc(x.img)}" alt="">` : x.dot ? `<i style="background:${esc(x.dot)}"></i>` : '<i class="pg"></i>'}<b>${esc(x.t)}</b><small>${esc(x.s)}</small></div>`).join('')
      || `<div class="db-empty">${this.data || !q ? 'Nothing found.' : 'Searching…'}</div>`;
  },
  pick(i) { const x = this.items[i]; if (!x) return; this.close(); x.go(); },
  // Go to a page, then run fn once its data has loaded.
  openWhenReady(route, ready, fn) {
    location.hash = route;
    let n = 0; const t = setInterval(() => { if (ready()) { clearInterval(t); fn(); } else if (++n > 40) clearInterval(t); }, 100);
  },
  init() {
    try { const c = localStorage.getItem('mw-crm-accent'); if (c) this.setColor(c); } catch (_) {}
    $('tb-av').textContent = $('side-av').textContent = this.initials();
    $('tb-q').oninput = () => { this.sel = 0; this.render(); };
    $('tb-q').onkeydown = e => {
      if (e.key === 'ArrowDown') { e.preventDefault(); this.sel = Math.min(this.items.length - 1, this.sel + 1); this.render(); $('tb-res').querySelector('.on')?.scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); this.sel = Math.max(0, this.sel - 1); this.render(); $('tb-res').querySelector('.on')?.scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'Enter') { e.preventDefault(); this.pick(this.sel); }
      else if (e.key === 'Escape') this.close();
    };
    $('tb-res').onclick = e => { const r = e.target.closest('[data-i]'); if (r) this.pick(+r.dataset.i); };
    $('tb-search').onclick = e => { if (e.target.id === 'tb-search') this.close(); };
    ['tb-theme', 'tb-acct'].forEach(id => $(id).onclick = e => e.stopPropagation());
    $('tb-theme').querySelector('.tb-sw').onclick = e => { const b = e.target.closest('[data-c]'); if (b) this.setColor(b.dataset.c, true); };
    document.addEventListener('click', () => this.closePops());
    document.addEventListener('keydown', e => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); $('tb-search').classList.contains('open') ? this.close() : this.open(); }
      else if (e.key === 'Escape') { this.close(); this.closePops(); }
    });
    this.setColor((() => { try { return localStorage.getItem('mw-crm-accent'); } catch (_) { return ''; } })());
  },
};

// ---------- Shared: saved lists (crm-data-api.php), app settings, and a form modal ----------
const API = {
  async get(store) { const r = await fetch('crm-data-api.php?store=' + store); if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); },
  async post(store, _action, extra) {
    const r = await fetch('crm-data-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ store, _action, ...extra }) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
    return j;
  },
};
// Path before the offer id on a domain (Domains page → Offer link format).
function offerPrefix(d) {
  const r = ((typeof APP !== 'undefined' && APP.domains) || []).find(x => x.domain === d), p = (r && r.linkPath) || (d === 'moneywise2026.com' ? 'root' : 'offerid');
  return p === 'root' ? '/' : '/' + p + '=';
}
window.addEventListener('hashchange', () => document.querySelectorAll('#ck-drawer[data-tmp], #cv-drawer[data-tmp], #af-drawer[data-tmp]').forEach(d => d.remove()));
document.addEventListener('keydown', e => { if (e.key !== 'Escape') return; if ($('af-drawer') && $('af-drawer').classList.contains('open')) AF.close(); else if ($('cv-drawer') && $('cv-drawer').classList.contains('open')) CV.close(); else if ($('ck-drawer')) CK.close(); });
const APP = {
  settings: {}, domains: [],
  async init() {
    try { this.settings = await API.get('settings'); } catch (e) {}
    try { $('tb-av').textContent = $('side-av').textContent = TB.initials(); $('side-name').textContent = this.name(); } catch (e) {}
    try { this.setDomains(await API.get('domains')); } catch (e) {}
  },
  // Offers use the active domains from the Domains page (plus "Direct").
  setDomains(list) {
    this.domains = list || [];
    const act = this.domains.filter(d => d.status !== 'retired').map(d => d.domain);
    if (act.length) OF.DOMAINS = [...act, 'direct'];
    try { OF.draw(); } catch (e) {}
    const sel = $('ofm-domain');
    if (sel && act.length) { const v = sel.value; sel.innerHTML = act.map(d => `<option>${esc(d)}</option>`).join('') + '<option value="direct">Direct (no domain)</option>'; if (v) APP.ensureOpt(sel, v); }
  },
  ensureOpt(sel, v) { if (v && ![...sel.options].some(o => o.value === v)) sel.insertAdjacentHTML('beforeend', `<option>${esc(v)}</option>`); sel.value = v; },
  name() { return this.settings.displayName || 'Sadaqat'; },
};
// Form modal: FM.open({ title, fields: [{ k, label, type, options, ph, full, hint }], values, onSave(values) }).
const FM = {
  cfg: null,
  open(cfg) {
    this.cfg = cfg;
    if (!$('fm-modal')) document.body.insertAdjacentHTML('beforeend', `<div class="mback" id="fm-modal" onclick="if(event.target===this) FM.close()"><div class="mbox"><div class="mhead"><b id="fm-title"></b><button class="icon-btn" onclick="FM.close()">✕</button></div><div class="mgrid" id="fm-body"></div><div class="mfoot"><span class="idm-hint" id="fm-msg" style="margin-right:auto"></span><button class="tool-btn solid" onclick="FM.close()">Cancel</button><button class="pbtn" id="fm-save">Save</button></div></div></div>`);
    const v = cfg.values || {};
    $('fm-title').textContent = cfg.title;
    $('fm-body').innerHTML = cfg.fields.map(f => {
      const val = v[f.k] == null ? (f.def || '') : v[f.k];
      const lab = `${esc(f.label)}${f.req ? ' *' : f.opt ? ' <span class="opt">optional</span>' : ''}`;
      let input;
      if (f.type === 'select') input = `<select data-k="${f.k}">${f.options.map(o => { const [ov, ol] = Array.isArray(o) ? o : [o, o]; return `<option value="${esc(ov)}"${String(ov) === String(val) ? ' selected' : ''}>${esc(ol)}</option>`; }).join('')}</select>`;
      else if (f.type === 'textarea') input = `<textarea data-k="${f.k}" rows="3" placeholder="${esc(f.ph || '')}">${esc(val)}</textarea>`;
      else if (f.type === 'list') input = `<input data-k="${f.k}" data-list="1" value="${esc((Array.isArray(val) ? val : []).join(', '))}" placeholder="${esc(f.ph || 'comma separated')}"${f.dl ? ` list="fm-dl-${f.k}"` : ''}>${f.dl ? `<datalist id="fm-dl-${f.k}">${f.dl.map(x => `<option value="${esc(x)}">`).join('')}</datalist>` : ''}`;
      else input = `<input data-k="${f.k}" type="${f.type || 'text'}" value="${esc(val)}" placeholder="${esc(f.ph || '')}"${f.dl ? ` list="fm-dl-${f.k}"` : ''}>${f.dl ? `<datalist id="fm-dl-${f.k}">${f.dl.map(x => `<option value="${esc(x)}">`).join('')}</datalist>` : ''}`;
      return `<label class="${f.full ? 'full' : ''}">${lab}${input}${f.hint ? `<small>${esc(f.hint)}</small>` : ''}</label>`;
    }).join('');
    $('fm-msg').textContent = '';
    $('fm-save').onclick = () => this.save();
    $('fm-modal').classList.add('open');
    const first = $('fm-body').querySelector('input,select,textarea'); if (first) first.focus();
  },
  async save() {
    const out = {};
    $('fm-body').querySelectorAll('[data-k]').forEach(el => { out[el.dataset.k] = el.dataset.list ? el.value.split(',').map(x => x.trim()).filter(Boolean) : el.value.trim(); });
    const miss = this.cfg.fields.filter(f => f.req && !out[f.k]);
    if (miss.length) { $('fm-msg').textContent = 'Required: ' + miss.map(f => f.label).join(', '); return; }
    $('fm-save').disabled = true; $('fm-msg').textContent = 'Saving…';
    try { await this.cfg.onSave(out); this.close(); } catch (e) { $('fm-msg').textContent = 'Failed: ' + e.message; }
    $('fm-save').disabled = false;
  },
  close() { const m = $('fm-modal'); if (m) m.classList.remove('open'); },
};
const ago = iso => {
  if (!iso) return 'never';
  const s = (Date.now() - new Date(iso).getTime()) / 1000;
  if (s < 90) return 'just now'; if (s < 3600) return Math.round(s / 60) + ' min ago'; if (s < 86400) return Math.round(s / 3600) + ' h ago';
  const d = Math.round(s / 86400); return d + ' day' + (d === 1 ? '' : 's') + ' ago';
};
const pageHead = (title, sub, btn) => `<div class="db-top"><div><h2>${title}</h2><p>${sub}</p></div>${btn || ''}</div>`;
const identityNames = async () => { try { const l = await fetch('identities-api.php').then(r => r.json()); return (l || []).map(p => p.name).filter(Boolean); } catch (e) { return []; } };

// ---------- Settings ----------
const ST = {
  html() { return `<div class="db sp">${pageHead('Settings', 'Saved for the whole CRM')}<div id="st-body"><div class="db-empty">Loading…</div></div></div>`; },
  async mount() {
    let s; try { s = await API.get('settings'); APP.settings = s; } catch (e) { $('st-body').innerHTML = `<div class="oe-warn">Could not load settings: ${esc(e.message)}</div>`; return; }
    const doms = (APP.domains.length ? APP.domains : await API.get('domains').catch(() => [])).filter(d => d.status !== 'retired').map(d => d.domain);
    const f = (k, label, input, hint) => `<label class="sp-f"><span>${label}</span>${input}${hint ? `<small>${hint}</small>` : ''}</label>`;
    const inp = (k, type, extra) => `<input data-s="${k}" type="${type || 'text'}" value="${esc(s[k] ?? '')}"${extra || ''}>`;
    $('st-body').innerHTML = `<div class="sp-grid">
      <section class="db-card"><header><b>General</b></header>
        ${f('displayName', 'Your name', inp('displayName'), 'Shown in the Dashboard greeting.')}
        ${f('defaultDomain', 'Default domain for new offers', `<select data-s="defaultDomain">${doms.map(d => `<option${d === s.defaultDomain ? ' selected' : ''}>${esc(d)}</option>`).join('')}${doms.includes(s.defaultDomain) ? '' : `<option selected>${esc(s.defaultDomain)}</option>`}</select>`, 'Domains come from the Domains page.')}
        ${f('mediaBuyerId', 'Default media buyer ID', inp('mediaBuyerId'), 'For reference; each identity can have its own on the Identities page.')}
      </section>
      <section class="db-card"><header><b>Conversions</b></header>
        ${f('convCountFrom', 'Count conversions from', inp('convCountFrom', 'date'), '12:00 AM New York on this date. Earlier postbacks are still received and stored, just not counted on the Dashboard and Conversions pages.')}
        <div class="sp-ro"><span>Reports time zone</span><b>New York (EST/EDT) · weeks Monday to Sunday</b></div>
        <div class="sp-ro"><span>Allowed visitors</span><b>United States only</b></div>
      </section>
      <section class="db-card"><header><b>Notifications</b><small>When the bell warns you</small></header>
        ${f('alertPendingDays', 'Network pending for (days)', inp('alertPendingDays', 'number', ' min="1"'), 'Red after twice as long.')}
        ${f('alertNoPostbackDays', 'No postback at all for (days)', inp('alertNoPostbackDays', 'number', ' min="1"'))}
        ${f('alertNoConvClicks', 'Favourite with this many clicks in 3 days and no conversion', inp('alertNoConvClicks', 'number', ' min="1"'))}
        ${f('alertNoClickHour', 'Favourite with no click today after (NY hour, 0–23)', inp('alertNoClickHour', 'number', ' min="0" max="23"'))}
      </section>
      <section class="db-card"><header><b>Telegram bot</b><small>Affiliate updates on Telegram instead of email</small></header><div id="st-tg"><div class="muted">Loading…</div></div></section>
      <section class="db-card st-api"><header><b>Stats API</b><small>Read-only stats for outside tools, with its own key</small></header>
        <div class="sp-f"><span>API key</span><div class="st-key"><input id="st-key" readonly value="Loading…"><button type="button" class="mini" id="st-kcopy">${I.copy}</button><button type="button" class="mini" id="st-knew" title="Make a new key; the old one stops working">New key</button></div></div>
        <div class="sp-f"><span>Examples</span><div id="st-kex" class="st-kex"></div><small>range: today, yesterday, this_week, last_week, 7d, 30d (New York) · type: all, summary, offers, networks · filter with offer=ID or network=NAME. The key can also go in the header X-API-Key.</small></div>
      </section>
      <section class="db-card"><header><b>Admin password</b><small>${s.passwordSet ? 'Set here' : 'Using the built-in password'}</small></header>
        ${f('', 'Current password', '<input data-s="currentPassword" type="password" autocomplete="current-password">')}
        ${f('', 'New password', '<input data-s="newPassword" type="password" autocomplete="new-password">', 'At least 6 characters. Leave empty to keep the current one.')}
      </section>
    </div>
    <div class="lb-save sp-save"><span class="idm-hint" id="st-msg"></span><span class="grow"></span><button class="pbtn" id="st-saveb">Save settings</button></div>`;
    $('st-saveb').onclick = () => this.save();
    this.apiKey(); this.tg();
  },
  // Telegram bot: paste the token from @BotFather once; it is checked and connected, never shown again.
  async tg() {
    const box = $('st-tg'); if (!box) return;
    let g; try { const r = await fetch('tg-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); g = await r.json(); } catch (e) { box.innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    box.innerHTML = g.ready ? `<div class="sp-ro"><span>Bot</span><b><a href="https://t.me/${esc(g.username)}" target="_blank" rel="noopener">@${esc(g.username)}</a> · ${esc(g.name)}</b></div>
        <div class="sp-ro"><span>Connected affiliates</span><b>${g.connected}</b></div>
        <div class="sp-ro"><span>Webhook</span><b>${g.webhook && g.webhook.url ? '✓ topnotchads.com' + (g.webhook.lastError ? ` <span class="sp-warn">· last error: ${esc(g.webhook.lastError)}</span>` : '') : '<span class="sp-warn">not connected</span>'}</b></div>
        <div style="display:flex;gap:8px;margin-top:8px"><button type="button" class="mini" id="st-tgre">Change token</button><button type="button" class="mini del" id="st-tgrm">Remove bot</button></div><div id="st-tgf" hidden></div>`
      : `<div id="st-tgf"></div>`;
    const form = () => { const f = $('st-tgf'); f.hidden = false; f.innerHTML = `<label class="sp-f"><span>Bot token from @BotFather</span><input id="st-tgt" type="password" placeholder="123456789:AA…" autocomplete="off"><small>Checked with Telegram, then the bot is connected to topnotchads.com. The token stays on the server and is never shown again.</small></label><button type="button" class="pbtn" id="st-tgs">Connect bot</button> <span id="st-tgm" class="muted"></span>`;
      $('st-tgs').onclick = async () => { $('st-tgs').disabled = true; $('st-tgm').textContent = 'Checking…';
        try { const r = await fetch('tg-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'save', token: $('st-tgt').value.trim() }) });
          const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status); this.tg(); }
        catch (e) { $('st-tgm').textContent = e.message; $('st-tgs').disabled = false; } }; };
    if (!g.ready) form();
    if ($('st-tgre')) $('st-tgre').onclick = form;
    if ($('st-tgrm')) $('st-tgrm').onclick = async () => { if (!confirm('Remove the bot? Affiliates stop getting Telegram updates.')) return; await fetch('tg-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'remove' }) }); this.tg(); };
  },
  // Stats API key: shown with ready-to-copy example links; New key makes the old one stop working.
  async apiKey(renew) {
    try {
      const r = await fetch('public-stats-api.php?' + (renew ? 'new_key=1' : 'show_key=1'), { method: renew ? 'POST' : 'GET' }); if (!r.ok) throw new Error('HTTP ' + r.status);
      const k = (await r.json()).key, base = location.origin + '/public-stats-api.php?key=' + k;
      $('st-key').value = k;
      $('st-kex').innerHTML = [['Everything, today', ''], ['Summary, this week', '&range=this_week&type=summary'], ['Per offer, last 7 days', '&range=7d&type=offers'], ['Per network, last week', '&range=last_week&type=networks']]
        .map(([l, q]) => `<div><small>${l}</small><a class="mono" href="${esc(base + q)}" target="_blank" rel="noopener">${esc(base.replace(k, k.slice(0, 8) + '…') + q)}</a><button type="button" class="mini" data-copy="${esc(base + q)}">${I.copy}</button></div>`).join('');
    } catch (e) { $('st-key').value = 'Could not load: ' + e.message; }
    $('st-kcopy').onclick = () => navigator.clipboard.writeText($('st-key').value).catch(() => {});
    $('st-knew').onclick = () => { if (confirm('Make a new API key? Tools using the old key will stop getting stats until you give them the new one.')) this.apiKey(true); };
    $('st-kex').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); } };
  },
  async save() {
    const item = {}; document.querySelectorAll('#st-body [data-s]').forEach(el => item[el.dataset.s] = el.value);
    $('st-saveb').disabled = true; $('st-msg').textContent = 'Saving…';
    try {
      APP.settings = await API.post('settings', 'save', { item });
      document.querySelectorAll('#st-body [type=password]').forEach(el => el.value = '');
      $('st-msg').textContent = '✓ Saved.' + (item.newPassword ? ' New password is active.' : '');
      NT.load();
    } catch (e) { $('st-msg').textContent = 'Not saved: ' + e.message; }
    $('st-saveb').disabled = false;
  },
};

// ---------- Affiliates (TopNotchAds; live: affiliates-api.php) ----------
// Signups from topnotchads.com wait here as Pending until approved. Reset password makes a new one, shown once to send on Telegram.
const AF = {
  list: [], tab: 'pending', q: '', view: 'accounts', od: null,
  TABS: [['pending', 'Pending'], ['approved', 'Approved'], ['rejected', 'Rejected'], ['blocked', 'Blocked'], ['all', 'All']],
  TONE: { pending: 'pending', approved: 'approved', rejected: 'rejected', blocked: 'bot' },
  html() {
    return `<div class="db sp">${pageHead('Affiliates', 'TopNotchAds accounts: approve signups, block, reset passwords', '<a class="pbtn" href="https://topnotchads.com/signup" target="_blank" rel="noopener">Signup page ↗</a>')}
      <div class="db-filter af-view" id="af-view"><button type="button" data-v="accounts" class="on">Accounts</button><button type="button" data-v="requests">Offer requests <span class="af-n" id="af-rqn"></span></button><button type="button" data-v="offers">Offers for affiliates</button><button type="button" data-v="finance">Finance</button></div>
      <div id="af-acc"><div class="db-kpis sp-k4" id="af-k"></div>
      <section class="db-card"><header><div class="db-filter af-tabs" id="af-tabs"></div><input id="af-q" class="af-q" placeholder="Search name, email, Telegram, country…"></header><div id="af-list" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section></div>
      <div id="af-rq" hidden><section class="db-card"><header><b>Offer requests</b><small>Affiliates pressed Apply on these offers. Approve gives them the offer (with margin and caps); they get a Telegram update.</small></header><div id="af-rqlist" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section></div>
      <div id="af-fin" hidden><div class="db-kpis sp-k4" id="af-fk"></div><section class="db-card"><header><b>Payouts</b><small>Each affiliate's own terms (Weekly or Monthly, Net-0 to Net-15) · $1,000 minimum · New York time</small></header><div id="af-flist" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section></div>
      <div id="af-off" hidden><section class="db-card"><header><b>Offers for affiliates</b><small id="af-osub">Every running offer shows in the affiliates' All Offers list unless hidden.</small><input id="af-oq" class="af-q" placeholder="Search offers…"></header><div id="af-olist" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section></div>
    </div>`;
  },
  async mount() {
    this.od = null; this.view = 'accounts';
    $('af-tabs').onclick = e => { const b = e.target.closest('[data-t]'); if (b) { this.tab = b.dataset.t; this.draw(); } };
    $('af-q').oninput = e => { this.q = e.target.value.trim().toLowerCase(); this.draw(); };
    $('af-list').onclick = e => { const r = e.target.closest('[data-id]'); if (r) this.show(+r.dataset.id); };
    $('af-view').onclick = e => { const b = e.target.closest('[data-v]'); if (!b) return; this.view = b.dataset.v; document.querySelectorAll('#af-view [data-v]').forEach(x => x.classList.toggle('on', x === b)); $('af-acc').hidden = this.view !== 'accounts'; $('af-off').hidden = this.view !== 'offers'; $('af-fin').hidden = this.view !== 'finance'; $('af-rq').hidden = this.view !== 'requests'; if (this.view === 'offers' || this.view === 'requests') this.loadOffers(); if (this.view === 'finance') this.loadFin(); };
    $('af-rqlist').onclick = e => { const b = e.target.closest('[data-rq]'); if (!b) return; const tr = b.closest('[data-rid]'); this.reqAct(tr.dataset.rid, b.dataset.rq, tr, b); };
    $('af-flist').onclick = e => { const b = e.target.closest('[data-pay]'); if (b) this.pay(+b.dataset.pay); const d = e.target.closest('[data-unpay]'); if (d) this.unpay(d.dataset.unpay); };
    $('af-oq').oninput = () => this.drawOffers();
    $('af-olist').onchange = e => { const t = e.target.closest('[data-vis]'); if (t) this.saveVis(t.dataset.vis); };
    $('af-olist').onclick = e => { const b = e.target.closest('[data-title]'); if (b) this.saveVis(b.dataset.title, true); };
    fetch('tg-api.php').then(r => r.json()).then(g => { this.bot = g.username || ''; }).catch(() => {});
    await this.load();
    if ($('af-list') && this.tab === 'pending' && !this.list.some(a => a.status === 'pending')) { this.tab = 'all'; this.draw(); }
  },
  async load() {
    try { const r = await fetch('affiliates-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); this.list = (await r.json()).affiliates || []; }
    catch (e) { if ($('af-list')) $('af-list').innerHTML = `<div class="oe-warn">Could not load affiliates: ${esc(e.message)}</div>`; return; }
    this.badge(); if ($('af-list')) this.draw();
    if (!this.bot) fetch('tg-api.php').then(r => r.json()).then(g => { this.bot = g.username || ''; }).catch(() => {});
  },
  badge() { const n = this.list.filter(a => a.status === 'pending').length, b = $('af-badge'); if (b) { b.hidden = !n; b.textContent = n; } },
  draw() {
    const L = this.list, cnt = s => L.filter(a => a.status === s).length;
    $('af-k').innerHTML = [['Affiliates', L.length], ['Pending', cnt('pending')], ['Approved', cnt('approved')], ['Reset requests', L.filter(a => a.resetRequestedAt).length]]
      .map(([k, v]) => `<div class="db-kpi"><small>${k}</small><b>${v}</b></div>`).join('');
    $('af-tabs').innerHTML = this.TABS.map(([k, l]) => `<button type="button" data-t="${k}" class="${k === this.tab ? 'on' : ''}">${l} <span class="af-n">${k === 'all' ? L.length : cnt(k)}</span></button>`).join('');
    const q = this.q, rows = L.filter(a => (this.tab === 'all' || a.status === this.tab) && (!q || [a.name, a.email, a.telegram, a.country, a.company, String(a.id)].join(' ').toLowerCase().includes(q)));
    $('af-list').innerHTML = rows.length ? `<table class="db-tbl af-tbl"><thead><tr><th>Affiliate</th><th>Telegram</th><th>Country</th><th>Traffic</th><th>Volume</th><th>Signed up</th><th>Status</th></tr></thead><tbody>${rows.map(a => `<tr data-id="${a.id}">
        <td><b>${esc(a.name)}</b><small class="ck-sm">#${a.id} · ${esc(a.email)}</small></td>
        <td>${esc(a.telegram || '—')}</td><td>${esc(a.country || '—')}</td>
        <td class="wrap">${esc((a.traffic || []).join(', ') || '—')}</td><td>${esc(a.volume || '—')}</td>
        <td>${DB.tcell(a.createdAt)}</td>
        <td><span class="status st-${this.TONE[a.status] || 'pending'}">${esc(a.status)}</span>${a.resetRequestedAt ? '<small class="ck-sm" style="color:#b45309">reset requested</small>' : ''}</td></tr>`).join('')}</tbody></table>`
      : `<div class="db-empty">${L.length ? 'No affiliates here.' : 'No signups yet. Share topnotchads.com/signup with affiliates.'}</div>`;
  },
  // Offers for affiliates: show/hide each offer and its public name; data from aff-offers-api.php.
  async loadOffers() {
    try { const r = await fetch('aff-offers-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); this.od = await r.json(); }
    catch (e) { if ($('af-olist')) $('af-olist').innerHTML = `<div class="oe-warn">Could not load offers: ${esc(e.message)}</div>`; return null; }
    if ($('af-olist')) this.drawOffers();
    this.drawReqs();
    return this.od;
  },
  // Payout terms pickers (cycle + Net-0…15), preset to t.
  termSel(t) { t = t || { cycle: 'weekly', net: 7 };
    return `<select data-f="cycle" class="af-tc2"><option value="weekly"${t.cycle !== 'monthly' ? ' selected' : ''}>Weekly</option><option value="monthly"${t.cycle === 'monthly' ? ' selected' : ''}>Monthly</option></select><select data-f="net" class="af-tn2">${Array.from({ length: 16 }, (_, i) => `<option value="${i}"${+t.net === i ? ' selected' : ''}>Net-${i}</option>`).join('')}</select>`; },
  // Offer requests (Apply in the affiliate panel): approve with margin and caps, or reject.
  drawReqs() {
    const d = this.od; if (!d) return;
    const all = d.requests || [], pend = all.filter(r => r.status === 'pending');
    if ($('af-rqn')) $('af-rqn').textContent = pend.length || '';
    const b = $('af-badge2'); if (b) { b.hidden = !pend.length; b.textContent = pend.length; }
    const box = $('af-rqlist'); if (!box) return;
    const m = d.defaultMargin, done = all.filter(r => r.status !== 'pending').slice(0, 20);
    box.innerHTML = (pend.length ? `<table class="db-tbl af-rqt"><thead><tr><th>Affiliate</th><th>Offer</th><th class="n">Payout</th><th>Our margin %</th><th>Daily cap</th><th>Weekly cap</th><th>Payout terms</th><th class="n">Affiliate CPA</th><th></th></tr></thead><tbody>${pend.map(r => `<tr data-rid="${esc(r.id)}" data-p="${r.offerPayout}">
        <td><b>${esc(r.affName)}</b><small class="ck-sm">#${r.affId}${r.affTelegram ? ' · ' + esc(r.affTelegram) : ''} · ${esc(ago(r.createdAt))}</small></td><td><b>${esc(r.offerName)}</b></td><td class="n">${DB.money(r.offerPayout)}</td>
        <td><input class="af-ri" data-f="margin" type="number" step="0.5" min="0" max="90" value="${m}"></td><td><input class="af-ri" data-f="capDaily" type="number" min="1" placeholder="none"></td><td><input class="af-ri" data-f="capWeekly" type="number" min="1" placeholder="none"></td>
        <td><div class="af-tsel">${this.termSel(r.affTerms)}</div></td>
        <td class="n"><b class="af-rc">${DB.money(this.cpa(r.offerPayout, m))}</b></td><td class="acts"><button type="button" class="pbtn" data-rq="approve">Approve</button> <button type="button" class="mini del" data-rq="reject">Reject</button></td></tr>`).join('')}</tbody></table>`
      : '<div class="db-empty">No requests waiting. When an affiliate presses Apply on an offer, it shows up here.</div>')
      + (done.length ? `<div class="af-rqd"><b>Recently handled</b>${done.map(r => `<span>${esc(r.affName)} · ${esc(r.offerName)} · <i class="status st-${r.status === 'approved' ? 'approved' : 'rejected'}">${esc(r.status)}</i> ${esc(ago(r.decidedAt))}</span>`).join('')}</div>` : '');
    box.oninput = e => { const tr = e.target.closest('[data-rid]'); if (tr && e.target.dataset.f === 'margin') tr.querySelector('.af-rc').textContent = DB.money(this.cpa(+tr.dataset.p, +e.target.value || 0)); };
  },
  async reqAct(id, kind, tr, btn) {
    const f = k => (tr.querySelector(`[data-f="${k}"]`) || {}).value;
    if (kind === 'reject' && !confirm('Turn this request down? The affiliate gets a short Telegram note.')) return;
    if (kind === 'approve' && (f('margin') === '' || isNaN(+f('margin')) || +f('margin') < 0 || +f('margin') > 90)) { alert('Margin must be a number from 0 to 90.'); return; }
    btn.disabled = true;
    try {
      const r = await fetch('aff-offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(kind === 'approve' ? { action: 'request_approve', id, margin: f('margin'), capDaily: f('capDaily'), capWeekly: f('capWeekly'), cycle: f('cycle'), net: f('net') } : { action: 'request_reject', id }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      await this.loadOffers(); NT.load();
    } catch (e) { alert('Failed: ' + e.message); btn.disabled = false; }
  },
  cpa(payout, margin) { return Math.round(payout * (1 - margin / 100) * 100) / 100; },
  drawOffers() {
    if (!this.od || !$('af-olist')) return;
    const q = ($('af-oq').value || '').trim().toLowerCase(), m = this.od.defaultMargin;
    $('af-osub').textContent = `Every running offer shows in the affiliates' All Offers list unless hidden. Affiliate CPA at the default ${m}% margin.`;
    const l = this.od.offers.filter(o => !q || [o.name, o.id, o.network, o.account, o.title].join(' ').toLowerCase().includes(q));
    $('af-olist').innerHTML = `<table class="db-tbl af-tbl af-otbl"><thead><tr><th>Offer</th><th>Network</th><th class="n">Payout</th><th class="n">Affiliate CPA</th><th>Public name</th><th class="n">Affiliates</th><th>Shown to affiliates</th></tr></thead><tbody>${l.map(o => `<tr class="${o.runs ? '' : 'af-off'}">
      <td><b>${esc(o.name)}</b><small class="ck-sm">${esc(o.id)}${o.runs ? '' : ' · not running (offer or network off)'}</small></td>
      <td>${esc(o.network || '—')}<small class="ck-sm">${esc(o.account || '')}</small></td>
      <td class="n">${o.payout ? DB.money(o.payout) : '<span class="muted">not set</span>'}</td><td class="n"><b>${o.payout ? DB.money(this.cpa(o.payout, m)) : '—'}</b></td>
      <td><div class="af-ti"><input data-t="${esc(o.id)}" value="${esc(o.title)}" placeholder="${esc(o.name)}"><button type="button" class="mini" data-title="${esc(o.id)}">Save</button></div></td>
      <td class="n">${o.affiliates || '<span class="muted">0</span>'}</td>
      <td><label class="af-sw"><input type="checkbox" data-vis="${esc(o.id)}"${o.hidden ? '' : ' checked'}${o.runs ? '' : ' disabled'}><span></span>${o.runs ? (o.hidden ? 'Hidden' : 'Shown') : 'Off'}</label></td></tr>`).join('')}</tbody></table>`;
  },
  async saveVis(id, titleOnly) {
    const o = this.od.offers.find(x => x.id === id); if (!o) return;
    const box = document.querySelector(`#af-olist [data-vis="${CSS.escape(id)}"]`), ti = document.querySelector(`#af-olist [data-t="${CSS.escape(id)}"]`);
    const body = { action: 'visibility', offerId: id, hidden: box ? !box.checked : o.hidden, title: ti ? ti.value.trim() : o.title };
    try {
      const r = await fetch('aff-offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      o.hidden = body.hidden; o.title = body.title; this.drawOffers();
    } catch (e) { alert('Not saved: ' + e.message); this.drawOffers(); }
  },
  // Finance: every affiliate's earned / paid / due, Mark paid, recent payouts (aff-finance-api.php).
  async loadFin() {
    try { const r = await fetch('aff-finance-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); this.fin = await r.json(); }
    catch (e) { if ($('af-flist')) $('af-flist').innerHTML = `<div class="oe-warn">Could not load finance: ${esc(e.message)}</div>`; return; }
    if (!$('af-flist')) return;
    const f = this.fin, t = f.totals, L = f.affiliates;
    $('af-fk').innerHTML = [['Network paid us', DB.money(t.network)], ['Affiliates earned', DB.money(t.affiliates)], ['Our margin', DB.money(t.margin)], ['Due now', DB.money(L.reduce((a, x) => a + (x.payable ? x.due : 0), 0))]]
      .map(([k, v]) => `<div class="db-kpi"><small>${k}</small><b>${v}</b></div>`).join('');
    const payTxt = p => !p || !p.method ? '<span class="sp-warn">No payment details</span>' : p.method === 'usdt' ? `USDT ${esc((p.details || {}).network || '')}<small class="ck-sm mono">${esc((p.details || {}).address || '')}</small>`
      : `Wire · ${esc((p.details || {}).bank || '')}<small class="ck-sm">${esc((p.details || {}).beneficiary || '')} · ${esc((p.details || {}).account || '')}${(p.details || {}).swift ? ' · ' + esc(p.details.swift) : ''}</small>`;
    $('af-flist').innerHTML = L.length ? `<table class="db-tbl"><thead><tr><th>Affiliate</th><th class="n">Earned</th><th class="n">Pending</th><th class="n">Paid</th><th class="n">Balance</th><th class="n">Due now</th><th class="n">Our margin</th><th>Pay to</th><th></th></tr></thead><tbody>${L.map(a => `<tr>
        <td><b>${esc(a.name)}</b><small class="ck-sm">#${a.id} · ${esc(a.telegram || a.email)} · ${esc((a.terms || {}).label || '')}</small></td><td class="n">${DB.money(a.earned)}</td><td class="n">${DB.money(a.pendingUsd)}</td><td class="n">${DB.money(a.paid)}</td>
        <td class="n"><b>${DB.money(a.balance)}</b></td><td class="n">${a.payable ? `<b style="color:#15803d">${DB.money(a.due)}</b>` : `${DB.money(a.due)}<small class="ck-sm">below ${DB.money(f.min)}</small>`}</td><td class="n">${DB.money(a.margin)}</td>
        <td>${payTxt(a.payment)}</td><td><button type="button" class="${a.payable ? 'pbtn' : 'mini'}" data-pay="${a.id}">Mark paid</button></td></tr>
        ${a.payouts.length ? `<tr class="af-prow"><td colspan="9">${a.payouts.map(p => `<span class="af-po">${esc(DB.ny(p.paidAt, { dateStyle: 'medium' }))} · <b>${DB.money(p.amount)}</b> ${esc((p.method || '').toUpperCase())}${p.ref ? ' · <span class="mono">' + esc(p.ref) + '</span>' : ''} <button type="button" class="mini del" data-unpay="${esc(p.id)}" title="Remove this payout (recorded by mistake)">✕</button></span>`).join('')}</td></tr>` : ''}`).join('')}</tbody></table>`
      : '<div class="db-empty">No approved affiliates yet.</div>';
  },
  async pay(id) {
    const a = (this.fin.affiliates || []).find(x => x.id === id); if (!a) return;
    const amt = prompt(`Payout to ${a.name}. Amount in USD:`, a.due > 0 ? a.due.toFixed(2) : ''); if (amt === null) return;
    if (!(+amt > 0)) { alert('Enter an amount above 0.'); return; }
    const method = ((a.payment && a.payment.method) || prompt('Method: wire, usdt or other', 'wire') || 'other').trim().toLowerCase();
    const ref = prompt('Reference (Wire ref or USDT tx hash):', '') || '';
    if (!confirm(`Record ${DB.money(+amt)} paid to ${a.name} by ${method.toUpperCase()}${ref ? ' (ref ' + ref + ')' : ''}?`)) return;
    try {
      const r = await fetch('aff-finance-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'mark_paid', affId: id, amount: amt, method, ref }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      this.loadFin();
    } catch (e) { alert('Not saved: ' + e.message); }
  },
  async unpay(pid) {
    if (!confirm('Remove this payout? Use this only for one recorded by mistake.')) return;
    try {
      const r = await fetch('aff-finance-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete_payout', id: pid }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      this.loadFin();
    } catch (e) { alert('Failed: ' + e.message); }
  },
  // One affiliate's offers inside its panel: list with pause/resume/remove/edit, and the Assign form.
  async drawAssign(a) {
    const box = $('af-asg'); if (!box) return;
    const q = sel => box.querySelector(sel);
    if (a.status !== 'approved') { box.innerHTML = '<div class="muted" style="font-size:12px">Approve the affiliate first; then you can give offers.</div>'; if ($('af-sum-of')) $('af-sum-of').textContent = '—'; return; }
    const d = this.od || await this.loadOffers(); if (!d || !box.isConnected) return;
    const mine = d.assignments.filter(x => +x.affId === a.id), have = new Set(mine.map(x => x.offerId));
    if ($('af-sum-of')) $('af-sum-of').textContent = mine.filter(x => x.status === 'active').length + ' active' + (mine.some(x => x.status !== 'active') ? ' · ' + mine.filter(x => x.status !== 'active').length + ' paused' : '');
    const opts = d.offers.filter(o => !o.hidden && o.runs && o.payout > 0 && o.trackable && !have.has(o.id));
    const cap = (x, y) => [x ? x + '/day' : '', y ? y + '/week' : ''].filter(Boolean).join(' · ') || 'no cap';
    const reqs = (d.requests || []).filter(r => +r.affId === a.id && r.status === 'pending');
    box.innerHTML = (reqs.length ? `<div class="af-preq"><b>⏳ Waiting for your approval</b>${reqs.map(r => `<span>${esc(r.offerName)} · ${DB.money(r.offerPayout)} · asked ${esc(ago(r.createdAt))}</span>`).join('')}<small>Pick the offer below and press Assign, or handle it in the Offer requests tab.</small></div>` : '') + (mine.length ? mine.map(x => `<div class="af-as${x.status === 'paused' ? ' off' : ''}" data-as="${esc(x.id)}">
        <div class="af-as1"><b>${esc(x.offerName)}</b><small>${DB.money(x.offerPayout)} − ${x.margin}% = <b>${DB.money(x.affPayout)}</b> CPA · ${esc(x.termsLabel || '')} · ${esc(cap(x.capDaily, x.capWeekly))}${x.status === 'paused' ? ' · <span style="color:#b45309">paused</span>' : ''} · link code <span class="mono">${esc(x.code)}</span></small></div>
        <div class="af-as2"><button type="button" class="mini" data-x="edit">Edit</button><button type="button" class="mini" data-x="${x.status === 'paused' ? 'resume' : 'pause'}">${x.status === 'paused' ? 'Resume' : 'Pause'}</button><button type="button" class="mini del" data-x="remove">Remove</button></div>
        <div class="af-ed" hidden><input type="number" step="0.5" min="0" max="90" value="${x.margin}" data-f="margin" title="Our margin %"><span>%</span><input type="number" min="1" value="${x.capDaily ?? ''}" data-f="capDaily" placeholder="Daily cap"><input type="number" min="1" value="${x.capWeekly ?? ''}" data-f="capWeekly" placeholder="Weekly cap">${this.termSel(x.terms || a.terms)}<button type="button" class="mini" data-x="update">Save</button></div>
      </div>`).join('') : '<div class="muted" style="font-size:12px;margin-bottom:8px">No offers yet.</div>')
      + (opts.length ? `<div class="af-new"><select id="af-no"><option value="">Give an offer…</option>${opts.map(o => `<option value="${esc(o.id)}" data-p="${o.payout}">${esc(o.title || o.name)} · ${DB.money(o.payout)}</option>`).join('')}</select>
          <div class="af-nr"><label>Our margin %<input id="af-nm" type="number" step="0.5" min="0" max="90" value="${d.defaultMargin}"></label><label>Daily cap<input id="af-ncd" type="number" min="1" placeholder="none"></label><label>Weekly cap<input id="af-ncw" type="number" min="1" placeholder="none"></label></div>
          <div class="af-nt"><span>Payout terms for this offer</span><div class="af-tsel" id="af-nts">${this.termSel(a.terms)}</div></div>
          <div class="af-nb"><span id="af-ncpa" class="muted"></span><button type="button" class="pbtn" id="af-nbtn">Assign offer</button></div></div>` : (d.offers.some(o => !o.hidden) ? '<div class="muted" style="font-size:12px">Every offer that is active for affiliates is already given.</div>'
          : '<div class="muted" style="font-size:12px">No offer is active for affiliates yet. Open an offer (Offers → Edit) and turn on <b>Active for all affiliates</b>.</div>'));
    const prev = () => { const o = q('#af-no'), m = +q('#af-nm').value; const p = o && o.selectedOptions[0] ? +o.selectedOptions[0].dataset.p || 0 : 0; q('#af-ncpa').innerHTML = p && isFinite(m) && q('#af-nm').value !== '' ? `Affiliate gets <b>${DB.money(this.cpa(p, m))}</b> per sale · we keep ${DB.money(p - this.cpa(p, m))}` : ''; };
    if (q('#af-no')) { q('#af-no').onchange = prev; q('#af-nm').oninput = prev; q('#af-nbtn').onclick = () => this.assign(a, box); }
    box.onclick = e => {
      const b = e.target.closest('[data-x]'); if (!b) return;
      const row = b.closest('[data-as]'), id = row.dataset.as, x = b.dataset.x;
      if (x === 'edit') { row.querySelector('.af-ed').hidden = !row.querySelector('.af-ed').hidden; return; }
      if (x === 'remove' && !confirm('Take this offer away from ' + a.name + '? Their links for it stop working.')) return;
      const f = k => row.querySelector(`[data-f="${k}"]`).value;
      this.asgPost(a, x === 'update' ? { action: 'update', id, margin: f('margin'), capDaily: f('capDaily'), capWeekly: f('capWeekly'), cycle: f('cycle'), net: f('net') } : { action: x, id }, b);
    };
  },
  async assign(a, box) {
    const q = sel => box.querySelector(sel);
    const oid = q('#af-no').value; if (!oid) { alert('Pick an offer.'); return; }
    const m = q('#af-nm').value;
    if (m === '' || isNaN(+m) || +m < 0 || +m > 90) { alert('Margin must be a number from 0 to 90.'); return; }
    if (!confirm(`Give this offer to ${a.name} at ${m}% margin, payout terms ${q('#af-nts [data-f="cycle"]').value === 'monthly' ? 'Monthly' : 'Weekly'} · Net-${q('#af-nts [data-f="net"]').value}?`)) return;
    this.asgPost(a, { action: 'assign', affId: a.id, offerId: oid, margin: m, capDaily: q('#af-ncd').value, capWeekly: q('#af-ncw').value,
      cycle: q('#af-nts [data-f="cycle"]').value, net: q('#af-nts [data-f="net"]').value }, q('#af-nbtn'));
  },
  async asgPost(a, body, btn) {
    if (btn) btn.disabled = true;
    try {
      const r = await fetch('aff-offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      await this.loadOffers(); this.drawAssign(a);
    } catch (e) { alert('Failed: ' + e.message); if (btn) btn.disabled = false; }
  },
  show(id) {
    const a = this.list.find(x => x.id === id); if (!a) return;
    if (!$('af-drawer')) document.body.insertAdjacentHTML('beforeend', '<div class="drawer-back af-modal" id="af-drawer" data-tmp="1" onclick="if(event.target===this) AF.close()"><div class="drawer" id="af-panel"></div></div>');
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v === null || v === undefined || v === '' ? '<span class="muted">—</span>' : v}</span></div>`;
    const t = iso => iso ? esc(DB.ny(iso, { dateStyle: 'medium', timeStyle: 'short' })) + ' NY' : '';
    const btn = (act, label, cls) => `<button type="button" class="${cls || 'mini'}" data-a="${act}">${label}</button>`;
    const acts = { pending: btn('approve', '✓ Approve', 'pbtn') + btn('reject', 'Reject', 'mini del') + btn('delete', 'Delete', 'mini del'),
      approved: btn('block', 'Block', 'mini del'), rejected: btn('approve', 'Approve anyway', 'mini') + btn('delete', 'Delete', 'mini del'), blocked: btn('unblock', 'Unblock', 'mini') }[a.status] || '';
    $('af-panel').innerHTML = `
      <div class="ck-dh"><div class="db-of"><div class="db-img af-av">${esc((a.name || '?').split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase())}</div><div><b>${esc(a.name)}</b><small>Affiliate #${a.id} · ${esc(a.email)}</small></div></div><button class="icon-btn" onclick="AF.close()">✕</button></div>
      <div class="cv-big"><span class="status st-${this.TONE[a.status] || 'pending'}">${esc(a.status)}</span><span class="grow"></span>${acts}</div>
      <div class="af-sum">
        <div><small>Payout terms</small><b>${esc((a.terms ? (a.terms.cycle === 'monthly' ? 'Monthly' : 'Weekly') + ' · Net-' + a.terms.net : 'Weekly · Net-7'))}</b></div>
        <div><small>Offers</small><b id="af-sum-of">—</b></div>
        <div><small>Telegram group</small><b>${a.tgGroupId ? '<span style="color:#15803d">● Linked</span>' : '<span class="muted">Not linked</span>'}</b></div>
        <div><small>Country</small><b>${esc(a.country || '—')}</b></div>
        <div><small>Signed up</small><b>${esc(DB.ny(a.createdAt, { month: 'short', day: 'numeric', year: 'numeric' }))}</b></div>
      </div>
      ${a.resetRequestedAt ? `<div class="oe-warn">Asked for a password reset ${esc(ago(a.resetRequestedAt))}. Press <b>Reset password</b> below and send the new one on Telegram.</div>` : ''}
      <div id="af-msg"></div>
      <div class="af-grid"><div class="af-col">
      ${a.status === 'pending' || a.status === 'approved' || a.status === 'rejected' ? (() => { const t = a.terms || { cycle: 'weekly', net: 7 };
        return `<div class="dsec af-terms"><h4>Payout terms</h4>${a.status !== 'approved' ? '<div class="muted" style="font-size:12px;margin-bottom:8px">Pick the terms, then press Approve. The affiliate sees them in their panel.</div>' : ''}
          <div class="af-tr"><label>Cycle<select id="af-tc"><option value="weekly"${t.cycle === 'weekly' ? ' selected' : ''}>Weekly</option><option value="monthly"${t.cycle === 'monthly' ? ' selected' : ''}>Monthly</option></select></label>
          <label>Net days<select id="af-tn">${Array.from({ length: 16 }, (_, i) => `<option value="${i}"${+t.net === i ? ' selected' : ''}>Net-${i}</option>`).join('')}</select></label>
          ${a.status === 'approved' ? '<button type="button" class="mini" data-a="terms">Save terms</button>' : ''}</div></div>`; })() : ''}
      <div class="dsec"><h4>Telegram group</h4>${a.tgGroupId
          ? `<div class="af-tg"><span class="status st-approved">Linked</span> <b>${esc(a.tgGroupTitle || 'Group')}</b><small class="ck-sm">since ${esc(ago(a.tgGroupAt))} · updates for this affiliate are posted there</small></div><button type="button" class="mini del" data-a="tg_unlink" style="margin-top:8px">Unlink group</button>`
          : `<ol class="af-steps"><li>Make a Telegram group with the affiliate and add <b>@${esc(this.bot || 'your bot')}</b>.</li><li>Press <b>Get code</b> and post the line it gives in that group (as a group admin).</li><li>The bot answers <i>Group linked</i>; updates go there from then on.</li></ol>
             <button type="button" class="mini" data-a="tg_code">Get code</button><div id="af-tgc"></div>`}</div>
      <div class="dsec"><h4>Postback</h4>
        <div class="af-pbf"><label>Sales and status changes<input id="af-pbu" type="text" value="${esc((a.postback || {}).url || '')}" placeholder="https://their-tracker.com/postback?cid={click_id}&payout={payout}&status={status}"></label>
        <label>Partials (optional, else the URL above)<input id="af-pbe" type="text" value="${esc((a.postback || {}).eventUrl || '')}" placeholder="https://their-tracker.com/postback?cid={click_id}&event={event}"></label>
        <div class="af-pbb"><button type="button" class="pbtn" data-a="pb_save">Save postback</button><button type="button" class="mini" data-a="pb_test">Send test (sale)</button><button type="button" class="mini" data-a="pb_testp">Send test (partial)</button></div>
        <small class="ck-sm">Macros: {click_id} {sub1}…{sub5} {payout} {status} {event} {txid} {offer_id} {offer_name} {currency}. The affiliate sees these URLs in their panel but can't change them.</small><div id="af-pbm"></div></div></div>
      <div class="dsec"><h4>Offers</h4><div id="af-asg"><div class="muted" style="font-size:12px">Loading…</div></div></div>
      </div><div class="af-col">
      <div class="dsec"><h4>Contact</h4>${kv('Email', esc(a.email))}${kv('Telegram', a.telegram ? `<a href="https://t.me/${esc(a.telegram.replace(/^@/, ''))}" target="_blank" rel="noopener">${esc(a.telegram)} ↗</a>` : '')}${kv('Company', esc(a.company))}${kv('Country', esc(a.country))}${kv('Time zone', esc(a.timezone))}</div>
      <div class="dsec"><h4>Traffic</h4>${kv('Sources', esc((a.traffic || []).join(', ')))}${kv('Details', esc(a.trafficOther))}${kv('Monthly spend', esc(a.volume))}${kv('Experience', esc(a.experience))}${kv('Heard from', esc(a.heardFrom))}${kv('Notes', esc(a.notes))}</div>
      <div class="dsec"><h4>Account</h4>${kv('Signed up', t(a.createdAt))}${kv('Signup IP', esc(a.signupIp))}${kv('Approved', t(a.approvedAt))}${kv('Last login', t(a.lastLoginAt))}${kv('Last login IP', esc(a.lastLoginIp))}${kv('Password reset', t(a.passwordResetAt))}</div>
      <div class="dsec"><h4>Password</h4><div class="muted" style="font-size:12px;margin-bottom:8px">Makes a new random password and logs the affiliate out everywhere. It is shown once here: send it on Telegram.</div>${btn('reset_password', 'Reset password')}</div>
      <div class="dsec"><h4>Admin note</h4><textarea id="af-note" rows="3" style="width:100%" placeholder="Only you see this">${esc(a.adminNote || '')}</textarea><button type="button" class="mini" data-a="note" style="margin-top:6px">Save note</button></div></div></div>`;
    $('af-panel').onclick = e => { const b = e.target.closest('[data-a]'); if (b) this.act(a, b.dataset.a, b); else { const c = e.target.closest('[data-copy]'); if (c) navigator.clipboard.writeText(c.dataset.copy).catch(() => {}); } };
    $('af-drawer').classList.add('open');
    this.drawAssign(a);
  },
  async act(a, action, btn) {
    if (action === 'approve' && $('af-tc') && !confirm(`Approve ${a.name} with payout terms ${$('af-tc').value === 'monthly' ? 'Monthly' : 'Weekly'} · Net-${$('af-tn').value}?`)) return;
    if (action === 'tg_unlink' && !confirm('Stop posting updates to this group?')) return;
    if (action === 'pb_save' || action === 'pb_test' || action === 'pb_testp') {
      const body = action === 'pb_save' ? { action: 'postback', id: a.id, url: $('af-pbu').value.trim(), eventUrl: $('af-pbe').value.trim() }
        : { action: 'postback_test', id: a.id, which: action === 'pb_testp' && $('af-pbe').value.trim() ? 'eventUrl' : 'url', partial: action === 'pb_testp' };
      btn.disabled = true;
      try {
        const r = await fetch('affiliates-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
        if (j.affiliate) { const i = this.list.findIndex(x => x.id === a.id); if (i >= 0) this.list[i] = j.affiliate; Object.assign(a, j.affiliate); }
        $('af-pbm').innerHTML = j.result ? `<div class="${j.result.ok ? 'af-ok' : 'oe-warn'}">${j.result.ok ? '✓ Test sent: their server answered ' + j.result.code + ' in ' + j.result.ms + ' ms' : 'Test failed: ' + esc(String(j.result.code || '')) + ' ' + esc(j.result.error || '')}</div>` : '<div class="af-ok">✓ Postback saved</div>';
      } catch (e) { $('af-pbm').innerHTML = `<div class="oe-warn">${esc(e.message)}</div>`; }
      btn.disabled = false; return;
    }
    const ask = { reject: `Reject ${a.name}? They will not be able to log in.`, block: `Block ${a.name}? They are logged out at once and cannot log in until unblocked.`,
      delete: `Delete ${a.name}'s account for good?`, reset_password: `Make a new password for ${a.name}? The old one stops working.` }[action];
    if (ask && !confirm(ask)) return;
    btn.disabled = true;
    try {
      const r = await fetch('affiliates-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action, id: a.id, note: action === 'note' ? $('af-note').value : undefined,
        cycle: $('af-tc') ? $('af-tc').value : undefined, net: $('af-tn') ? $('af-tn').value : undefined }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      if (action === 'delete') { this.close(); await this.load(); return; }
      if (action === 'tg_code') {
        this.bot = j.bot || this.bot;
        const line = '/link ' + j.code;
        $('af-tgc').innerHTML = `<div class="af-code"><span class="mono">${esc(line)}</span><button type="button" class="mini" data-copy="${esc(line)}">${I.copy} Copy</button></div><small class="ck-sm">Works once, for 24 hours. Only a group admin's message counts, so the affiliate can't use it. Waiting for the group… <span class="af-spin"></span></small>`;
        btn.disabled = false;
        // Watch for the bot linking the group, then show it here without a reload.
        clearInterval(this.tgWait);
        this.tgWait = setInterval(async () => {
          if (!$('af-tgc')) { clearInterval(this.tgWait); return; }
          try { const r = await fetch('affiliates-api.php'); const l = (await r.json()).affiliates || [], x = l.find(y => y.id === a.id);
            if (x && x.tgGroupId) { clearInterval(this.tgWait); this.list = l; this.draw(); this.show(a.id); } } catch (e) {}
        }, 3000);
        return;
      }
      const i = this.list.findIndex(x => x.id === a.id); if (i >= 0) this.list[i] = j.affiliate;
      this.badge(); this.draw(); this.show(a.id);
      if (j.password) {
        const msg = `Hi ${a.name.split(' ')[0]}, your TopNotchAds password was reset.\nLogin: https://topnotchads.com/login\nEmail: ${a.email}\nNew password: ${j.password}`;
        $('af-msg').innerHTML = `${j.telegram ? '<div class="muted" style="font-size:12px;padding:4px 0">✓ Also sent to the affiliate on Telegram</div>' : ''}<div class="dsec af-pw"><h4>New password (shown once)</h4><div class="af-pwv mono">${esc(j.password)}</div><button type="button" class="mini" data-copy="${esc(msg)}">${I.copy} Copy message for Telegram</button></div>`;
      } else if (action === 'note') $('af-msg').innerHTML = '<div class="muted" style="font-size:12px;padding:4px 0">Note saved ✓</div>';
      else if (action === 'terms') $('af-msg').innerHTML = '<div class="muted" style="font-size:12px;padding:4px 0">Payout terms saved ✓</div>';
    } catch (e) { alert('Failed: ' + e.message); btn.disabled = false; }
  },
  close() { clearInterval(this.tgWait); const d = $('af-drawer'); if (d) d.classList.remove('open'); },
};

// ---------- Connectors (TopNotchAds; live: aff-connectors-api.php) ----------
// Per offer open to affiliates: the network's parameter names (left) and what goes in them for an affiliate click (right).
const CN = {
  d: null, offerId: '', rows: [],
  MAC: [['{aff_id}', 'Affiliate ID'], ['{click_id}', 'Click ID (ours, required)'], ['{sub3}', "Affiliate's sub3"], ['{sub4}', "Affiliate's sub4"], ['{sub5}', "Affiliate's sub5"], ['', 'Fixed value…']],
  html() {
    return `<div class="db sp">${pageHead('Connectors', "How affiliates' clicks are passed to each network. Your own traffic keeps using Link Builder.")}
      <section class="db-card"><header><b>Connector</b><small>Pick a network (covers all its offers) or a single offer (overrides its network), then map the network's parameters to our affiliate macros.</small></header>
        <label class="cn-off">Network or offer<select id="cn-o"><option value="">Loading…</option></select></label>
        <div id="cn-ed"></div></section>
      <section class="db-card"><header><b>Saved connectors</b></header><div id="cn-list" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section></div>`;
  },
  async mount() {
    $('cn-o').onchange = e => this.pick(e.target.value);
    $('cn-list').onclick = e => { const b = e.target.closest('[data-cn]'); if (!b) return; if (b.dataset.act === 'edit') { $('cn-o').value = b.dataset.cn; this.pick(b.dataset.cn); window.scrollTo({ top: 0, behavior: 'smooth' }); } else this.del(b.dataset.cn); };
    await this.load();
  },
  async load() {
    try { const r = await fetch('aff-connectors-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); this.d = await r.json(); }
    catch (e) { if ($('cn-list')) $('cn-list').innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    if (!$('cn-o')) return;
    const L = this.d.offers, C = this.d.connectors || {};
    const N = this.d.networks || [], sel = id => id === this.offerId ? ' selected' : '';
    $('cn-o').innerHTML = '<option value="">— choose a network or an offer —</option>'
      + `<optgroup label="Networks (all their offers)">${N.map(n => `<option value="${esc(n.id)}"${sel(n.id)}>${esc(this.netName(n))} · ${n.offers} offer${n.offers === 1 ? '' : 's'}${C[n.id] ? ' ✓' : ''}</option>`).join('')}</optgroup>`
      + `<optgroup label="Single offer (overrides its network)">${L.filter(o => o.shown).map(o => `<option value="${esc(o.id)}"${sel(o.id)}>${esc(o.name)} · ${esc(o.network || '—')}${C[o.id] ? ' ✓' : C['net:' + o.network + '|' + o.account] ? ' (network ✓)' : ''}</option>`).join('')}</optgroup>`;
    this.drawList(); if (this.offerId) this.pick(this.offerId);
  },
  netName(n) { return [n.network || '—', n.account].filter(Boolean).join(' · '); },
  // The thing being edited: an offer, or a network account (shown like an offer).
  target(id) {
    const o = (this.d.offers || []).find(x => x.id === id); if (o) return o;
    const n = (this.d.networks || []).find(x => x.id === id); if (!n) return null;
    return { id, net: true, name: 'All ' + this.netName(n) + ' offers', network: n.network, account: n.account, link: n.link, lb: [], count: n.offers };
  },
  pick(id) {
    this.offerId = id; const o = this.target(id), box = $('cn-ed');
    if (!o) { box.innerHTML = '<div class="muted" style="font-size:12.5px;padding:6px 0">Choose a network or an offer to set its connector.</div>'; return; }
    const saved = (this.d.connectors || {})[id];
    // New connector: start from the offer's Link Builder rows (click id macros → our click id, placement/campaign → affiliate ID).
    const guess = v => ['{clickid}', '{fbclid}', '{gclid}', '{ttclid}'].includes(v) ? '{click_id}' : ['{ad_placement}', '{campaign_id}', '{adset_id}', '{ad_id}'].includes(v) ? '{aff_id}' : (v && v[0] !== '{' ? v : '');
    // New connector: one row per affiliate macro (click_id, aff, sub1..sub5); network names filled in from Link Builder where they match.
    const fresh = () => this.MAC.filter(([m]) => m).map(([m]) => ({ key: '', val: m }));
    this.rows = saved ? saved.rows.map(r => ({ key: r.key, val: r.val })) : fresh();
    const netC = !o.net && (this.d.connectors || {})['net:' + o.network + '|' + o.account];
    box.innerHTML = `<div class="cn-info"><b>${esc(o.name)}</b>${o.net ? ` · ${o.count} offer${o.count === 1 ? '' : 's'}` : ` · ${esc(o.network || '—')}${o.account ? ' · ' + esc(o.account) : ''}`}${netC && !saved ? ' <span class="muted">· now uses its network connector; saving here overrides it for this offer only</span>' : ''}<span class="grow"></span>${saved ? `<span class="status st-approved">Saved · ${esc(ago(saved.updatedAt))}</span>` : '<span class="status st-pending">Not saved yet</span>'}</div>
      <div class="cn-head"><span>Network parameter</span><span></span><span>Our affiliate macro</span><span></span></div><div id="cn-rows"></div>
      <button type="button" class="tool-btn" id="cn-add">${I.plus}Add parameter</button>
      <div class="cn-prev"><small>Network link for an affiliate click (example)</small><code id="cn-url"></code></div>
      <div class="cn-act"><span id="cn-msg" class="muted"></span><span class="grow"></span>${saved ? '<button type="button" class="mini del" id="cn-del">Delete connector</button>' : ''}<button type="button" class="pbtn" id="cn-save">${saved ? 'Update connector' : 'Save connector'}</button></div>`;
    this.drawRows();
    $('cn-add').onclick = () => { this.rows.push({ key: '', val: '{sub1}' }); this.drawRows(); };
    $('cn-save').onclick = () => this.save();
    if ($('cn-del')) $('cn-del').onclick = () => this.del(id);
  },
  drawRows() {
    const box = $('cn-rows'), isMac = v => this.MAC.some(([m]) => m && m === v);
    box.innerHTML = this.rows.map((r, i) => `<div class="cn-row" data-i="${i}">
        <input data-f="key" placeholder="network parameter (empty = not sent)" value="${esc(r.key)}"><span class="cn-arr">→</span>
        <div class="cn-v"><select data-f="mac">${this.MAC.map(([m, l]) => `<option value="${esc(m)}"${(isMac(r.val) ? r.val === m : m === '') ? ' selected' : ''}>${esc(l)}</option>`).join('')}</select>
        <input data-f="fixed" placeholder="Fixed value" value="${esc(isMac(r.val) ? '' : r.val)}"${isMac(r.val) ? ' hidden' : ''}></div>
        <button type="button" class="ofc2-btn ic del" data-del="${i}" title="Remove">✕</button></div>`).join('');
    box.oninput = box.onchange = e => {
      const row = e.target.closest('[data-i]'); if (!row) return; const r = this.rows[+row.dataset.i], f = e.target.dataset.f;
      if (f === 'key') r.key = e.target.value.trim();
      if (f === 'mac') { const fx = row.querySelector('[data-f="fixed"]'); fx.hidden = e.target.value !== ''; r.val = e.target.value || fx.value.trim(); if (!fx.hidden) fx.focus(); }
      if (f === 'fixed') r.val = e.target.value.trim();
      this.prev();
    };
    box.onclick = e => { const d = e.target.closest('[data-del]'); if (d) { this.rows.splice(+d.dataset.del, 1); this.drawRows(); } };
    this.prev();
  },
  prev() {
    const o = this.target(this.offerId); if (!o || !$('cn-url')) return;
    const ex = { '{click_id}': 'tna3f9a1c7e2b4d5a60', '{aff_id}': '1001', '{sub1}': 'camp1', '{sub2}': 'adset1', '{sub3}': 'ad1', '{sub4}': 'sub4', '{sub5}': 'sub5' };
    const q = this.rows.filter(r => r.key && r.val).map(r => `<span class="k">${esc(r.key)}</span>=<span class="${ex[r.val] ? 'm' : ''}">${esc(ex[r.val] || r.val)}</span>`).join('&');
    $('cn-url').innerHTML = `<span class="b">${esc(o.link || 'https://network-link')}</span>${q ? (o.link.includes('?') ? '&' : '?') + q : ''}`;
  },
  async save() {
    const btn = $('cn-save'); btn.disabled = true; $('cn-msg').textContent = 'Saving…';
    try {
      const r = await fetch('aff-connectors-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'save', offerId: this.offerId, rows: this.rows.filter(r => r.key) }) });
      const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error(j.error || 'HTTP ' + r.status);
      await this.load(); $('cn-msg').innerHTML = '<b style="color:#15803d">Saved ✓</b>';
    } catch (e) { $('cn-msg').textContent = e.message; btn.disabled = false; }
  },
  async del(id) {
    if (!confirm('Delete this connector? ' + (id.startsWith('net:') ? 'Offers of this network without their own connector go back to their Link Builder parameters.' : 'This offer goes back to its network connector (or its Link Builder parameters if there is none).'))) return;
    try { const r = await fetch('aff-connectors-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', offerId: id }) }); if (!r.ok) throw new Error('HTTP ' + r.status); if (this.offerId === id) this.offerId = ''; await this.load(); if (!this.offerId) this.pick(''); }
    catch (e) { alert('Failed: ' + e.message); }
  },
  drawList() {
    const C = this.d.connectors || {}, ids = Object.keys(C).sort((a, b) => (b.startsWith('net:') - a.startsWith('net:')));
    const lbl = v => (this.MAC.find(([m]) => m === v) || [, null])[1];
    $('cn-list').innerHTML = ids.length ? `<table class="db-tbl"><thead><tr><th>Offer</th><th>Parameters</th><th>Updated</th><th></th></tr></thead><tbody>${ids.map(id => { const o = this.target(id) || { name: id, network: '' };
      return `<tr><td><b>${esc(o.name)}</b><small class="ck-sm">${o.net ? 'Network · ' + o.count + ' offer' + (o.count === 1 ? '' : 's') : 'Offer · ' + esc(o.network || '') + ' (overrides network)'}</small></td><td>${C[id].rows.map(r => `<span class="cn-chip"><b>${esc(r.key)}</b> → ${esc(lbl(r.val) || '"' + r.val + '"')}</span>`).join('')}</td><td>${DB.tcell(C[id].updatedAt)}</td>
        <td class="acts"><button type="button" class="mini" data-cn="${esc(id)}" data-act="edit">Edit</button><button type="button" class="mini del" data-cn="${esc(id)}" data-act="del">✕</button></td></tr>`; }).join('')}</tbody></table>`
      : '<div class="db-empty">No connectors yet. Offers without one (and without a network connector) use their Link Builder parameters for affiliate clicks.</div>';
  },
};

// ---------- Domains ----------
const DM = {
  list: [], ids: [],
  TYPES: [['main', 'Main'], ['parked', 'Parked'], ['tracker', 'Tracker']],
  SSL: [['active', 'SSL active'], ['pending', 'SSL pending'], ['none', 'No SSL']],
  html() { return `<div class="db sp">${pageHead('Domains', 'Our domains, the offers on each and what reaches them', `<button class="pbtn" id="dm-add">${I.plus}Add domain</button>`)}<div class="db-kpis sp-k4" id="dm-k"></div><div class="sp-cards" id="dm-list"><div class="db-empty">Loading…</div></div></div>`; },
  async mount() {
    $('dm-add').onclick = () => this.edit(null);
    $('dm-list').onclick = e => { const b = e.target.closest('[data-act]'); if (!b) return; const d = this.list.find(x => x.id === b.dataset.id); if (b.dataset.act === 'edit') this.edit(d); else this.del(d); };
    this.ids = await identityNames();
    this.load();
  },
  async load() {
    try { this.list = await API.get('domains'); APP.setDomains(this.list); } catch (e) { $('dm-list').innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    this.draw();
  },
  format(d) { return offerPrefix(d) + '{offer id}'; },
  draw() {
    const l = this.list, act = l.filter(d => d.status !== 'retired');
    $('dm-k').innerHTML = [['Domains', l.length], ['Active', act.length], ['Offers on them', l.reduce((a, d) => a + d.usage.offers.filter(o => o.enabled).length, 0)], ['Clicks 7 days', DB.num(l.reduce((a, d) => a + d.usage.clicks7d, 0))]]
      .map(([k, v]) => `<div class="db-kpi"><small>${k}</small><b>${v}</b></div>`).join('');
    const ssl = { active: ['approved', 'SSL active'], pending: ['pending', 'SSL pending'], none: ['rejected', 'No SSL'] };
    $('dm-list').innerHTML = l.map(d => {
      const on = d.usage.offers.filter(o => o.enabled), s = ssl[d.ssl] || ssl.active;
      return `<div class="db-card sp-card${d.status === 'retired' ? ' off' : ''}">
        <div class="sp-ch"><div><b>${esc(d.domain)}</b><small>${esc((this.TYPES.find(t => t[0] === d.type) || [, d.type])[1])}${d.identity ? ' · ' + esc(d.identity) : ''}${d.status === 'retired' ? ' · retired' : ''}</small></div><span class="status st-${s[0]}">${s[1]}</span></div>
        <div class="sp-kv"><span>Link format</span><b class="mono">${esc(this.format(d.domain))}</b>
          <span>Offers on it</span><b>${on.length}${d.usage.offers.length > on.length ? ` <span class="muted">(+${d.usage.offers.length - on.length} off)</span>` : ''}</b>
          <span>Clicks 7 days</span><b>${DB.num(d.usage.clicks7d)} <span class="muted">· last ${esc(ago(d.usage.lastClick))}</span></b>
          <span>Last postback</span><b>${esc(ago(d.usage.lastPostback))}</b>
          <span>Root page</span><b>${d.rootText ? esc(d.rootText) : '<span class="muted">Blank</span>'}</b>
          ${d.registrar || d.expires ? `<span>Registrar</span><b>${esc(d.registrar || '—')}${d.expires ? ` <span class="${new Date(d.expires) < new Date(Date.now() + 30 * 864e5) ? 'sp-warn' : 'muted'}">· expires ${esc(d.expires)}</span>` : ''}</b>` : ''}</div>
        ${on.length ? `<div class="sp-tags">${on.slice(0, 8).map(o => `<span>${esc(o.name)}</span>`).join('')}${on.length > 8 ? `<span>+${on.length - 8}</span>` : ''}</div>` : ''}
        ${d.notes ? `<div class="sp-note">${esc(d.notes)}</div>` : ''}
        <div class="sp-act"><a class="mini" href="https://${esc(d.domain)}/" target="_blank" rel="noopener">Open ↗</a><button class="mini" data-act="edit" data-id="${esc(d.id)}">Edit</button><button class="mini del" data-act="del" data-id="${esc(d.id)}">Delete</button></div>
      </div>`;
    }).join('') || '<div class="db-empty">No domains yet.</div>';
  },
  edit(d) {
    FM.open({ title: d ? 'Edit ' + d.domain : 'Add domain', values: d || { type: 'parked', ssl: 'active', status: 'active' }, fields: [
      { k: 'domain', label: 'Domain', req: true, ph: 'e.g. risingmax.net' },
      { k: 'type', label: 'Type', type: 'select', options: this.TYPES },
      { k: 'linkPath', label: 'Offer link format', type: 'select', options: [['', 'Default (' + (v => v === 'moneywise2026.com' ? '/{id}' : '/offerid={id}')(d && d.domain) + ')'], ['offerid', '/offerid={id}'], ['o_id', '/o_id={id}'], ['root', '/{id}']], hint: 'How offer links on this domain look.' },
      { k: 'identity', label: 'Owner (identity)', opt: true, dl: this.ids },
      { k: 'ssl', label: 'SSL', type: 'select', options: this.SSL },
      { k: 'registrar', label: 'Registrar', opt: true, ph: 'e.g. Hostinger' },
      { k: 'expires', label: 'Expires', type: 'date', opt: true },
      { k: 'status', label: 'Status', type: 'select', options: [['active', 'Active'], ['retired', 'Retired (hidden from offers)']] },
      { k: 'rootText', label: 'Root page text', opt: true, ph: 'Blank page if empty', hint: 'What https://domain/ shows.' },
      { k: 'notes', label: 'Notes', type: 'textarea', full: true, opt: true },
    ], onSave: async v => { d ? await API.post('domains', 'update', { id: d.id, item: v }) : await API.post('domains', 'create', { item: v }); await this.load(); } });
  },
  async del(d) {
    if (d.usage.offers.length && !confirm(d.domain + ' has ' + d.usage.offers.length + ' offer(s) on it. Delete it from this list anyway? (Offers and links are not changed.)')) return;
    if (!d.usage.offers.length && !confirm('Delete ' + d.domain + ' from the list?')) return;
    try { await API.post('domains', 'delete', { id: d.id }); this.load(); } catch (e) { alert('Failed: ' + e.message); }
  },
};

// ---------- FB Pages / Ad Accounts ----------
const FBP = {
  tab: 'ads', pages: [], ads: [], ids: [], nets: [], offers: [], q: '', ident: '',
  ST: [['active', 'Active'], ['restricted', 'Restricted'], ['disabled', 'Disabled']],
  tone: s => s === 'active' ? 'approved' : s === 'restricted' ? 'pending' : 'rejected',
  html() {
    return `<div class="db sp">${pageHead('FB Pages / Ad Accounts', 'Facebook pages and ad accounts, by identity', `<button class="pbtn" id="fb-add">${I.plus}<span id="fb-addl">Add ad account</span></button>`)}
      <div class="sp-bar"><div class="lb-tabs" id="fb-tabs" style="margin:0"><button type="button" data-t="ads">Ad accounts<span class="lb-tc" id="fb-c1"></span></button><button type="button" data-t="pages">FB pages<span class="lb-tc" id="fb-c2"></span></button></div>
        <span class="grow"></span><select id="fb-ident" class="ofsel"><option value="">All identities</option></select><input id="fb-q" class="ofsel" placeholder="Search…"></div>
      <div class="db-kpis sp-k4" id="fb-k"></div>
      <section class="db-card"><div class="db-tblwrap" id="fb-list"><div class="db-empty">Loading…</div></div></section></div>`;
  },
  async mount() {
    $('fb-tabs').onclick = e => { const b = e.target.closest('[data-t]'); if (b) { this.tab = b.dataset.t; this.draw(); } };
    $('fb-add').onclick = () => this.tab === 'ads' ? this.editAd(null) : this.editPage(null);
    $('fb-q').oninput = e => { this.q = e.target.value.toLowerCase().trim(); this.draw(); };
    $('fb-ident').onchange = e => { this.ident = e.target.value; this.draw(); };
    $('fb-list').onclick = e => {
      const b = e.target.closest('[data-act]'); if (!b) return;
      const ad = this.tab === 'ads', it = (ad ? this.ads : this.pages).find(x => x.id === b.dataset.id);
      if (b.dataset.act === 'edit') ad ? this.editAd(it) : this.editPage(it); else this.del(ad ? 'ad-accounts' : 'fb-pages', it, ad ? it.name || it.accountId : it.name);
    };
    const [ids, nets, offers] = await Promise.all([identityNames(), fetch('networks-api.php?raw=1').then(r => r.json()).catch(() => []), fetch('offers-api.php').then(r => r.json()).catch(() => [])]);
    this.ids = ids; this.nets = [...new Set((nets || []).filter(n => !n.deleted).map(n => n.name))].sort(); this.offers = (offers || []).filter(o => !o.deleted).map(o => o.name).sort();
    this.load();
  },
  async load() {
    try { [this.ads, this.pages] = await Promise.all([API.get('ad-accounts'), API.get('fb-pages')]); } catch (e) { $('fb-list').innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    const all = [...new Set([...this.ids, ...this.ads.map(a => a.identity), ...this.pages.map(p => p.identity)].filter(Boolean))].sort();
    $('fb-ident').innerHTML = '<option value="">All identities</option>' + all.map(n => `<option${n === this.ident ? ' selected' : ''}>${esc(n)}</option>`).join('');
    this.draw();
  },
  draw() {
    document.querySelectorAll('#fb-tabs [data-t]').forEach(b => b.classList.toggle('on', b.dataset.t === this.tab));
    $('fb-addl').textContent = this.tab === 'ads' ? 'Add ad account' : 'Add FB page';
    $('fb-c1').textContent = this.ads.length || ''; $('fb-c2').textContent = this.pages.length || '';
    const ad = this.tab === 'ads', src = ad ? this.ads : this.pages;
    const cnt = s => src.filter(x => x.status === s).length;
    $('fb-k').innerHTML = [[ad ? 'Ad accounts' : 'FB pages', src.length], ['Active', cnt('active')], ['Restricted', cnt('restricted')], ['Disabled', cnt('disabled')]]
      .map(([k, v], i) => `<div class="db-kpi"><small>${k}</small><b class="${['', 'ok', 'warn', 'bad'][i]}">${v}</b></div>`).join('');
    const hay = x => Object.values(x).flat().join(' ').toLowerCase();
    const l = src.filter(x => (!this.ident || x.identity === this.ident) && (!this.q || hay(x).includes(this.q)));
    const pill = s => `<span class="status st-${this.tone(s)}">${esc((this.ST.find(x => x[0] === s) || [, s])[1])}</span>`;
    const acts = x => `<td class="acts"><button class="mini" data-act="edit" data-id="${esc(x.id)}">Edit</button><button class="mini del" data-act="del" data-id="${esc(x.id)}">✕</button></td>`;
    const tags = a => (a || []).map(t => `<span class="sp-tag">${esc(t)}</span>`).join(' ') || '<span class="muted">—</span>';
    if (ad) {
      $('fb-list').innerHTML = l.length ? `<table class="db-tbl sp-tbl"><thead><tr><th>Ad account</th><th>Identity</th><th>Network</th><th>Offers running</th><th>FB pages</th><th>Business manager</th><th>Status</th><th></th></tr></thead><tbody>${l.map(a => `<tr>
        <td><b>${esc(a.name || '—')}</b><small class="ck-sm mono">${esc(a.accountId)}${a.currency ? ' · ' + esc(a.currency) : ''}${a.limit ? ' · limit ' + esc(a.limit) : ''}</small></td>
        <td>${esc(a.identity || '—')}</td><td>${esc(a.network || '—')}</td><td>${tags(a.offers)}</td><td>${tags(a.pages)}</td><td>${esc(a.bm || '—')}${a.payment ? `<small class="ck-sm">${esc(a.payment)}</small>` : ''}</td>
        <td>${pill(a.status)}${a.notes ? `<small class="ck-sm" title="${esc(a.notes)}">📝 note</small>` : ''}</td>${acts(a)}</tr>`).join('')}</tbody></table>` : `<div class="db-empty">${src.length ? 'Nothing matches.' : 'No ad accounts yet.'}</div>`;
    } else {
      const adsOf = name => this.ads.filter(a => (a.pages || []).some(p => p.toLowerCase() === name.toLowerCase()));
      $('fb-list').innerHTML = l.length ? `<table class="db-tbl sp-tbl"><thead><tr><th>FB page</th><th>Identity</th><th>Ad accounts using it</th><th>Offers</th><th>Status</th><th></th></tr></thead><tbody>${l.map(p => { const as = adsOf(p.name); return `<tr>
        <td><b>${p.url ? `<a href="${esc(p.url)}" target="_blank" rel="noopener">${esc(p.name)} ↗</a>` : esc(p.name)}</b>${p.pageId ? `<small class="ck-sm mono">${esc(p.pageId)}</small>` : ''}</td>
        <td>${esc(p.identity || '—')}</td><td>${tags(as.map(a => a.name || a.accountId))}</td><td>${tags([...new Set(as.flatMap(a => a.offers || []))])}</td>
        <td>${pill(p.status)}${p.notes ? `<small class="ck-sm" title="${esc(p.notes)}">📝 note</small>` : ''}</td>${acts(p)}</tr>`; }).join('')}</tbody></table>` : `<div class="db-empty">${src.length ? 'Nothing matches.' : 'No FB pages yet.'}</div>`;
    }
  },
  editAd(a) {
    FM.open({ title: a ? 'Edit ad account' : 'Add ad account', values: a || { status: 'active', currency: 'USD', identity: this.ident }, fields: [
      { k: 'accountId', label: 'Ad account ID', req: true, ph: 'act_1234567890' },
      { k: 'name', label: 'Name', opt: true },
      { k: 'identity', label: 'Identity', dl: this.ids, opt: true },
      { k: 'network', label: 'Network', dl: this.nets, opt: true },
      { k: 'offers', label: 'Offers running', type: 'list', full: true, dl: this.offers, ph: 'comma separated' },
      { k: 'pages', label: 'FB pages used', type: 'list', full: true, dl: this.pages.map(p => p.name), ph: 'comma separated' },
      { k: 'bm', label: 'Business manager', opt: true },
      { k: 'status', label: 'Status', type: 'select', options: this.ST },
      { k: 'currency', label: 'Currency', opt: true },
      { k: 'limit', label: 'Spend limit', opt: true, ph: 'e.g. $250/day' },
      { k: 'payment', label: 'Payment method', opt: true, full: true, ph: 'e.g. Visa •••• 4242' },
      { k: 'notes', label: 'Notes', type: 'textarea', full: true, opt: true },
    ], onSave: async v => { a ? await API.post('ad-accounts', 'update', { id: a.id, item: v }) : await API.post('ad-accounts', 'create', { item: v }); await this.load(); } });
  },
  editPage(p) {
    FM.open({ title: p ? 'Edit FB page' : 'Add FB page', values: p || { status: 'active', identity: this.ident }, fields: [
      { k: 'name', label: 'Page name', req: true },
      { k: 'identity', label: 'Identity', dl: this.ids, opt: true },
      { k: 'pageId', label: 'Page ID', opt: true },
      { k: 'status', label: 'Status', type: 'select', options: this.ST },
      { k: 'url', label: 'Page link', full: true, opt: true, ph: 'https://facebook.com/…' },
      { k: 'notes', label: 'Notes', type: 'textarea', full: true, opt: true },
    ], onSave: async v => { p ? await API.post('fb-pages', 'update', { id: p.id, item: v }) : await API.post('fb-pages', 'create', { item: v }); await this.load(); } });
  },
  async del(store, it, name) { if (!confirm('Delete ' + name + '?')) return; try { await API.post(store, 'delete', { id: it.id }); this.load(); } catch (e) { alert('Failed: ' + e.message); } },
};

// ---------- Postback URLs ----------
const PU = {
  data: null,
  html() { return `<div class="db sp">${pageHead('Postback URLs', 'Every postback set up, and whether it is arriving', `<button class="pbtn" id="pu-add">${I.plus}Add by hand</button>`)}<div class="db-kpis sp-k4" id="pu-k"></div>
    <section class="db-card"><header><b>From Link Builder</b><small>Built per offer; edit them in Link Builder</small></header><div class="sp-pbl" id="pu-lb"></div></section>
    <section class="db-card"><header><b>Added by hand</b><small>Networks set up outside Link Builder</small></header><div class="sp-pbl" id="pu-man"></div></section>
    <section class="db-card"><header><b>Recent postbacks</b><small>The 40 newest hits, as received</small></header><div class="db-tblwrap" id="pu-recent"></div></section></div>`; },
  mount() {
    $('pu-add').onclick = () => this.edit(null);
    document.querySelector('.sp').addEventListener('click', e => {
      const c = e.target.closest('[data-copy]'); if (c) { navigator.clipboard.writeText(c.dataset.copy).catch(() => {}); c.classList.add('ok'); setTimeout(() => c.classList.remove('ok'), 900); return; }
      const b = e.target.closest('[data-act]'); if (!b) return;
      const m = this.data.manual.find(x => x.id === b.dataset.id);
      if (b.dataset.act === 'edit') this.edit(m); else if (b.dataset.act === 'del') this.del(m);
      else if (b.dataset.act === 'raw') { const r = b.closest('tr').nextElementSibling; if (r) r.classList.toggle('lb-hide'); }
    });
    this.load();
  },
  async load() {
    try { const r = await fetch('postback-urls-api.php'); if (!r.ok) throw new Error('HTTP ' + r.status); this.data = await r.json(); }
    catch (e) { $('pu-k').innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    this.draw();
  },
  state(last) {
    if (!last) return ['rejected', 'Never received'];
    const d = (Date.now() - new Date(last).getTime()) / 864e5;
    return d <= 3 ? ['approved', 'Receiving'] : ['pending', 'Quiet ' + Math.floor(d) + ' days'];
  },
  host(url) { try { return new URL(url.replace(/[{}\[\]]/g, '')).hostname.replace(/^www\./, ''); } catch (e) { return ''; } },
  draw() {
    const d = this.data, items = [];
    d.offers.forEach(o => { const st = d.byOffer[o.id] || {}; items.push({ lb: true, o, url: LB.pbUrl(o, o.postback, o.params), domain: LB.pbDomain(o), last: st.last, n7: st.count7d || 0 }); });
    d.manual.forEach(m => { const h = m.domain || this.host(m.url), st = d.byHost[h] || {}; items.push({ lb: false, m, url: m.url, domain: h, last: st.last, n7: st.count7d || 0 }); });
    const states = items.map(x => this.state(x.last)[0]);
    $('pu-k').innerHTML = [['Postback setups', items.length], ['Receiving (3 days)', states.filter(s => s === 'approved').length, 'ok'], ['Quiet', states.filter(s => s === 'pending').length, 'warn'], ['Never received', states.filter(s => s === 'rejected').length, 'bad']]
      .map(([k, v, t]) => `<div class="db-kpi"><small>${k}</small><b class="${t || ''}">${v}</b></div>`).join('');
    const card = x => { const [tone, label] = this.state(x.last); return `<div class="sp-pb">
      <div class="sp-ch">${x.lb ? `<div class="db-of">${DB.dot({ name: x.o.name, image: x.o.image, color: x.o.color })}<div><b>${esc(x.o.name)}</b><small>${esc(x.o.network || '—')} · ${esc(x.domain)}</small></div></div>` : `<div><b>${esc(x.m.network || 'Network')}</b><small>${esc(x.domain || '—')}</small></div>`}
        <span class="status st-${tone}">${label}</span></div>
      ${LB.urlBox('Postback URL', x.url)}
      <div class="sp-pbf"><span>Last postback <b>${esc(ago(x.last))}</b> · <b>${x.n7}</b> in 7 days</span>${x.m && x.m.notes ? `<span class="muted">· ${esc(x.m.notes)}</span>` : ''}<span class="grow"></span>
        ${x.lb ? `<a class="mini" href="#link-builder" onclick="LB.offerId='${esc(x.o.id)}';LB.tab='build'">Edit in Link Builder</a>` : `<button class="mini" data-act="edit" data-id="${esc(x.m.id)}">Edit</button><button class="mini del" data-act="del" data-id="${esc(x.m.id)}">✕</button>`}</div></div>`; };
    $('pu-lb').innerHTML = items.filter(x => x.lb).map(card).join('') || '<div class="db-empty">No offer has a postback in Link Builder yet.</div>';
    $('pu-man').innerHTML = items.filter(x => !x.lb).map(card).join('') + (d.manual.length ? '<div class="sp-hint">Postbacks from before Dec 4 do not record the domain they came in on, so older hits are not counted for these.</div>' : '') || '<div class="db-empty">None.</div>';
    const st = s => s ? `<span class="status st-${s === 'approved' ? 'approved' : s === 'declined' ? 'rejected' : 'pending'}">${esc(s)}</span>` : '<span class="muted">test hit</span>';
    $('pu-recent').innerHTML = d.recent.length ? `<table class="db-tbl"><thead><tr><th>Time (NY)</th><th>Domain</th><th>Offer</th><th>Status</th><th class="n">Payout</th><th>Click</th><th>Txid</th><th></th></tr></thead><tbody>${d.recent.map(r => `<tr>
      <td>${esc(DB.time(r.ts))}${r.counted ? '' : '<small class="ck-sm">before count start</small>'}</td><td>${esc(r.host || '—')}</td><td>${esc(r.offerName || '—')}</td><td>${st(r.status)}</td>
      <td class="n">${r.params.payout != null ? esc(r.params.payout) : '—'}</td><td>${r.clickid ? (r.matched ? '<span class="status st-approved">matched</span>' : '<span class="status st-pending">no click</span>') : '<span class="muted">none</span>'}</td>
      <td><span class="mono ck-sm">${esc(String(r.params.txid || '—').slice(0, 14))}</span></td><td><button class="mini" data-act="raw">Raw</button></td></tr>
      <tr class="lb-hide"><td colspan="8"><div class="ck-ua">${esc(Object.entries(r.params).map(([k, v]) => k + '=' + (typeof v === 'object' ? JSON.stringify(v) : v)).join('  ·  '))}${r.ip ? '  ·  from IP ' + esc(r.ip) : ''}</div></td></tr>`).join('')}</tbody></table>` : '<div class="db-empty">No postback received yet.</div>';
  },
  edit(m) {
    FM.open({ title: m ? 'Edit postback' : 'Add postback by hand', values: m || {}, fields: [
      { k: 'network', label: 'Network', req: true, dl: [...new Set(this.data.offers.map(o => o.network).filter(Boolean))] },
      { k: 'domain', label: 'Our domain', opt: true, dl: APP.domains.map(d => d.domain), hint: 'Taken from the URL if empty.' },
      { k: 'url', label: 'Postback URL', req: true, full: true, ph: 'https://risingmax.net/postback.php?clickid={…}&txid={…}&payout={…}&status=1' },
      { k: 'notes', label: 'Notes', type: 'textarea', full: true, opt: true },
    ], onSave: async v => { if (!v.domain) v.domain = this.host(v.url); m ? await API.post('postback-urls', 'update', { id: m.id, item: v }) : await API.post('postback-urls', 'create', { item: v }); await this.load(); } });
  },
  async del(m) { if (!confirm('Delete the ' + (m.network || '') + ' postback from this list?')) return; try { await API.post('postback-urls', 'delete', { id: m.id }); this.load(); } catch (e) { alert('Failed: ' + e.message); } },
};

// ---------- Activity log (live: activity-api.php) ----------
const AL = {
  area: '', action: '', auto: '', q: '', page: 1, data: null, qTimer: null,
  IC: { Offer: '🏷️', Network: '🕸️', Identity: '👤', Plan: '🗓️', Domain: '🌐', 'FB page': '📘', 'Ad account': '📣', 'Postback URL': '↩️', Settings: '⚙️' },
  // Plain names for the fields people change most.
  F: { name: 'Name', link: 'Destination link', domain: 'Domain', network: 'Network', account: 'Identity', payout: 'Payout', priority: 'Favourite', stage: 'Stage', readyWeek: 'Launch week',
       prelander: 'Pre-lander', enabled: 'Enabled', deleted: 'Deleted', params: 'Link parameters', postback: 'Postback', dailyCap: 'Daily cap', cap: 'Weekly cap',
       weeklyThreshold: 'Weekly threshold', pendingSince: 'Pending since', status: 'Status', identity: 'Identity', rootText: 'Root page text', passwordHash: 'Password' },
  html() {
    return `<div class="db sp">${pageHead('Activity log', 'Every change to offers, postbacks, networks, identities, domains, accounts and settings')}
      <div class="sp-bar"><select id="al-area" class="ofsel"><option value="">All areas</option></select>
        <select id="al-action" class="ofsel"><option value="">All changes</option><option value="created">Created</option><option value="updated">Updated</option><option value="deleted">Deleted</option></select>
        <select id="al-auto" class="ofsel"><option value="">By you and automatic</option><option value="0">Only by you</option><option value="1">Only automatic</option></select>
        <input id="al-q" class="ofsel" placeholder="Search offer, field, value…" style="flex:1;min-width:200px"></div>
      <section class="db-card"><header><b>Changes</b><small id="al-count"></small><span class="ck-pg" id="al-pg"></span></header><div id="al-list"><div class="db-empty">Loading…</div></div><div class="ck-pgfoot" id="al-pg2"></div></section></div>`;
  },
  mount() {
    const f = (id, k) => $(id).onchange = e => { this[k] = e.target.value; this.page = 1; this.load(); };
    f('al-area', 'area'); f('al-action', 'action'); f('al-auto', 'auto');
    $('al-q').value = this.q;
    $('al-q').oninput = e => { clearTimeout(this.qTimer); this.qTimer = setTimeout(() => { this.q = e.target.value.trim(); this.page = 1; this.load(); }, 300); };
    document.querySelector('.sp').addEventListener('click', e => {
      const p = e.target.closest('[data-pg]'); if (p && !p.disabled) { this.page = +p.dataset.pg; this.load(); return; }
      const t = e.target.closest('.al-row'); if (t && !e.target.closest('a')) t.classList.toggle('open');
    });
    this.load();
  },
  async load() {
    try {
      const r = await fetch('activity-api.php?' + new URLSearchParams({ area: this.area, action: this.action, auto: this.auto, q: this.q, page: this.page }));
      if (!r.ok) throw new Error('HTTP ' + r.status);
      this.data = await r.json();
    } catch (e) { $('al-list').innerHTML = `<div class="oe-warn">Could not load: ${esc(e.message)}</div>`; return; }
    this.draw();
  },
  val(v) { return v === '' ? '<span class="muted">empty</span>' : `<span class="mono">${esc(v)}</span>`; },
  draw() {
    const d = this.data;
    $('al-area').innerHTML = '<option value="">All areas</option>' + Object.entries(d.areas).map(([a, n]) => `<option value="${esc(a)}"${a === this.area ? ' selected' : ''}>${esc(a)} (${n})</option>`).join('');
    $('al-count').textContent = DB.num(d.matched) + ' change' + (d.matched === 1 ? '' : 's');
    const pg = `<button class="mini" data-pg="${d.page - 1}"${d.page <= 1 ? ' disabled' : ''}>‹ Newer</button><span>Page ${d.page} of ${d.pages}</span><button class="mini" data-pg="${d.page + 1}"${d.page >= d.pages ? ' disabled' : ''}>Older ›</button>`;
    $('al-pg').innerHTML = $('al-pg2').innerHTML = d.pages > 1 ? pg : '';
    let day = '';
    $('al-list').innerHTML = d.entries.map(e => {
      const dk = DB.ny(e.ts, { weekday: 'long', month: 'short', day: 'numeric' });
      const head = dk !== day ? `<div class="al-day">${esc((day = dk))}</div>` : '';
      const ch = e.changes || [], verb = { created: 'Created', updated: 'Changed', deleted: 'Deleted' }[e.action] || e.action;
      const summary = e.action === 'updated' ? ch.slice(0, 3).map(c => this.F[c.field] || c.field).join(', ') + (ch.length > 3 ? ' +' + (ch.length - 3) : '') : '';
      return head + `<div class="al-row ${esc(e.action)}">
        <div class="al-top"><span class="al-ic">${this.IC[e.area] || '•'}</span>
          <div class="al-main"><b>${esc(verb)} ${esc(e.area.toLowerCase())} <span>${esc(e.target || e.targetId || '')}</span></b><small>${esc(summary)}</small></div>
          ${e.auto ? '<span class="al-auto" title="Done by the CRM itself while a page loaded (plans, stars of held networks)">automatic</span>' : ''}
          <span class="al-when">${DB.tcell(e.ts)}</span></div>
        <div class="al-det">${ch.length ? `<table class="db-tbl"><thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead><tbody>${ch.map(c => `<tr><td>${esc(this.F[c.field] || c.field)}</td><td class="al-from">${this.val(c.from)}</td><td class="al-to">${this.val(c.to)}</td></tr>`).join('')}</tbody></table>` : '<div class="muted" style="font-size:12px">No field details.</div>'}
          <div class="al-meta">${esc(e.by || 'Admin')} · ${esc(e.device || '')} · IP ${esc(e.ip || '—')} · ${esc(e.via || '')}</div></div>
      </div>`;
    }).join('') || `<div class="db-empty">${d.total ? 'No change matches.' : 'No changes recorded yet. Changes are logged from now on.'}</div>`;
  },
};

// ---------- Link Builder (live: per-offer parameter mapping + postback, saved on the offer) ----------
const LB = {
  offers: [], nets: [], offerId: '', rows: [], pb: {}, pbFrom: {}, linkSig: null, dirty: false, hq: '', tab: 'build',
  // Macros the admin picks for each network parameter, with what fills them.
  MACROS: [
    ['Click ID', [['{clickid}', 'Click ID'], ['{fbclid}', 'Facebook click ID'], ['{gclid}', 'Google click ID'], ['{ttclid}', 'TikTok click ID']]],
    ['Campaign', [['{campaign_id}', 'Campaign ID'], ['{adset_id}', 'Ad set ID'], ['{ad_id}', 'Ad ID'], ['{ad_placement}', 'Ad placement']]],
  ],
  CLICK: ['{clickid}', '{fbclid}', '{gclid}', '{ttclid}'],
  SOURCE: { '{fbclid}': 'Facebook', '{gclid}': 'Google', '{ttclid}': 'TikTok' },
  // Postback values: [our param, label, example network macro, hint]. Required ones first.
  // Only the click id is required (it matches the conversion to our click). Without a transaction id
  // each click counts once; without a status macro the postback says status=1 (approved).
  REQ: [
    ['clickid', 'Click ID', '{aff_click_id}', 'Macro that returns our click id', true],
    ['txid', 'Transaction ID', '{transaction_id}', 'Recommended. Empty: one conversion per click', false],
    ['payout', 'Payout', '{payout}', 'Recommended. What you earn per conversion', false],
    ['status', 'Status', '{conv_status}', 'Status macro. Empty: 1 (approved), for networks that only fire on approved sales', false],
  ],
  OPT: [
    ['Conversion', 'Details of the sale', [
      ['amount', 'Sale amount', '{amount}'], ['currency', 'Currency', '{offer_currency}'], ['goal', 'Goal name', '{goal_name}'], ['goal_id', 'Goal ID', '{goal_id}'],
      ['order_id', 'Order ID', '{adv_order_id}'], ['net_offer', 'Network offer ID', '{offer_id}'], ['net_offer_name', 'Network offer name', '{offer_name}']]],
    ['Buyer', 'Who converted, at the time of the click', [
      ['country', 'Country', '{geo_country_code}'], ['region', 'State / region', '{geo_region}'], ['city', 'City', '{geo_city}'], ['device', 'Device', '{device_type}'],
      ['os', 'OS', '{device_os}'], ['ip', 'IP', '{ip}'], ['carrier', 'Carrier', '{mobile_operator}'], ['conn', 'Connection', '{connection_type}']]],
  ],
  lc: v => (v || '').toLowerCase().trim(),
  find(id) { return this.offers.find(o => o.id === id); },
  netState: n => n.enabled === false ? 'paused' : (n.pendingSince ? 'pending' : 'active'),
  netOf(o) { const same = this.nets.filter(n => this.lc(n.name) === this.lc(o.network)); return same.filter(n => this.lc(n.identity) === this.lc(o.account)).sort((a, b) => (a.enabled === false) - (b.enabled === false))[0] || (same.length === 1 ? same[0] : null); },
  dom(o) { return o.domain || 'moneywise2026.com'; },
  hasPre(o) { return !!o.prelander && this.dom(o) !== 'direct'; },
  // Postback always goes to the offer's own domain (direct offers fall back to the main one).
  pbDomain(o) { const d = this.dom(o); return d === 'direct' ? 'moneywise2026.com' : d; },
  macroOk(v) { return this.MACROS.some(([, l]) => l.some(([m]) => m === v)); },
  optKeys() { return this.OPT.flatMap(([, , l]) => l.map(f => f[0])); },
  // Our postback name for each macro the link sends (besides the click id).
  LINKKEY: { '{campaign_id}': 'campaign', '{adset_id}': 'adset', '{ad_id}': 'ad', '{ad_placement}': 'placement' },
  // One postback box per link parameter: sub_id1={ad_placement} → placement={sub_id1}.
  linkFields(rows) {
    const used = this.used(rows), seen = {};
    return used.filter(r => !this.CLICK.includes(r.val)).map(r => {
      const b = this.LINKKEY[r.val] || 'p'; seen[b] = (seen[b] || 0) + 1;
      return { k: b + (seen[b] > 1 ? seen[b] : ''), key: r.key.trim(), val: r.val, def: '{' + r.key.trim() + '}' };
    });
  },
  // Postback row: our parameter (locked) on the left, the network's macro on the right.
  prow(k, label, hint, ph, val, req) {
    return `<div class="lb-prow${req ? ' req' : ''}"><div class="lb-our" title="${esc(hint)}"><code>${esc(k)}</code><small>${label}</small></div><span class="lb-eq">=</span>`
      + `<input data-pb="${esc(k)}" placeholder="${esc(ph)}" value="${esc(val)}" spellcheck="false" autocomplete="off"></div>`;
  },
  lbHead() { return '<div class="lb-head lb-phead"><span>Our parameter</span><span></span><span>Network macro</span></div>'; },
  pbKeys(rows) { return [...this.REQ.map(f => f[0]), ...this.linkFields(rows).map(f => f.k), ...this.optKeys()]; },
  // Keep { } [ ] readable in the URL so the network / ad platform can replace them.
  enc: v => encodeURIComponent(v).replace(/%7B/g, '{').replace(/%7D/g, '}').replace(/%5B/g, '[').replace(/%5D/g, ']'),
  isSaved(o) { return Array.isArray(o.params) && o.params.length && o.postback && o.postback.clickid; },

  html() {
    const inp = ([k, l, ex, hint, must]) => this.prow(k, l + (must ? ' <em>*</em>' : ''), hint || '', k === 'status' ? '1' : ex, '', must);
    return `<div class="lb">
      <div class="lb-hero">
        <div class="ico"><svg class="i" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg></div>
        <h2>Link Builder</h2>
        <p>Build an offer's traffic link and its postback in four steps</p>
      </div>
      <div class="lb-tabs" id="lb-tabs"><button type="button" data-tab="build">${I.plus}Build Link</button><button type="button" data-tab="hist"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>History<span class="lb-tc" id="lb-tc"></span></button></div>
      <div id="lb-build" class="lb-pane">
      <div class="lb-steps" id="lb-steps"></div>
      <section class="oe-box" id="lb-s1">
        <header><span class="oe-n">1</span><div><b>Offer</b><small>Choose the offer to build its traffic link</small></div></header>
        <select id="lb-offer" class="ofsel" style="width:100%"></select>
        <div id="lb-offerinfo" style="margin-top:10px"></div>
      </section>
      <section class="oe-box" id="lb-s2">
        <header><span class="oe-n">2</span><div><b>Parameters</b><small>Left: the network's parameter name (click id, sub ids). Right: the macro that fills it.</small></div></header>
        <div class="lb-head"><span>Network parameter</span><span></span><span>Macro</span><span></span></div>
        <div id="lb-rows"></div>
        <div class="lb-add"><button type="button" class="tool-btn" id="lb-addrow">${I.plus}Add parameter</button><span class="grow"></span><span class="muted" id="lb-copyfrom" style="font-size:11.5px"></span></div>
      </section>
      <section class="oe-box" id="lb-s3">
        <header><span class="oe-n">3</span><div><b>Final URL</b><small>Ready to paste into the ad</small></div></header>
        <div id="lb-out" class="lb-url"></div>
      </section>
      <section class="oe-box lb-hide" id="lb-s4">
        <header><span class="oe-n">4</span><div><b>Postback</b><small>Give this URL to the network. Fill the network's own macros: required first, then whatever else the network offers.</small></div></header>
        <div class="lb-grp"><div class="lb-gh"><b>Main</b><small>Click ID is required; the other three are recommended</small></div>
          <div class="lb-pb">${this.lbHead()}${this.REQ.map(f => inp(f)).join('')}</div></div>
        <div class="lb-grp" id="lb-linkg"><div class="lb-gh"><b>From your link</b><small>Made from your link's parameters, filled with the matching network macro. Clear a box to skip it.</small></div>
          <div class="lb-pb" id="lb-linkf"></div></div>
        ${this.OPT.map(([g, sub, l]) => `<details class="lb-grp lb-opt"${g === 'From your link' ? ' open' : ''}><summary class="lb-gh"><b>${g} <span class="lb-cnt" data-cnt="${g}"></span></b><small>${sub} · optional</small></summary>
          <div class="lb-pb">${l.map(f => inp(f, false)).join('')}</div></details>`).join('')}
        <div id="lb-pbout" style="margin-top:14px"></div>
      </section>
      <div class="lb-save"><span class="idm-hint" id="lb-msg"></span><span class="grow"></span><label class="lb-all" id="lb-allw"><input type="checkbox" id="lb-all" checked><span id="lb-allt"></span></label><button class="tool-btn" id="lb-discard" style="display:none">Discard changes</button><button class="pbtn" id="lb-saveb">Save</button></div>
      </div>
      <div id="lb-histv" class="lb-pane">
      <section class="oe-box lb-hist">
        <header><span class="oe-n">${I.check || '✓'}</span><div><b>Saved setups</b><small>Offers whose link and postback are set up</small></div>
          <span class="grow"></span><input id="lb-hq" class="lb-hq" placeholder="Search offers…"></header>
        <div id="lb-hist"></div>
      </section>
      </div>
    </div>`;
  },
  async mount() {
    const get = u => fetch(u).then(r => r.ok ? r.json() : []).catch(() => []);
    const [o, n] = await Promise.all([get('offers-api.php'), get('networks-api.php?raw=1')]);
    this.offers = (o || []).filter(x => !x.deleted && x.enabled !== false); this.nets = (n || []).filter(x => !x.deleted);
    this.fillSelect();
    $('lb-offer').onchange = e => { if (this.dirty && !confirm('Changes on this offer are not saved. Leave them?')) { e.target.value = this.offerId; return; } this.pick(e.target.value); };
    $('lb-addrow').onclick = () => { this.rows.push({ key: '', val: this.rows.some(r => this.CLICK.includes(r.val)) ? '{campaign_id}' : '{fbclid}' }); this.touch(); this.drawRows(); const ins = $('lb-rows').querySelectorAll('input'); if (ins.length) ins[ins.length - 1].focus(); };
    $('lb-s4').oninput = e => { const k = e.target.dataset.pb; if (!k) return; this.pb[k] = e.target.value.trim(); this.touch(); this.pbOut(); };
    $('lb-saveb').onclick = () => this.save();
    $('lb-discard').onclick = () => { this.dirty = false; this.pick(this.offerId); };
    $('lb-hq').oninput = e => { this.hq = this.lc(e.target.value); this.hist(); };
    $('lb-tabs').onclick = e => { const b = e.target.closest('[data-tab]'); if (b) this.setTab(b.dataset.tab); };
    this.setTab(this.tab);
    document.querySelector('.lb').onclick = e => {
      const b = e.target.closest('[data-copy]');
      if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); return; }
      const a = e.target.closest('[data-hact]'); if (!a) return;
      if (a.dataset.hact === 'edit') this.edit(a.dataset.id); else this.remove(a.dataset.id);
    };
    if (this.offerId && this.find(this.offerId)) { $('lb-offer').value = this.offerId; this.pick(this.offerId); } else this.pick('');
    this.hist();
  },
  fillSelect() {
    const grp = k => this.offers.filter(x => (x.priority ? 'fav' : x.stage === 'ready' ? 'ready' : 'other') === k).sort((a, b) => a.name.localeCompare(b.name));
    const opt = x => `<option value="${esc(x.id)}">${esc(x.name)} · ${esc(x.network || 'no network')}${this.isSaved(x) ? ' ✓' : ''}</option>`;
    $('lb-offer').innerHTML = '<option value="">— choose an offer —</option>'
      + [['fav', '★ Favourites'], ['ready', 'Ready to Launch'], ['other', 'All other offers']].map(([k, l]) => { const g = grp(k); return g.length ? `<optgroup label="${l}">${g.map(opt).join('')}</optgroup>` : ''; }).join('');
    $('lb-offer').value = this.offerId;
  },
  setTab(t) {
    this.tab = t;
    document.querySelectorAll('#lb-tabs [data-tab]').forEach(b => b.classList.toggle('on', b.dataset.tab === t));
    $('lb-build').style.display = t === 'build' ? '' : 'none';
    $('lb-histv').style.display = t === 'hist' ? '' : 'none';
  },
  touch() { this.dirty = true; $('lb-msg').textContent = 'Changed, not saved.'; },
  // The setup as it stands now, to compare with what is saved (editing a saved link shows Update).
  snapOf() {
    const p = {}, b = {};
    this.used().forEach(r => { p[r.key.trim()] = r.val; });
    this.pbKeys().forEach(k => { if (this.pb[k]) b[k] = this.pb[k]; });
    return { p, b };
  },
  // What differs from the saved setup, in plain words.
  diff() {
    if (!this.saved) return [];
    const now = this.snapOf(), was = this.saved, out = [];
    const keys = o => Object.keys(o);
    keys(now.p).forEach(k => { if (!(k in was.p)) out.push('added ' + k); else if (was.p[k] !== now.p[k]) out.push(k + ' macro'); });
    keys(was.p).forEach(k => { if (!(k in now.p)) out.push('removed ' + k); });
    if (keys(now.p).join() !== keys(was.p).join() && !out.length) out.push('parameter order');
    [...new Set([...keys(now.b), ...keys(was.b)])].forEach(k => { if ((now.b[k] || '') !== (was.b[k] || '')) out.push('postback ' + k); });
    return out;
  },
  pick(id) {
    this.offerId = id; this.dirty = false; this.saved = null;
    const o = this.find(id);
    ['lb-s2', 'lb-s3'].forEach(s => $(s).classList.toggle('off', !o));
    if (!o) { $('lb-offerinfo').innerHTML = '<div class="oe-info muted">Choose an offer to start.</div>'; this.rows = []; this.pb = {}; $('lb-copyfrom').textContent = ''; this.fillPb(); this.drawRows(); $('lb-msg').textContent = ''; return; }
    const n = this.netOf(o);
    $('lb-offerinfo').innerHTML = `<div class="oe-info"><div class="oe-net"><i style="background:${esc((n && n.color) || '#94a3b8')}"></i><b>${esc(o.network || 'No network')}</b><span>· ${esc(o.account || '—')}</span>${n ? `<em class="st-${this.netState(n)}">${this.netState(n)}</em>` : ''}</div>
      <div class="oe-netgrid"><span>Offer ID</span><b class="mono">${esc(o.id)}</b><span>Domain</span><b>${esc(this.dom(o) === 'direct' ? 'Direct (no MoneyWise domain)' : this.dom(o))}</b><span>Destination</span><b class="mono" title="${esc(o.link || '')}">${esc(o.link || '—')}</b><span>Pre-lander</span><b>${o.prelander === 'live' ? 'Live' : o.prelander === 'needed' ? 'Pending' : 'None'}</b></div></div>`;
    // Saved setup first; else copy the last saved setup of an offer on the same network.
    const clean = list => (list || []).filter(r => r && r.key).map(r => ({ key: r.key, val: this.macroOk(r.val) ? r.val : '{fbclid}' }));
    let rows = clean(o.params), pb = o.postback || {}, msg = rows.length ? 'Saved setup loaded.' : '';
    $('lb-copyfrom').textContent = '';
    if (!rows.length) {
      const twin = this.offers.filter(x => x.id !== o.id && this.lc(x.network) && this.lc(x.network) === this.lc(o.network) && Array.isArray(x.params) && x.params.length)
        .sort((a, b) => (b.lbSavedAt || b.updatedAt || '').localeCompare(a.lbSavedAt || a.updatedAt || ''))[0];
      if (twin) { rows = clean(twin.params); if (!o.postback) pb = { ...(twin.postback || {}) }; $('lb-copyfrom').textContent = 'Copied from ' + twin.name + ' (same network)'; msg = 'Filled from another ' + (o.network || '') + ' offer. Check it, then save.'; }
    }
    this.rows = rows.length ? rows : [{ key: '', val: '{fbclid}' }];
    this.pb = {}; Object.keys(pb || {}).forEach(k => { if (pb[k] != null) this.pb[k] = String(pb[k]); });
    this.linkSig = null; this.pbFrom = {}; this.linkFields().forEach(f => { if (this.pb[f.k] !== undefined) this.pbFrom[f.k] = f.key; });
    $('lb-msg').textContent = msg || 'New: add the network\'s parameters.';
    this.fillPb(); this.drawRows();
    // A saved setup opens in edit mode: Update is offered once something changes.
    if (this.isSaved(o)) {
      this.saved = this.snapOf();
      $('lb-offerinfo').insertAdjacentHTML('beforeend', `<div class="lb-editing">✎ Editing the saved setup${o.lbSavedAt ? ' · saved ' + esc(DB.ny(o.lbSavedAt, { month: 'short', day: 'numeric' }) + ', ' + DB.ny(o.lbSavedAt, { hour: 'numeric', minute: '2-digit' })) + ' NY' : ''}. Change anything below, then press <b>Update</b>.</div>`);
      $('lb-msg').textContent = 'Saved setup loaded. No changes yet.';
    }
    this.steps();
  },
  fillPb() { document.querySelectorAll('#lb-s4 [data-pb]').forEach(i => { i.value = this.pb[i.dataset.pb] || ''; }); },
  drawRows() {
    const keys = this.rows.map(r => this.lc(r.key));
    $('lb-rows').innerHTML = this.rows.map((r, i) => `<div class="lb-row" data-i="${i}">
      <input data-f="key" placeholder="e.g. sub1, click_id" value="${esc(r.key)}" spellcheck="false" autocomplete="off"${r.key && keys.indexOf(this.lc(r.key)) !== i ? ' class="bad" title="Same parameter twice"' : ''}>
      <span class="lb-eq">=</span>
      <select data-f="val">${this.MACROS.map(([g, l]) => `<optgroup label="${g}">${l.map(([v, t]) => `<option value="${v}"${v === r.val ? ' selected' : ''}>${v}  ·  ${t}</option>`).join('')}</optgroup>`).join('')}</select>
      <button type="button" class="mini del" data-rm="${i}" title="Remove">✕</button></div>`).join('') || '<div class="muted" style="margin-bottom:8px">No parameters yet.</div>';
    $('lb-rows').oninput = $('lb-rows').onchange = e => {
      const row = e.target.closest('.lb-row'); if (!row || !e.target.dataset.f) return;
      this.rows[+row.dataset.i][e.target.dataset.f] = e.target.dataset.f === 'key' ? e.target.value.replace(/[\s&=?#]/g, '') : e.target.value;
      if (e.target.dataset.f === 'key' && e.target.value !== this.rows[+row.dataset.i].key) e.target.value = this.rows[+row.dataset.i].key;
      this.touch();
      if (e.type === 'change' && e.target.dataset.f === 'val') this.drawRows(); else this.out();
    };
    $('lb-rows').onclick = e => { const b = e.target.closest('[data-rm]'); if (b) { this.rows.splice(+b.dataset.rm, 1); this.touch(); this.drawRows(); } };
    this.out();
  },
  used(rows) { return (rows || this.rows).filter(r => r.key.trim()); },
  base(o) { const d = this.dom(o); return d === 'direct' ? (o.link || '') : 'https://' + d + offerPrefix(d) + o.id; },
  build(o, variant, rows) {
    const base = this.base(o);
    const parts = this.used(rows).map(r => this.enc(r.key.trim()) + '=' + r.val);
    if (variant === 'pre') parts.push('prelander=1'); else if (variant === 'direct') parts.push('prelander=0');
    const vv = (o.variations || []).find(x => x.key === this.lbVar); if (vv) parts.push('variant=' + vv.key);
    return base + (parts.length ? (base.includes('?') ? '&' : '?') + parts.join('&') : '');
  },
  links(o, rows) { return this.hasPre(o) ? [['With pre-lander', this.build(o, 'pre', rows)], ['Direct (no pre-lander)', this.build(o, 'direct', rows)]] : [[this.dom(o) === 'direct' ? 'Direct link' : 'Traffic link', this.build(o, '', rows)]]; },
  // Same URL, coloured: base grey, parameter names blue, macros amber.
  paint(url) {
    const q = url.indexOf('?'); if (q < 0) return `<span class="b">${esc(url)}</span>`;
    return `<span class="b">${esc(url.slice(0, q + 1))}</span>` + url.slice(q + 1).split('&').map(p => { const [k, ...v] = p.split('='); return `<span class="k">${esc(k)}</span>=<span class="${/^[{[]/.test(v.join('=')) ? 'm' : ''}">${esc(v.join('='))}</span>`; }).join('&amp;');
  },
  // The link is ready once an offer is chosen and a parameter carries the click id, with no clashing names.
  ready() {
    const o = this.find(this.offerId); if (!o) return false;
    const used = this.used();
    return used.some(r => this.CLICK.includes(r.val)) && used.length === new Set(used.map(r => this.lc(r.key))).size;
  },
  urlBox(label, url) { return `<div class="lb-urlbox"><div><span>${label}</span><button type="button" class="mini" data-copy="${esc(url)}">${I.copy}Copy</button></div><code>${this.paint(url)}</code></div>`; },
  out() {
    const o = this.find(this.offerId);
    if (!o) { $('lb-out').innerHTML = '<div class="muted">The link appears here.</div>'; this.pbOut(); return; }
    const used = this.used(), click = used.find(r => this.CLICK.includes(r.val));
    const srcs = [...new Set(used.map(r => this.SOURCE[r.val]).filter(Boolean))];
    const dup = used.length !== new Set(used.map(r => this.lc(r.key))).size;
    const warns = [];
    if (!used.length) warns.push('No parameters: the network will not get a click id.');
    else if (!click) warns.push('No parameter carries a click id ({clickid}, {fbclid}, {gclid} or {ttclid}). Conversions cannot be matched to clicks.');
    if (dup) warns.push('The same parameter name is used twice.');
    if (srcs.length > 1) warns.push('Click ids of different platforms (' + srcs.join(', ') + ') are mixed in one link.');
    if (this.dom(o) === 'direct') warns.push('Direct domain: no MoneyWise redirect, so no US check and no click tracking.');
    if (o.prelander === 'needed') warns.push('Pre-lander is pending, so only the direct link works for now.');
    const vs = o.variations || []; if (!vs.some(x => x.key === this.lbVar)) this.lbVar = vs.length ? vs[0].key : '';
    $('lb-out').innerHTML = (vs.length ? `<label class="lb-var">Variation<select id="lb-var">${vs.map(x => `<option value="${esc(x.key)}"${x.key === this.lbVar ? ' selected' : ''}>${esc(x.name)}</option>`).join('')}</select></label>` : '')
      + this.links(o).map(([k, v]) => this.urlBox(k, v)).join('')
      + `<div class="lb-info">
          <div><small>Domain</small><b>${esc(this.dom(o) === 'direct' ? 'Direct' : this.dom(o))}</b></div>
          <div><small>Network</small><b>${esc(o.network || '—')}</b></div>
          <div><small>Click ID goes in</small><b class="mono">${click ? esc(click.key) + ' = ' + esc(click.val) : '<span style="color:#b91c1c">not set</span>'}</b></div>
          <div><small>Traffic source</small><b>${srcs.join(', ') || (click ? 'Any (generic {clickid})' : '—')}</b></div>
        </div>`
      + (used.length ? `<table class="lb-tbl"><thead><tr><th>Parameter</th><th>Macro</th><th>Filled with</th></tr></thead><tbody>${used.map(r => `<tr><td class="mono">${esc(r.key)}</td><td class="mono">${esc(r.val)}</td><td>${esc(this.MACROS.flatMap(([, l]) => l).find(([m]) => m === r.val)?.[1] || '')}</td></tr>`).join('')}</tbody></table>` : '')
      + warns.map(w => `<div class="oe-warn">${esc(w)}</div>`).join('')
      + (this.ready() ? '' : '<div class="lb-next">The postback boxes open here once the link has a click id parameter.</div>');
    this.pbOut();
    if ($('lb-var')) $('lb-var').onchange = e => { this.lbVar = e.target.value; this.out(); };
  },
  // One URL per network: no offer id in it (the conversion's offer comes from our click), and the
  // domain it was first saved on, so every offer of the network shows the same URL.
  pbUrl(o, pb, rows) {
    const parts = [];
    this.REQ.forEach(([k, , ex, , must]) => { const v = pb[k] || (k === 'status' ? '1' : must ? ex.toUpperCase() : ''); if (v) parts.push(k + '=' + this.enc(v)); });
    this.pbKeys(rows).slice(this.REQ.length).forEach(k => { if (pb[k]) parts.push(k + '=' + this.enc(pb[k])); });
    return 'https://' + (pb.domain || this.pbDomain(o)) + '/postback.php?' + parts.join('&');
  },
  // Other offers of the same network and identity: a network-wide postback covers them too.
  siblings(o) { return this.offers.filter(x => x.id !== o.id && this.lc(x.network) && this.lc(x.network) === this.lc(o.network) && this.lc(x.account) === this.lc(o.account)); },
  missing() { return this.REQ.filter(f => f[4] && !this.pb[f[0]]).map(f => f[1]); },
  steps() {
    const o = this.find(this.offerId), click = o && this.used().some(r => this.CLICK.includes(r.val)), rd = this.ready();
    const done = [!!o, !!click, rd, rd && !this.missing().length];
    const now = done.indexOf(false);
    $('lb-steps').innerHTML = ['Offer', 'Parameters', 'Final URL', 'Postback'].map((l, i) => (i ? `<span class="ln${done[i - 1] ? ' done' : ''}"></span>` : '')
      + `<span class="st${done[i] ? ' done' : i === now ? ' now' : ''}"><i>${done[i] ? '✓' : i + 1}</i><span>${l}</span></span>`).join('');
    done.forEach((d, i) => $('lb-s' + (i + 1)).classList.toggle('done', d));
    // Saved setup: Update only when something changed; new setup: Save.
    const ch = this.saved ? this.diff() : null;
    $('lb-saveb').disabled = !done[3] || (ch && !ch.length);
    $('lb-saveb').textContent = this.saved ? (ch.length ? 'Update' : 'Saved ✓') : 'Save';
    $('lb-discard').style.display = ch && ch.length ? '' : 'none';
    if (ch && ch.length && done[3]) $('lb-msg').textContent = ch.length + ' change' + (ch.length === 1 ? '' : 's') + ': ' + ch.slice(0, 4).join(', ') + (ch.length > 4 ? ' +' + (ch.length - 4) : '');
  },
  pbOut() {
    const o = this.find(this.offerId), rd = this.ready();
    $('lb-s4').classList.toggle('lb-hide', !rd);
    this.steps();
    if (!rd) { $('lb-pbout').innerHTML = ''; if (o && this.dirty) $('lb-msg').textContent = 'Finish the link first.'; return; }
    const click = this.used().find(r => this.CLICK.includes(r.val)), lf = this.linkFields();
    // Boxes follow the link: new parameters get a box already filled with the network macro of the same name.
    if (this.pb.clickid === undefined) { this.pb.clickid = '{' + click.key + '}'; document.querySelector('#lb-s4 [data-pb="clickid"]').value = this.pb.clickid; }
    document.querySelector('#lb-s4 [data-pb="clickid"]').placeholder = '{' + click.key + '}';
    lf.forEach(f => { if (this.pb[f.k] === undefined || this.pbFrom[f.k] !== f.key) { if (this.pb[f.k] === undefined || this.pb[f.k] === '{' + (this.pbFrom[f.k] || '') + '}') this.pb[f.k] = f.def; this.pbFrom[f.k] = f.key; } });
    const sig = lf.map(f => f.k + ':' + f.key + ':' + f.val).join('|');
    if (sig !== this.linkSig) {
      this.linkSig = sig;
      $('lb-linkg').classList.toggle('lb-hide', !lf.length);
      $('lb-linkf').innerHTML = lf.map(f => this.prow(f.k, esc(f.key) + ' = ' + esc(f.val), 'Your link sends ' + f.key + '=' + f.val, f.def, this.pb[f.k] || '')).join('');
    }
    this.OPT.forEach(([g, , l]) => { const n = l.filter(f => this.pb[f[0]]).length; const el = document.querySelector(`[data-cnt="${g}"]`); if (el) el.textContent = n ? n + ' filled' : ''; });
    const miss = this.missing(), extra = this.pbKeys().slice(this.REQ.length).filter(k => this.pb[k]).length;
    $('lb-pbout').innerHTML = this.urlBox('Postback URL · ' + esc(this.pb.domain || this.pbDomain(o)) + (extra ? ' · ' + extra + ' extra' : ''), this.pbUrl(o, this.pb))
      + `<div class="oe-info" style="margin-top:8px;font-size:12px">Our click id goes to the network in <b class="mono">${esc(click.key)}</b>. For Click ID, use the network's macro that sends <b class="mono">${esc(click.key)}</b> back (often <span class="mono">{${esc(click.key)}}</span>).</div>`
      + (this.dom(o) === 'direct' ? '<div class="oe-warn">This offer has no domain of its own, so the postback uses moneywise2026.com.</div>' : '')
      + (!this.pb.txid ? '<div class="oe-info" style="margin-top:8px;font-size:12px">No transaction ID: each click counts as one conversion, and a later postback for the same click updates it.</div>' : '')
      + (!this.pb.status ? '<div class="oe-info" style="margin-top:8px;font-size:12px">No status macro: the postback sends <span class="mono">status=1</span>, so every conversion counts as approved.</div>' : '')
      + (miss.length ? `<div class="oe-warn">Required: ${miss.join(', ')}.</div>` : '<div class="lb-ok">Postback is complete. Save to keep it.</div>');
    if (this.dirty) {
      const ch = this.saved ? this.diff() : null;
      $('lb-msg').textContent = miss.length ? 'Fill the required postback boxes to save.'
        : ch ? (ch.length ? ch.length + ' change' + (ch.length === 1 ? '' : 's') + ': ' + ch.slice(0, 4).join(', ') + (ch.length > 4 ? ' +' + (ch.length - 4) : '') : 'No changes: same as the saved setup.')
        : 'Changed, not saved.';
    }
    const sib = this.siblings(o);
    $('lb-allw').style.display = sib.length ? '' : 'none';
    $('lb-allt').textContent = `Also on ${sib.length} other ${o.network} · ${o.account || 'no identity'} offer${sib.length === 1 ? '' : 's'}`;
    $('lb-allw').title = sib.map(x => x.name).join(', ');
  },
  async post(o, body) {
    const r = await fetch('offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ _action: 'update', id: o.id, ...body }) });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    Object.assign(o, body);
  },
  async save() {
    const o = this.find(this.offerId); if (!o || !this.ready() || this.missing().length) return;
    const params = this.used().map(r => ({ key: r.key.trim(), val: r.val }));
    const postback = {}; this.pbKeys().forEach(k => { if (this.pb[k]) postback[k] = this.pb[k]; });
    postback.domain = this.pb.domain || this.pbDomain(o);
    const when = new Date().toISOString();
    // Same network + identity: they get this postback; ones without a link mapping also get these parameters.
    const sib = $('lb-all').checked ? this.siblings(o) : [];
    $('lb-saveb').disabled = true;
    try {
      await this.post(o, { params, postback, lbSavedAt: when });
      let done = 0;
      for (const x of sib) {
        await this.post(x, { postback: { ...postback }, lbSavedAt: when, ...(Array.isArray(x.params) && x.params.length ? {} : { params: params.map(r => ({ ...r })) }) });
        done++;
      }
      const wasSaved = !!this.saved;
      this.dirty = false; this.saved = this.snapOf(); this.fillSelect(); this.hist(o.id);
      $('lb-msg').innerHTML = `✓ ${wasSaved ? 'Updated' : 'Saved'}${done ? ' on ' + (done + 1) + ' offers' : ''}. <a href="#" onclick="LB.setTab('hist');return false">See them in History</a>`;
    } catch (e) { $('lb-msg').textContent = 'Save failed: ' + e.message; }
    this.steps();
  },
  edit(id) {
    if (id !== this.offerId && this.dirty && !confirm('Changes on this offer are not saved. Leave them?')) return;
    this.setTab('build'); $('lb-offer').value = id; this.pick(id);
    $('lb-s1').scrollIntoView({ behavior: 'smooth', block: 'start' });
  },
  async remove(id) {
    const o = this.find(id); if (!o || !confirm('Remove the saved link and postback of "' + o.name + '"?')) return;
    try {
      await this.post(o, { params: [], postback: null, lbSavedAt: '' });
      this.fillSelect(); this.hist();
      if (id === this.offerId) this.pick(id);
    } catch (e) { alert('Failed: ' + e.message); }
  },
  hist(flash) {
    const ago = t => { if (!t) return '—'; const d = new Date(t); return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) + ', ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); };
    const all = this.offers.filter(o => this.isSaved(o)).sort((a, b) => (b.lbSavedAt || b.updatedAt || '').localeCompare(a.lbSavedAt || a.updatedAt || ''));
    const list = all.filter(o => !this.hq || [o.name, o.id, o.network, o.account].some(v => this.lc(v).includes(this.hq)));
    $('lb-hist').innerHTML = (list.map(o => {
      const n = this.netOf(o), extra = this.pbKeys(o.params).slice(this.REQ.length).filter(k => o.postback[k]).length;
      return `<div class="lb-hi${o.id === flash ? ' flash' : ''}">
        <div class="lb-hi-top">
          <i style="background:${esc((n && n.color) || o.color || '#94a3b8')}"></i>
          <div class="grow"><b>${esc(o.name)}</b><small>${esc(o.network || 'No network')} · ${esc(this.dom(o) === 'direct' ? 'Direct' : this.dom(o))} · saved ${esc(ago(o.lbSavedAt || o.updatedAt))}</small></div>
          <span class="status st-approved">Link set up</span>
          <button class="mini" data-hact="edit" data-id="${esc(o.id)}">Edit</button>
          <button class="mini del" data-hact="rm" data-id="${esc(o.id)}" title="Remove setup">✕</button>
        </div>
        <div class="lb-hi-tags">${o.params.map(r => `<span class="mono">${esc(r.key)}=${esc(r.val)}</span>`).join('')}<span class="pb">Postback: ${this.REQ.filter(f => o.postback[f[0]]).length + extra} fields</span></div>
        ${this.links(o, o.params).map(([k, v]) => this.urlBox(k, v)).join('')}
        ${this.urlBox('Postback URL', this.pbUrl(o, o.postback, o.params))}
      </div>`;
    }).join('')) || `<div class="muted" style="text-align:center;padding:18px 0">${all.length ? 'No saved setup matches the search.' : 'No offer is set up yet. Saved setups appear here.'}</div>`;
    const c = document.querySelector('.lb-hist header small'); if (c) c.textContent = all.length + ' offer' + (all.length === 1 ? '' : 's') + ' with link and postback set up';
    $('lb-tc').textContent = all.length || '';
  },
};

function show(route) {
  const key = VIEWS[route] ? route : 'dashboard';
  const v = VIEWS[key];
  $('page-title').innerHTML = esc(v.title) + (v.live ? '' : ' <span class="proj">Projection</span>');
  $('crumbs').textContent = 'TopNotchAds / ' + v.group + ' / ' + v.title;
  $('view').innerHTML = v.render();
  if (v.mount) v.mount();
  document.querySelectorAll('.side .nav-item').forEach(a => a.classList.toggle('on', a.dataset.route === key));
  document.title = 'TopNotchAds — ' + v.title;
  document.body.dataset.route = key;
  document.body.classList.remove('side-open');
}
window.addEventListener('hashchange', () => show(location.hash.slice(1)));

function toggleSide() {
  if (window.innerWidth <= 1000) document.body.classList.toggle('side-open');
  else document.body.classList.toggle('side-closed');
}
function toggleDark() {
  document.body.classList.toggle('dark');
  try { localStorage.setItem('mw-crm-dark', document.body.classList.contains('dark') ? '1' : ''); } catch (_) {}
}
try { if (localStorage.getItem('mw-crm-dark')) document.body.classList.add('dark'); } catch (_) {}
TB.init();
APP.init();
show(location.hash.slice(1));
NT.init();
</script>
</body>
</html>
