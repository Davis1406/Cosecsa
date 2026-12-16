<style>
    .rv-tiles { display:grid; grid-template-columns:repeat(4,1fr); gap:.75rem; margin-bottom:1rem; }
    .rv-tile { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; padding:.8rem 1rem; text-decoration:none !important; color:#2d2d2d; box-shadow:0 1px 3px rgba(0,0,0,.05); border-bottom:3px solid transparent; display:block; }
    .rv-tile:hover { box-shadow:0 3px 10px rgba(0,0,0,.1); }
    .rv-tile.active { border-bottom-color:#a02626; background:#fff8f8; }
    .rv-tile .n { font-size:1.7rem; font-weight:700; line-height:1.1; }
    .rv-tile .l { font-size:.72rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6b7280; }
    @media (max-width:767px) { .rv-tiles { grid-template-columns:repeat(2,1fr); } }

    .rv-pill { display:inline-block; padding:.1rem .65rem; border-radius:20px; font-size:.74rem; font-weight:700; white-space:nowrap; background:#e5e7eb; color:#374151; }
    .rv-pill.received { background:#fef3c7; color:#92400e; } .rv-pill.review { background:#dbeafe; color:#1e40af; } .rv-pill.question { background:#ede9fe; color:#5b21b6; }
    .rv-pill.approved { background:#dcfce7; color:#166534; } .rv-pill.rejected { background:#fee2e2; color:#991b1b; }
    .rv-wait { font-weight:700; } .rv-wait.late { color:#b91c1c; } .rv-wait.soon { color:#b45309; }
    .rv-mine { display:inline-block; font-size:.72rem; padding:.05rem .5rem; border-radius:4px; background:#f3f4f6; color:#4b5563; border:1px dashed #9ca3af; margin-top:.2rem; }
    .rv-mine.bad { background:#fee2e2; color:#991b1b; border-color:#fca5a5; }
    .rv-chip { border:1px solid #d1d5db; background:#fff; border-radius:20px; padding:.2rem .8rem; font-size:.82rem; cursor:pointer; } .rv-chip b { color:#a02626; margin-left:.25rem; } .rv-chip.active { background:#a02626; color:#fff; border-color:#a02626; } .rv-chip.active b { color:#fff; }
    tr.rv-group td { background:#f3f4f6; cursor:pointer; padding:.5rem .9rem; border-top:2px solid #e5e7eb; } tr.rv-group:hover td { background:#e9ecef; }
    table.rv-table tbody tr { cursor:pointer; } table.rv-table tbody tr.rv-row:hover { background:#fafafa; }
    table.rv-table td { vertical-align:middle; }

    /* review page */
    .rv-pos { font-weight:700; color:#6b7280; font-size:.85rem; padding:0 .4rem; }
    .rv-head { background:#fff; border:1px solid #e2e8f0; border-left:4px solid #a02626; border-radius:.75rem; padding:1rem 1.25rem; margin-bottom:.75rem; }
    .rv-head h3 { margin:0; font-size:1.35rem; color:#2d2d2d; }
    .rv-meta { display:flex; flex-wrap:wrap; gap:.35rem 1.1rem; color:#4b5563; font-size:.86rem; margin-top:.4rem; }
    .rv-meta i { color:#a02626; width:1rem; text-align:center; margin-right:.25rem; }
    .rv-flags { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.7rem; }
    .rv-flag { font-size:.8rem; padding:.25rem .65rem; border-radius:8px; display:inline-flex; gap:.4rem; align-items:flex-start; line-height:1.3; }
    .rv-flag.danger { background:#fee2e2; color:#991b1b; } .rv-flag.warn { background:#fef3c7; color:#92400e; } .rv-flag.info { background:#e0f2fe; color:#075985; } .rv-flag.ok { background:#dcfce7; color:#166534; }
    .rv-why { background:#fffbeb; border:1px solid #fde68a; border-left:4px solid #f59e0b; border-radius:.75rem; padding:.8rem 1.1rem; margin-bottom:.75rem; }
    .rv-why.rejected { background:#fef2f2; border-color:#fecaca; border-left-color:#dc2626; } .rv-why.question { background:#f5f3ff; border-color:#ddd6fe; border-left-color:#7c3aed; }
    .rv-why h6 { margin:0 0 .4rem; font-size:.78rem; text-transform:uppercase; letter-spacing:.05em; font-weight:800; }
    .rv-note { background:#fff; border:1px solid rgba(0,0,0,.08); border-radius:8px; padding:.5rem .75rem; margin-top:.4rem; white-space:pre-line; font-size:.9rem; }
    .rv-note small { display:block; color:#6b7280; margin-bottom:.15rem; white-space:normal; }
    .rv-pending { background:#eff6ff; border:1px solid #bfdbfe; border-radius:.75rem; padding:.7rem 1.1rem; margin-bottom:.75rem; display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; }
    .rv-pending.failed, .rv-pending.conflict { background:#fef2f2; border-color:#fecaca; }

    .rv-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; margin-bottom:.75rem; box-shadow:0 1px 3px rgba(0,0,0,.05); overflow:hidden; }
    .rv-card > summary, .rv-card > .rv-card-head { padding:.65rem 1rem; font-weight:700; color:#a02626; cursor:pointer; list-style:none; display:flex; align-items:center; gap:.5rem; background:#fcfcfd; border-bottom:1px solid #eef0f3; }
    .rv-card > summary::-webkit-details-marker { display:none; }
    .rv-card > summary:after { content:'\f078'; font-family:'Font Awesome 5 Free'; font-weight:900; margin-left:auto; font-size:.7rem; color:#9ca3af; transition:transform .15s; }
    .rv-card[open] > summary:after { transform:rotate(180deg); }
    .rv-card .rv-card-body { padding:.75rem 1rem; }
    .rv-kv { display:grid; grid-template-columns:minmax(110px,40%) 1fr; gap:.35rem .9rem; margin:0; font-size:.88rem; }
    .rv-kv dt { color:#6b7280; font-weight:600; } .rv-kv dd { margin:0; color:#1f2937; word-break:break-word; }
    .rv-kv dd.no { color:#b91c1c; font-weight:700; }

    .rv-tl { list-style:none; margin:0; padding:0 0 0 .4rem; border-left:2px solid #e5e7eb; }
    .rv-tl li { position:relative; padding:0 0 .85rem 1rem; font-size:.86rem; }
    .rv-tl li:before { content:''; position:absolute; left:-.62rem; top:.3rem; width:.7rem; height:.7rem; border-radius:50%; background:#9ca3af; border:2px solid #fff; }
    .rv-tl li.decision:before { background:#a02626; } .rv-tl li small { color:#6b7280; display:block; }

    /* top bar: where you are + the decision */
    .rv-top { position:sticky; top:0; z-index:30; background:#f4f6f9; padding:.5rem 0 .6rem; margin:0 0 .5rem; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; border-bottom:1px solid #e2e8f0; }
    .rv-top .sp { flex:1 1 20px; }
    .rv-top .btn { font-weight:700; } .rv-top kbd { background:rgba(255,255,255,.25); color:inherit; margin-left:.35rem; font-size:.68rem; border-radius:3px; padding:0 .3rem; }
    .rv-top .btn-ask { border:1px solid #7c3aed; color:#6d28d9; background:#fff; } .rv-top .btn-ask:hover { background:#ede9fe; }
    .rv-top .locked { color:#6b7280; font-size:.9rem; }

    /* documents: big thumbnails, preview in a popup */
    .rv-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(270px,1fr)); gap:.9rem; padding:.9rem; }
    .rv-thumb { border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; background:#fff; cursor:pointer; transition:box-shadow .15s, border-color .15s; }
    .rv-thumb:hover { box-shadow:0 4px 14px rgba(0,0,0,.15); border-color:#a02626; }
    .rv-tbox { position:relative; height:390px; background:#e5e7eb; overflow:hidden; }
    .rv-tbox img { position:absolute; left:50%; top:50%; border:0; background:#fff; max-width:none; transform-origin:center; }
    .rv-tbox canvas { position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); background:#fff; box-shadow:0 1px 6px rgba(0,0,0,.25); }
    .rv-tbox .over { position:absolute; inset:0; z-index:2; display:flex; align-items:flex-end; justify-content:center; padding-bottom:.6rem; background:linear-gradient(transparent 70%, rgba(0,0,0,.35)); opacity:0; transition:opacity .15s; color:#fff; font-weight:700; font-size:.85rem; }
    .rv-thumb:hover .over { opacity:1; }
    .rv-tbox .big { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#6b7280; gap:.4rem; }
    .rv-tcap { padding:.5rem .75rem; font-size:.84rem; display:flex; gap:.5rem; align-items:center; }
    .rv-tcap .n { background:#a02626; color:#fff; border-radius:50%; width:1.5rem; height:1.5rem; flex:0 0 1.5rem; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.78rem; }
    .rv-tcap .t { font-weight:700; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .rv-tcap small { display:block; color:#6b7280; font-weight:400; }
    .rv-empty { padding:3rem 1.5rem; text-align:center; color:#6b7280; }

    #rvDoc .modal-dialog { max-width:96vw; margin:.6rem auto; }
    #rvDoc .modal-content { height:calc(100vh - 1.2rem); border-radius:.6rem; overflow:hidden; }
    #rvDoc .rv-vtools { display:flex; align-items:center; gap:.35rem; padding:.5rem .8rem; flex-wrap:wrap; border-bottom:1px solid #e5e7eb; background:#fff; }
    #rvDoc .rv-vtools .title { font-weight:700; flex:1 1 160px; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #rvDoc .rv-vtools .grp { display:inline-flex; gap:.2rem; margin-left:.4rem; }
    #rvDoc .rv-vtools .btn { padding:.2rem .55rem; }
    .rv-stage { flex:1; background:#525659; overflow:auto; position:relative; }
    .rv-stage iframe.rv-fallback { width:100%; height:100%; border:0; background:#fff; }
    .rv-pages { padding:14px 0; display:flex; flex-direction:column; align-items:center; gap:12px; min-width:max-content; margin:0 auto; } .rv-page { background:#fff; box-shadow:0 2px 10px rgba(0,0,0,.4); flex:0 0 auto; }
    .rv-imgwrap { position:relative; margin:14px auto; } .rv-imgwrap img { position:absolute; left:50%; top:50%; max-width:none; background:#fff; transform-origin:center; }
    .rv-stage .none { color:#e5e7eb; padding:4rem 1.5rem; text-align:center; }
    .rv-stage .arrow { position:fixed; top:50%; z-index:5; width:2.6rem; height:2.6rem; border-radius:50%; border:0; background:rgba(0,0,0,.45); color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; }
    .rv-stage .arrow.l { left:1.4vw; } .rv-stage .arrow.r { right:1.4vw; } .rv-stage .arrow:hover { background:rgba(160,38,38,.9); }
    .rv-rot { font-size:.72rem; color:#a02626; font-weight:700; }
    @media (max-width:991px) { #rvDoc .modal-dialog { max-width:100vw; margin:0; } #rvDoc .modal-content { height:100vh; border-radius:0; } .rv-tbox { height:330px; } }
    .rv-phrases { display:flex; flex-wrap:wrap; gap:.35rem; margin-bottom:.5rem; }
    .rv-phrase { border:1px solid #d1d5db; background:#f9fafb; border-radius:20px; padding:.15rem .7rem; font-size:.78rem; cursor:pointer; }
    .rv-phrase:hover { background:#fdf2f2; border-color:#a02626; }
    .rv-toast { position:fixed; left:50%; bottom:5.5rem; transform:translateX(-50%); background:#1f2937; color:#fff; border-radius:10px; padding:.6rem 1rem; z-index:2000; box-shadow:0 6px 20px rgba(0,0,0,.3); display:none; gap:.9rem; align-items:center; max-width:92vw; }
    .rv-toast a { color:#fcd34d; font-weight:700; cursor:pointer; }
    
    body.dark-mode .rv-head, body.dark-mode .rv-card, body.dark-mode .rv-tile { background:#374151; color:#e5e7eb; border-color:#4b5563; }
    body.dark-mode .rv-card > summary, body.dark-mode .rv-viewer .rv-files { background:#2d3748; }
</style>
