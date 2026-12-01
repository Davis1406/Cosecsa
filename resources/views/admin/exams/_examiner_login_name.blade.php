{{--
    The examiner's name on a station page. For staff who may log in as a user (admin_users.manage) it is a link that does
    so, in the examiner view, after the same question as "Login as User". Everyone else sees the plain name.
    @param object $result  needs examiner_name, examiner_user_id
--}}
@if (empty($simulation) && !empty($result->examiner_user_id) && Auth::user()->hasPermission('admin_users.manage'))<a href="{{ url('admin/impersonate/' . $result->examiner_user_id) }}?role=9" class="examiner-login" title="Log in as this examiner"
    data-confirm="Log in as {{ $result->examiner_name }}? You can return to your admin account anytime from the banner at the top of the page."
    data-confirm-title="Log in as this examiner?" data-confirm-variant="warning" data-confirm-ok="Log in as examiner">{{ $result->examiner_name }} <i class="fas fa-user-secret small d-print-none"></i></a>@else{{ $result->examiner_name }}@endif
