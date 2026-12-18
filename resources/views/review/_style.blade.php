<style>
    /* ───────── theme: every colour on the review pages comes from these, so light and dark stay in step ───────── */
    :root {
        --rv-bg:#f4f6f9; --rv-surface:#ffffff; --rv-surface2:#f8fafc; --rv-hover:#f1f5f9; --rv-border:#e2e8f0; --rv-border2:#cbd5e1;
        --rv-text:#1f2937; --rv-muted:#6b7280; --rv-brand:#a02626; --rv-brand2:#7a1f1f; --rv-brand-text:#a02626; --rv-brand-soft:#fdf2f2;
        --rv-shadow:0 1px 3px rgba(15,23,42,.07), 0 1px 2px rgba(15,23,42,.04); --rv-shadow-lg:0 8px 24px rgba(15,23,42,.14);
        --rv-ok-bg:#dcfce7; --rv-ok-fg:#166534; --rv-warn-bg:#fef3c7; --rv-warn-fg:#92400e; --rv-bad-bg:#fee2e2; --rv-bad-fg:#991b1b;
        --rv-info-bg:#e0f2fe; --rv-info-fg:#075985; --rv-ask-bg:#ede9fe; --rv-ask-fg:#5b21b6; --rv-blue-bg:#dbeafe; --rv-blue-fg:#1e40af;
        --rv-thumb:#e5e7eb; --rv-stage:#525659; --rv-path-todo:#eef1f5; --rv-path-todo-fg:#64748b;
    }
    body.dark-mode {
        --rv-bg:#1a1a1a; --rv-surface:#2d3748; --rv-surface2:#273142; --rv-hover:#374151; --rv-border:#4a5568; --rv-border2:#64748b;
        --rv-text:#e5e7eb; --rv-muted:#a0aec0; --rv-brand:#c94a4a; --rv-brand2:#a02626; --rv-brand-text:#f29a9a; --rv-brand-soft:rgba(201,74,74,.14);
        --rv-shadow:0 1px 3px rgba(0,0,0,.5); --rv-shadow-lg:0 10px 30px rgba(0,0,0,.6);
        --rv-ok-bg:rgba(34,197,94,.16); --rv-ok-fg:#86efac; --rv-warn-bg:rgba(245,158,11,.17); --rv-warn-fg:#fcd34d; --rv-bad-bg:rgba(239,68,68,.18); --rv-bad-fg:#fca5a5;
        --rv-info-bg:rgba(56,189,248,.15); --rv-info-fg:#7dd3fc; --rv-ask-bg:rgba(139,92,246,.2); --rv-ask-fg:#c4b5fd; --rv-blue-bg:rgba(59,130,246,.2); --rv-blue-fg:#93c5fd;
        --rv-thumb:#1f2937; --rv-stage:#111827; --rv-path-todo:#374151; --rv-path-todo-fg:#9ca3af;
    }
    /* height:auto so a long list grows the page and the footer stays at the very end (AdminLTE pins .content-wrapper to 100%, and the footer then floats mid-page) */
    .rv-page { background:var(--rv-bg) !important; color:var(--rv-text); height:auto !important; }
    .rv-page a:not(.rv-btn):not(.btn) { color:var(--rv-brand-text); }
    .rv-page .text-muted, .modal .text-muted { color:var(--rv-muted) !important; }

    /* ───────── buttons ───────── */
    .rv-btn { display:inline-flex; align-items:center; justify-content:center; gap:.5rem; height:2.25rem; padding:0 1rem; border-radius:.55rem; border:1px solid transparent; font-weight:700; font-size:.88rem; line-height:1; cursor:pointer; white-space:nowrap;
              transition:transform .12s ease, box-shadow .12s ease, background .12s ease, border-color .12s ease, filter .12s ease; text-decoration:none !important; user-select:none; }
    .rv-btn:hover { transform:translateY(-1px); } .rv-btn:active { transform:translateY(0); filter:brightness(.96); }
    .rv-btn:focus-visible { outline:3px solid rgba(59,130,246,.45); outline-offset:2px; }
    .rv-btn[disabled], .rv-btn.disabled { opacity:.45; pointer-events:none; }
    .rv-btn i { font-size:.95em; }
    .rv-btn kbd { background:rgba(255,255,255,.22); color:inherit; border-radius:4px; font-size:.66rem; padding:.12rem .34rem; font-weight:700; box-shadow:none; margin-left:.1rem; }
    .rv-btn.sm { height:1.95rem; padding:0 .75rem; font-size:.82rem; border-radius:.5rem; } .rv-btn.xs { height:1.6rem; padding:0 .55rem; font-size:.75rem; border-radius:.45rem; }
    .rv-btn.icon { width:2.25rem; padding:0; } .rv-btn.icon.sm { width:1.95rem; }
    .rv-btn, .rv-btn:hover, .rv-btn:focus { text-decoration:none !important; }
    .rv-btn.neutral { background:var(--rv-surface); color:var(--rv-text) !important; border-color:var(--rv-border2); box-shadow:var(--rv-shadow); }
    .rv-btn.neutral:hover { background:var(--rv-hover); border-color:var(--rv-brand); color:var(--rv-brand-text) !important; }
    .rv-btn.brand { background:linear-gradient(180deg,var(--rv-brand),var(--rv-brand2)); color:#fff !important; box-shadow:0 2px 6px rgba(160,38,38,.35); } .rv-btn.brand:hover { box-shadow:0 4px 12px rgba(160,38,38,.45); color:#fff; }
    .rv-btn.success { background:linear-gradient(180deg,#27ae60,#1a8a4a); color:#fff !important; box-shadow:0 2px 6px rgba(26,138,74,.4); } .rv-btn.success:hover { box-shadow:0 4px 12px rgba(26,138,74,.5); color:#fff; }
    .rv-btn.danger { background:linear-gradient(180deg,#d64545,#b02a2a); color:#fff !important; box-shadow:0 2px 6px rgba(176,42,42,.4); } .rv-btn.danger:hover { box-shadow:0 4px 12px rgba(176,42,42,.5); color:#fff; }
    .rv-btn.ask { background:var(--rv-ask-bg); color:var(--rv-ask-fg) !important; border-color:rgba(124,58,237,.45); } .rv-btn.ask:hover { background:#7c3aed; border-color:#7c3aed; color:#fff !important; box-shadow:0 4px 12px rgba(124,58,237,.4); }
    .rv-btn.blue { background:var(--rv-blue-bg); color:var(--rv-blue-fg) !important; border-color:rgba(59,130,246,.45); } .rv-btn.blue:hover { background:#2563eb; border-color:#2563eb; color:#fff !important; box-shadow:0 4px 12px rgba(37,99,235,.4); }
    .rv-btn.ghost { background:transparent; color:var(--rv-muted) !important; } .rv-btn.ghost:hover { background:var(--rv-hover); color:var(--rv-text) !important; }
    .rv-split { width:1px; align-self:stretch; background:var(--rv-border); margin:0 .15rem; }

    /* ───────── generic pieces ───────── */
    .rv-card { background:var(--rv-surface); border:1px solid var(--rv-border); border-radius:.8rem; margin-bottom:.85rem; box-shadow:var(--rv-shadow); overflow:hidden; color:var(--rv-text); }
    .rv-card > summary, .rv-card > .rv-card-head { padding:.7rem 1rem; font-weight:800; font-size:.78rem; letter-spacing:.06em; text-transform:uppercase; color:var(--rv-brand-text); display:flex; align-items:center; gap:.5rem; background:var(--rv-surface2); border-bottom:1px solid var(--rv-border); list-style:none; }
    .rv-card > summary { cursor:pointer; } .rv-card > summary::-webkit-details-marker { display:none; }
    .rv-card > summary:after { content:'\f078'; font-family:'Font Awesome 5 Free'; font-weight:900; margin-left:auto; font-size:.65rem; color:var(--rv-muted); transition:transform .15s; } .rv-card[open] > summary:after { transform:rotate(180deg); }
    .rv-card-body { padding:.8rem 1rem; }
    .rv-pill { display:inline-block; padding:.12rem .7rem; border-radius:20px; font-size:.73rem; font-weight:700; white-space:nowrap; background:var(--rv-hover); color:var(--rv-muted); }
    .rv-pill.received { background:var(--rv-warn-bg); color:var(--rv-warn-fg); } .rv-pill.review { background:var(--rv-blue-bg); color:var(--rv-blue-fg); } .rv-pill.question { background:var(--rv-ask-bg); color:var(--rv-ask-fg); }
    .rv-pill.approved { background:var(--rv-ok-bg); color:var(--rv-ok-fg); } .rv-pill.rejected { background:var(--rv-bad-bg); color:var(--rv-bad-fg); }
    .rv-kv { display:grid; grid-template-columns:minmax(110px,42%) 1fr; gap:.4rem .9rem; margin:0; font-size:.88rem; }
    .rv-kv dt { color:var(--rv-muted); font-weight:600; } .rv-kv dd { margin:0; color:var(--rv-text); word-break:break-word; } .rv-kv dd.no { color:var(--rv-bad-fg); font-weight:800; }
    .rv-note { background:var(--rv-surface); color:var(--rv-text); border:1px solid var(--rv-border); border-radius:8px; padding:.55rem .8rem; margin-top:.45rem; white-space:pre-line; font-size:.9rem; }
    .rv-note small { display:block; color:var(--rv-muted); margin-bottom:.15rem; white-space:normal; }
    .rv-toast { position:fixed; left:50%; bottom:2rem; transform:translateX(-50%); background:#111827; color:#fff; border-radius:12px; padding:.7rem 1.1rem; z-index:2000; box-shadow:var(--rv-shadow-lg); display:none; gap:1rem; align-items:center; max-width:92vw; font-weight:600; }
    .rv-toast a { color:#fcd34d; font-weight:800; cursor:pointer; }

    /* ───────── queue ───────── */
    .rv-tiles { display:grid; grid-template-columns:repeat(4,1fr); gap:.75rem; margin-bottom:1rem; }
    .rv-tile { background:var(--rv-surface); border:1px solid var(--rv-border); border-radius:.8rem; padding:.85rem 1.05rem; text-decoration:none !important; color:var(--rv-text) !important; box-shadow:var(--rv-shadow); position:relative; overflow:hidden; display:block; transition:transform .12s, box-shadow .12s; }
    .rv-tile:before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--rv-border2); }
    .rv-tile:hover { transform:translateY(-2px); box-shadow:var(--rv-shadow-lg); }
    .rv-tile.active { border-color:var(--rv-brand); background:var(--rv-brand-soft); } .rv-tile.active:before { background:var(--rv-brand); }
    .rv-tile .n { font-size:1.75rem; font-weight:800; line-height:1.1; } .rv-tile .l { font-size:.7rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--rv-muted); }
    .rv-tile.t-todo:before { background:#f59e0b; } .rv-tile.t-question:before { background:#8b5cf6; } .rv-tile.t-approved:before { background:#22c55e; } .rv-tile.t-rejected:before { background:#ef4444; }
    @media (max-width:767px) { .rv-tiles { grid-template-columns:repeat(2,1fr); } }

    .rv-filters { display:flex; flex-wrap:wrap; gap:.6rem; align-items:flex-end; padding:.85rem 1rem; }
    .rv-filters label { display:block; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--rv-muted); margin:0 0 .2rem; }
    .rv-page .form-control, .rv-page select.form-control, .modal .form-control { background:var(--rv-surface); color:var(--rv-text); border:1px solid var(--rv-border2); border-radius:.5rem; }
    .rv-page .form-control:focus, .modal .form-control:focus { border-color:var(--rv-brand); box-shadow:0 0 0 3px rgba(160,38,38,.18); background:var(--rv-surface); color:var(--rv-text); }
    .rv-page .form-control::placeholder { color:var(--rv-muted); }
    .rv-filters label.rv-late { display:inline-flex; align-items:center; gap:.4rem; font-size:.85rem; color:var(--rv-text); cursor:pointer; margin:0 0 .35rem; font-weight:600; text-transform:none; letter-spacing:0; }

    .rv-split-view { display:grid; grid-template-columns:250px minmax(0,1fr); gap:1rem; align-items:start; }
    .rv-rail { position:sticky; top:.6rem; max-height:calc(100vh - 1.2rem); display:flex; flex-direction:column; margin:0; }
    .rv-rail .rv-card-head { justify-content:space-between; }
    .rv-rail-search { padding:.55rem .6rem .35rem; } .rv-rail-search input { height:2rem; font-size:.84rem; }
    .rv-rail-list { overflow:auto; padding:.25rem .45rem .6rem; }
    .rv-co { display:block; width:100%; text-align:left; background:transparent; border:0; border-radius:.55rem; padding:.45rem .6rem; color:var(--rv-text); cursor:pointer; margin-bottom:2px; position:relative; }
    .rv-co:hover { background:var(--rv-hover); } .rv-co.active { background:var(--rv-brand-soft); box-shadow:inset 3px 0 0 var(--rv-brand); }
    .rv-co .top { display:flex; align-items:center; gap:.5rem; font-size:.88rem; font-weight:600; } .rv-co .top .name { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .rv-co .cnt { font-weight:800; font-size:.8rem; background:var(--rv-hover); color:var(--rv-text); border-radius:20px; padding:.05rem .55rem; } .rv-co.active .cnt { background:var(--rv-brand); color:#fff; }
    .rv-co .bar { height:4px; border-radius:4px; background:var(--rv-hover); margin-top:.35rem; overflow:hidden; display:flex; } .rv-co .bar i { display:block; height:100%; background:var(--rv-brand); opacity:.75; } .rv-co .bar i.late { background:#ef4444; opacity:1; }
    .rv-co .sub { font-size:.7rem; color:var(--rv-muted); margin-top:.15rem; } .rv-co .sub b { color:var(--rv-bad-fg); }
    .rv-co.all .top { font-weight:800; }
    .rv-co-select { display:none; }
    @media (max-width:991px) { .rv-split-view { grid-template-columns:1fr; } .rv-rail { display:none; } .rv-co-select { display:block; margin-bottom:.75rem; } }

    .rv-listhead { display:flex; align-items:center; gap:.6rem; padding:.7rem 1rem; border-bottom:1px solid var(--rv-border); background:var(--rv-surface2); font-weight:800; color:var(--rv-text); }
    .rv-listhead small { color:var(--rv-muted); font-weight:600; }
    table.rv-table { width:100%; margin:0; color:var(--rv-text); border-collapse:separate; border-spacing:0; }
    table.rv-table th { font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--rv-muted); border:0; border-bottom:1px solid var(--rv-border); padding:.6rem .7rem; white-space:nowrap; background:var(--rv-surface); }
    table.rv-table td { vertical-align:middle; padding:.65rem .7rem; font-size:.88rem; border:0; border-bottom:1px solid var(--rv-border); background:var(--rv-surface); color:var(--rv-text); }
    table.rv-table tr.rv-row { cursor:pointer; } table.rv-table tr.rv-row:hover td { background:var(--rv-hover); }
    tr.rv-group td { background:var(--rv-surface2) !important; cursor:pointer; padding:.55rem .9rem; font-weight:700; border-top:1px solid var(--rv-border2); }
    tr.rv-group:hover td { background:var(--rv-hover) !important; }
    .rv-wait { font-weight:800; } .rv-wait.late { color:var(--rv-bad-fg); } .rv-wait.soon { color:var(--rv-warn-fg); }
    .rv-reply { display:inline-block; font-size:.68rem; font-weight:700; padding:.05rem .5rem; border-radius:999px; background:var(--rv-ok-bg); color:var(--rv-ok-fg); white-space:nowrap; vertical-align:middle; }
    .rv-replybar { display:flex; gap:.75rem; align-items:flex-start; background:var(--rv-ok-bg); border:1px solid rgba(34,197,94,.35); border-left:4px solid #16a34a; border-radius:.8rem; padding:.8rem 1.1rem; margin-bottom:.85rem; color:var(--rv-text); } .rv-replybar > i { color:var(--rv-ok-fg); margin-top:.2rem; }
    tr.has-reply > td:first-child { box-shadow: inset 3px 0 0 #16a34a; }
    .rv-mine { display:inline-block; font-size:.7rem; padding:.05rem .5rem; border-radius:4px; background:var(--rv-hover); color:var(--rv-muted); border:1px dashed var(--rv-border2); margin-top:.25rem; } .rv-mine.bad { background:var(--rv-bad-bg); color:var(--rv-bad-fg); border-color:transparent; }
    .rv-empty { padding:3rem 1.5rem; text-align:center; color:var(--rv-muted); } .rv-empty i { display:block; font-size:2rem; margin-bottom:.6rem; color:var(--rv-border2); }

    /* ───────── review page: top bar, header, stage path ───────── */
    .rv-top { position:sticky; top:0; z-index:30; background:var(--rv-bg); padding:.55rem 0 .65rem; margin:0 0 .6rem; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; border-bottom:1px solid var(--rv-border); }
    .rv-top .sp { flex:1 1 20px; } .rv-pos { font-weight:800; color:var(--rv-muted); font-size:.85rem; padding:0 .3rem; }
    .rv-top .locked { color:var(--rv-muted); font-size:.9rem; font-weight:600; }
    .rv-head { background:var(--rv-surface); border:1px solid var(--rv-border); border-radius:.9rem; box-shadow:var(--rv-shadow); margin-bottom:.85rem; overflow:hidden; color:var(--rv-text); }
    .rv-head-top { display:flex; gap:1rem; align-items:center; padding:1rem 1.25rem .85rem; flex-wrap:wrap; }
    .rv-ico { width:3.1rem; height:3.1rem; border-radius:.75rem; background:linear-gradient(135deg,var(--rv-brand),var(--rv-brand2)); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex:0 0 3.1rem; box-shadow:0 3px 8px rgba(160,38,38,.35); }
    .rv-head .cap { font-size:.74rem; letter-spacing:.06em; text-transform:uppercase; color:var(--rv-muted); font-weight:700; }
    .rv-head h3 { margin:0; font-size:1.4rem; font-weight:800; color:var(--rv-text); line-height:1.2; }
    .rv-meta { display:flex; flex-wrap:wrap; gap:.4rem 1.2rem; color:var(--rv-muted); font-size:.87rem; padding:0 1.25rem .9rem; }
    .rv-meta i { color:var(--rv-brand-text); width:1rem; text-align:center; margin-right:.3rem; } .rv-meta strong { color:var(--rv-text); }
    .rv-flags { display:flex; flex-wrap:wrap; gap:.4rem; padding:0 1.25rem 1rem; }
    .rv-flag { font-size:.8rem; padding:.3rem .7rem; border-radius:8px; display:inline-flex; gap:.45rem; align-items:flex-start; line-height:1.3; font-weight:600; }
    .rv-flag.danger { background:var(--rv-bad-bg); color:var(--rv-bad-fg); } .rv-flag.warn { background:var(--rv-warn-bg); color:var(--rv-warn-fg); } .rv-flag.info { background:var(--rv-info-bg); color:var(--rv-info-fg); } .rv-flag.ok { background:var(--rv-ok-bg); color:var(--rv-ok-fg); }

    .rv-path { list-style:none; margin:0; padding:.2rem 1.25rem 1.1rem; display:flex; overflow-x:auto; gap:0; }
    .rv-path li { flex:1 1 0; min-width:7.2rem; position:relative; height:2.5rem; display:flex; align-items:center; justify-content:center; font-size:.8rem; font-weight:700; padding:0 1.1rem 0 1.4rem; margin-right:-.55rem; color:var(--rv-path-todo-fg); background:var(--rv-path-todo); clip-path:polygon(0 0,calc(100% - .85rem) 0,100% 50%,calc(100% - .85rem) 100%,0 100%,.85rem 50%); text-align:center; white-space:nowrap; }
    .rv-path li:first-child { clip-path:polygon(0 0,calc(100% - .85rem) 0,100% 50%,calc(100% - .85rem) 100%,0 100%); border-radius:2rem 0 0 2rem; padding-left:1.1rem; }
    .rv-path li.done { background:var(--rv-brand); color:#fff; opacity:.85; } .rv-path li.now { background:var(--rv-brand2); color:#fff; box-shadow:inset 0 0 0 100px rgba(0,0,0,.12); }
    body.dark-mode .rv-path li.now { background:#fff; color:#1f2937; box-shadow:none; }
    .rv-path li.end-bad { background:#b91c1c; color:#fff; } .rv-path li.end-neutral { background:#4b5563; color:#fff; }
    .rv-path li i { font-size:.85rem; }

    .rv-why { background:var(--rv-warn-bg); border:1px solid rgba(245,158,11,.35); border-left:4px solid #f59e0b; border-radius:.8rem; padding:.85rem 1.1rem; margin-bottom:.85rem; color:var(--rv-text); }
    .rv-why.rejected { background:var(--rv-bad-bg); border-color:rgba(239,68,68,.35); border-left-color:#dc2626; } .rv-why.question { background:var(--rv-ask-bg); border-color:rgba(124,58,237,.3); border-left-color:#7c3aed; }
    .rv-why h6 { margin:0 0 .35rem; font-size:.74rem; text-transform:uppercase; letter-spacing:.06em; font-weight:800; color:var(--rv-text); }
    .rv-pending { background:var(--rv-blue-bg); border:1px solid rgba(59,130,246,.35); border-radius:.8rem; padding:.75rem 1.1rem; margin-bottom:.85rem; display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; color:var(--rv-text); }
    .rv-pending.failed, .rv-pending.conflict { background:var(--rv-bad-bg); border-color:rgba(239,68,68,.35); }
    .rv-tl { list-style:none; margin:0; padding:0 0 0 .4rem; border-left:2px solid var(--rv-border); } .rv-tl li { position:relative; padding:0 0 .85rem 1rem; font-size:.86rem; }
    .rv-tl li:before { content:''; position:absolute; left:-.62rem; top:.3rem; width:.7rem; height:.7rem; border-radius:50%; background:var(--rv-border2); border:2px solid var(--rv-surface); } .rv-tl li.decision:before { background:var(--rv-brand); } .rv-tl li small { color:var(--rv-muted); display:block; }

    /* documents */
    .rv-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(270px,1fr)); gap:.9rem; padding:.9rem; }
    .rv-thumb { border:1px solid var(--rv-border); border-radius:12px; overflow:hidden; background:var(--rv-surface); cursor:pointer; transition:box-shadow .15s, border-color .15s, transform .15s; }
    .rv-thumb:hover { box-shadow:var(--rv-shadow-lg); border-color:var(--rv-brand); transform:translateY(-2px); }
    .rv-tbox { position:relative; height:390px; background:var(--rv-thumb); overflow:hidden; }
    .rv-tbox img { position:absolute; left:50%; top:50%; border:0; background:#fff; max-width:none; transform-origin:center; }
    .rv-tbox canvas { position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); background:#fff; box-shadow:0 1px 6px rgba(0,0,0,.3); }
    .rv-tbox .over { position:absolute; inset:0; z-index:2; display:flex; align-items:flex-end; justify-content:center; padding-bottom:.7rem; background:linear-gradient(transparent 65%, rgba(0,0,0,.5)); opacity:0; transition:opacity .15s; color:#fff; font-weight:700; font-size:.85rem; }
    .rv-thumb:hover .over { opacity:1; }
    .rv-tbox .big { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--rv-muted); gap:.4rem; }
    .rv-tcap { padding:.55rem .8rem; font-size:.84rem; display:flex; gap:.6rem; align-items:center; border-top:1px solid var(--rv-border); }
    .rv-tcap .n { background:var(--rv-brand); color:#fff; border-radius:50%; width:1.55rem; height:1.55rem; flex:0 0 1.55rem; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:.78rem; }
    .rv-tcap .t { font-weight:700; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--rv-text); } .rv-tcap small { display:block; color:var(--rv-muted); font-weight:500; }

    /* modals (document popup, decisions, shortcuts) */
    .modal-content { background:var(--rv-surface); color:var(--rv-text); border:1px solid var(--rv-border); }
    .modal-header, .modal-footer { border-color:var(--rv-border); } .modal-header .close { color:var(--rv-text); text-shadow:none; opacity:.7; }
    .rv-mh { display:flex; align-items:center; gap:.85rem; padding:1.1rem 1.25rem; border-bottom:1px solid var(--rv-border); }
    .rv-mh .ic { width:2.8rem; height:2.8rem; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.2rem; color:#fff; flex:0 0 2.8rem; }
    .rv-mh .ic.approve { background:linear-gradient(135deg,#27ae60,#1a8a4a); } .rv-mh .ic.reject { background:linear-gradient(135deg,#d64545,#b02a2a); } .rv-mh .ic.question { background:linear-gradient(135deg,#8b5cf6,#6d28d9); } .rv-mh .ic.review { background:linear-gradient(135deg,#3b82f6,#1d4ed8); }
    .rv-mh h5 { margin:0; font-weight:800; font-size:1.1rem; } .rv-mh .who { color:var(--rv-muted); font-size:.85rem; }
    .rv-sum { background:var(--rv-surface2); border:1px solid var(--rv-border); border-radius:.7rem; padding:.7rem .9rem; font-size:.88rem; margin-bottom:.8rem; } .rv-sum div { display:flex; gap:.6rem; padding:.1rem 0; } .rv-sum span:first-child { color:var(--rv-muted); min-width:5.5rem; }
    .rv-confirm-note { display:flex; gap:.6rem; align-items:flex-start; background:var(--rv-info-bg); color:var(--rv-info-fg); border-radius:.7rem; padding:.65rem .85rem; font-size:.86rem; font-weight:600; margin-bottom:.8rem; }
    .rv-phrases { display:flex; flex-wrap:wrap; gap:.35rem; margin-bottom:.5rem; }
    .rv-phrase { border:1px solid var(--rv-border2); background:var(--rv-surface2); color:var(--rv-text); border-radius:20px; padding:.18rem .75rem; font-size:.78rem; cursor:pointer; } .rv-phrase:hover { background:var(--rv-brand-soft); border-color:var(--rv-brand); }
    #rvDoc .modal-dialog { max-width:96vw; margin:.6rem auto; } #rvDoc .modal-content { height:calc(100vh - 1.2rem); border-radius:.7rem; overflow:hidden; }
    #rvDoc .rv-vtools { display:flex; align-items:center; gap:.4rem; padding:.55rem .85rem; flex-wrap:wrap; border-bottom:1px solid var(--rv-border); background:var(--rv-surface); }
    #rvDoc .rv-vtools .title { font-weight:800; flex:1 1 160px; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--rv-text); }
    #rvDoc .rv-vtools .grp { display:inline-flex; gap:.25rem; margin-left:.4rem; }
    .rv-stage { flex:1; background:var(--rv-stage); overflow:auto; position:relative; }
    .rv-stage iframe.rv-fallback { width:100%; height:100%; border:0; background:#fff; }
    .rv-pages { padding:14px 0; display:flex; flex-direction:column; align-items:center; gap:12px; min-width:max-content; margin:0 auto; } .rv-page-c { background:#fff; box-shadow:0 2px 10px rgba(0,0,0,.45); flex:0 0 auto; }
    .rv-imgwrap { position:relative; margin:14px auto; } .rv-imgwrap img { position:absolute; left:50%; top:50%; max-width:none; background:#fff; transform-origin:center; }
    .rv-stage .none { color:#e5e7eb; padding:4rem 1.5rem; text-align:center; }
    .rv-stage .arrow { position:fixed; top:50%; z-index:5; width:2.8rem; height:2.8rem; border-radius:50%; border:0; background:rgba(0,0,0,.5); color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:background .12s, transform .12s; }
    .rv-stage .arrow.l { left:1.4vw; } .rv-stage .arrow.r { right:1.4vw; } .rv-stage .arrow:hover { background:var(--rv-brand); transform:scale(1.08); }
    .rv-rot { font-size:.74rem; font-weight:800; }
    @media (max-width:991px) { #rvDoc .modal-dialog { max-width:100vw; margin:0; } #rvDoc .modal-content { height:100vh; border-radius:0; } .rv-tbox { height:330px; } .rv-path li { min-width:6rem; font-size:.74rem; } }

    /* ───────── round two: decision row in the header, numbered + sortable table, smaller popup, first-visit guide ───────── */
    .rv-btn.lg { height:2.7rem; padding:0 1.25rem; font-size:.95rem; border-radius:.65rem; }
    /* the stage path with the decisions in it: steps reached are filled maroon (the current one deepest), the rest outlined */
    .rv-acts { padding:.15rem 1.25rem .85rem; }
    .rv-acts li { flex:1 1 0; min-width:7.4rem !important; margin-right:-.4rem !important; padding:0 !important; cursor:pointer; height:2.3rem !important; clip-path:none !important; background:transparent !important; box-shadow:none !important; border-radius:0 !important; --rv-act-line:var(--rv-border2); --ic:var(--rv-muted);
        filter:drop-shadow(1px 0 0 var(--rv-act-line)) drop-shadow(-1px 0 0 var(--rv-act-line)) drop-shadow(0 1px 0 var(--rv-act-line)) drop-shadow(0 -1px 0 var(--rv-act-line)); transition:filter .15s; }
    .rv-acts li.rv-step { flex-grow:1.35; cursor:default; }
    .rv-acts li:hover { z-index:2; }
    .rv-acts li:has([data-decide=approve]) { --ic:#16a34a; } .rv-acts li:has([data-decide=review]) { --ic:#2563eb; } .rv-acts li:has([data-decide=question]) { --ic:#7c3aed; } .rv-acts li:has([data-decide=reject]) { --ic:#dc2626; }
    .rv-acts li button, .rv-acts li.rv-step span { appearance:none; border:0; margin:0; width:100%; height:100%; display:flex; align-items:center; justify-content:center; gap:.45rem; padding:0 .9rem 0 1.15rem; font:inherit; font-size:.8rem; font-weight:700; letter-spacing:.01em; color:var(--rv-text); background:var(--rv-surface); cursor:inherit; white-space:nowrap; outline:0;
        clip-path:polygon(0 0,calc(100% - .65rem) 0,100% 50%,calc(100% - .65rem) 100%,0 100%,.65rem 50%); transition:background .15s, color .15s; }
    .rv-acts li.rv-step span { color:var(--rv-muted); }
    .rv-acts li:first-child button, .rv-acts li:first-child span { padding-left:.9rem; border-radius:2rem 0 0 2rem; clip-path:polygon(0 0,calc(100% - .65rem) 0,100% 50%,calc(100% - .65rem) 100%,0 100%); }
    .rv-acts li button i { font-size:.78rem; color:var(--rv-muted); transition:color .15s; } .rv-acts li span i { font-size:.75rem; }
    .rv-acts li:hover button:not(:disabled), .rv-acts li button:focus-visible { background:var(--rv-hover); } .rv-acts li:hover button:not(:disabled) i, .rv-acts li button:focus-visible i { color:var(--ic); }
    .rv-acts li:has(button:disabled) { cursor:not-allowed; } .rv-acts li button:disabled { background:var(--rv-surface2); color:var(--rv-muted); opacity:.65; }
    /* reached: maroon, white text; the current step is the deepest */
    .rv-acts li.reached { --rv-act-line:var(--rv-brand); } .rv-acts li.reached.now { --rv-act-line:var(--rv-brand2); }
    .rv-acts li.reached button, .rv-acts li.reached span, .rv-acts li.reached button:disabled { background:var(--rv-brand); color:#fff; opacity:1; } .rv-acts li.reached button i, .rv-acts li.reached span i { color:#fff !important; }
    .rv-acts li.reached.now button, .rv-acts li.reached.now span, .rv-acts li.reached.now button:disabled { background:var(--rv-brand2); font-weight:800; }
    .rv-acts li.reached:hover button:not(:disabled) { background:var(--rv-brand2); color:#fff; }
    body.dark-mode .rv-acts li.reached.now button, body.dark-mode .rv-acts li.reached.now span, body.dark-mode .rv-acts li.reached.now button:disabled { background:#8f2222; }
    @media (max-width:640px) { .rv-acts li button i { display:none; } }
    .rv-decide.locked { display:flex; color:var(--rv-muted); font-weight:600; font-size:.9rem; gap:.6rem; align-items:center; padding:.6rem .9rem; margin:0 1.25rem .6rem; border:1px dashed var(--rv-border2); border-radius:.7rem; }
    #rvDoc .modal-dialog { max-width:min(1080px,94vw); }
    #rvFit span { margin-left:.1rem; }

    table.rv-table th.rv-sortable { cursor:pointer; user-select:none; } table.rv-table th.rv-sortable:hover { color:var(--rv-text); }
    table.rv-table th.rv-sortable i { margin-left:.3rem; opacity:.35; font-size:.7rem; } table.rv-table th.rv-sortable.on { color:var(--rv-brand-text); } table.rv-table th.rv-sortable.on i { opacity:1; }
    table.rv-table .rv-n { width:2.6rem; text-align:right; color:var(--rv-muted); font-weight:700; font-variant-numeric:tabular-nums; padding-right:.4rem; }
    table.rv-table .rv-col-country { display:none; } table.rv-table.flat .rv-col-country { display:table-cell; }
    .rv-seg { display:inline-flex; border:1px solid var(--rv-border2); border-radius:.5rem; overflow:hidden; } .rv-seg button { border:0; background:var(--rv-surface); color:var(--rv-muted); font-size:.75rem; font-weight:700; padding:.2rem .65rem; cursor:pointer; }
    .rv-seg button.on { background:var(--rv-brand); color:#fff; }

    /* guided tour: a lit-up spot, a note beside it */
    .rv-tour-dim { position:fixed; inset:0; z-index:2000; background:transparent; }
    .rv-tour-spot { position:fixed; z-index:2001; border-radius:.7rem; box-shadow:0 0 0 9999px rgba(8,12,24,.66), 0 0 0 3px #fbbf24; pointer-events:none; transition:all .25s ease; }
    .rv-tour-pop { position:fixed; z-index:2002; width:min(340px,calc(100vw - 24px)); background:var(--rv-surface); color:var(--rv-text); border:1px solid var(--rv-border2); border-radius:.85rem; box-shadow:var(--rv-shadow-lg); padding:1rem 1.1rem .9rem; }
    .rv-tour-pop h6 { margin:0 0 .3rem; font-size:1rem; font-weight:800; } .rv-tour-pop p { margin:0 0 .8rem; font-size:.9rem; line-height:1.45; color:var(--rv-text); }
    .rv-tour-pop .foot { display:flex; align-items:center; gap:.5rem; } .rv-tour-pop .foot .sp { flex:1; } .rv-tour-pop .step { font-size:.75rem; font-weight:700; color:var(--rv-muted); }
    .rv-tour-pop a.skip { font-size:.78rem; color:var(--rv-muted) !important; cursor:pointer; text-decoration:underline; }
    .rv-tour-pop .guide { display:block; margin-top:.7rem; padding-top:.6rem; border-top:1px solid var(--rv-border); font-size:.8rem; }
</style>
