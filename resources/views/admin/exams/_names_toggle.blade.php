{{--
    "Hide names" / "Show names" for candidates on the results pages. A screen setting remembered in this browser (it is not
    access control). Mark whatever names a candidate with class="cand-name".
--}}
<button type="button" class="btn btn-sm btn-outline-secondary names-toggle d-print-none" aria-pressed="false"><i class="fas fa-eye-slash mr-1"></i><span>Hide names</span></button>
@once
<style>
    /* the whole name column goes: its heading and every cell */
    body.names-hidden .cand-name, body.names-hidden .cand-name-row { display: none !important; }
    /* narrow screens: DataTables moves columns into rows under the candidate */
    body.names-hidden #gsresultstable li[data-dtr-index="1"], body.names-hidden #fcsresultstable li[data-dtr-index="1"], body.names-hidden #mcsresultstable li[data-dtr-index="1"] { display: none !important; }
    @media print { .names-toggle { display: none !important; } }
</style>
<script>
(function () {
    var KEY = 'cosecsa.hideCandidateNames', hidden = false;
    try { hidden = localStorage.getItem(KEY) === '1'; } catch (e) {}
    function apply() {
        document.body.classList.toggle('names-hidden', hidden);
        Array.prototype.forEach.call(document.querySelectorAll('.names-toggle'), function (b) {
            b.setAttribute('aria-pressed', hidden ? 'true' : 'false');
            b.querySelector('span').textContent = hidden ? 'Show names' : 'Hide names';
            b.querySelector('i').className = 'fas mr-1 ' + (hidden ? 'fa-eye' : 'fa-eye-slash');
        });
        // names shown on pointing at a number (the rotation page)
        Array.prototype.forEach.call(document.querySelectorAll('[data-cand-title]'), function (n) { if (hidden) n.removeAttribute('title'); else n.setAttribute('title', n.getAttribute('data-cand-title')); });
    }
    window.candidateNamesHidden = function () { return hidden; };
    // sortable tables measure their columns again, so the others take the space
    function refit() {
        var $ = window.jQuery;
        if (!$ || !$.fn || !$.fn.dataTable) return;
        var tables = $.fn.dataTable.tables({ api: true });
        tables.columns.adjust();
        if (tables.responsive && tables.responsive.recalc) tables.responsive.recalc();
    }
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.names-toggle')) return;
        hidden = !hidden;
        try { localStorage.setItem(KEY, hidden ? '1' : '0'); } catch (x) {}
        apply();
        refit();
        document.dispatchEvent(new Event('candidate-names-changed'));
    });
    apply();
    document.addEventListener('DOMContentLoaded', apply);
})();
</script>
@endonce
