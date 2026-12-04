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
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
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

  .nav-item.on { background: var(--side-active); color: #fff; box-shadow: inset 2px 0 0 var(--blue); }
  .proj { font-size: 10px; font-weight: 600; color: var(--blue); background: var(--blue-soft); border-radius: 999px; padding: 2px 8px; vertical-align: 3px; margin-left: 6px; letter-spacing: .03em; }
  .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 14px; }
  .kpi { background: var(--card); border: 1px solid var(--line); border-radius: 10px; padding: 10px 14px; }
  .kpi span { display: block; font-size: 11px; color: var(--muted); }
  .kpi b { font-size: 19px; font-weight: 600; }
  .kpi b.ok { color: #16a34a; } .kpi b.warn { color: #d97706; } .kpi b.bad { color: var(--red); } .kpi b.info { color: var(--blue); }
  .tools .grow { flex: 1; }
  .pbtn { display: inline-flex; align-items: center; gap: 6px; border: none; background: var(--blue); color: #fff; border-radius: 6px; padding: 0 12px; height: 30px; font: 600 12px Inter, sans-serif; cursor: pointer; }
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

  /* ---- Dashboard ---- */
  body[data-route="dashboard"] #page-title, body[data-route="dashboard"] #crumbs { display: none; }
  .db { display: flex; flex-direction: column; gap: 16px; max-width: 1280px; margin: 6px auto 0; transition: opacity .2s; }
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
  .db-cbo { display: flex; flex-direction: column; gap: 10px; max-height: 318px; overflow: auto; padding-right: 4px; }
  .db-cbr { display: flex; align-items: center; gap: 10px; }
  .db-cbr .g { flex: 1; min-width: 0; }
  .db-cbr .t { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; margin-bottom: 4px; }
  .db-cbr .t > b { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .db-cbr .t span { white-space: nowrap; font-variant-numeric: tabular-nums; } .db-cbr .t em { font-style: normal; color: var(--muted); font-size: 11px; margin-left: 6px; }
  .db-cbr i { display: block; height: 6px; background: var(--bg); border-radius: 999px; overflow: hidden; }
  .db-cbr u { display: block; height: 100%; background: var(--blue); border-radius: 999px; }
  .db-cbr small { display: block; font-size: 10.5px; color: var(--muted); margin-top: 2px; }
  .db-cbt { display: flex; align-items: baseline; gap: 8px; border-top: 1px solid var(--line); margin-top: 12px; padding-top: 10px; font-size: 13px; flex-wrap: wrap; }
  .db-cbt span { font-weight: 600; } .db-cbt b { margin-left: auto; font-size: 16px; font-variant-numeric: tabular-nums; } .db-cbt small { width: 100%; text-align: right; font-size: 11px; color: var(--muted); }
  .db-filter { align-self: flex-start; display: flex; gap: 3px; padding: 4px; background: var(--card); border: 1px solid var(--line); border-radius: 12px; flex-wrap: wrap; }
  .db-filter button { height: 32px; padding: 0 13px; border: 0; border-radius: 9px; background: transparent; color: var(--muted); font: 600 12.5px Inter, sans-serif; cursor: pointer; }
  .db-filter button:hover { color: var(--text); }
  .db-filter button.on { background: var(--blue); color: #fff; box-shadow: 0 4px 12px rgba(59,130,246,.28); }
  .db-kpis { display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; }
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
  .db-row.r21 { grid-template-columns: 2fr 1fr; } .db-row.r32 { grid-template-columns: 3fr 2fr; }
  .db-card { background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 16px 18px; min-width: 0; }
  .db-card > header { display: flex; align-items: baseline; gap: 8px; margin-bottom: 12px; }
  .db-card > header b { font-size: 14px; } .db-card > header small { color: var(--muted); font-size: 11.5px; }
  .db-card > header a { margin-left: auto; font-size: 12px; color: var(--blue); text-decoration: none; font-weight: 600; }
  .db-scroll { max-height: 384px; overflow: auto; }
  #db-chart { position: relative; display: flex; flex-direction: column; gap: 18px; }
  .db-chh { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
  .db-chh b { font-size: 12.5px; } .db-chh span { font-size: 11.5px; color: var(--muted); }
  .db-plot { position: relative; height: 120px; border-bottom: 1px solid var(--line); background: linear-gradient(var(--line) 1px, transparent 1px) 0 0 / 100% 50%; }
  .db-ymax { position: absolute; top: -2px; left: 0; font-size: 10px; color: var(--muted); background: var(--card); padding-right: 4px; z-index: 1; }
  .db-col { position: absolute; bottom: 0; top: 0; display: flex; align-items: flex-end; justify-content: center; padding: 0 1px; cursor: default; }
  .db-col i { display: block; width: 100%; max-width: 26px; min-height: 0; border-radius: 4px 4px 0 0; transition: opacity .15s; }
  .db-col:hover i { opacity: .75; } .db-col:hover { background: color-mix(in srgb, var(--blue) 6%, transparent); }
  .db-xax { position: relative; height: 18px; }
  .db-xax span { position: absolute; top: 4px; transform: translateX(-50%); font-size: 10px; color: var(--muted); white-space: nowrap; }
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
  .db-fv { border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; display: flex; flex-direction: column; gap: 10px; }
  .db-fvh { display: flex; align-items: center; gap: 10px; } .db-fvh .db-img { width: 38px; height: 38px; }
  .db-fvh b { display: block; font-size: 13px; } .db-fvh small { font-size: 11px; color: var(--muted); }
  .db-fvn { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
  .db-fvn > div { background: var(--bg); border-radius: 10px; padding: 7px 9px; }
  .db-fvn small { display: block; font-size: 10px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
  .db-fvn b { font-size: 17px; font-variant-numeric: tabular-nums; } .db-fvn span { font-size: 11px; color: var(--muted); margin-left: 3px; }
  .db-cap > div { display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 4px; } .db-cap span { color: var(--muted); }
  .db-cap i { display: block; height: 6px; border-radius: 999px; background: var(--bg); overflow: hidden; }
  .db-cap em { display: block; height: 100%; border-radius: 999px; background: var(--blue); }
  .db-cap em.near { background: var(--amber); } .db-cap em.full { background: var(--red); }
  .db-fvf { font-size: 11px; color: var(--muted); }
  @media (max-width: 1200px) { .db-kpis { grid-template-columns: repeat(3, 1fr); } }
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
  .ck-dev { display: flex; align-items: center; gap: 7px; } .ck-dev svg { width: 15px; height: 15px; color: var(--muted); flex: none; }
  .ck-dev small, .ck-sm { display: block; font-size: 11px; color: var(--muted); }
  .ck-drawer { width: 480px; }
  .ck-dh { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-bottom: 10px; }
  .ck-dh b { font-size: 15px; } .ck-dh small { display: block; font-size: 11.5px; color: var(--muted); }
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
  .db-top .pbtn { height: 38px; padding: 0 16px; border-radius: 11px; display: inline-flex; align-items: center; gap: 6px; }
  .db-top .pbtn svg { width: 15px; height: 15px; }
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
  .lb-save { display: flex; align-items: center; gap: 10px; position: sticky; bottom: 16px; background: color-mix(in srgb, var(--card) 92%, transparent); backdrop-filter: blur(8px); border: 1px solid var(--line); border-radius: 16px; padding: 10px 12px 10px 18px; box-shadow: 0 10px 30px rgba(15,23,42,.12); }
  .lb-save .pbtn { height: 38px; padding: 0 20px; border-radius: 11px; }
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
</style>
</head>
<body>

<aside class="side">
  <div class="brand"><div class="brand-logo">M</div><div class="brand-name">MoneyWise</div></div>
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

    <div class="side-head">ACCOUNTS</div>
    <a class="nav-item" href="#fb-pages" data-route="fb-pages"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M15 8h-2a2 2 0 0 0-2 2v11"/><line x1="9" y1="13" x2="15" y2="13"/></svg>FB Pages / Ad Accounts</a>

    <div class="side-head">TOOLS</div>
    <a class="nav-item" href="#settings" data-route="settings"><svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>Settings</a>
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
    <button class="icon-btn" title="Search" onclick="const x=document.querySelector('#view input');if(x)x.focus()"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg></button>
    <span class="kbd">⌘K</span>
    <div class="grow"></div>
    <button class="icon-btn" onclick="toggleDark()" title="Dark mode"><svg class="i" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></button>
    <button class="icon-btn" title="Theme"><svg class="i" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.6 0-1.1-.9-1.4-.9-2.4 0-1 .8-1.5 1.8-1.5H17a4 4 0 0 0 4-4c0-4.7-4-8.5-9-8.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="14.5" cy="7" r="1"/></svg></button>
    <div class="nt-wrap"><button class="icon-btn" id="nt-btn" title="Notifications" onclick="NT.toggle(event)"><svg class="i" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4z"/><path d="M10 21h4"/></svg><span class="badge-dot" id="nt-badge" style="display:none"></span></button>
      <div class="nt-panel" id="nt-panel"><div class="nt-head"><b>Notifications</b><span id="nt-count"></span></div><div class="nt-list" id="nt-list"><div class="db-empty">Loading…</div></div></div></div>
    <div class="avatar" style="background:var(--blue)">SA</div>
  </div>

  <div class="content">
    <div class="page-title" id="page-title">Dashboard</div>
    <div class="crumbs" id="crumbs">MoneyWise / Overview / Dashboard</div>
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

<div class="mback" id="of-modal" onclick="if(event.target===this) OF.close()">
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
            <label class="full">Destination link *<input id="ofm-link" class="mono-in" placeholder="https://… the network's tracking link" oninput="OF.preview()"><small>Leave out network macros like {click_id}; our traffic link adds them.</small></label>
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
    <div class="oe-foot"><span class="oe-sub" id="ofm-meta"></span><span class="grow"></span><button class="tool-btn solid" onclick="OF.close()">Cancel</button><button class="pbtn" onclick="OF.save()">Save Offer</button></div>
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

  settings: { group: 'Tools', title: 'Settings', live: true, render: () => ST.html(), mount: () => ST.mount() },
};


// ---------- Networks (live: networks-api.php, same data as the old Networks page) ----------
const NW = {
  list: [], loaded: false, q: '', state: '', ident: '', editingId: null, clone: false,
  TERMS: ['Weekly Net-0', 'Weekly Net-1', 'Weekly Net-2', 'Weekly Net-3', 'Weekly Net-4', 'Weekly Net-5', 'Weekly Net-6', 'Monthly Net-7', 'Monthly Net-15', 'Monthly Net-30'],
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
    const sum = st => cs.filter(c => c.status === st).reduce((s, c) => s + (c.payout || 0), 0);
    return { clicks, sales: cs.length, approved: sum('approved'), pending: sum('pending') + sum('hold') };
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
        ${(p.phone || p.telegram) ? `<div class="idph">${p.phone ? `<span class="cp" data-copy="${esc(p.phone)}" title="Copy number">${esc(p.phone)}</span>` : ''}${p.telegram ? `<span class="cp tg" data-copy="@${esc(p.telegram.replace(/^@/, ''))}" title="Copy Telegram username">@${esc(p.telegram.replace(/^@/, ''))}</span>` : ''}</div>` : ''}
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
  showPanel(name) {
    const p = this.find(name); if (!p) return;
    this.open_ = p.name;
    const nets = this.netsOf(p.name), offers = this.offersOf(p.name);
    const per = k => { const x = this.perf(p.name, k); return `<div class="pcell"><span>${{ week: 'This week', month: 'This month', all: 'All time' }[k]}</span><b>${x.sales} sales</b><small>${x.clicks} clicks · ${this.money(x.approved)} approved · ${this.money(x.pending)} pending</small></div>`; };
    const pillSt = st => `<span class="status st-${st === 'active' ? 'approved' : st === 'pending' ? 'pending' : 'rejected'}">${st}</span>`;
    const tg = (p.telegram || '').replace(/^@/, '');
    $('id-panel').innerHTML = `
      <div class="dhead">${this.avatar(p, 52)}<div class="idname"><b style="font-size:16px">${esc(p.name)}</b><span class="muted">${esc((p.status || 'active'))}</span></div>
        <button class="mini" onclick="ID.edit(ID.find(${esc(JSON.stringify(p.name))}))">Edit</button><button class="icon-btn" onclick="ID.closePanel()">✕</button></div>
      <div class="dsec"><h4>Profile</h4>
        ${this.emailsOf(p).map(e => `<div class="drow"><span class="muted">Email</span><span>${esc(e)} <button class="mini" data-copy="${esc(e)}">${I.copy}</button></span></div>`).join('') || '<div class="drow"><span class="muted">Email</span><span class="muted">—</span></div>'}
        <div class="drow"><span class="muted">Telegram</span><span>${tg ? `<a href="https://t.me/${esc(tg)}" target="_blank">@${esc(tg)}</a> <button class="mini" data-copy="@${esc(tg)}">${I.copy}</button>` : '<span class="muted">—</span>'}</span></div>
        <div class="drow"><span class="muted">Phone</span><span>${p.phone ? esc(p.phone) + (p.phoneProvider ? ` <span class="tag">${esc(p.phoneProvider)}</span>` : '') + ` <button class="mini" data-copy="${esc(p.phone)}">${I.copy}</button>` : '<span class="muted">—</span>'}</span></div>
        <div class="drow"><span class="muted">Media buyer ID</span><span class="mono">${p.mediaBuyerId ? esc(p.mediaBuyerId) + ` <button class="mini" data-copy="${esc(p.mediaBuyerId)}">${I.copy}</button>` : '—'}</span></div>
      </div>
      ${(() => { const row = n => `<div class="drow"><span><span class="ndot" style="background:${esc(n.color || '#94a3b8')}"></span>${esc(n.name)}</span><span>${esc(n.paymentTerms || '')} ${pillSt(this.netState(n))}</span></div>`;
        return [['active', 'Active'], ['pending', 'Pending'], ['paused', 'Paused']].map(([st, label]) => { const l = nets.filter(n => this.netState(n) === st);
          return `<div class="dsec"><h4>Networks · ${label} (${l.length})</h4>${l.map(row).join('') || '<div class="muted">None</div>'}</div>`; }).join(''); })()}
      <div class="dsec"><h4>Offers (${offers.length})</h4>${offers.map(o => {
          const dom = o.domain || 'moneywise2026.com', link = dom === 'direct' ? (o.link || '') : 'https://' + dom + (dom === 'moneywise2026.com' ? '/' : '/offerid=') + o.id;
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
    return same.find(n => this.lc(n.identity) === this.lc(o.account)) || (same.length === 1 ? same[0] : null);
  },
  path(o) { const d = o.domain || 'moneywise2026.com'; return d === 'direct' ? (o.link || '') : d + (d === 'moneywise2026.com' ? '/' : '/offerid=') + o.id; },
  link(o, v) { if ((o.domain || '') === 'direct') return o.link || ''; return 'https://' + this.path(o) + (v === 'pre' ? '?prelander=1' : v === 'direct' ? '?prelander=0' : ''); },

  async api(body) {
    const r = await fetch('offers-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || ('HTTP ' + r.status));
    return j;
  },
  async load() {
    const [o, n] = await Promise.all([fetch('offers-api.php').then(r => r.json()).catch(() => []), fetch('networks-api.php?raw=1').then(r => r.json()).catch(() => [])]);
    this.list = (o || []).filter(x => !x.deleted); this.nets = (n || []).filter(x => !x.deleted);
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
      ({ toggle: () => this.toggle(id), star: () => this.star(id), edit: () => this.open(o, false), clone: () => this.open(o, true), del: () => this.del(id),
         copy: () => this.copy(this.link(o, b.dataset.v), b), dest: () => this.copy(o.link || '', b) })[b.dataset.act]();
    };
    sec.onchange = e => { const t = e.target; if (t.dataset.stage) this.setStage(t.dataset.stage, t.value); };
    this.load();
  },
  fillFilters() {
    const live = this.nets.filter(n => this.netState(n) !== 'paused');
    const names = [...new Set(live.map(n => n.name))].sort((a, b) => a.localeCompare(b));
    const ids = [...new Set(live.map(n => (n.identity || '').trim()).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    $('of-net').innerHTML = '<option value="">All networks</option>' + names.map(n => `<option${n === this.net ? ' selected' : ''}>${esc(n)}</option>`).join('');
    $('of-ident').innerHTML = '<option value="">All identities</option>' + ids.map(n => `<option${n === this.ident ? ' selected' : ''}>${esc(n)}</option>`).join('');
  },
  find(id) { return this.list.find(o => o.id === id); },
  copy(text, btn) { navigator.clipboard.writeText(text).catch(() => {}); if (btn) { btn.classList.add('ok'); setTimeout(() => btn.classList.remove('ok'), 900); } },

  // Offers whose network is Paused are never shown; offers with no matching network still are.
  visible() {
    const q = this.lc(this.q);
    return this.list.filter(o => {
      const n = this.netOf(o);
      if (n && this.netState(n) === 'paused') return false;
      if (!this.showOff && o.enabled === false) return false;
      if (this.net && this.lc(o.network) !== this.lc(this.net)) return false;
      if (this.ident && this.lc(o.account) !== this.lc(this.ident)) return false;
      if (this.dom && (o.domain || 'moneywise2026.com') !== this.dom) return false;
      return !q || [o.name, o.id, o.link, o.network, o.account].some(v => this.lc(v).includes(q));
    });
  },
  draw() {
    if (!$('of-sections')) return;
    const all = this.visible(), next = this.monday(1);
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
      + sec('ready', 'Ready to Launch', 'Next week (' + this.fmtWeek(next) + ') or the week after', ready)
      + sec('active', 'Active', 'All other offers of Active and Pending networks', rest);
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
          <span class="grow"></span>
          <button class="ofc2-btn" data-act="edit" data-id="${id}">${icPen}Edit</button>
          <button class="ofc2-btn ic" data-act="clone" data-id="${id}" title="Clone">${I.copy}</button>
          <button class="ofc2-btn ic del" data-act="del" data-id="${id}" title="Delete">✕</button>
        </div>
        ${meta ? `<div class="ofc2-meta">${icBars}${meta}</div>` : ''}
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

  // ---- add / edit / clone ----
  open(o, clone) {
    this.editingId = o && !clone ? o.id : null;
    $('ofm-title').textContent = clone ? 'Clone Offer' : o ? 'Edit Offer' : 'Add Offer';
    const usable = this.nets.filter(n => this.netState(n) !== 'paused' || (o && n === this.netOf(o)));
    const cur = o ? this.netOf(o) : null;
    $('ofm-net').innerHTML = '<option value="">— select network —</option>' + usable.sort((a, b) => (a.name + a.identity).localeCompare(b.name + b.identity))
      .map(n => `<option value="${esc(n.id)}"${cur === n ? ' selected' : ''}>${esc(n.name)} · ${esc(n.identity || '—')}${this.netState(n) === 'pending' ? ' (pending)' : ''}</option>`).join('');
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
    $('of-modal').classList.add('open');
    (clone ? $('ofm-id') : $('ofm-name')).focus();
  },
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
  unusedId(base) { const t = new Set(this.list.map(o => o.id)); let i = 2; while (t.has(base + '_' + i)) i++; return base + '_' + i; },
  async save() {
    const name = $('ofm-name').value.trim(), link = $('ofm-link').value.trim();
    const id = this.editingId || $('ofm-id').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
    if (!name) { alert('Offer name required'); return; }
    if (!id) { alert('Unique ID required'); return; }
    if (!link) { alert('Destination link required'); return; }
    const n = this.nets.find(x => x.id === $('ofm-net').value);
    const num = v => v === '' ? null : Number(v);
    const st = $('ofm-stage').value;
    const body = {
      _action: this.editingId ? 'update' : 'create', id, name, link, domain: $('ofm-domain').value,
      network: n ? n.name : '', account: n ? n.identity || '' : '', accountEmail: n ? n.email || '' : '',
      payout: $('ofm-payout').value.trim(), conversionRate: $('ofm-cr').value.trim(),
      dailyCap: num($('ofm-daily').value), cap: num($('ofm-weekly').value), weeklyThreshold: num($('ofm-th').value), weeklyThresholdType: $('ofm-thtype').value,
      prelander: $('ofm-pl').value, ...this.stageFields(st),
    };
    if (body.priority && n && this.netState(n) !== 'active') { alert('A Favourite needs an Active network. Choose Ready to Launch for a pending network.'); return; }
    try { await this.api(body); this.close(); await this.load(); } catch (e) { alert('Save failed: ' + e.message); }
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
    try { const r = await fetch('dashboard-api.php?range=today'); if (r.ok) this.set((await r.json()).alerts || []); } catch (e) {}
  },
  set(list) {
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
  hover(box) {
    const tipEl = document.createElement('div'); tipEl.className = 'db-tip'; box.appendChild(tipEl); box.style.position = 'relative';
    box.onmousemove = e => { const c = e.target.closest('.db-col'); if (!c) { tipEl.style.display = 'none'; return; } tipEl.textContent = c.dataset.tip; tipEl.style.display = 'block'; const r = box.getBoundingClientRect(); tipEl.style.left = Math.max(0, Math.min(e.clientX - r.left + 12, r.width - tipEl.offsetWidth)) + 'px'; tipEl.style.top = (e.clientY - r.top + 14) + 'px'; };
    box.onmouseleave = () => { tipEl.style.display = 'none'; };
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
      <div class="db-filter" id="db-filter">${this.RANGES.map(([k, l]) => `<button type="button" data-r="${k}">${l}</button>`).join('')}</div>
      <div class="db-kpis" id="db-kpis"></div>
      <div class="db-row r21">
        <section class="db-card"><header><b>Activity</b><small id="db-chsub"></small></header><div id="db-chart"></div></section>
        <section class="db-card"><header><b>Clicks by offer</b><small>Valid US clicks in the range</small></header><div id="db-cbo"></div></section>
      </div>
      <div class="db-row r32">
        <section class="db-card"><header><b>Top offers</b><small>Top 6 by revenue in the range</small></header><div id="db-top" class="db-tblwrap"></div></section>
        <section class="db-card"><header><b>Latest conversions</b><a href="#conversions">All →</a></header><div id="db-conv"></div></section>
      </div>
      <section class="db-card"><header><b>★ Favourites</b><small>Today and this week (Mon–Sun, NY) against caps</small><a href="#offers">Offers →</a></header><div id="db-fav" class="db-favs"></div></section>
      <section class="db-card"><header><b>Recent clicks</b><small>Latest 10 in the range</small><a href="#clicks" onclick="CK.range=DB.range">All clicks →</a></header><div id="db-clicks" class="db-tblwrap"><div class="db-empty">Loading…</div></div></section>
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
    this.load();
  },
  async load() {
    document.querySelectorAll('#db-filter [data-r]').forEach(b => b.classList.toggle('on', b.dataset.r === this.range));
    document.querySelector('.db').classList.add('loading');
    const my = ++this.seq;
    try {
      const r = await fetch('dashboard-api.php?range=' + this.range);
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
      ['Clicks (valid US)', this.num(t.valid), delta(t.valid, p.valid), t.blocked ? `<span title="${esc(blocked)}">${this.num(t.blocked)} blocked</span>` : 'none blocked'],
      ['Conversions', this.num(t.conv), delta(t.conv, p.conv), `${t.approved} approved · ${t.pending} pending${t.declined ? ' · ' + t.declined + ' declined' : ''}`],
      ['Approved', this.money(t.approvedUsd), delta(t.approvedUsd, p.approvedUsd), 'before: ' + this.money(p.approvedUsd)],
      ['Pending', this.money(t.pendingUsd), delta(t.pendingUsd, p.pendingUsd), 'waiting for approval'],
      ['Conversion rate', t.cr + '%', delta(t.cr, p.cr), 'conversions ÷ valid clicks'],
      ['EPC', this.money(t.epc), delta(t.epc, p.epc), 'approved $ per valid click'],
    ];
    $('db-kpis').innerHTML = tiles.map(([l, v, dl, s]) => `<div class="db-kpi"><small>${l}</small><b>${v}</b><div>${dl}<span>${s}</span></div></div>`).join('')
      + `<div class="db-vs">${d.convFrom && new Date(d.convFrom) > new Date(new Date(d.from).getTime() - 30 * 86400000) ? `Conversions count from ${esc(this.ny(d.convFrom, { weekday: 'short', month: 'short', day: 'numeric' }))}, 12:00 AM NY${new Date(d.convFrom) > new Date(d.now) ? ' (not started yet)' : ''}. ` : ''}Change is against the ${esc(this.PREV[d.range])}.</div>`;
    this.chart(); NT.set(d.alerts || []); this.byOffer(); this.top(); this.conv(); this.favs();
  },
  // Two small charts on the same time axis (clicks, conversions): one scale each, never a dual axis.
  chart() {
    const d = this.data, s = d.series;
    const lab = k => this.slot(k, d.byDay);
    const tip = x => this.slot(x.key, d.byDay, true);
    const one = (key, title, color, fmt) => {
      const max = Math.max(1, ...s.map(x => x[key])), W = 100 / s.length, total = s.reduce((a, x) => a + x[key], 0);
      const every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
      return `<div class="db-ch"><div class="db-chh"><b>${title}</b><span>${fmt(total)} total · peak ${fmt(Math.max(...s.map(x => x[key])))}</span></div>
        <div class="db-plot"><span class="db-ymax">${fmt(max)}</span>
        ${s.map((x, i) => `<div class="db-col" style="left:${i * W}%;width:${W}%" data-tip="${esc(tip(x))}: ${this.num(x.valid)} clicks · ${this.num(x.conv)} conv · ${this.money(x.approvedUsd)} approved"><i style="height:${x[key] / max * 100}%;background:${color}"></i></div>`).join('')}
        </div><div class="db-xax">${s.map((x, i) => `<span style="left:${(i + .5) * W}%">${i % every === 0 ? lab(x.key) : ''}</span>`).join('')}</div></div>`;
    };
    $('db-chsub').textContent = d.byDay ? 'Per day' : 'Per hour';
    $('db-chart').innerHTML = one('valid', 'Valid clicks', 'var(--blue)', v => this.num(v)) + one('conv', 'Conversions', 'var(--teal)', v => this.num(v));
    const tipEl = document.createElement('div'); tipEl.className = 'db-tip'; $('db-chart').appendChild(tipEl);
    $('db-chart').onmousemove = e => { const c = e.target.closest('.db-col'); if (!c) { tipEl.style.display = 'none'; return; } tipEl.textContent = c.dataset.tip; tipEl.style.display = 'block'; const r = $('db-chart').getBoundingClientRect(); tipEl.style.left = Math.min(e.clientX - r.left + 12, r.width - tipEl.offsetWidth) + 'px'; tipEl.style.top = (e.clientY - r.top + 14) + 'px'; };
    $('db-chart').onmouseleave = () => { tipEl.style.display = 'none'; };
  },
  // Every offer that got a click; the valid clicks add up to the Clicks tile.
  byOffer() {
    const l = this.data.clicksByOffer || [], t = this.data.totals, max = Math.max(1, ...l.map(o => o.valid));
    const sum = l.reduce((a, o) => a + o.valid, 0), blocked = l.reduce((a, o) => a + o.blocked, 0);
    $('db-cbo').innerHTML = l.length ? `<div class="db-cbo">${l.map(o => `<div class="db-cbr" title="${esc(o.name)}: ${o.valid} valid${o.blocked ? ', ' + o.blocked + ' blocked' : ''}${o.conv ? ', ' + o.conv + ' conversions' : ''}">
        ${this.dot(o)}<div class="g"><div class="t"><b>${esc(o.name)}</b><span><b>${this.num(o.valid)}</b><em>${t.valid ? Math.round(o.valid / t.valid * 100) : 0}%</em></span></div>
        <i><u style="width:${o.valid / max * 100}%"></u></i>${o.blocked ? `<small>+${this.num(o.blocked)} blocked</small>` : ''}</div></div>`).join('')}</div>
      <div class="db-cbt"><span>Total</span><b>${this.num(sum)}</b>${blocked ? `<small>+ ${this.num(blocked)} blocked = ${this.num(sum + blocked)} all clicks</small>` : ''}</div>`
      : '<div class="db-empty">No clicks in this range.</div>';
  },
  dot(o) { return o.image ? `<img class="db-img" src="${esc(o.image)}" alt="" loading="lazy">` : `<span class="db-img ph" style="background:${esc(o.color || '#94a3b8')}">${esc((o.name || '?').slice(0, 2).toUpperCase())}</span>`; },
  top() {
    const l = this.data.topOffers || [];
    $('db-top').innerHTML = l.length ? `<table class="db-tbl"><thead><tr><th>Offer</th><th class="n">Clicks</th><th class="n">Conv</th><th class="n">CR</th><th class="n">Approved</th><th class="n">Pending</th></tr></thead><tbody>
      ${l.map(o => `<tr><td><div class="db-of">${this.dot(o)}<div><b>${esc(o.name)}</b><small>${esc(o.network || '—')}</small></div></div></td><td class="n">${this.num(o.valid)}</td><td class="n">${this.num(o.conv)}</td><td class="n">${o.cr}%</td><td class="n ok">${this.money(o.approvedUsd)}</td><td class="n">${this.money(o.pendingUsd)}</td></tr>`).join('')}</tbody></table>`
      : '<div class="db-empty">No clicks or conversions in this range.</div>';
  },
  conv() {
    const l = this.data.latestConversions || [];
    $('db-conv').innerHTML = l.map(c => `<div class="db-li">${this.dot(c)}<div class="g"><b>${esc(c.name)}</b><small>${esc(this.time(c.ts))}${c.city ? ' · ' + esc(c.city) + (c.region ? ', ' + esc(c.region) : '') : ''}${c.matched ? '' : ' · not matched to a click'}</small></div><div class="r"><b>${this.money(c.payout)}</b><span class="status st-${c.status === 'approved' ? 'approved' : c.status === 'declined' ? 'rejected' : 'pending'}">${esc(c.status)}</span></div></div>`).join('')
      || '<div class="db-empty">No conversions in this range.</div>';
  },
  async recentClicks(my) {
    try {
      const r = await fetch('clicks-api.php?range=' + this.range); if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json(); if (my !== this.seq || !$('db-clicks')) return;
      const l = (d.rows || []).slice(0, 10);
      $('db-clicks').innerHTML = l.length ? `<table class="db-tbl ck-tbl"><thead><tr><th>Time (NY)</th><th>Offer</th><th>Location</th><th>Device</th><th>Browser</th><th>IP / ISP</th><th>Result</th></tr></thead><tbody>${l.map(c => `<tr onclick="CK.range=DB.range;location.hash='clicks'">
        <td>${esc(this.time(c.ts))}</td><td><div class="db-of">${this.dot({ name: c.offerName, image: c.image, color: c.color })}<b>${esc(c.offerName)}</b></div></td>
        <td>${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}${c.zip ? ` <span class="muted">${esc(c.zip)}</span>` : ''}</td>
        <td>${c.ua ? `<span class="ck-dev">${CK.DEV[c.device] || CK.DEV.Unknown}<span>${esc(c.model || c.device)}<small>${esc(c.os)}</small></span></span>` : '<span class="muted">—</span>'}</td>
        <td>${CK.brIcon(c)}</td><td><span class="mono">${esc(c.ip)}</span>${c.isp ? `<small class="ck-sm">${esc(c.isp)}</small>` : ''}</td>
        <td>${c.valid ? `<span class="status st-approved">${c.prelander ? 'Pre-lander' : 'Redirected'}</span>` : `<span class="status st-rejected">${esc(CK.REASON[c.reason] || c.reason || 'Blocked')}</span>`}</td></tr>`).join('')}</tbody></table>`
        : '<div class="db-empty">No clicks in this range.</div>';
    } catch (e) { if ($('db-clicks')) $('db-clicks').innerHTML = `<div class="db-empty">Could not load clicks: ${esc(e.message)}</div>`; }
  },
  favs() {
    const l = this.data.favourites || [];
    const bar = (v, max, label) => { if (!max) return ''; const pc = Math.min(100, v / max * 100); return `<div class="db-cap"><div><span>${label}</span><b>${label.startsWith('Threshold $') ? this.money(v) + ' / ' + this.money(max) : this.num(v) + ' / ' + this.num(max)}</b></div><i><em class="${pc >= 100 ? 'full' : pc >= 80 ? 'near' : ''}" style="width:${pc}%"></em></i></div>`; };
    $('db-fav').innerHTML = l.map(o => `<div class="db-fv">
        <div class="db-fvh">${this.dot(o)}<div><b>${esc(o.name)}</b><small>${esc(o.network || '—')}</small></div></div>
        <div class="db-fvn"><div><small>Today</small><b>${this.num(o.todayValid)}</b><span>clicks</span></div><div><small>Today</small><b>${this.num(o.todayConv)}</b><span>conv</span></div><div><small>This week</small><b>${this.num(o.weekConv)}</b><span>conv</span></div></div>
        ${bar(o.todayConv, o.dailyCap, 'Daily cap')}${bar(o.weekConv, o.cap, 'Weekly cap')}${o.threshold ? bar(o.thresholdType === 'balance' ? o.weekUsd : o.weekConv, o.threshold, o.thresholdType === 'balance' ? 'Threshold $' : 'Threshold') : ''}
        <div class="db-fvf">Last click ${o.lastClick ? esc(this.time(o.lastClick)) : '—'} · last conversion ${o.lastConv ? esc(this.time(o.lastConv)) : '—'}</div>
      </div>`).join('') || '<div class="db-empty">No favourite offers. Star offers on the Offers page.</div>';
  },

};

// ---------- Clicks (live: clicks-api.php, all in New York time) ----------
const CK = {
  range: 'today', offer: '', status: '', q: '', page: 1, data: null, rows: [], seq: 0, qTimer: null,
  STATUS: [['', 'All clicks'], ['valid', 'Valid (US)'], ['blocked', 'Blocked'], ['prelander', 'Saw pre-lander'], ['converted', 'Converted']],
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
    facebook: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#1877F2"/><path fill="#fff" d="M13.4 19v-6h2l.3-2.4h-2.3V9.1c0-.7.2-1.2 1.2-1.2h1.2V5.8c-.2 0-1-.1-1.8-.1-1.8 0-3 1.1-3 3.1v1.8h-2V13h2v6h2.4z"/></svg>',
    instagram: '<svg viewBox="0 0 24 24"><defs><linearGradient id="igg" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#feda75"/><stop offset=".35" stop-color="#fa7e1e"/><stop offset=".6" stop-color="#d62976"/><stop offset="1" stop-color="#4f5bd5"/></linearGradient></defs><rect width="24" height="24" rx="6.5" fill="url(#igg)"/><rect x="6" y="6" width="12" height="12" rx="3.6" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="12" cy="12" r="2.9" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="16.1" cy="7.9" r="1" fill="#fff"/></svg>',
    messenger: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#0084FF"/><path fill="#fff" d="M6.5 14.6l3.4-3.6 2 2 3.6-2-3.4 3.6-2-2z"/></svg>',
    safari: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11.5" fill="#1E90FF"/><circle cx="12" cy="12" r="9.3" fill="#fff"/><path d="M15.8 8.2l-2.6 5-2.4-2.4z" fill="#ef4444"/><path d="M8.2 15.8l2.6-5 2.4 2.4z" fill="#94a3b8"/></svg>',
    chrome: '<svg viewBox="0 0 24 24"><path d="M12 1a11 11 0 0 1 9.5 5.5H12a5.5 5.5 0 0 0-4.8 2.8L4 3.8A11 11 0 0 1 12 1z" fill="#EA4335"/><path d="M21.5 6.5A11 11 0 0 1 12 23l4.8-8.2a5.5 5.5 0 0 0 0-5.6z" fill="#FBBC04"/><path d="M12 23A11 11 0 0 1 4 3.8l4.8 8.3A5.5 5.5 0 0 0 16.8 14.8z" fill="#34A853"/><circle cx="12" cy="12" r="4.2" fill="#fff"/><circle cx="12" cy="12" r="3.3" fill="#4285F4"/></svg>',
    samsung: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#7A5CFA"/><circle cx="12" cy="12" r="6" fill="none" stroke="#fff" stroke-width="2"/><path d="M5 15.5c3-1 9-4 14-8" stroke="#fff" stroke-width="2" fill="none"/></svg>',
    edge: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#0C8ED9"/><path d="M6 13.5c0-4 3-6.5 6.5-6.5 3.3 0 5.5 2.3 5.5 4.8H9.5c.3 2.7 3.7 4.3 7.5 2.7v2.6c-5 2-11 .2-11-3.6z" fill="#fff"/></svg>',
    firefox: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#FF7139"/><circle cx="12.5" cy="12.5" r="6" fill="#7542E5"/><path d="M5 9c1.5-3 4-4.5 7-4.5-2 1-2.5 3-2 4" fill="#FFBD4F"/></svg>',
    opera: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#FF1B2D"/><ellipse cx="12" cy="12" rx="4" ry="7" fill="none" stroke="#fff" stroke-width="2.4"/></svg>',
    tiktok: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#000"/><path d="M13.5 5.5v8.3a2.5 2.5 0 1 1-2-2.4V9a5 5 0 1 0 4.5 5V9.6c1 .7 2 1 3 1V8.2c-1.9 0-3.3-1.3-3.5-2.7z" fill="#fff"/></svg>',
    snapchat: '<svg viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#FFFC00"/><path d="M12 5.5c2.4 0 3.8 1.8 3.8 3.9v1.4l1.2-.3c.4 0 .6.4.2.7l-1.2.6c.4 1.4 1.6 2.4 2.7 2.8-.3.5-1.2.6-1.9.7-.2.6-.3.9-.8.8-1.4-.3-2 .9-4 .9s-2.6-1.2-4-.9c-.5.1-.6-.2-.8-.8-.7-.1-1.6-.2-1.9-.7 1.1-.4 2.3-1.4 2.7-2.8l-1.2-.6c-.4-.3-.2-.7.2-.7l1.2.3V9.4c0-2.1 1.4-3.9 3.8-3.9z" fill="#fff" stroke="#000" stroke-width=".7"/></svg>',
    pinterest: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#E60023"/><path d="M12.3 5C8.4 5 6.5 7.8 6.5 10.1c0 1.4.5 2.6 1.6 3.1.2.1.4 0 .4-.2l.2-.6c.1-.2 0-.3-.1-.5-.3-.4-.5-.9-.5-1.6 0-2.1 1.6-3.9 4.1-3.9 2.2 0 3.5 1.4 3.5 3.2 0 2.4-1.1 4.4-2.6 4.4-.9 0-1.5-.7-1.3-1.6.2-1 .7-2.2.7-2.9 0-.7-.4-1.2-1.1-1.2-.9 0-1.6.9-1.6 2.1 0 .8.3 1.3.3 1.3l-1.1 4.6c-.3 1.4 0 3.1 0 3.2l.2.1c.1-.1 1.3-1.6 1.7-3.1l.6-2.4c.3.6 1.2 1.1 2.2 1.1 2.9 0 4.8-2.6 4.8-6.1C18.5 7.5 16.2 5 12.3 5z" fill="#fff"/></svg>',
    google: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#fff" stroke="#e2e8f0"/><path d="M19 12.2c0-.5 0-1-.1-1.4H12v2.7h3.9a3.4 3.4 0 0 1-1.5 2.2v1.8h2.4c1.4-1.3 2.2-3.2 2.2-5.3z" fill="#4285F4"/><path d="M12 19.2c2 0 3.7-.7 4.8-1.8l-2.4-1.8c-.6.4-1.5.7-2.4.7-1.9 0-3.4-1.3-4-3H5.6v1.9A7.2 7.2 0 0 0 12 19.2z" fill="#34A853"/><path d="M8 13.3a4.3 4.3 0 0 1 0-2.7V8.7H5.6a7.2 7.2 0 0 0 0 6.5z" fill="#FBBC04"/><path d="M12 7.7c1 0 2 .4 2.7 1.1l2.1-2.1A7.2 7.2 0 0 0 5.6 8.7L8 10.6c.6-1.7 2.1-2.9 4-2.9z" fill="#EA4335"/></svg>',
    webview: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#3DDC84"/><rect x="6.5" y="9" width="11" height="8" rx="1.5" fill="#fff"/><circle cx="9.5" cy="7" r=".9" fill="#fff"/><circle cx="14.5" cy="7" r=".9" fill="#fff"/></svg>',
    other: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#94a3b8"/><circle cx="12" cy="12" r="7.5" fill="none" stroke="#fff" stroke-width="1.6"/><path d="M4.5 12h15M12 4.5c2.2 2.2 2.2 12.8 0 15M12 4.5c-2.2 2.2-2.2 12.8 0 15" stroke="#fff" stroke-width="1.4" fill="none"/></svg>',
  },
  brKey(c) {
    const a = (c.app || '').toLowerCase(), b = (c.browser || '').toLowerCase();
    if (a === 'facebook') return 'facebook'; if (a === 'instagram') return 'instagram'; if (a === 'messenger') return 'messenger';
    if (a === 'tiktok') return 'tiktok'; if (a === 'snapchat') return 'snapchat'; if (a === 'pinterest') return 'pinterest'; if (a === 'google app') return 'google';
    for (const k of ['safari', 'chrome', 'samsung', 'edge', 'firefox', 'opera']) if (b.startsWith(k)) return k;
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
        <div class="db-tblwrap"><table class="db-tbl ck-tbl"><thead><tr><th>Time (NY)</th><th>Offer</th><th>Location</th><th>Device</th><th>Browser</th><th>IP / ISP</th><th>Placement</th><th>Result</th><th>Conversion</th></tr></thead><tbody id="ck-rows"></tbody></table></div>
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
    $('ck-rows').onclick = e => { const tr = e.target.closest('tr[data-i]'); if (tr) this.open(+tr.dataset.i); };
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
      ['Total clicks', DB.num(t.total), 'everything that hit a link'],
      ['Valid (US)', DB.num(t.valid), pc(t.valid, t.total) + ' of total'],
      ['Blocked', DB.num(t.blocked), pc(t.blocked, t.total) + ' of total'],
      ['Saw pre-lander', DB.num(t.prelander), pc(t.prelander, t.valid) + ' of valid'],
      ['Unique IPs', DB.num(t.uniqueIps), t.total ? (t.total / Math.max(1, t.uniqueIps)).toFixed(2) + ' clicks per IP' : '—'],
      ['Converted', DB.num(t.converted), pc(t.converted, t.valid) + ' of valid'],
    ];
    $('ck-kpis').innerHTML = tiles.map(([l, v, s]) => `<div class="db-kpi"><small>${l}</small><b>${v}</b><div><span>${s}</span></div></div>`).join('');
    // Chart: valid clicks per hour/day, blocked in the tooltip (one measure, one axis).
    const s = d.series, max = Math.max(1, ...s.map(x => x.valid)), W = 100 / s.length, every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
    const lab = k => DB.slot(k, d.byDay);
    const tip = x => DB.slot(x.key, d.byDay, true) + `: ${DB.num(x.valid)} valid · ${DB.num(x.blocked)} blocked`;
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
      + card('Blocked reasons', 'reason', B.reason || [], { label: r => this.REASON[r[0]] || r[0], empty: 'Nothing blocked.' });
  },
  where(c) { return [c.city, c.region].filter(Boolean).join(', ') || c.country || '—'; },
  table() {
    const d = this.data;
    $('ck-count').textContent = DB.num(d.matched) + ' click' + (d.matched === 1 ? '' : 's') + (this.q ? ' matching "' + this.q + '"' : '');
    const pg = `<button class="mini" data-pg="${d.page - 1}"${d.page <= 1 ? ' disabled' : ''}>‹ Prev</button><span>Page ${d.page} of ${d.pages}</span><button class="mini" data-pg="${d.page + 1}"${d.page >= d.pages ? ' disabled' : ''}>Next ›</button>`;
    $('ck-pg').innerHTML = d.pages > 1 ? pg : ''; $('ck-pg2').innerHTML = d.pages > 1 ? pg : '';
    $('ck-rows').innerHTML = this.rows.map((c, i) => `<tr data-i="${i}">
      <td>${esc(DB.time(c.ts))}</td>
      <td><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<b>${esc(c.offerName)}</b></div></td>
      <td>${esc(this.where(c))}${c.zip ? ` <span class="muted">${esc(c.zip)}</span>` : ''}</td>
      <td>${c.ua ? `<span class="ck-dev">${this.DEV[c.device] || this.DEV.Unknown}<span>${esc(c.model || c.device)}<small>${esc(c.os)}</small></span></span>` : '<span class="muted">—</span>'}</td>
      <td>${this.brIcon(c)}</td>
      <td><span class="mono">${esc(c.ip)}</span>${c.isp ? `<small class="ck-sm">${esc(c.isp)}</small>` : ''}</td>
      <td>${c.placement ? esc(c.placement) : '<span class="muted">—</span>'}</td>
      <td>${c.valid ? `<span class="status st-approved">${c.prelander ? 'Pre-lander' : 'Redirected'}</span>` : `<span class="status st-rejected">${esc(this.REASON[c.reason] || c.reason || 'Blocked')}</span>`}${c.proxy ? ' <span class="status st-pending" title="IP is a proxy or VPN">Proxy</span>' : ''}${c.hosting ? ' <span class="status st-pending" title="IP belongs to a data center">DC</span>' : ''}</td>
      <td>${c.conversion ? `<span class="status st-${c.conversion.status === 'approved' ? 'approved' : c.conversion.status === 'declined' ? 'rejected' : 'pending'}">${esc(c.conversion.status)} ${DB.money(c.conversion.payout)}</span>` : '<span class="muted">—</span>'}</td>
    </tr>`).join('') || `<tr><td colspan="9"><div class="db-empty">No clicks${this.q || this.offer || this.status ? ' match these filters' : ' in this range'}.</div></td></tr>`;
  },
  open(i) {
    const c = this.rows[i]; if (!c) return;
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v === null || v === undefined || v === '' ? '<span class="muted">—</span>' : v}</span></div>`;
    const yn = v => v === null || v === undefined ? null : v ? '<b style="color:#b45309">Yes</b>' : 'No';
    const params = c.params && typeof c.params === 'object' ? Object.entries(c.params) : [];
    const ts = new Date(c.ts);
    $('ck-panel').innerHTML = `
      <div class="ck-dh"><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc(c.network || '—')} · ${esc(c.offerId)}</small></div></div><button class="icon-btn" onclick="CK.close()">✕</button></div>
      <div class="ck-dres">${c.valid ? `<span class="status st-approved">${c.prelander ? 'Valid · saw pre-lander' : 'Valid · redirected'}</span>` : `<span class="status st-rejected">Blocked · ${esc(this.REASON[c.reason] || c.reason || '')}</span>`}
        ${c.conversion ? `<span class="status st-${c.conversion.status === 'approved' ? 'approved' : c.conversion.status === 'declined' ? 'rejected' : 'pending'}">Converted · ${esc(c.conversion.status)} ${DB.money(c.conversion.payout)}</span>` : ''}</div>
      <div class="dsec"><h4>When</h4>${kv('New York', esc(DB.ny(c.ts, { dateStyle: 'medium', timeStyle: 'medium' })))}${kv('Pakistan', esc(ts.toLocaleString('en-US', { timeZone: 'Asia/Karachi', dateStyle: 'medium', timeStyle: 'medium' })))}${c.tz ? kv('Visitor\'s time', esc(ts.toLocaleString('en-US', { timeZone: c.tz, timeStyle: 'short' })) + ' <span class="muted">' + esc(c.tz) + '</span>') : ''}</div>
      <div class="dsec"><h4>Device</h4>${c.ua ? kv('Type', esc(c.device)) + kv('Model', esc(c.model)) + kv('OS', esc(c.os)) + kv('Browser', esc(c.browser)) + kv('Opened in app', esc(c.app || 'No (regular browser)')) + kv('Language', esc(c.lang)) : '<div class="muted" style="font-size:12px">Not recorded for this click (device details are saved for new clicks).</div>'}</div>
      <div class="dsec"><h4>Location &amp; network</h4>${kv('City', esc(c.city))}${kv('State', esc(c.region))}${kv('Zip', esc(c.zip))}${kv('Country', esc(c.country))}${kv('IP', `<span class="mono">${esc(c.ip)}</span> <button class="mini" data-copy="${esc(c.ip)}">${I.copy}</button>`)}${kv('ISP', esc(c.isp))}${c.org && c.org !== c.isp ? kv('Organisation', esc(c.org)) : ''}${kv('Mobile data', yn(c.mobile))}${kv('Proxy / VPN', yn(c.proxy))}${kv('Data center', yn(c.hosting))}${c.lat != null ? kv('Map', `<a href="https://www.google.com/maps?q=${encodeURIComponent(c.lat + ',' + c.lon)}" target="_blank" rel="noopener">${esc(c.lat)}, ${esc(c.lon)} ↗</a>`) : ''}</div>
      <div class="dsec"><h4>Tracking</h4>${kv('Click ID', c.s2 ? `<span class="mono ck-wrap">${esc(c.s2)}</span> <button class="mini" data-copy="${esc(c.s2)}">${I.copy}</button>` : null)}${kv('Placement', esc(c.placement))}${kv('Campaign', esc(c.campaign))}${kv('Domain', esc(c.host))}${kv('Came from', c.ref ? `<span class="ck-wrap">${esc(c.ref)}</span>` : null)}</div>
      ${params.length ? `<div class="dsec"><h4>Link parameters</h4>${params.map(([k, v]) => kv(`<span class="mono">${esc(k)}</span>`, `<span class="mono ck-wrap">${esc(v)}</span>`)).join('')}</div>` : ''}
      ${c.conversion ? `<div class="dsec"><h4>Conversion</h4>${kv('Status', esc(c.conversion.status))}${kv('Payout', DB.money(c.conversion.payout))}${kv('Postback', esc(DB.ny(c.conversion.ts, { dateStyle: 'medium', timeStyle: 'short' })) + ' NY')}</div>` : ''}
      ${c.ua ? `<div class="dsec"><h4>User agent</h4><div class="ck-ua">${esc(c.ua)}</div></div>` : ''}`;
    $('ck-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); } };
    $('ck-drawer').classList.add('open');
  },
  close() { const d = $('ck-drawer'); if (d) d.classList.remove('open'); },
};

// ---------- Conversions (live: conversions-api.php, all in New York time) ----------
const CV = {
  range: 'today', offer: '', network: '', status: '', q: '', page: 1, data: null, rows: [], seq: 0, qTimer: null,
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
    $('cv-range').onclick = e => { const b = e.target.closest('[data-r]'); if (b) { this.range = b.dataset.r; this.page = 1; this.load(); } };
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
      const u = 'conversions-api.php?' + new URLSearchParams({ range: this.range, offer: this.offer, network: this.network, status: this.status, q: this.q, page: this.page });
      const r = await fetch(u); if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      if (my !== this.seq || !$('cv-kpis')) return;
      this.data = d; this.rows = d.rows || [];
      if (!rowsOnly) this.draw();
      this.table();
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
    if ($('cv-offer').options.length <= 1) { $('cv-offer').innerHTML = '<option value="">All offers</option>' + (d.offers || []).map(o => `<option value="${esc(o.id)}">${esc(o.name)}</option>`).join(''); $('cv-offer').value = this.offer; }
    if ($('cv-net').options.length <= 1) { $('cv-net').innerHTML = '<option value="">All networks</option>' + (d.networks || []).map(n => `<option value="${esc(n)}">${esc(n)}</option>`).join(''); $('cv-net').value = this.network; }
    const tiles = [
      ['Conversions', DB.num(t.conv), `${t.approved} approved · ${t.pending} pending${t.declined ? ' · ' + t.declined + ' declined' : ''}`],
      ['Approved', DB.money(t.approvedUsd), t.approved + ' conversion' + (t.approved === 1 ? '' : 's')],
      ['Pending', DB.money(t.pendingUsd), 'waiting for approval'],
      ['Approval rate', t.approvalRate == null ? '—' : t.approvalRate + '%', 'approved ÷ (approved + declined)'],
      ['Avg payout', DB.money(t.avgPayout), t.declined ? DB.money(t.declinedUsd) + ' declined' : 'per conversion'],
      ['Matched to a click', t.conv ? Math.round(t.matched / t.conv * 100) + '%' : '—', 'avg click → sale ' + this.dur(t.avgTtc)],
    ];
    $('cv-kpis').innerHTML = tiles.map(([l, v, s]) => `<div class="db-kpi"><small>${l}</small><b>${v}</b><div><span>${s}</span></div></div>`).join('');
    // Chart: conversions per hour/day; payout in the tooltip (one measure, one axis).
    const s = d.series, max = Math.max(1, ...s.map(x => x.conv)), W = 100 / s.length, every = Math.ceil(s.length / (window.innerWidth < 700 ? 6 : 12));
    const tip = x => DB.slot(x.key, d.byDay, true) + `: ${DB.num(x.conv)} conversions (${DB.num(x.approved)} approved) · ${DB.money(x.approvedUsd)} approved · ${DB.money(x.pendingUsd)} pending`;
    $('cv-chsub').textContent = (d.byDay ? 'Per day' : 'Per hour') + ' · hover for payout';
    $('cv-chart').innerHTML = `<div class="db-ch"><div class="db-plot" style="height:150px"><span class="db-ymax">${DB.num(max)}</span>${s.map((x, i) => `<div class="db-col" style="left:${i * W}%;width:${W}%" data-tip="${esc(tip(x))}"><i style="height:${x.conv / max * 100}%;background:var(--teal)"></i></div>`).join('')}</div>
      <div class="db-xax">${s.map((x, i) => `<span style="left:${(i + .5) * W}%">${i % every === 0 ? DB.slot(x.key, d.byDay) : ''}</span>`).join('')}</div></div>`;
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
      + card('Offers', B.offer || [], { label: r => r[3] || r[0], filter: 'offer', usd: true, sub: 'Approved + pending $' })
      + card('Networks', B.network || [], { filter: 'network', usd: true, sub: 'Approved + pending $' })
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
      <td>${esc(DB.time(c.ts))}</td>
      <td><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc(c.network || '—')}</small></div></div></td>
      <td><span class="status st-${this.tone(c.status)}">${esc(c.status)}</span>${c.history.length > 1 ? `<small class="ck-sm">${c.history.length} updates</small>` : ''}</td>
      <td class="n"><b>${DB.money(c.payout)}</b>${c.currency && c.currency !== 'USD' ? ` <span class="muted">${esc(c.currency)}</span>` : ''}</td>
      <td>${esc([c.city, c.region].filter(Boolean).join(', ') || '—')}</td>
      <td>${c.click && c.click.ua ? `<span class="ck-dev">${CK.DEV[c.click.device] || CK.DEV.Unknown}<span>${esc(c.click.model || c.click.device)}<small>${esc(c.click.os)}${c.click.app ? ' · ' + esc(c.click.app) : ''}</small></span></span>` : '<span class="muted">—</span>'}</td>
      <td>${c.placement ? esc(c.placement) : '<span class="muted">—</span>'}</td>
      <td>${c.matched ? esc(this.dur(c.ttc)) : '<span class="status st-pending" title="No click with this click id">Not matched</span>'}</td>
      <td><span class="mono ck-sm" title="${esc(c.txid)}">${esc((c.txid || '—').slice(0, 14))}${(c.txid || '').length > 14 ? '…' : ''}</span></td>
    </tr>`).join('') || `<tr><td colspan="9"><div class="db-empty">No conversions${this.q || this.offer || this.network || this.status ? ' match these filters' : ' in this range'}.</div></td></tr>`;
  },
  open(i) {
    const c = this.rows[i]; if (!c) return;
    const kv = (k, v) => `<div class="drow"><span class="muted">${k}</span><span>${v === null || v === undefined || v === '' ? '<span class="muted">—</span>' : v}</span></div>`;
    const cp = (v) => v ? `<span class="mono ck-wrap">${esc(v)}</span> <button class="mini" data-copy="${esc(v)}">${I.copy}</button>` : null;
    const yn = v => v === null || v === undefined ? null : v ? '<b style="color:#b45309">Yes</b>' : 'No';
    const k = c.click, ny = iso => esc(DB.ny(iso, { dateStyle: 'medium', timeStyle: 'medium' }));
    const sent = Object.entries(c.params || {});
    $('cv-panel').innerHTML = `
      <div class="ck-dh"><div class="db-of">${DB.dot({ name: c.offerName, image: c.image, color: c.color })}<div><b>${esc(c.offerName)}</b><small>${esc(c.network || '—')} · ${esc(c.offerId || '—')}</small></div></div><button class="icon-btn" onclick="CV.close()">✕</button></div>
      <div class="cv-big"><span class="status st-${this.tone(c.status)}">${esc(c.status)}</span><b>${DB.money(c.payout)}</b>${c.currency ? `<span class="muted">${esc(c.currency)}</span>` : ''}</div>
      <div class="dsec"><h4>Status history</h4><div class="cv-tl">${c.history.map(h => `<div><i class="st-${this.tone(h.status)}"></i><span><b>${esc(h.status)}</b>${h.payout != null && h.payout !== '' ? ' · ' + esc(DB.money(+h.payout || 0)) : ''}<small>${ny(h.ts)} NY${h.raw && h.raw.toLowerCase() !== h.status ? ' · sent "' + esc(h.raw) + '"' : ''}</small></span></div>`).join('')}</div></div>
      <div class="dsec"><h4>Conversion</h4>${kv('First postback', ny(c.ts) + ' NY')}${kv('Transaction ID', cp(c.txid))}${kv('Click ID', cp(c.clickid))}${kv('Goal', esc(c.goal))}${kv('Placement', esc(c.placement))}${kv('Campaign', esc(c.campaign))}${kv('Click → sale', c.matched ? esc(this.dur(c.ttc)) : null)}</div>
      <div class="dsec"><h4>Sent by the network</h4>${sent.map(([a, b]) => kv(`<span class="mono">${esc(a)}</span>`, `<span class="mono ck-wrap">${esc(typeof b === 'object' ? JSON.stringify(b) : b)}</span>`)).join('') || '<div class="muted">Nothing</div>'}</div>
      ${k ? `<div class="dsec"><h4>The click</h4>${kv('Clicked', ny(k.ts) + ' NY')}${kv('Location', esc([c.city, c.region, c.zip].filter(Boolean).join(', ')))}${kv('IP', cp(k.ip))}${kv('ISP', esc(k.isp))}${kv('Proxy / VPN', yn(k.proxy))}${kv('Data center', yn(k.hosting))}${kv('Saw pre-lander', k.prelander ? 'Yes' : 'No')}${kv('Domain', esc(k.host))}${kv('Came from', k.ref ? `<span class="ck-wrap">${esc(k.ref)}</span>` : null)}</div>
        <div class="dsec"><h4>Device</h4>${k.ua ? kv('Type', esc(k.device)) + kv('Model', esc(k.model)) + kv('OS', esc(k.os)) + kv('Browser', esc(k.browser)) + kv('Opened in app', esc(k.app || 'No (regular browser)')) + kv('Language', esc(k.lang)) : '<div class="muted" style="font-size:12px">Not recorded for this click (device details are saved for clicks from Dec 4).</div>'}</div>
        ${k.params && Object.keys(k.params).length ? `<div class="dsec"><h4>Link parameters</h4>${Object.entries(k.params).map(([a, b]) => kv(`<span class="mono">${esc(a)}</span>`, `<span class="mono ck-wrap">${esc(b)}</span>`)).join('')}</div>` : ''}`
        : `<div class="dsec"><h4>The click</h4><div class="oe-warn">No click with click id <span class="mono">${esc(c.clickid || '(none)')}</span>. The postback's click id macro may be wrong, or the click came before tracking.</div></div>`}`;
    $('cv-panel').onclick = e => { const b = e.target.closest('[data-copy]'); if (b) { navigator.clipboard.writeText(b.dataset.copy).catch(() => {}); b.classList.add('ok'); setTimeout(() => b.classList.remove('ok'), 900); } };
    $('cv-drawer').classList.add('open');
  },
  close() { const d = $('cv-drawer'); if (d) d.classList.remove('open'); },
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
const APP = {
  settings: {}, domains: [],
  async init() {
    try { this.settings = await API.get('settings'); } catch (e) {}
    try { this.setDomains(await API.get('domains')); } catch (e) {}
  },
  // Offers use the active domains from the Domains page (plus "Direct").
  setDomains(list) {
    this.domains = list || [];
    const act = this.domains.filter(d => d.status !== 'retired').map(d => d.domain);
    if (act.length) OF.DOMAINS = [...act, 'direct'];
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
      <section class="db-card"><header><b>Admin password</b><small>${s.passwordSet ? 'Set here' : 'Using the built-in password'}</small></header>
        ${f('', 'Current password', '<input data-s="currentPassword" type="password" autocomplete="current-password">')}
        ${f('', 'New password', '<input data-s="newPassword" type="password" autocomplete="new-password">', 'At least 6 characters. Leave empty to keep the current one.')}
      </section>
    </div>
    <div class="lb-save sp-save"><span class="idm-hint" id="st-msg"></span><span class="grow"></span><button class="pbtn" id="st-saveb">Save settings</button></div>`;
    $('st-saveb').onclick = () => this.save();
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
  format(d) { return d === 'moneywise2026.com' ? '/{offer id}' : '/offerid={offer id}'; },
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
  REQ: [
    ['clickid', 'Click ID', '{aff_click_id}', 'Macro that returns our click id'],
    ['txid', 'Transaction ID', '{transaction_id}', 'Unique id of the conversion'],
    ['payout', 'Payout', '{payout}', 'What you earn per conversion'],
    ['status', 'Status', '{conv_status}', 'Status macro, or 1 if only approved sales fire'],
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
  netOf(o) { const same = this.nets.filter(n => this.lc(n.name) === this.lc(o.network)); return same.find(n => this.lc(n.identity) === this.lc(o.account)) || (same.length === 1 ? same[0] : null); },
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
    const inp = ([k, l, ex, hint], req) => this.prow(k, l + (req ? ' <em>*</em>' : ''), hint || '', ex, '', req);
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
        <div class="lb-grp"><div class="lb-gh"><b>Required</b><small>Needed to record and match the conversion</small></div>
          <div class="lb-pb">${this.lbHead()}${this.REQ.map(f => inp(f, true)).join('')}</div></div>
        <div class="lb-grp" id="lb-linkg"><div class="lb-gh"><b>From your link</b><small>Made from your link's parameters, filled with the matching network macro. Clear a box to skip it.</small></div>
          <div class="lb-pb" id="lb-linkf"></div></div>
        ${this.OPT.map(([g, sub, l]) => `<details class="lb-grp lb-opt"${g === 'From your link' ? ' open' : ''}><summary class="lb-gh"><b>${g} <span class="lb-cnt" data-cnt="${g}"></span></b><small>${sub} · optional</small></summary>
          <div class="lb-pb">${l.map(f => inp(f, false)).join('')}</div></details>`).join('')}
        <div id="lb-pbout" style="margin-top:14px"></div>
      </section>
      <div class="lb-save"><span class="idm-hint" id="lb-msg"></span><span class="grow"></span><button class="pbtn" id="lb-saveb">Save for this offer</button></div>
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
  pick(id) {
    this.offerId = id; this.dirty = false;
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
  base(o) { const d = this.dom(o); return d === 'direct' ? (o.link || '') : 'https://' + d + (d === 'moneywise2026.com' ? '/' : '/offerid=') + o.id; },
  build(o, variant, rows) {
    const base = this.base(o);
    const parts = this.used(rows).map(r => this.enc(r.key.trim()) + '=' + r.val);
    if (variant === 'pre') parts.push('prelander=1'); else if (variant === 'direct') parts.push('prelander=0');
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
    $('lb-out').innerHTML = this.links(o).map(([k, v]) => this.urlBox(k, v)).join('')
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
  },
  pbUrl(o, pb, rows) {
    const parts = this.REQ.map(([k, , ex]) => k + '=' + this.enc(pb[k] || (k === 'status' ? '1' : ex.toUpperCase())));
    parts.push('offer=' + this.enc(o.id));
    this.pbKeys(rows).slice(this.REQ.length).forEach(k => { if (pb[k]) parts.push(k + '=' + this.enc(pb[k])); });
    return 'https://' + this.pbDomain(o) + '/postback.php?' + parts.join('&');
  },
  missing() { return this.REQ.filter(([k]) => !this.pb[k]).map(f => f[1]); },
  steps() {
    const o = this.find(this.offerId), click = o && this.used().some(r => this.CLICK.includes(r.val)), rd = this.ready();
    const done = [!!o, !!click, rd, rd && !this.missing().length];
    const now = done.indexOf(false);
    $('lb-steps').innerHTML = ['Offer', 'Parameters', 'Final URL', 'Postback'].map((l, i) => (i ? `<span class="ln${done[i - 1] ? ' done' : ''}"></span>` : '')
      + `<span class="st${done[i] ? ' done' : i === now ? ' now' : ''}"><i>${done[i] ? '✓' : i + 1}</i><span>${l}</span></span>`).join('');
    done.forEach((d, i) => $('lb-s' + (i + 1)).classList.toggle('done', d));
    $('lb-saveb').disabled = !done[3];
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
    $('lb-pbout').innerHTML = this.urlBox('Postback URL · ' + esc(this.pbDomain(o)) + (extra ? ' · ' + extra + ' extra' : ''), this.pbUrl(o, this.pb))
      + `<div class="oe-info" style="margin-top:8px;font-size:12px">Our click id goes to the network in <b class="mono">${esc(click.key)}</b>. For Click ID, use the network's macro that sends <b class="mono">${esc(click.key)}</b> back (often <span class="mono">{${esc(click.key)}}</span>).</div>`
      + (this.dom(o) === 'direct' ? '<div class="oe-warn">This offer has no domain of its own, so the postback uses moneywise2026.com.</div>' : '')
      + (miss.length ? `<div class="oe-warn">Required: ${miss.join(', ')}.</div>` : '<div class="lb-ok">Postback is complete. Save to keep it.</div>');
    if (this.dirty) $('lb-msg').textContent = miss.length ? 'Fill the required postback boxes to save.' : 'Changed, not saved.';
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
    $('lb-saveb').disabled = true;
    try {
      await this.post(o, { params, postback, lbSavedAt: new Date().toISOString() });
      this.dirty = false; this.fillSelect(); this.hist(o.id);
      $('lb-msg').innerHTML = '✓ Saved. <a href="#" onclick="LB.setTab(\'hist\');return false">See it in History</a>';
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
        <div class="lb-hi-tags">${o.params.map(r => `<span class="mono">${esc(r.key)}=${esc(r.val)}</span>`).join('')}<span class="pb">Postback: 4 required${extra ? ' + ' + extra + ' extra' : ''}</span></div>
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
  $('crumbs').textContent = 'MoneyWise / ' + v.group + ' / ' + v.title;
  $('view').innerHTML = v.render();
  if (v.mount) v.mount();
  document.querySelectorAll('.side .nav-item').forEach(a => a.classList.toggle('on', a.dataset.route === key));
  document.title = 'MoneyWise — ' + v.title;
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
APP.init();
show(location.hash.slice(1));
NT.init();
</script>
</body>
</html>
