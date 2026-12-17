@extends('layout.app')

@section('content')
<div class="wrapper">
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
 
        <!-- Main content -->
        <section class="content">
            <!-- Multi step form -->
            <section class="multi_step_form">
                <form id="msform" method="POST" action="{{ url('admin/associates/reps/add') }}" enctype="multipart/form-data">
                    {{ csrf_field() }}
                    <!-- Tittle -->
                    <div class="tittle">
                        <h2>Add New Country Rep</h2>
                    </div>
                    <!-- progressbar -->
                    <ul id="progressbar">
                        <li class="active">Country Reps Details</li>
                    </ul>
                    <!-- fieldsets -->
                    <fieldset>
                        {{-- Someone already in the MIS (a Fellow, Trainee, Candidate ...): pick them instead of creating a new login --}}
                        <div class="card card-outline card-secondary mb-3" id="pickCard">
                            <div class="card-body py-3">
                                <div class="font-weight-bold mb-2"><i class="fas fa-user-check mr-1"></i> Choose from the associates already in the MIS</div>
                                <div class="small text-muted mb-2">Pick the person and they become a Country Rep with the login and password they already have. Leave this empty to create a brand new login with the form below.</div>
                                <input type="hidden" name="user_id" id="pickUserId" disabled>
                                <div id="pickSearchRow" class="form-row">
                                    <div class="form-group col-md-4 mb-2">
                                        <select id="pickGroup" class="form-control">
                                            <option value="">Any group</option>
                                            <option value="7">Fellows</option>
                                            <option value="2">Trainees</option>
                                            <option value="3">Candidates</option>
                                            <option value="8">Members</option>
                                            <option value="4">Programme Directors</option>
                                            <option value="9">Examiners</option>
                                            <option value="1">Secretariat</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-8 mb-2">
                                        <input type="text" id="pickSearch" class="form-control" placeholder="Type a name or e-mail (at least 2 letters)…" autocomplete="off">
                                    </div>
                                </div>
                                <div id="pickResults" class="list-group" style="display:none;max-height:260px;overflow-y:auto;"></div>
                                <div id="pickChosen" class="alert alert-success mb-0" style="display:none;">
                                    <strong id="pickChosenName"></strong> <span id="pickChosenRoles"></span><br>
                                    <span class="small" id="pickChosenEmail"></span>
                                    <a href="#" id="pickChange" class="ml-2 small">Choose someone else</a>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Full Name</label>
                                <input type="text" name="name" class="form-control" placeholder="" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" placeholder="" required>
                            </div>
                        </div>


                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" placeholder="" required>
                            </div>

                            <div class="form-group col-md-6">
                                <label>Phone Number</label>
                                <input type="text" name="mobile_no" class="form-control" placeholder="" required>
                            </div>
                        </div>
                        
                        <div class="form-row">

                            <div class="form-group col-md-6">
                                <label>Country Name</label>
                                <select name="country_id" class="form-control" required>
                                    <option value="" disabled selected>Select Country</option>
                                    @foreach($getCountry as $country)
                                        <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group col-md-6">
                                <label> Cosecsa Email</label>
                                <input type="email" name="cosecsa_email" class="form-control" placeholder="" required>
                            </div>

                          </div>

                        <div class="form-row">

                            <div class="form-group col-md-12">
                                <label>Associate Type</label>
                                <select name="user_type" class="form-control" required>
                                    <option value="" disabled selected>Select Type...</option>
                                    <option value="2">Trainee</option>
                                    <option value="3">Candidate</option>
                                    <option value="4">Programme Director</option>
                                    <option value="5">Country Representative</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">

                            <div class="form-group col-md-12">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" selected>Active</option>
                                    <option value="retired">Retired</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="input-group col-md-12">
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="upload" name="profile_image">
                                    <label class="custom-file-label" for="upload">
                                      <i class="ion-android-cloud-outline"></i>Upload Profile Image
                                    </label>
                                </div>
                            </div>
                        </div>
             
                        <button type="button" class="action-button previous_button">Back</button>
                        <button type="submit" class="action-button">Submit</button>
                    </fieldset>
                </form>
            </section>
            <!-- End Multi step form -->
        </section>
        <!-- /.content -->
    </div>
</div>

      <style>
            #progressbar {
               margin-bottom: 30px;
              overflow: hidden;  
             li {
                  list-style-type: none;
                  color: #99a2a8; 
                  font-size: 9px;
                  width: calc(100%/1) !important;
                  float: left;
                  position: relative; 
                  font: 500 13px/1 $roboto;     
                }
            }
            fieldset{
                border: 0;
                padding: 20px 105px 0;  
            }
     </style>





@endsection

@push('styles')
<style>
    /* the step icon: the Ionicons font it asked for is not loaded on this site, so use Font Awesome */
    .multi_step_form #msform #progressbar li:before {
        content: "\f007";
        font: normal 900 22px/50px "Font Awesome 5 Free";
    }
</style>
@endpush

@push('scripts')
<script>
    $(function () {
        if (window.bsCustomFileInput) bsCustomFileInput.init();

        $('.next').click(function() {
            var currentFieldset = $(this).closest('fieldset');
            var isValid = true;
            currentFieldset.find('input, select').each(function() {
                if ($(this).prop('required') && !$(this).val()) {
                    isValid = false;
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });
            if (isValid) {
                currentFieldset.hide();
                currentFieldset.next().show();
                updateProgressBar();
            }
        });

        $('.previous').click(function() {
            var currentFieldset = $(this).closest('fieldset');
            currentFieldset.hide();
            currentFieldset.prev().show();
            updateProgressBar();
        });

        function updateProgressBar() {
            var activeIndex = $('fieldset:visible').index();
            $('#progressbar li').removeClass('active');
            $('#progressbar li').eq(activeIndex).addClass('active');
        }

        $('fieldset:first').show();
        $('fieldset').not(':first').hide();
    });

</script>
<script>
$(function () {
    var searchUrl = @json(url('admin/associates/reps/associates'));
    var $name = $('input[name=name]'), $email = $('input[name=email]'), $pw = $('input[name=password]'), $type = $('select[name=user_type]');
    var timer = null;
    function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }

    function run() {
        var q = $('#pickSearch').val().trim(), g = $('#pickGroup').val();
        var $r = $('#pickResults');
        if (q.length < 2 && !g) { $r.empty().hide(); return; }
        $r.html('<div class="list-group-item text-muted small">Searching…</div>').show();
        $.getJSON(searchUrl, { q: q, group: g }).done(function (res) {
            var rows = res.data || [];
            if (!rows.length) { $r.html('<div class="list-group-item text-muted small">No one found.</div>'); return; }
            $r.empty();
            rows.forEach(function (p) {
                var roles = (p.roles || []).map(function (x) { return '<span class="badge badge-light border mr-1">' + esc(x) + '</span>'; }).join('');
                var $a = $('<a href="#" class="list-group-item list-group-item-action py-2"></a>');
                $a.html('<div class="d-flex justify-content-between"><span><strong>' + esc(p.name) + '</strong> <span class="text-muted small">' + esc(p.email) + '</span></span><span>' + roles + '</span></div>'
                    + (p.active_cr ? '<div class="small text-danger">Already a Country Rep for ' + esc(p.active_cr) + '</div>' : ''));
                if (p.active_cr) { $a.addClass('disabled'); }
                $a.data('person', p);
                $r.append($a);
            });
        }).fail(function () { $r.html('<div class="list-group-item text-danger small">The search could not be done. Try again.</div>'); });
    }

    $('#pickSearch').on('input', function () { clearTimeout(timer); timer = setTimeout(run, 300); });
    $('#pickGroup').on('change', run);

    $('#pickResults').on('click', 'a', function (e) {
        e.preventDefault();
        var p = $(this).data('person');
        if (!p || $(this).hasClass('disabled')) return;
        $('#pickUserId').val(p.id).prop('disabled', false);
        $name.val(p.name).prop('readonly', true);
        $email.val(p.email).prop('readonly', true);
        $pw.prop('required', false).prop('disabled', true).closest('.form-group').hide();
        $type.prop('required', false).prop('disabled', true).closest('.form-row').hide();
        $('#pickChosenName').text(p.name);
        $('#pickChosenEmail').text(p.email);
        $('#pickChosenRoles').html((p.roles || []).map(function (x) { return '<span class="badge badge-light border mr-1">' + esc(x) + '</span>'; }).join(''));
        $('#pickSearchRow, #pickResults').hide();
        $('#pickChosen').show();
    });

    $('#pickChange').on('click', function (e) {
        e.preventDefault();
        $('#pickUserId').val('').prop('disabled', true);
        $name.val('').prop('readonly', false);
        $email.val('').prop('readonly', false);
        $pw.prop('required', true).prop('disabled', false).closest('.form-group').show();
        $type.prop('required', true).prop('disabled', false).closest('.form-row').show();
        $('#pickChosen').hide();
        $('#pickSearchRow').show();
        run();
    });
});
</script>
@endpush
