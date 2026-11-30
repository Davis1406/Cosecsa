{{-- The button of _mark_candidate. $stationUrl: a station page with __CAND__ and __STATION__. --}}
@push('scripts')
<script>
$(function () {
    var url = @json(url('admin/exams/marks/candidate')), stationUrl = @json($stationUrl);
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    function failed(x) { CosecsaAlert.alert((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.', { variant: 'warning' }); }

    $('.mark-candidate-go').on('click', function () {
        var box = $(this).closest('.mark-candidate'), btn = $(this), pick = box.find('.mark-candidate-to'), to = parseInt(pick.val(), 10);
        if (!to) { failed({ responseJSON: { message: 'Choose the candidate to move this mark to.' } }); return; }
        var number = pick.find('option:selected').text();
        // the server may ask first: to swap two marks, or about something unusual
        function send(answers) {
            btn.prop('disabled', true);
            $.ajax({ url: url, method: 'POST', dataType: 'json', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                     data: JSON.stringify($.extend({ table: box.data('table'), result_ids: [box.data('id')], to_candidate_id: to }, answers)) })
                .done(function (r) { CosecsaAlert.alert(r.message, { variant: 'success' }).then(function () { window.location.href = stationUrl.replace('__CAND__', r.to_candidate_id).replace('__STATION__', r.to_station) + window.location.search; }); })
                .fail(function (x) {
                    btn.prop('disabled', false);
                    var ask = x.status === 409 && x.responseJSON && (x.responseJSON.needs_swap ? 'swap' : x.responseJSON.needs_confirm ? 'confirm' : null);
                    if (!ask) { failed(x); return; }
                    CosecsaAlert.confirm(x.responseJSON.message, { variant: 'warning', confirmText: ask === 'swap' ? 'Swap' : 'Move' }).then(function (ok) {
                        if (!ok) return;
                        var next = $.extend({}, answers); next[ask] = true; send(next);
                    });
                });
        }
        CosecsaAlert.confirm('Move the marks ' + box.data('examiner') + ' gave at Station ' + box.data('from') + ' from this candidate to ' + number + '? The marks themselves do not change, and a copy of how they were is kept.', { variant: 'question', confirmText: 'Move' })
            .then(function (ok) { if (ok) send({}); });
    });
});
</script>
@endpush
