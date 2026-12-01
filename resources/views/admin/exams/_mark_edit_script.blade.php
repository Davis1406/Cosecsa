{{-- The inline editor of _mark_edit: a list of marks or a text box in place of the value, saved with Save or Enter. --}}
<style>
    .mark-editor { display: inline-flex; align-items: center; flex-wrap: wrap; gap: .25rem; }
    .mark-editor select { width: auto; min-width: 4.5rem; }
    .mark-editor.is-remarks { display: flex; width: 100%; }
    .mark-editor.is-remarks textarea { width: 100%; min-height: 6rem; }
    .mark-editable .mark-shown { white-space: pre-line; }
    .mark-editable.is-editing > .mark-shown, .mark-editable.is-editing .mark-edit, .mark-editable.is-editing .question-remove { display: none !important; }
    @media print { .mark-editor { display: none !important; } }
    /* with a mouse, the pencil and the bin show only on the row (or box) pointed at, each in its own place; they stay in
       reach of the keyboard, and always show where there is no pointer to hover with */
    @media (hover: hover) {
        .mark-edit, .question-remove { opacity: 0; transition: opacity .12s; }
        tr:hover .mark-edit, tr:hover .question-remove, .mark-editable:hover .mark-edit,
        .mark-edit:focus, .question-remove:focus { opacity: 1; }
    }
</style>
@push('scripts')
<script>
$(function () {
    var url = @json(url('admin/exams/marks/edit'));
    var csrf = $('meta[name="csrf-token"]').attr('content') || @json(csrf_token());
    var KEY = 'cosecsa.markEdited';

    // after a save the page is loaded again: back to the same place, saying what changed
    try {
        var done = JSON.parse(sessionStorage.getItem(KEY) || 'null');
        sessionStorage.removeItem(KEY);
        if (done && done.page === window.location.pathname) {
            $(window).on('load', function () { setTimeout(function () { window.scrollTo(0, done.top); }, 100); });
            window.scrollTo(0, done.top);
            CosecsaAlert.toast(done.message, 'success', 8000);
        }
    } catch (e) {}

    function close(box) { box.removeClass('is-editing').find('.mark-editor').remove(); }

    $(document).on('click', '.mark-edit', function () {
        var btn = $(this), box = btn.closest('.mark-editable'), isRemarks = btn.data('question') === undefined;
        $('.mark-editable.is-editing').each(function () { close($(this)); });
        var editor = $('<span class="mark-editor d-print-none"></span>').toggleClass('is-remarks', isRemarks), input;
        if (isRemarks) {
            input = $('<textarea class="form-control form-control-sm" maxlength="5000" aria-label="Remarks"></textarea>').val(JSON.parse(btn.attr('data-remarks')));
        } else {
            var marks = btn.data('marks'), mark = marks[Number(btn.data('question')) - 1], options = btn.data('options').slice();
            if (options.map(Number).indexOf(Number(mark)) < 0) options.unshift(mark);
            input = $('<select class="form-control form-control-sm"></select>').attr('aria-label', 'Mark for question ' + btn.data('question'));
            options.forEach(function (o) { input.append($('<option></option>').val(Number(o)).text(Number(o))); });
            input.val(Number(mark));
        }
        var save = $('<button type="button" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Save</button>');
        var cancel = $('<button type="button" class="btn btn-sm btn-outline-secondary" title="Cancel" aria-label="Cancel"><i class="fas fa-times"></i></button>');
        editor.append(input, save, cancel);
        box.addClass('is-editing').append(editor);
        input.trigger('focus');

        cancel.on('click', function () { close(box); btn.trigger('focus'); });
        input.on('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); cancel.trigger('click'); }
            // Enter saves; in the remarks it makes a new line, and Ctrl or Cmd with Enter saves
            if (e.key === 'Enter' && (!isRemarks || e.ctrlKey || e.metaKey)) { e.preventDefault(); save.trigger('click'); }
        });
        save.on('click', function () {
            var data = { table: btn.data('table'), result_ids: [btn.data('id')] };
            if (btn.data('second')) data.second = 1;
            if (isRemarks) {
                data.remarks = input.val();
                data.expect_remarks = JSON.parse(btn.attr('data-remarks'));
                if ($.trim(data.remarks) === $.trim(data.expect_remarks)) return close(box);
            } else {
                data.question = Number(btn.data('question'));
                data.value = Number(input.val());
                data.expect = btn.data('marks');
                if (data.value === Number(data.expect[data.question - 1])) return close(box);
            }
            editor.find('button, select, textarea').prop('disabled', true);
            $.ajax({ url: url, method: 'POST', dataType: 'json', contentType: 'application/json', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' }, data: JSON.stringify(data) })
                .done(function (r) {
                    try { sessionStorage.setItem(KEY, JSON.stringify({ page: window.location.pathname, top: window.pageYOffset, message: r.message })); } catch (e) {}
                    window.location.reload();
                })
                .fail(function (x) {
                    editor.find('button, select, textarea').prop('disabled', false);
                    CosecsaAlert.alert((x.responseJSON && x.responseJSON.message) || 'Something went wrong. Reload the page and check before trying again.', { variant: 'warning' });
                });
        });
    });
});
</script>
@endpush
