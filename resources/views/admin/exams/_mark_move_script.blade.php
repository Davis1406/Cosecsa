{{-- The buttons of _mark_move. $stationUrl: this candidate's station page with __TO__ for the station number (and
     __FORMAT__ for Clinical / Viva, for an FCS specialty). --}}
@push('scripts')
<script>
$(function () {
    var moveUrl = @json(url('admin/exams/marks/move')), deleteUrl = @json(url('admin/exams/marks/delete')), stationUrl = @json($stationUrl);
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    function post(url, data) {
        return $.ajax({ url: url, method: 'POST', dataType: 'json', contentType: 'application/json', data: JSON.stringify(data), headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
    }
    function failed(x) { CosecsaAlert.alert((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.', { variant: 'warning' }); }

    $('.mark-move-go').on('click', function () {
        var box = $(this).closest('.mark-move'), btn = $(this), pick = box.find('.mark-move-to'), to = parseInt(pick.val(), 10);
        if (!to) { failed({ responseJSON: { message: 'Choose the station to move this mark to.' } }); return; }
        var option = pick.find('option:selected'), name = option.text(), from = String(box.data('format') || ''), format = String(option.data('format') || '');
        var cap = function (f) { return f.charAt(0).toUpperCase() + f.slice(1); };
        var across = format && format !== from;
        function send(confirm) {
            btn.prop('disabled', true);
            var data = { table: box.data('table'), result_ids: [box.data('id')], to_station: to, confirm: confirm };
            if (format) data.to_format = format;
            post(moveUrl, data)
                .done(function (r) { CosecsaAlert.alert(r.message, { variant: 'success' }).then(function () { window.location.href = stationUrl.replace('__TO__', to).replace('__FORMAT__', format || from) + window.location.search; }); })
                .fail(function (x) {
                    btn.prop('disabled', false);
                    if (x.status === 409 && x.responseJSON && x.responseJSON.needs_confirm) {
                        CosecsaAlert.confirm(x.responseJSON.message, { variant: 'warning' }).then(function (ok) { if (ok) send(true); });
                    } else { failed(x); }
                });
        }
        CosecsaAlert.confirm('Move the marks of ' + box.data('examiner') + ' for this candidate from ' + (from ? cap(from) + ' ' : '') + 'Station ' + box.data('from') + ' to ' + (across ? cap(format) + ': ' : '') + name + '? The marks themselves do not change, and a copy of how they were is kept.', { variant: across ? 'warning' : 'question', confirmText: 'Move' })
            .then(function (ok) { if (ok) send(false); });
    });

    $('.mark-delete-go').on('click', function () {
        var box = $(this).closest('.mark-move'), btn = $(this);
        CosecsaAlert.confirm('Delete the score ' + box.data('examiner') + ' gave this candidate at Station ' + box.data('from') + '? It will no longer count in the results. A copy is kept on the server so it can be put back if it was a mistake.', { variant: 'danger', confirmText: 'Delete score' })
            .then(function (ok) {
                if (!ok) return;
                btn.prop('disabled', true);
                post(deleteUrl, { table: box.data('table'), result_ids: [box.data('id')] })
                    .done(function (r) { CosecsaAlert.alert(r.message, { variant: 'success' }).then(function () { window.location.reload(); }); })
                    .fail(function (x) { btn.prop('disabled', false); failed(x); });
            });
    });
});
</script>
@endpush
