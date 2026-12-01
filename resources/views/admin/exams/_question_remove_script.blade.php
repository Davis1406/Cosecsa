{{-- The button of _question_remove. --}}
@push('scripts')
<script>
$(function () {
    var url = @json(url('admin/exams/marks/question'));
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    function failed(x) { CosecsaAlert.alert((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.', { variant: 'warning' }); }

    $(document).on('click', '.question-remove', function () {
        var btn = $(this), n = Number(btn.data('question')), marks = btn.data('marks'), mark = marks[n - 1], total = Number(btn.data('total'));
        var after = Math.round(marks.reduce(function (sum, m, i) { return i === n - 1 ? sum : sum + (Number(m) || 0); }, 0) * 100) / 100;
        var second = !!btn.data('second');
        var ask = 'Remove question ' + n + ' (mark ' + mark + ') from ' + (second ? 'the second entry under ' + btn.data('examiner') : btn.data('examiner') + "'s score") + '? The score changes from ' + total + ' to ' + after
            + (n < marks.length ? ', and the questions after it move up a number' : '') + (second ? '. Only the second entry changes; ' : '. The saved mark itself changes; ') + 'a copy of it as it was is kept.';
        CosecsaAlert.confirm(ask, { variant: 'warning', confirmText: 'Remove question' }).then(function (ok) {
            if (!ok) return;
            $('.question-remove').prop('disabled', true);
            $.ajax({ url: url, method: 'POST', dataType: 'json', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                     data: JSON.stringify({ table: btn.data('table'), result_ids: [btn.data('id')], question: n, expect: marks, second: second ? 1 : 0 }) })
                .done(function (r) { CosecsaAlert.alert(r.message, { variant: 'success' }).then(function () { window.location.reload(); }); })
                .fail(function (x) { $('.question-remove').prop('disabled', false); failed(x); });
        });
    });
});
</script>
@endpush
