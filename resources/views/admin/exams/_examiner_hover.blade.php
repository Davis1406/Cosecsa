{{--
    Pointing at (or tabbing to) a station score lists who marked it. Put class="ex-tip" and
    data-examiners="[{name, total, max?}]" on the link; data-note adds a line under the list.
--}}
@once
<style>
    .ex-tip-box .tooltip-inner { max-width: 360px; text-align: left; padding: 8px 10px; }
    .ex-list > div { display: flex; justify-content: space-between; gap: 16px; white-space: nowrap; }
    .ex-list > .ex-sum { border-top: 1px solid rgba(255, 255, 255, .35); margin-top: 4px; padding-top: 4px; }
    .ex-list > .ex-note { white-space: normal; font-style: italic; opacity: .85; }
    a.ex-tip:hover, a.ex-tip:focus { text-decoration: underline !important; }
</style>
@push('scripts')
<script>
$(function () {
    function num(v) { return Math.round((Number(v) || 0) * 100) / 100; }
    function line(label, value, cls) { return $('<div></div>').addClass(cls || '').append($('<span></span>').text(label), $('<b></b>').text(value)); }
    // one listener for the page, so rows drawn later (sorting, paging, narrow screens) work too
    $('body').tooltip({
        selector: '.ex-tip', html: true, container: 'body', boundary: 'window', placement: 'top', trigger: 'hover focus',
        template: '<div class="tooltip ex-tip-box" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>',
        title: function () {
            var list = $(this).data('examiners') || [], box = $('<div class="ex-list"></div>'), sum = 0;
            list.forEach(function (m) {
                sum += Number(m.total) || 0;
                box.append(line(m.name, num(m.total) + (m.max ? ' / ' + num(m.max) : '')));
            });
            if (list.length && !list[0].max) box.append(line(list.length === 1 ? '1 examiner' : list.length + ' entries', num(sum), 'ex-sum'));
            var note = $(this).attr('data-note');
            if (note) box.append($('<div class="ex-note"></div>').text(note));
            return $('<div></div>').append(box).html();
        }
    });
});
</script>
@endpush
@endonce
