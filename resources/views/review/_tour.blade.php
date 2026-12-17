{{-- First-visit guide: lights up the part of the page, says what it shows and where to click. Replayable from the "Show me around" button. --}}
<script>
(function () {
  var PAGE = @json($page), USER = @json((string) (auth()->id() ?? '0')), IMP = @json((bool) session('impersonator_id')), SEEN = @json((bool) ($tourSeen ?? false)), SEEN_URL = @json(url($base . '/tour/seen')), CSRF = @json(csrf_token()), STAFF = @json((bool) $staff), AUTO = @json(!$staff && !session('impersonator_id')), GUIDE = @json(route('guide.application-review'));
  var KEY = 'rv.tour.' + PAGE + '.' + USER;
  var STEPS = {
    queue: [
      { sel: '[data-tour="tiles"]', title: 'What needs you', text: 'Four counters: applications waiting for you, questions you asked that are still open, and the ones already approved or rejected. Click one to see only those.' },
      { sel: '[data-tour="countries"]', title: 'Your countries', text: 'Choose a country to see only its applications. The coloured bar shows how many have waited too long (red).' },
      { sel: '[data-tour="filters"]', title: 'Find someone', text: 'Search by name, e-mail or hospital, or narrow by programme, hospital and intake.' },
      { sel: '[data-tour="table"]', title: 'The list', text: 'The numbers count the applications on the screen. Click a column heading (Applicant, Waiting, Docs, Stage…) to sort; click it again to reverse. Click any row to open that application.' },
      { sel: '#rvStart', title: 'Start reviewing', text: 'Opens the first one. When you have decided, you are brought back to this list, with an Undo in case you slipped.' },
      { sel: '[data-tour="guide"]', title: 'Need this again?', text: 'The "Show me around" button replays this tour, and the picture guide can be opened or shared at any time.' }
    ],
    show: [
      { sel: '[data-tour="decide"]', title: 'Where it stands, and your decision', text: 'This is the path of the application, like in Salesforce: the steps it has reached are filled in maroon, the deepest one is where it is now. Under review, Ask a question, Approve and Reject are buttons. Each asks you to confirm first, and a question or a rejection needs a note that the applicant and the Secretariat will read.' },
      { sel: '[data-tour="details"]', title: 'What the applicant told us', text: 'Their details, training post, education and medical registration. Orange or red notes above are things to check before you approve.' },
      { sel: '[data-tour="docs"]', title: 'Documents', text: 'Click a document to open it large in a popup. In the popup: turn a sideways scan (R or L), zoom (+ and −), switch between filling the width and showing the whole page (F), and move between documents with the arrow keys.' },
      { sel: '.rv-top', title: 'Moving around', text: 'Go back to the list, or step to the next and previous application.' }
    ]
  }[PAGE] || [];

  var i = 0, spot, pop, dim, live = [];
  function visible(e) { var r = e.getBoundingClientRect(); return r.width > 4 && r.height > 4; }
  function build() { live = STEPS.filter(function (s) { var e = document.querySelector(s.sel); return e && visible(e); }); }
  function close(done) {
    [spot, pop, dim].forEach(function (n) { n && n.parentNode && n.parentNode.removeChild(n); }); spot = pop = dim = null;
    window.removeEventListener('resize', place); window.removeEventListener('scroll', place, true); document.removeEventListener('keydown', onKey, true);
    if (done && !IMP && !STAFF) markSeen();   // an admin looking in as the person must not use up their tour
  }
  function onKey(e) { if (e.key === 'Escape') { close(true); } else if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); } }
  function go(d) { i += d; if (i >= live.length) return close(true); if (i < 0) i = 0; show(); }
  function place() {
    if (!spot) return;
    var e = document.querySelector(live[i].sel); if (!e) return;
    var r = e.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight, pad = 6;
    var t = Math.max(4, r.top - pad), l = Math.max(4, r.left - pad), b = Math.min(vh - 4, r.bottom + pad), rr = Math.min(vw - 4, r.right + pad);
    spot.style.cssText = 'top:' + t + 'px;left:' + l + 'px;width:' + (rr - l) + 'px;height:' + (b - t) + 'px;';
    var ph = pop.offsetHeight, pw = pop.offsetWidth, top;
    if (b + 12 + ph < vh) top = b + 12; else if (t - 12 - ph > 0) top = t - 12 - ph; else top = Math.max(12, vh - ph - 16);
    var left = Math.min(Math.max(12, l), vw - pw - 12);
    pop.style.top = top + 'px'; pop.style.left = left + 'px';
  }
  function show() {
    var s = live[i], e = document.querySelector(s.sel);
    var big = e.getBoundingClientRect().height > window.innerHeight * 0.7;
    e.scrollIntoView({ block: big ? 'start' : 'center', behavior: 'instant' in window ? 'instant' : 'auto' });
    pop.innerHTML = '<h6></h6><p></p><div class="foot"><span class="step"></span><span class="sp"></span><a class="skip" data-a="skip">Skip</a><button type="button" class="rv-btn neutral sm" data-a="back">Back</button><button type="button" class="rv-btn brand sm" data-a="next"></button></div><a class="guide" href="' + GUIDE + '" target="_blank" rel="noopener"><i class="fas fa-photo-video mr-1"></i>Open the picture guide</a>';
    pop.querySelector('h6').textContent = s.title; pop.querySelector('p').textContent = s.text;
    pop.querySelector('.step').textContent = (i + 1) + ' of ' + live.length;
    pop.querySelector('[data-a=back]').style.display = i ? '' : 'none';
    pop.querySelector('[data-a=next]').textContent = i === live.length - 1 ? 'Done' : 'Next';
    pop.querySelector('[data-a=next]').onclick = function () { go(1); }; pop.querySelector('[data-a=back]').onclick = function () { go(-1); };
    pop.querySelector('[data-a=skip]').onclick = function () { close(true); };
    setTimeout(place, 30); place();
  }
  function start() {
    close(false); build(); if (!live.length) return; i = 0;
    dim = document.createElement('div'); dim.className = 'rv-tour-dim'; dim.onclick = function () { /* the dim layer only stops clicks reaching the page */ };
    spot = document.createElement('div'); spot.className = 'rv-tour-spot'; pop = document.createElement('div'); pop.className = 'rv-tour-pop';
    document.body.appendChild(dim); document.body.appendChild(spot); document.body.appendChild(pop);
    window.addEventListener('resize', place); window.addEventListener('scroll', place, true); document.addEventListener('keydown', onKey, true);
    show();
  }
  document.querySelectorAll('#rvTourBtn, [data-tour-start]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); start(); }); });
  // remembered on the server (so the Secretariat can reset it); the browser only held it before
  function markSeen() {
    SEEN = true;
    try { fetch(SEEN_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ page: PAGE }) }); } catch (e) {}
  }
  var seen = SEEN;
  try {
    if (IMP) { localStorage.removeItem(KEY); }                 // looking in as someone: never use up their tour, and undo any mark made earlier in this browser
    else if (!STAFF && localStorage.getItem(KEY)) { localStorage.removeItem(KEY); if (!SEEN) { markSeen(); } seen = true; }   // seen before this was kept on the server
  } catch (e) {}
  if (AUTO && !seen && !document.body.classList.contains('modal-open') && !sessionStorage.getItem('rvToast')) setTimeout(start, 700);
})();
</script>
