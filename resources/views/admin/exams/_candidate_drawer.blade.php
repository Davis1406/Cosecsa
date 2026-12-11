{{--
    The candidate summary drawer of the results pages: a side panel with one candidate's result and, station by station, each
    examiner's marks (by examiner ID) and comments. Include it once on a page; any element with class "cs-sum-open" and
    data-exam (the FCS exam key, e.g. gs, or mcs), data-id (the candidate) and data-year opens it. The data comes from
    admin/exams/fcs_report/{exam}/candidate/{id}. Candidate names follow "Hide names" (class cand-name).
--}}
@once
<div id="csSum" class="cs-sum" aria-hidden="true">
    <div class="cs-sum-back" data-cs-close></div>
    <aside class="cs-sum-panel" role="dialog" aria-modal="true" aria-labelledby="csSumTitle" tabindex="-1">
        <img class="cs-sum-wm" src="{{ url('dist/img/Cosecsa_Logo.png') }}" alt="">
        <header class="cs-sum-head">
            <img src="{{ url('dist/img/Cosecsa_Logo_sm.png') }}" alt="COSECSA" class="cs-sum-logo">
            <div class="cs-sum-ttl"><small>COSECSA</small><strong id="csSumTitle">Candidate summary</strong></div>
            <div class="cs-sum-nav">
                <button type="button" id="csSumPrev" title="Previous candidate" aria-label="Previous candidate"><i class="fas fa-chevron-up"></i></button>
                <button type="button" id="csSumNext" title="Next candidate" aria-label="Next candidate"><i class="fas fa-chevron-down"></i></button>
                <button type="button" data-cs-close title="Close (Esc)" aria-label="Close"><i class="fas fa-times"></i></button>
            </div>
        </header>
        <div class="cs-sum-body" id="csSumBody"></div>
        <footer class="cs-sum-foot">
            <span class="cs-sum-hint">Examiners are shown by ID.</span>
            <a id="csSumSheet" href="#" target="_blank" rel="noopener"><i class="fas fa-print mr-1"></i> Print score sheet</a>
        </footer>
    </aside>
</div>
<style>
    .cs-sum-open { border: 0; background: transparent; color: #a02626; opacity: .55; padding: 0 5px; margin-left: 3px; line-height: 1; cursor: pointer; border-radius: 4px; }
    .cs-sum-open:hover, .cs-sum-open:focus { opacity: 1; background: rgba(160, 38, 38, .08); outline: 0; }
    .cs-sum { position: fixed; inset: 0; z-index: 1100; visibility: hidden; }
    .cs-sum.open { visibility: visible; }
    .cs-sum-back { position: absolute; inset: 0; background: rgba(17, 24, 39, .38); opacity: 0; transition: opacity .2s; }
    .cs-sum.open .cs-sum-back { opacity: 1; }
    .cs-sum-panel { --ink: #1c2230; --muted: #6b7280; --line: #e7e9ee; --brand: #a02626;
        position: absolute; top: 0; right: 0; bottom: 0; width: min(580px, 100vw); display: flex; flex-direction: column; overflow: hidden;
        background: #fff; color: var(--ink); box-shadow: -10px 0 30px rgba(0, 0, 0, .15); transform: translateX(102%); transition: transform .24s ease; outline: 0;
        font: 13px/1.5 "Helvetica Neue", Arial, sans-serif; }
    .cs-sum.open .cs-sum-panel { transform: none; }
    /* the watermark: the logo, well under half opacity, behind the content */
    .cs-sum-wm { position: absolute; left: 50%; top: 56%; width: 420px; height: 420px; margin: -210px 0 0 -210px; opacity: .06; pointer-events: none; user-select: none; }
    .cs-sum-head, .cs-sum-body, .cs-sum-foot { position: relative; }
    .cs-sum-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px 12px 18px; border-bottom: 1px solid var(--line); background: rgba(255, 255, 255, .9); }
    .cs-sum-logo { width: 34px; height: 34px; }
    .cs-sum-ttl small { display: block; font-size: 9.5px; letter-spacing: .12em; color: var(--brand); font-weight: 700; line-height: 1.1; }
    .cs-sum-ttl strong { font-size: 15px; line-height: 1.2; }
    .cs-sum-nav { margin-left: auto; display: flex; gap: 2px; }
    .cs-sum-nav button { border: 0; background: transparent; color: var(--muted); width: 30px; height: 30px; border-radius: 6px; cursor: pointer; }
    .cs-sum-nav button:hover:not(:disabled) { background: #f1f2f5; color: var(--ink); }
    .cs-sum-nav button:disabled { opacity: .3; cursor: default; }
    .cs-sum-body { flex: 1; overflow-y: auto; padding: 16px 18px 22px; }
    .cs-sum-foot { display: flex; align-items: center; padding: 10px 18px; border-top: 1px solid var(--line); background: rgba(255, 255, 255, .92); font-size: 11.5px; color: var(--muted); }
    .cs-sum-foot a { margin-left: auto; color: var(--brand); font-weight: 600; text-decoration: none; }
    .cs-sum-foot a:hover { text-decoration: underline; }
    .cs-sum-body .who { display: flex; align-items: flex-start; gap: 10px; }
    .cs-sum-body .who h3 { margin: 0; font-size: 22px; font-weight: 700; line-height: 1.15; }
    .cs-sum-body .who .sub { color: var(--muted); font-size: 12px; }
    .cs-sum-body .res { margin-left: auto; flex: none; padding: 2px 12px; border-radius: 99px; font-size: 12px; font-weight: 700; }
    .cs-sum-body .res.Pass { color: #166534; background: #dcfce7; } .cs-sum-body .res.Fail { color: #991b1b; background: #fee2e2; }
    .cs-sum-body .res.Incomplete { color: #92400e; background: #fef3c7; } .cs-sum-body .res.Absent { color: #374151; background: #e5e7eb; }
    .cs-sum-body .tiles { display: grid; grid-template-columns: repeat(3, 1fr); margin: 14px 0 4px; border: 1px solid var(--line); border-radius: 8px; background: rgba(255, 255, 255, .7); }
    .cs-sum-body .tiles > div { padding: 8px 12px; border-right: 1px solid var(--line); }
    .cs-sum-body .tiles > div:last-child { border-right: 0; }
    .cs-sum-body .tiles small { display: block; font-size: 10px; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
    .cs-sum-body .tiles b { font-size: 17px; }
    .cs-sum-body .tiles span { color: var(--muted); font-size: 12px; }
    .cs-sum-body .bar { position: relative; height: 5px; margin: 8px 0 3px; background: #eceef2; border-radius: 3px; }
    .cs-sum-body .bar i { display: block; height: 100%; background: var(--brand); border-radius: 3px; }
    .cs-sum-body .bar u { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--ink); }
    .cs-sum-body .legend { font-size: 11px; color: var(--muted); }
    .cs-sum-body .part { margin: 18px 0 0; font-size: 10.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--brand); font-weight: 700; }
    .cs-sum-body .st { margin-top: 12px; }
    .cs-sum-body .st-h { display: flex; align-items: baseline; gap: 8px; padding-bottom: 4px; border-bottom: 1px solid var(--line); }
    .cs-sum-body .st-h h4 { margin: 0; font-size: 14px; font-weight: 700; }
    .cs-sum-body .st-h a { font-size: 11px; color: var(--muted); text-decoration: none; }
    .cs-sum-body .st-h a:hover { color: var(--brand); }
    .cs-sum-body .st-h .sc { margin-left: auto; color: var(--muted); font-size: 12px; white-space: nowrap; }
    .cs-sum-body .st-h .sc b { color: var(--ink); font-size: 15px; }
    .cs-sum-body .st.off h4, .cs-sum-body .st.none h4 { color: var(--muted); }
    .cs-sum-body .en { margin-top: 9px; }
    .cs-sum-body .en-h { display: flex; align-items: baseline; gap: 8px; font-size: 12px; }
    .cs-sum-body .en-h b { letter-spacing: .02em; }
    .cs-sum-body .en-h .t { color: var(--muted); font-size: 11px; }
    .cs-sum-body .en-h .tot { margin-left: auto; font-size: 12px; color: var(--muted); }
    .cs-sum-body .en-h .tot b { color: var(--ink); font-size: 14px; }
    .cs-sum-body .tag { font-size: 9.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #7c5a00; background: #fff4c2; border-radius: 3px; padding: 0 5px; }
    .cs-sum-body .gr { font-size: 9.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; border-radius: 3px; padding: 0 5px; }
    .cs-sum-body .gr.pass { color: #166534; background: #dcfce7; } .cs-sum-body .gr.borderline { color: #92400e; background: #fef3c7; } .cs-sum-body .gr.fail { color: #991b1b; background: #fee2e2; }
    .cs-sum-body .chips { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; }
    .cs-sum-body .chips span { min-width: 34px; text-align: center; padding: 1px 6px 2px; border: 1px solid var(--line); border-radius: 6px; background: rgba(255, 255, 255, .8); font-weight: 600; font-size: 12.5px; }
    .cs-sum-body .chips span small { display: block; font-size: 8.5px; font-weight: 600; color: var(--muted); line-height: 1.3; }
    .cs-sum-body .chips span.lo { color: var(--brand); border-color: rgba(160, 38, 38, .35); }
    .cs-sum-body .cm { margin: 6px 0 0; padding: 5px 9px; border-left: 3px solid #FEC503; background: rgba(255, 249, 219, .75); border-radius: 0 6px 6px 0; font-size: 12.5px; white-space: pre-line; overflow-wrap: anywhere; }
    .cs-sum-body .cm.none { border-left-color: var(--line); background: transparent; color: var(--muted); padding-left: 9px; }
    .cs-sum-body .state { padding: 40px 0; text-align: center; color: var(--muted); }
    body.cs-sum-lock { overflow: hidden; }
    body.dark-mode .cs-sum-panel { --ink: #e5e7eb; --muted: #9ca3af; --line: #374151; background: #1f2430; }
    body.dark-mode .cs-sum-head, body.dark-mode .cs-sum-foot { background: rgba(31, 36, 48, .92); }
    body.dark-mode .cs-sum-body .tiles, body.dark-mode .cs-sum-body .chips span { background: rgba(255, 255, 255, .04); }
    body.dark-mode .cs-sum-body .cm { background: rgba(254, 197, 3, .08); }
    @media print { .cs-sum { display: none !important; } }
    @media (prefers-reduced-motion: reduce) { .cs-sum-panel, .cs-sum-back { transition: none; } }
</style>
<script>
(function () {
    var root = document.getElementById('csSum'), panel = root.querySelector('.cs-sum-panel'), body = document.getElementById('csSumBody');
    var BASE = @json(url('admin/exams/fcs_report')), SITE = @json(url('admin/exams'));
    var cache = {}, token = 0, current = null, opener = null;

    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function num(v) { return v == null ? '–' : String(Math.round(Number(v) * 100) / 100); }
    function station(data, r, s) {
        var cell = r.stations && r.stations[s.key];
        var url = data.exam === 'mcs' ? SITE + '/station_results/' + r.id + '/' + s.number
            : SITE + (data.exam === 'gs' ? '/gs_station_results/' + r.id + '/' + s.number : '/fcs-station-results/' + r.id + '/' + s.number + '/' + s.format + '/' + data.exam + '_results') + '?from=report&year_id=' + data.year_id;
        var h = '<section class="st ' + (!cell ? 'none' : (cell.counted ? '' : 'off')) + '"><div class="st-h"><h4>' + esc(s.name) + '</h4>' +
            (cell ? '<a href="' + esc(url) + '" title="Open this station">Open</a>' : '') + '<span class="sc">' +
            (cell ? (cell.counted ? '' : 'not counted · ') + '<b>' + num(cell.points) + '</b> / ' + num(cell.max) + ' · ' + num(cell.percent) + '%' : 'no marks yet') + '</span></div>';
        ((cell && cell.examiners) || []).forEach(function (m) {
            var code = m.code || ('Examiner ' + m.id), comment = String(m.remarks == null ? '' : m.remarks).trim(), none = comment === '' || comment.toLowerCase() === 'none';
            var t = m.second ? 'Second entry of the score submitted by ' + esc(m.of || 'the examiner') : '';
            h += '<div class="en"><div class="en-h"><b>' + esc(code) + '</b>' + (m.second ? '<span class="tag">Second entry</span>' : '') +
                (m.grade ? '<span class="gr ' + esc(m.grade) + '">' + esc(m.grade) + '</span>' : '') +
                '<span class="t">' + t + '</span><span class="tot"><b>' + num(m.total) + '</b> / ' + num(m.max) + '</span></div>';
            if (m.marks && m.marks.length) {
                h += '<div class="chips">' + m.marks.map(function (v, i) { return '<span class="' + (data.exam !== 'mcs' && v != null && v <= 2 ? 'lo' : '') + '"><small>Q' + (i + 1) + '</small>' + (v == null ? '–' : num(v)) + '</span>'; }).join('') + '</div>';
            }
            h += '<p class="cm ' + (none ? 'none' : '') + '">' + (none ? 'No comment' : esc(comment)) + '</p></div>';
        });
        return h + '</section>';
    }

    function render(data) {
        var r = data.row, pass = data.pass_mark, pct = r.percent;
        var hasViva = (data.stations || []).some(function (s) { return s.format === 'viva'; }), part = null;
        var h = '<div class="who"><div><h3>' + esc(r.number) + '</h3><div class="sub"><span class="cand-name">' + esc(r.name) + ' · </span>' +
            esc(data.name) + ' ' + esc(data.year) + (r.group ? ' · Group ' + esc(r.group) + (r.afternoon_group ? ' / ' + esc(r.afternoon_group) : '') : '') + '</div></div>' +
            (r.result ? '<span class="res ' + esc(r.result) + '">' + esc(r.result) + '</span>' : '') + '</div>';
        h += '<div class="tiles"><div><small>Percentage</small><b>' + (pct == null ? '–' : num(pct) + '%') + '</b></div>' +
            '<div><small>Score</small><b>' + (pct == null ? '–' : num(r.points)) + '</b> <span>/ ' + (pct == null ? '–' : num(r.out_of)) + '</span></div>' +
            '<div><small>Stations</small><b>' + r.marked + '</b> <span>of ' + r.expected + '</span></div></div>';
        if (pct != null) {
            h += '<div class="bar"><i style="width:' + Math.min(100, Math.max(0, pct)) + '%"></i>' + (pass != null ? '<u style="left:' + Math.min(100, pass) + '%"></u>' : '') + '</div>' +
                '<div class="legend">' + (pass != null ? 'Pass mark ' + num(pass) + '% (the black line)' : 'No pass mark set') + '</div>';
        }
        (data.stations || []).forEach(function (s) {
            if (!(r.stations && r.stations[s.key]) && (r.required || []).indexOf(s.key) < 0) return;
            var p = s.format === 'viva' ? 'Viva stations' : (hasViva ? 'Clinical stations' : null);
            if (p && p !== part) { h += '<div class="part">' + p + '</div>'; part = p; }
            h += station(data, r, s);
        });
        body.innerHTML = h;
        body.scrollTop = 0;
        var sheet = document.getElementById('csSumSheet');
        sheet.style.display = data.exam === 'mcs' ? 'none' : '';   // score sheets are for the FCS exams
        sheet.href = BASE + '/' + data.exam + '/candidate/' + r.id + '/sheet?year_id=' + data.year_id;
    }

    function triggers() {
        return Array.prototype.filter.call(document.querySelectorAll('.cs-sum-open'), function (b) { return b.offsetParent !== null; });
    }
    function nav() {
        var list = triggers(), i = list.indexOf(opener);
        document.getElementById('csSumPrev').disabled = i <= 0;
        document.getElementById('csSumNext').disabled = i < 0 || i >= list.length - 1;
    }

    function open(btn) {
        opener = btn;
        var exam = btn.getAttribute('data-exam'), id = btn.getAttribute('data-id'), year = btn.getAttribute('data-year') || '';
        var key = exam + '/' + id + '/' + year, mine = ++token;
        current = key;
        root.classList.add('open');
        root.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cs-sum-lock');
        nav();
        document.getElementById('csSumSheet').removeAttribute('href');
        if (cache[key]) { render(cache[key]); panel.focus(); return; }
        body.innerHTML = '<div class="state">Loading…</div>';
        panel.focus();
        fetch((exam === 'mcs' ? SITE + '/exam_results/candidate/' + id : BASE + '/' + exam + '/candidate/' + id) + (year ? '?year_id=' + year : ''), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (res) { return res.json().then(function (j) { if (!res.ok) throw new Error(j.message || 'The summary could not be loaded.'); return j; }); })
            .then(function (data) { cache[key] = data; if (mine === token) render(data); })
            .catch(function (e) { if (mine === token) body.innerHTML = '<div class="state">' + esc(e.message || 'The summary could not be loaded.') + '</div>'; });
    }

    function close() {
        root.classList.remove('open');
        root.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('cs-sum-lock');
        token++;
        if (opener && document.contains(opener)) opener.focus();
    }

    function step(by) {
        var list = triggers(), i = list.indexOf(opener) + by;
        if (i >= 0 && i < list.length) open(list[i]);
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.cs-sum-open');
        if (b) { e.preventDefault(); e.stopPropagation(); open(b); return; }
        if (e.target.closest && e.target.closest('[data-cs-close]')) close();
    });
    document.getElementById('csSumPrev').addEventListener('click', function () { step(-1); });
    document.getElementById('csSumNext').addEventListener('click', function () { step(1); });
    document.addEventListener('keydown', function (e) {
        if (!root.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowDown' && e.altKey) { e.preventDefault(); step(1); }
        else if (e.key === 'ArrowUp' && e.altKey) { e.preventDefault(); step(-1); }
    });
    window.csCandidateSummary = { open: open, close: close };
})();
</script>
@endonce
