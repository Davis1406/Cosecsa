{{-- The buttons of _mark_duplicate. --}}
@push('scripts')
<script>
$(function () {
    var url = @json(url('admin/exams/marks/duplicate'));
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    function failed(x) { CosecsaAlert.alert((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.', { variant: 'warning' }); }

    $('.mark-duplicate-go').on('click', function () {
        var box = $(this).closest('.mark-duplicate'), btn = $(this), undo = !!btn.data('undo'), total = Number(box.data('total'));
        var ask = undo
            ? 'Remove the second entry? ' + box.data('examiner') + "'s score of " + total + ' will count once again.'
            : 'Duplicate ' + box.data('examiner') + "'s score of " + total + ' as a second entry? The station will count ' + (total * 2) + ' on the results. Use this only where no second examiner will mark it. If another mark arrives, the second entry goes by itself.';
        CosecsaAlert.confirm(ask, { variant: 'question', confirmText: undo ? 'Remove' : 'Duplicate' }).then(function (ok) {
            if (!ok) return;
            btn.prop('disabled', true);
            $.ajax({ url: url, method: 'POST', dataType: 'json', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                     data: JSON.stringify({ table: box.data('table'), result_ids: [box.data('id')], undo: undo }) })
                .done(function (r) { CosecsaAlert.alert(r.message, { variant: 'success' }).then(function () { window.location.reload(); }); })
                .fail(function (x) { btn.prop('disabled', false); failed(x); });
        });
    });
});
</script>
@endpush
