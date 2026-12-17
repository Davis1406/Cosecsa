<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>How to review applications in the COSECSA MIS</title>
<link rel="shortcut icon" type="image/png" href="{{ asset('dist/img/Cosecsa_Logo_sm.png') }}">
<link rel="icon" type="image/png" href="{{ asset('dist/img/Cosecsa_Logo_sm.png') }}">
<style>
  :root { --bg:#f4f6f9; --card:#fff; --card2:#f8fafc; --text:#1f2937; --muted:#64748b; --line:#e2e8f0; --brand:#a02626; --brand2:#7a1f1f; --soft:#fdf2f2; --pin:#f59e0b; --ok:#16a34a; --bad:#dc2626; --ask:#7c3aed; --blue:#2563eb; --shadow:0 6px 24px rgba(15,23,42,.1); }
  :root[data-theme=dark] { --bg:#161a22; --card:#232a36; --card2:#1d232d; --text:#e5e7eb; --muted:#9aa5b5; --line:#3a4454; --brand:#d05555; --brand2:#a02626; --soft:rgba(208,85,85,.14); --shadow:0 6px 24px rgba(0,0,0,.5); }
  @media (prefers-color-scheme: dark) { :root:not([data-theme=light]) { --bg:#161a22; --card:#232a36; --card2:#1d232d; --text:#e5e7eb; --muted:#9aa5b5; --line:#3a4454; --brand:#d05555; --brand2:#a02626; --soft:rgba(208,85,85,.14); --shadow:0 6px 24px rgba(0,0,0,.5); } }
  * { box-sizing:border-box; } html { scroll-behavior:smooth; }
  body { margin:0; background:var(--bg); color:var(--text); font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; }
  a { color:var(--brand); }
  .wrap { max-width:980px; margin:0 auto; padding:0 1.1rem 4rem; }
  header.top { background:linear-gradient(135deg,var(--brand2),var(--brand)); color:#fff; padding:2.2rem 1.1rem 2.6rem; }
  header.top .in { max-width:980px; margin:0 auto; } header.top small { letter-spacing:.1em; text-transform:uppercase; font-weight:700; opacity:.85; }
  header.top h1 { margin:.3rem 0 .5rem; font-size:clamp(1.6rem,4vw,2.3rem); line-height:1.15; } header.top p { margin:0; max-width:46rem; opacity:.95; }
  .theme { position:fixed; right:.8rem; top:.8rem; z-index:10; border:0; border-radius:2rem; background:rgba(0,0,0,.35); color:#fff; padding:.4rem .8rem; font-weight:700; cursor:pointer; }
  nav.steps { display:flex; gap:.5rem; flex-wrap:wrap; margin:-1.3rem 0 1.6rem; }
  nav.steps a { background:var(--card); border:1px solid var(--line); box-shadow:var(--shadow); color:var(--text); text-decoration:none; padding:.5rem .85rem; border-radius:2rem; font-weight:700; font-size:.88rem; }
  nav.steps a b { display:inline-grid; place-items:center; width:1.5rem; height:1.5rem; border-radius:50%; background:var(--brand); color:#fff; font-size:.78rem; margin-right:.4rem; }
  section.step { background:var(--card); border:1px solid var(--line); border-radius:1rem; box-shadow:var(--shadow); padding:1.4rem 1.4rem 1.6rem; margin-bottom:1.3rem; }
  section.step h2 { margin:0 0 .3rem; font-size:1.3rem; display:flex; align-items:center; gap:.65rem; }
  section.step h2 .n { flex:none; width:2.1rem; height:2.1rem; border-radius:50%; background:var(--brand); color:#fff; display:grid; place-items:center; font-size:1rem; }
  section.step > p { margin:.2rem 0 1rem; color:var(--muted); }
  .legend { margin:1rem 0 0; padding:0; list-style:none; display:grid; gap:.55rem; }
  .legend li { display:flex; gap:.65rem; align-items:flex-start; } .legend .p { flex:none; }
  .p { display:inline-grid; place-items:center; width:1.45rem; height:1.45rem; border-radius:50%; background:var(--pin); color:#1f2937; font-weight:800; font-size:.76rem; box-shadow:0 0 0 3px rgba(245,158,11,.3); }
  .tip { margin-top:1rem; padding:.75rem .95rem; border-radius:.7rem; background:var(--soft); border-left:4px solid var(--brand); font-size:.93rem; }

  /* drawn screens */
  .scr { position:relative; border:1px solid var(--line); border-radius:.8rem; background:var(--card2); padding:.8rem; overflow:hidden; font-size:.78rem; color:var(--text); }
  .scr .pin { position:absolute; z-index:3; } .scr .bar { height:.55rem; border-radius:.3rem; background:var(--line); }
  .m-tiles { display:grid; grid-template-columns:repeat(4,1fr); gap:.5rem; margin-bottom:.6rem; }
  .m-tile { background:var(--card); border:1px solid var(--line); border-left:4px solid var(--brand); border-radius:.5rem; padding:.45rem .6rem; } .m-tile b { display:block; font-size:1.15rem; } .m-tile span { color:var(--muted); font-size:.7rem; }
  .m-tile.q { border-left-color:var(--ask); } .m-tile.a { border-left-color:var(--ok); } .m-tile.r { border-left-color:var(--bad); }
  .m-split { display:grid; grid-template-columns:30% 1fr; gap:.6rem; } @media (max-width:620px) { .m-split { grid-template-columns:1fr; } }
  .m-box { background:var(--card); border:1px solid var(--line); border-radius:.55rem; overflow:hidden; }
  .m-co { display:flex; justify-content:space-between; padding:.35rem .6rem; border-bottom:1px solid var(--line); } .m-co.on { background:var(--soft); box-shadow:inset 3px 0 0 var(--brand); font-weight:700; }
  .m-co i { font-style:normal; background:var(--line); border-radius:1rem; padding:0 .45rem; font-weight:700; }
  table.m { width:100%; border-collapse:collapse; } table.m th { text-align:left; font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); padding:.4rem .5rem; border-bottom:1px solid var(--line); } table.m th.on { color:var(--brand); }
  table.m td { padding:.4rem .5rem; border-bottom:1px solid var(--line); } table.m td.n { color:var(--muted); font-weight:700; width:1.6rem; } .late { color:var(--bad); font-weight:800; }
  .pill { display:inline-block; border-radius:2rem; padding:.05rem .55rem; font-weight:700; font-size:.68rem; background:#fef3c7; color:#92400e; }
  .m-head { background:var(--card); border:1px solid var(--line); border-radius:.7rem; padding:.7rem .8rem; }
  .m-head .t { display:flex; align-items:center; gap:.6rem; } .m-ico { width:2.4rem; height:2.4rem; border-radius:.6rem; background:var(--brand); } .m-head h4 { margin:0; font-size:1rem; }
  .m-dec { display:flex; flex-wrap:wrap; gap:.4rem; margin:.65rem 0; padding:.5rem; border:1px solid var(--line); border-radius:.55rem; background:var(--card2); }
  .btn { display:inline-flex; align-items:center; gap:.3rem; border-radius:.45rem; padding:.3rem .7rem; font-weight:800; color:#fff; font-size:.76rem; } .btn.ok { background:var(--ok); } .btn.bl { background:var(--blue); } .btn.as { background:var(--ask); } .btn.no { background:var(--bad); } .btn.gr { background:#64748b; }
  .m-path { display:flex; margin-top:.2rem; } .m-path span { flex:1; text-align:center; padding:.35rem .2rem; background:var(--line); font-size:.64rem; font-weight:700; color:var(--muted); clip-path:polygon(0 0,92% 0,100% 50%,92% 100%,0 100%,8% 50%); margin-right:-.4rem; } .m-path span.now { background:var(--brand); color:#fff; }
  .m-docs { display:grid; grid-template-columns:repeat(3,1fr); gap:.5rem; margin-top:.6rem; } .m-doc { height:6.5rem; border:1px solid var(--line); border-radius:.5rem; background:var(--card); display:grid; place-items:center; color:var(--muted); font-weight:700; position:relative; }
  .m-doc:before { content:''; position:absolute; inset:.7rem 1.4rem; border-radius:.2rem; background:repeating-linear-gradient(var(--line) 0 3px,transparent 3px 9px); opacity:.8; }
  .m-pop { background:#3a3f48; border-radius:.6rem; padding:.5rem; } .m-pop .tools { display:flex; gap:.35rem; margin-bottom:.45rem; flex-wrap:wrap; } .m-pop .tools span { background:var(--card); border-radius:.4rem; padding:.2rem .5rem; font-weight:700; font-size:.7rem; }
  .m-pop .page { width:62%; margin:0 auto; background:#fff; border-radius:.2rem; height:9rem; background-image:repeating-linear-gradient(#cbd5e1 0 3px,#fff 3px 10px); }
  .m-modal { max-width:22rem; margin:0 auto; background:var(--card); border:1px solid var(--line); border-radius:.8rem; box-shadow:var(--shadow); overflow:hidden; } .m-modal .h { padding:.6rem .8rem; font-weight:800; background:var(--card2); border-bottom:1px solid var(--line); } .m-modal .b { padding:.7rem .8rem; display:grid; gap:.45rem; } .m-modal .f { padding:.6rem .8rem; display:flex; gap:.4rem; justify-content:flex-end; border-top:1px solid var(--line); }
  .m-note { border:1px solid var(--line); border-radius:.4rem; padding:.4rem .5rem; color:var(--muted); background:var(--card2); }
  .help { display:flex; flex-wrap:wrap; gap:.6rem; margin-top:1rem; } .key { background:var(--card2); border:1px solid var(--line); border-radius:.4rem; padding:.05rem .45rem; font:700 .82rem ui-monospace,monospace; }
  footer { text-align:center; color:var(--muted); font-size:.85rem; margin-top:2rem; }
  .cta { display:inline-block; margin-top:1rem; background:#fff; color:var(--brand2) !important; font-weight:800; text-decoration:none; padding:.65rem 1.2rem; border-radius:.6rem; }
</style>
</head>
<body>
@php
  $pd = request('as') === 'pd';
  $role = $pd ? 'Programme Director' : 'Country Representative';
@endphp
<button class="theme" id="theme" type="button">Light / dark</button>
<header class="top"><div class="in">
  <small>COSECSA MIS</small>
  <h1>How to review applications</h1>
  <p>Country Representatives, Programme Directors (where their country has no Country Representative) and the Secretariat can read an application, look at its documents and give a decision here, without logging in to Salesforce. This guide takes about three minutes.</p>
  <a class="cta" href="{{ url('/') }}">Log in to the MIS</a>
</div></header>

<div class="wrap">
<nav class="steps"><a href="#s1"><b>1</b>Open the list</a><a href="#s2"><b>2</b>Find an application</a><a href="#s3"><b>3</b>Read it</a><a href="#s4"><b>4</b>Check documents</a><a href="#s5"><b>5</b>Decide</a></nav>

<section class="step" id="s1">
  <h2><span class="n">1</span>Log in: choose your role, then the list opens</h2>
  <p>After you enter the MIS address, the first page asks <strong>who you are</strong>. Open the box and choose <strong>{{ $role }}</strong>, press <em>Continue</em>, then enter your e-mail and password. Do not choose {{ $pd ? 'Country Representative' : 'Programme Director' }} or any other role: the applications are only under your review role.</p>
  <div class="scr">
    <div class="m-split">
      <div class="m-box" style="padding:.7rem;">
        <div style="font-weight:700;margin-bottom:.35rem;">Select Role</div>
        <div style="border:2px solid var(--brand);border-radius:.4rem;padding:.4rem .6rem;background:var(--card);display:flex;justify-content:space-between;font-weight:700;">{{ $role }} <span>▾</span></div>
        <div style="border:1px solid var(--line);border-radius:.4rem;margin-top:.3rem;overflow:hidden;"><div class="m-co">Examiner</div><div class="m-co {{ $pd ? '' : 'on' }}">Country Representative</div><div class="m-co {{ $pd ? 'on' : '' }}" style="border-bottom:0">Programme Director</div></div>
        <div style="margin-top:.6rem;display:flex;gap:.4rem;"><span class="pill" style="padding:.3rem .8rem;">Reset Role</span><span class="pill" style="padding:.3rem .8rem;background:var(--brand);color:#fff;">Continue →</span></div>
      </div>
      <div class="m-box" style="padding:.7rem;">
        <div style="margin-bottom:.5rem;">Login as <strong>{{ $role }}</strong></div>
        <div class="bar" style="height:1.6rem;margin-bottom:.4rem;"></div><div class="bar" style="height:1.6rem;margin-bottom:.6rem;"></div>
        <span class="pill" style="padding:.3rem .9rem;background:var(--brand);color:#fff;">Login</span>
      </div>
    </div>
    <span class="pin p" style="left:.6rem;top:.6rem;">1</span><span class="pin p" style="left:50%;top:.6rem;">2</span>
  </div>
  <ul class="legend">
    <li><span class="p">1</span><span><strong>Choose your role</strong>: <em>{{ $role }}</em>. If you pick another role you will see “not authorized”; press <em>Change role</em> and choose again.</span></li>
    <li><span class="p">2</span><span><strong>Then your e-mail and password</strong>. It says which role you are logging in as, so check it before you enter them.</span></li>
  </ul>
  <p style="margin-top:1rem;">You land straight on <strong>Applications to review</strong>, which only ever shows what is yours: a Country Representative sees their own country, a Programme Director sees the applications to their own hospital. The first time, a short tour lights up each part of the page and says what it does. Press <strong>Show me around</strong> any time to see it again.</p>
  <div class="scr">
    <div class="m-tiles">
      <div class="m-tile"><b>12</b><span>To do</span></div><div class="m-tile q"><b>3</b><span>Questions</span></div><div class="m-tile a"><b>41</b><span>Approved</span></div><div class="m-tile r"><b>5</b><span>Rejected</span></div>
    </div>
    <span class="pin p" style="right:.7rem;top:.7rem;">3</span>
    <div class="bar" style="width:40%"></div>
  </div>
  <ul class="legend"><li><span class="p">3</span><span><strong>The four counters</strong>: what is waiting for you, which questions you asked are still open, and what is already approved or rejected. Click one to see only those.</span></li></ul>
</section>

<section class="step" id="s2">
  <h2><span class="n">2</span>Find the application</h2>
  <p>{{ $pd ? 'Your list shows the applications to your hospital.' : 'Your list shows the applications from your own country.' }} Every row is numbered, so you can see at a glance how many there are. Search for a name, e-mail or hospital, narrow the list, or click a column heading to sort it (click again to reverse).</p>
  <div class="scr">
    <div class="m-box" style="margin-bottom:.6rem;display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;"><div class="bar" style="height:1.6rem;flex:2;min-width:8rem;margin:0;"></div><span class="pill">Programme ▾</span><span class="pill">{{ $pd ? 'Intake' : 'Hospital' }} ▾</span><span class="pill" style="background:var(--brand);color:#fff;">Search</span></div>
    <div class="m-box"><table class="m"><thead><tr><th>#</th><th>Applicant</th><th>Programme</th><th class="on">Waiting ▼</th><th>Docs</th><th>Stage</th></tr></thead><tbody>
      <tr><td class="n">1</td><td><b>Amina Hassan</b> <span class="pill" style="background:#dcfce7;color:#166534;">Reply received</span></td><td>MCS General Surgery</td><td>3 d</td><td>6</td><td><span class="pill">Question</span></td></tr>
      <tr><td class="n">2</td><td><b>Peter Otieno</b></td><td>MCS General Surgery</td><td class="late">21 d</td><td>4</td><td><span class="pill">Application Received</span></td></tr>
      <tr><td class="n">3</td><td><b>Grace Mwale</b></td><td>FCS Paediatric Surgery</td><td>9 d</td><td>5</td><td><span class="pill">Application Received</span></td></tr></tbody></table></div>
    <span class="pin p" style="left:.6rem;top:.1rem;">1</span><span class="pin p" style="right:.2rem;top:3.2rem;">2</span><span class="pin p" style="right:.6rem;bottom:.6rem;">3</span>
  </div>
  <ul class="legend">
    <li><span class="p">1</span><span><strong>Search and filters</strong>: type part of a name, e-mail or hospital, or narrow by programme{{ $pd ? ' and intake' : ', hospital and intake' }}.</span></li>
    <li><span class="p">2</span><span><strong>Headings</strong>: click to sort by name, programme, hospital, how long it has waited, number of documents or stage. The red days have waited too long.</span></li>
    <li><span class="p">3</span><span><strong>A row</strong>: click anywhere on it to open the application. <em>Start reviewing</em> opens the first one for you.</span></li>
  </ul>
  <div class="tip"><strong>Replies come first.</strong> When you ask an applicant a question and they answer, the Secretariat adds what they sent. That application moves to the top of your list with a green <em>Reply received</em> tag, and the documents they sent are marked <em>Reply</em>. It stays there until you decide.@if(!$pd) If you look after more than one country, choose one from the list on the left, or use <em>One list</em> to see them all together.@endif</div>
</section>

<section class="step" id="s3">
  <h2><span class="n">3</span>Read the application</h2>
  <p>The path of the application sits in the header, right under the applicant's name, like in Salesforce. The steps it has reached are filled in maroon; Under review, Ask a question, Approve and Reject are the buttons.</p>
  <div class="scr">
    <div class="m-head"><div class="t"><div class="m-ico"></div><div><div style="color:var(--muted);font-size:.66rem;font-weight:700">APPLICATION · A. HASSAN – MCS GENERAL SURGERY</div><h4>Amina Hassan</h4></div></div>
      <div class="m-path m-acts"><span class="now">✓ Application Received</span><span class="now">⏳ Under review</span><span class="now">? Ask a question</span><span>✓ Approve</span><span>Invoiced</span><span>Complete</span><span>✕ Reject</span></div></div>
    <span class="pin p" style="right:1rem;top:5.2rem;">1</span>
  </div>
  <ul class="legend">
    <li><span class="p">1</span><span><strong>Your decision</strong>: mark as under review, ask the applicant a question, approve, or reject.</span></li>
  </ul>
  <div class="tip">Below the header, the applicant's details are on the left. Orange or red notes are things worth checking before you approve, for example no proof of a medical registration, or an earlier application from the same e-mail address.</div>
</section>

<section class="step" id="s4">
  <h2><span class="n">4</span>Look at the documents</h2>
  <p>Click a document to open it large in a popup. The page is zoomed onto the printed part, so a scan with wide white margins is still easy to read. If a scan came in sideways or upside down, <strong>turn it</strong> with the rotate buttons (or the <span class="key">R</span> and <span class="key">L</span> keys); it stays turned the next time you open it.</p>
  <div class="scr">
    <div class="m-docs"><div class="m-doc">Degree</div><div class="m-doc">Licence</div><div class="m-doc">CV</div></div>
    <div class="m-pop" style="margin-top:.7rem"><div class="tools"><span>− +</span><span>Fit width</span><span>⟲ ⟳ 0°</span><span>↗ ⬇ ✕</span></div><div class="page"></div></div>
    <span class="pin p" style="right:.6rem;top:.6rem;">1</span><span class="pin p" style="right:.6rem;top:11.2rem;">2</span>
  </div>
  <ul class="legend">
    <li><span class="p">1</span><span><strong>Thumbnails</strong>: click one to open it. The number keys <span class="key">1</span>–<span class="key">9</span> do the same.</span></li>
    <li><span class="p">2</span><span><strong>In the popup</strong>: <span class="key">R</span> / <span class="key">L</span> turn a sideways scan (it stays turned next time), <span class="key">+</span> <span class="key">−</span> zoom, <span class="key">F</span> switches between filling the width and showing the whole page, the arrow keys move to the next document, <span class="key">Esc</span> closes it.</span></li>
  </ul>
</section>

<section class="step" id="s5">
  <h2><span class="n">5</span>Decide, then confirm</h2>
  <p>Every button asks you to confirm first, so nothing is sent by accident.</p>
  <div class="scr"><div class="m-modal"><div class="h">Ask the applicant a question</div><div class="b"><div><b>Applicant</b> Amina Hassan · <b>Stage</b> Application Received → <b>Question</b></div><div class="m-note">Please upload a clear copy of your medical degree certificate.</div></div><div class="f"><span class="btn gr">Cancel</span><span class="btn as">Send question</span></div></div></div>
  <ul class="legend">
    <li><span class="p" style="background:var(--ok);color:#fff;box-shadow:none">✓</span><span><strong>Approve</strong>: the application moves on to the next stage in Salesforce.</span></li>
    <li><span class="p" style="background:var(--ask);color:#fff;box-shadow:none">?</span><span><strong>Ask a question</strong>: write what you need. It is added as a note the applicant and the Secretariat can read.</span></li>
    <li><span class="p" style="background:var(--bad);color:#fff;box-shadow:none">✕</span><span><strong>Reject</strong>: choose the reason and say why. Be specific, the applicant will read it.</span></li>
  </ul>
  <div class="tip">After you decide, you are brought back to the list of applications. <strong>Made a mistake?</strong> A bar appears there with <em>Undo</em>. Once Salesforce has already received it, ask the Secretariat to change it there.</div>
  <div class="help"><span><span class="key">A</span> Approve</span><span><span class="key">Q</span> Ask</span><span><span class="key">R</span> Reject</span><span><span class="key">J</span> / <span class="key">K</span> Next / previous</span><span><span class="key">?</span> All shortcuts</span></div>
</section>

<footer>Something not clear, or you cannot see an application you expected? Write to the COSECSA Secretariat.</footer>
</div>
<script>
  (function () { var r = document.documentElement, k = 'rv.guide.theme', t = localStorage.getItem(k) || (localStorage.getItem('theme') === 'dark' ? 'dark' : '');
    if (t) r.setAttribute('data-theme', t);
    document.getElementById('theme').onclick = function () { var dark = r.getAttribute('data-theme') ? r.getAttribute('data-theme') === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches; t = dark ? 'light' : 'dark'; r.setAttribute('data-theme', t); localStorage.setItem(k, t); }; })();
</script>
</body>
</html>
