@extends('layout.app')

@section('content')
<div class="content-wrapper">
    <section class="content">
        <div class="container-fluid">

            <div class="col-md-12 p-0">@include('_message')</div>

            {{-- Hero header --}}
            <div class="de-hero">
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:.75rem;">
                    <div>
                        <h4>
                            <i class="fas {{ $draftEmail ? 'fa-edit' : 'fa-paper-plane' }} mr-2"></i>
                            {{ $draftEmail ? 'Edit Draft Email' : 'New Draft Email' }}
                        </h4>
                        <div class="meta">Use <code>[Name]</code> to personalise (preview shows "Dr. Example") and <code>@{{number}}</code> for the pending-application count (preview shows "25"). On an Examiners draft, <code>@{{username}}</code>, <code>@{{username_label}}</code> (Fellowship No, Examiner ID or Email, whichever the username is) and <code>@{{password}}</code> put in the examiner login name and a new password (preview shows "0735", "Fellowship No" and "Kx7mP3"; Send Now then sets a real new password for every recipient). Examiners drafts also take <code>@{{specialty}}</code> (their exam, e.g. FCS General Surgery), and text between <code>@{{#general_surgery}}</code> and <code>@{{/general_surgery}}</code>, or between <code>@{{#other_specialties}}</code> and <code>@{{/other_specialties}}</code>, reaches only those examiners. On other drafts, text between <code>@{{#new_login}}</code> and <code>@{{/new_login}}</code> reaches only people given a new login for that email (marked <em>New login</em> in Review &amp; Send), and <code>@{{#current_login}}</code> … <code>@{{/current_login}}</code> reaches the rest. The draft <strong>Fellow Card &amp; Voting Details</strong> is sent by the voting site (voting.cosecsamis.org), not from here, when Fellows are emailed their card: it also takes <code>@{{year}}</code>, <code>@{{login_url}}</code>, <code>@{{fellow_card}}</code> (their card, details and a note to bring it) and <code>@{{how_to_vote}}</code> (the four steps), and the preview shows samples. Keep <code>@{{fellow_card}}</code> and <code>@{{password}}</code> in it, or the site sends its own wording instead. Other emails are sent from your account, so replies come back to you.</div>
                    </div>
                    <a href="{{ url('admin/draft-emails') }}" class="btn btn-new">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Draft Emails
                    </a>
                </div>
            </div>

            <div class="row">

                {{-- ── Editor column ── --}}
                <div class="col-lg-6">
                    <div class="card de-card-panel">
                        <div class="card-body">
                            <form method="POST" action="{{ $draftEmail ? url('admin/draft-emails/edit/'.$draftEmail->id) : url('admin/draft-emails/add') }}">
                                @csrf

                                <div class="form-group">
                                    <label class="de-label">Draft Name</label>
                                    <input type="text" name="name" class="form-control de-input"
                                           value="{{ old('name', $draftEmail->name ?? '') }}"
                                           placeholder="e.g. Trainee Welcome Email" required>
                                    <small class="text-muted">An internal label to find this draft again later.</small>
                                </div>

                                <div class="form-group">
                                    <label class="de-label">Subject Line</label>
                                    <input type="text" name="subject" id="subjectInput" class="form-control de-input"
                                           value="{{ old('subject', $draftEmail->subject ?? '') }}"
                                           placeholder="e.g. Welcome to COSECSA, [Name]" required>
                                </div>

                                <div class="form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="de-label mb-0">Email Body</label>
                                        <button type="button" class="btn btn-xs de-insert-btn" id="insertNameBtn">
                                            <i class="fas fa-magic mr-1"></i> Insert [Name]
                                        </button>
                                    </div>
                                    <textarea name="body" id="bodyEditor" class="form-control" rows="14">{{ old('body', $draftEmail->body ?? '') }}</textarea>
                                </div>

                                <hr class="my-4">

                                {{-- ── Who can see this draft ── --}}
                                <div class="form-group">
                                    <label class="de-label">Who Can View This Draft</label>
                                    @php $visibility = old('visibility', $draftEmail->visibility ?? 'all'); @endphp
                                    <div class="de-radio-row">
                                        <label class="de-radio">
                                            <input type="radio" name="visibility" value="all" {{ $visibility === 'all' ? 'checked' : '' }}>
                                            <span>Everyone in the secretariat</span>
                                        </label>
                                        <label class="de-radio">
                                            <input type="radio" name="visibility" value="selected" {{ $visibility === 'selected' ? 'checked' : '' }}>
                                            <span>Specific people only</span>
                                        </label>
                                    </div>
                                    @php $visibleIds = old('visible_user_ids', $draftEmail->visible_user_ids ?? []); @endphp
                                    <div id="visibleUsersBox" class="de-chip-list {{ $visibility === 'selected' ? '' : 'd-none' }}">
                                        @forelse($admins as $a)
                                        <label class="de-chip">
                                            <input type="checkbox" name="visible_user_ids[]" value="{{ $a->id }}"
                                                   {{ in_array($a->id, $visibleIds) ? 'checked' : '' }}>
                                            <span>{{ $a->name }}</span>
                                        </label>
                                        @empty
                                        <div class="text-muted small">No other admin users found.</div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- ── Who it gets sent to ── --}}
                                <div class="form-group">
                                    <label class="de-label">Send To (recipient group)</label>
                                    @php $recipientGroup = old('recipient_group', $draftEmail->recipient_group ?? ''); @endphp
                                    <select name="recipient_group" id="recipientGroup" class="form-control de-input">
                                        <option value="" {{ $recipientGroup === '' ? 'selected' : '' }}>— None (this is just a content draft) —</option>
                                        <option value="fellows" {{ $recipientGroup === 'fellows' ? 'selected' : '' }}>Fellows</option>
                                        <option value="members" {{ $recipientGroup === 'members' ? 'selected' : '' }}>Members</option>
                                        <option value="trainees" {{ $recipientGroup === 'trainees' ? 'selected' : '' }}>Trainees</option>
                                        <option value="candidates" {{ $recipientGroup === 'candidates' ? 'selected' : '' }}>Candidates</option>
                                        <option value="programme_directors" {{ $recipientGroup === 'programme_directors' ? 'selected' : '' }}>Programme Directors</option>
                                        <option value="trainers" {{ $recipientGroup === 'trainers' ? 'selected' : '' }}>Trainers (ToT)</option>
                                        <option value="country_reps" {{ $recipientGroup === 'country_reps' ? 'selected' : '' }}>Country Representatives (one email per country)</option>
                                        <option value="examiners" {{ $recipientGroup === 'examiners' ? 'selected' : '' }}>Examiners</option>
                                        <option value="custom" {{ $recipientGroup === 'custom' ? 'selected' : '' }}>Custom list (type in or import emails)</option>
                                    </select>
                                    <div class="custom-control custom-checkbox mt-2" id="ccBox">
                                        @php $cc = old('cc_personal_email', $draftEmail->cc_personal_email ?? true); @endphp
                                        <input type="checkbox" class="custom-control-input" id="ccPersonal" name="cc_personal_email" value="1" {{ $cc ? 'checked' : '' }}>
                                        <label class="custom-control-label small" for="ccPersonal">CC each recipient's personal login email (where on file)</label>
                                    </div>

                                    {{-- ── Custom list: type in or import ── --}}
                                    @php
                                        $customLines = old('custom_recipients_text');
                                        if ($customLines === null) {
                                            $customLines = collect($draftEmail->custom_recipients ?? [])
                                                // saved entries come back from the API as objects
                                                ->map(fn ($r) => trim(data_get($r, 'name') . ' <' . data_get($r, 'email') . '>'))
                                                ->implode("\n");
                                        }
                                    @endphp
                                    <div id="customRecipientsBox" class="de-auto-box {{ $recipientGroup === 'custom' ? '' : 'd-none' }} mt-2">
                                        <label class="small mb-1">
                                            One recipient per line — <code>Name &lt;email@example.com&gt;</code> or just an email.
                                        </label>
                                        <textarea name="custom_recipients_text" id="customRecipientsText" class="form-control de-input" rows="6"
                                                  placeholder="Jane Doe <jane@example.com>&#10;john@example.com">{{ $customLines }}</textarea>
                                        <div class="d-flex align-items-center mt-2" style="gap:.6rem;">
                                            <label class="btn btn-sm btn-outline-secondary mb-0" for="customRecipientsFile">
                                                <i class="fas fa-file-import mr-1"></i> Import CSV (name, email)
                                            </label>
                                            <input type="file" id="customRecipientsFile" accept=".csv,text/csv" class="d-none">
                                            <small class="text-muted" id="customImportStatus"></small>
                                        </div>
                                    </div>
                                </div>

                                {{-- ── Manual vs automatic ── --}}
                                <div class="form-group" id="sendModeGroup">
                                    <label class="de-label">Sending</label>
                                    @php $sendMode = old('send_mode', $draftEmail->send_mode ?? 'manual'); @endphp
                                    <div class="de-radio-row">
                                        <label class="de-radio">
                                            <input type="radio" name="send_mode" value="manual" {{ $sendMode === 'manual' ? 'checked' : '' }}>
                                            <span>Manual — I'll click "Send Now"</span>
                                        </label>
                                        <label class="de-radio">
                                            <input type="radio" name="send_mode" value="automatic" {{ $sendMode === 'automatic' ? 'checked' : '' }}>
                                            <span>Automatic — send when a condition is met</span>
                                        </label>
                                    </div>

                                    @php
                                        $trigger = old('automation_trigger', $draftEmail->automation_trigger ?? 'applications_threshold_per_country');
                                        $threshold = old('automation_threshold', $draftEmail->automation_threshold ?? 10);
                                    @endphp
                                    <div id="automationBox" class="de-auto-box {{ $sendMode === 'automatic' ? '' : 'd-none' }}">
                                        <div class="form-group mb-2">
                                            <label class="small mb-1">Condition</label>
                                            <select name="automation_trigger" class="form-control de-input">
                                                <option value="applications_threshold_per_country" {{ $trigger === 'applications_threshold_per_country' ? 'selected' : '' }}>
                                                    Applications for a country exceed a threshold (Salesforce)
                                                </option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label class="small mb-1">Threshold (applications per country)</label>
                                            <input type="number" min="1" name="automation_threshold" class="form-control de-input" value="{{ $threshold }}">
                                            <small class="text-muted">Checked hourly. Each country only ever triggers this draft once.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <a href="{{ url('admin/draft-emails') }}" class="btn btn-light border">Cancel</a>
                                    <button type="submit" class="btn de-save-btn">
                                        <i class="fas fa-save mr-1"></i> Save Draft
                                    </button>
                                </div>
                            </form>

                            @if($draftEmail)
                            <div class="mt-3 pt-3 border-top">
                                <button type="button" class="btn btn-outline-danger btn-sm" id="reviewBtn" {{ $recipientGroup === '' ? 'disabled' : '' }}>
                                    <i class="fas fa-users mr-1"></i> Review &amp; Send&hellip;
                                </button>
                                @if($recipientGroup === '')
                                <small class="text-muted d-block mt-1">Select a recipient group above and save first.</small>
                                @else
                                <small class="text-muted d-block mt-1">Shows exactly who would receive it, then sends.</small>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ── Preview column ── --}}
                <div class="col-lg-6">
                    <div class="de-preview-sticky">
                        <div class="card de-card-panel">
                            <div class="de-preview-header">
                                <div>
                                    <i class="fas fa-eye mr-2"></i>Live Preview
                                </div>
                                <div class="de-preview-toggle" role="group">
                                    <button type="button" class="active" data-width="580" title="Desktop">
                                        <i class="fas fa-desktop"></i>
                                    </button>
                                    <button type="button" data-width="360" title="Mobile">
                                        <i class="fas fa-mobile-alt"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="de-preview-frame-wrap">
                                <iframe id="previewFrame" style="border:none;" srcdoc=""></iframe>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>

@if($draftEmail)
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-labelledby="reviewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content" style="border-radius:12px;">
            <div class="modal-header" style="border-bottom:3px solid #FEC503;">
                <h5 class="modal-title" id="reviewModalTitle"><i class="fas fa-users mr-2 text-danger"></i>Review before sending</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="rvLoading" class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin mr-2"></i>Loading recipients&hellip;</div>
                <div id="rvError" class="alert alert-danger d-none"></div>
                <div id="rvContent" class="d-none">
                    <div class="small text-muted mb-2">Reviews the last <strong>saved</strong> version of this draft. Save any edits first.</div>

                    <div class="alert alert-info d-none" id="rvRunning"></div>

                    <div class="row text-center mb-3" id="rvCards"></div>

                    <div class="alert alert-warning d-none" id="rvCredWarn">
                        <i class="fas fa-key mr-1"></i>
                        <strong>Each person is sent the password already set for them</strong> (a prepared one, or the one set in the Users list), and nothing changes for them.
                        <span id="rvNewPwNote">Anyone with no password set yet gets a new one made, which replaces their current one (it also changes their Fellow login) and cannot be undone in bulk.</span>
                    </div>

                    <div class="small mb-2" id="rvLeftOut"></div>

                    <div class="rv-pwbox d-none" id="rvPwBox">
                        <div class="rv-pwbox-top">
                            <div class="rv-pwbox-head">
                                <span class="rv-pwbox-icon"><i class="fas fa-key"></i></span>
                                <div>
                                    <div class="rv-pwbox-title">Login passwords <span class="rv-pwbox-tag">Super Admin only</span></div>
                                    <div id="rvPwState"></div>
                                </div>
                            </div>
                            <div class="rv-pwbox-actions">
                                <button type="button" class="rv-btn rv-btn-primary" id="rvPrepare"><i class="fas fa-key"></i><span>Prepare passwords</span></button>
                                <button type="button" class="rv-btn rv-btn-ghost d-none" id="rvPwToggle" aria-pressed="false"><i class="fas fa-eye"></i><span>Show passwords</span></button>
                                <button type="button" class="rv-btn rv-btn-quiet d-none" id="rvRegen" title="Replace every unsent prepared password with a new one"><i class="fas fa-redo"></i>Regenerate all</button>
                            </div>
                        </div>
                        <div class="rv-pwbox-help">
                            Preparing only makes and stores the passwords (encrypted). Nothing is emailed and no account changes until you send, and the send uses exactly these.
                            Showing them is logged. A password an examiner has since changed no longer applies.
                        </div>
                    </div>

 <div id="rvSelConfirm" class="mb-2"></div>
                    <div id="rvSelResult" class="mb-2"></div>
                    <div class="d-flex flex-wrap align-items-start" style="gap:.5rem;">
                        <div class="rv-status mb-2" id="rvStatus" role="group" aria-label="Show by status">
                            <button type="button" class="rv-btn rv-btn-ghost" data-status="" aria-pressed="true">All <span class="rv-n"></span></button>
                            <button type="button" class="rv-btn rv-btn-ghost" data-status="0" aria-pressed="false">Pending <span class="rv-n"></span></button>
                            <button type="button" class="rv-btn rv-btn-ghost" data-status="1" aria-pressed="false">Sent <span class="rv-n"></span></button>
                        </div>
                        <button type="button" class="rv-btn rv-btn-ghost rv-marked mb-2 d-none" id="rvMarked" aria-pressed="false" title="Only the people marked as this email's list">Marked list <span class="rv-n"></span></button>
                        <select id="rvSpec" class="form-control form-control-sm mb-2 d-none" style="max-width:320px;" aria-label="Specialty"></select>
                        <input type="search" id="rvSearch" class="form-control form-control-sm mb-2" style="flex:1; min-width:220px;" placeholder="Search name, email, country or username&hellip;">
                    </div>
                    <div class="table-responsive border rounded" style="max-height:340px; overflow:auto;">
                        <table class="table table-sm table-hover mb-0" id="rvTable">
                            <thead class="thead-light" style="position:sticky; top:0;">
                                <tr><th style="width:34px;"><input type="checkbox" id="rvPickAll" title="Tick everyone shown"></th><th style="width:44px;">#</th><th>Name</th><th>Email</th><th>Country</th><th class="rv-spec d-none">Specialty</th><th class="rv-cred d-none">Username</th><th class="rv-pw d-none">Password</th><th style="width:170px;">Status</th></tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-1" id="rvShown"></div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div>
                    <button type="button" class="btn btn-light border btn-sm" id="rvRefresh"><i class="fas fa-sync-alt mr-1"></i>Refresh</button>
                    <small class="text-muted ml-2" id="rvUpdated"></small>
                </div>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-light border mr-2" data-dismiss="modal">Close</button>
                    <small class="text-muted mr-2" id="rvSelHint"></small>
                    <button type="button" class="btn btn-outline-danger mr-2" id="rvSendSelected" disabled title="Send only to the people ticked in the list"><i class="fas fa-paper-plane mr-1"></i><span>Send to selected</span></button>
                    <form method="POST" action="{{ url('admin/draft-emails/'.$draftEmail->id.'/send-now') }}" id="rvSendForm" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-danger" id="rvSendBtn" disabled><i class="fas fa-paper-plane mr-1"></i><span>Send</span></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
<style>
    .de-hero { background:linear-gradient(135deg, #a02626, #7a1f1f); border-radius:10px; padding:24px 26px; color:#fff; margin-bottom:1.2rem; }
    .de-hero h4 { font-weight:700; margin:0 0 4px; }
    .de-hero .meta { font-size:.85rem; opacity:.9; }
    .de-hero code { background:rgba(255,255,255,.18); color:#fff; padding:1px 6px; border-radius:4px; }
    .de-hero .btn-new { background:rgba(255,255,255,.15); color:#fff; border:1px solid rgba(255,255,255,.35); }
    .de-hero .btn-new:hover { background:#fff; color:#a02626; }

    .de-card-panel { border:none; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
    .de-label { font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.03em; color:#a02626; }
    .de-input { border-radius:8px; border:1px solid #e2d3d3; }
    .de-input:focus { border-color:#a02626; box-shadow:0 0 0 .15rem rgba(160,38,38,.15); }

    .de-insert-btn { background:#fdeeee; color:#a02626; border:1px solid #f0d5d5; border-radius:20px; font-size:.72rem; padding:3px 12px; }
    .de-insert-btn:hover { background:#a02626; color:#fff; }

    .de-save-btn { background:#a02626; color:#fff; border-radius:8px; padding:8px 22px; font-weight:600; }
    .de-save-btn:hover { background:#7a1f1f; color:#fff; }

    .note-editor.note-frame { border: 1px solid #e2d3d3; border-radius: 8px; overflow:hidden; }
    .note-toolbar { background: #fbf5f5; border-bottom: 1px solid #e2d3d3; }
    code { background:#f0f0f0; padding:1px 5px; border-radius:3px; font-size:.85em; color:#a02626; }

    .de-preview-sticky { position:sticky; top:16px; }
    .de-preview-header {
        display:flex; justify-content:space-between; align-items:center;
        padding:14px 18px; font-weight:700; color:#222; border-bottom:1px solid #f0e5e5;
    }
    .de-preview-toggle { display:flex; background:#f4f0f0; border-radius:8px; padding:2px; }
    .de-preview-toggle button {
        border:none; background:none; color:#999; width:32px; height:28px; border-radius:6px; font-size:.8rem;
    }
    .de-preview-toggle button.active { background:#fff; color:#a02626; box-shadow:0 1px 3px rgba(0,0,0,.1); }

    .de-preview-frame-wrap { background:#eef0f2; border-radius:0 0 12px 12px; padding:18px; display:flex; justify-content:center; }
    #previewFrame { width:580px; height:600px; max-width:100%; background:#fff; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,.08); transition:width .2s; }

    /* Review & Send: Passwords box (Super Admin) */
    .rv-pwbox { background:#fff; border:1px solid #eadfdf; border-left:4px solid #a02626; border-radius:10px; padding:12px 14px; margin-bottom:12px; box-shadow:0 1px 3px rgba(0,0,0,.05); }
    .rv-pwbox-top { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px 16px; }
    .rv-pwbox-head { display:flex; align-items:center; gap:12px; min-width:0; flex:1 1 280px; }
    .rv-pwbox-icon { flex:none; width:36px; height:36px; border-radius:50%; background:#fbeaea; color:#a02626; display:flex; align-items:center; justify-content:center; }
    .rv-pwbox-title { font-weight:700; color:#231f1f; line-height:1.2; }
    .rv-pwbox-tag { margin-left:6px; font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; color:#8a7f7f; }
    .rv-pwbox-sub { margin-left:8px; font-size:.8rem; color:#6d6666; }
    .rv-pwbox-help { margin-top:10px; padding-top:9px; border-top:1px solid #f0e8e8; font-size:.78rem; color:#6d6666; line-height:1.45; }
    .rv-pwbox-actions { display:flex; flex-wrap:wrap; gap:8px; flex:none; }
    .rv-pill { display:inline-flex; align-items:center; gap:5px; margin-top:3px; padding:2px 10px; border-radius:999px; font-size:.78rem; font-weight:600; }
    .rv-pill-ok { background:#e3f4ea; color:#1d6b43; }
    .rv-pill-warn { background:#fff1d6; color:#8a5a00; }
    .rv-pill-none { background:#eeeaea; color:#5c5555; }
    .rv-btn { display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:8px; font-size:.84rem; font-weight:600; line-height:1.2; cursor:pointer; border:1px solid transparent; transition:background .15s, border-color .15s, box-shadow .15s; }
    .rv-btn:focus { outline:none; box-shadow:0 0 0 .18rem rgba(160,38,38,.25); }
    .rv-btn:disabled { opacity:.55; cursor:not-allowed; }
    .rv-btn-primary { background:#a02626; border-color:#a02626; color:#fff; }
    .rv-btn-primary:hover:not(:disabled) { background:#852020; border-color:#852020; }
    .rv-btn-ghost { background:#fff; border-color:#d9cccc; color:#a02626; }
    .rv-btn-ghost:hover:not(:disabled) { background:#fbeaea; border-color:#a02626; }
    .rv-btn-ghost[aria-pressed="true"] { background:#fbeaea; border-color:#a02626; }
    .rv-btn-quiet { background:transparent; color:#6d6666; padding-left:8px; padding-right:8px; }
    .rv-btn-quiet:hover:not(:disabled) { background:#f4eeee; color:#231f1f; }
    .rv-btn-sm { padding:3px 10px; font-size:.76rem; gap:5px; border-radius:6px; }
    /* Review & Send: All / Pending / Sent, joined, at the height of the boxes beside it */
    .rv-status { display:inline-flex; }
    .rv-status .rv-btn { height:calc(1.8125rem + 2px); padding:0 12px; font-size:.82rem; border-radius:0; margin-left:-1px; }
    .rv-status .rv-btn:first-child { margin-left:0; border-radius:6px 0 0 6px; }
    .rv-status .rv-btn:last-child { border-radius:0 6px 6px 0; }
    .rv-status .rv-btn[aria-pressed="true"], .rv-status .rv-btn[aria-pressed="true"]:hover { background:#a02626; border-color:#a02626; color:#fff; position:relative; }
    .rv-status .rv-n { font-weight:400; opacity:.85; }
    .rv-marked { height:calc(1.8125rem + 2px); padding:0 12px; font-size:.82rem; border-radius:6px; }
    .rv-marked .rv-n { font-weight:400; opacity:.85; }
    .rv-marked[aria-pressed="true"], .rv-marked[aria-pressed="true"]:hover:not(:disabled), body.dark-mode .rv-marked[aria-pressed="true"], body.dark-mode .rv-marked[aria-pressed="true"]:hover:not(:disabled) { background:#a02626; border-color:#a02626; color:#fff; }
    .rv-pwdots { letter-spacing:2px; color:#9a9090; }
    #rvTable code.rv-pwval { color:#a02626; font-weight:700; font-size:.9rem; background:#fbeaea; padding:1px 7px; border-radius:5px; user-select:all; }

    body.dark-mode .rv-pwbox { background:#1f2937; border-color:#374151; border-left-color:#f87171; }
    body.dark-mode .rv-pwbox-icon { background:#3a1f1f; color:#f87171; }
    body.dark-mode .rv-pwbox-title { color:#f3f4f6; }
    body.dark-mode .rv-pwbox-sub, body.dark-mode .rv-pwbox-help, body.dark-mode .rv-pwbox-tag { color:#9ca3af; }
    body.dark-mode .rv-pwbox-help { border-top-color:#374151; }
    body.dark-mode .rv-pill-ok { background:#12372a; color:#6ee7b7; }
    body.dark-mode .rv-pill-warn { background:#3b2f10; color:#fcd34d; }
    body.dark-mode .rv-pill-none { background:#374151; color:#d1d5db; }
    body.dark-mode .rv-btn-primary { background:#dc2626; border-color:#dc2626; }
    body.dark-mode .rv-btn-primary:hover:not(:disabled) { background:#b91c1c; border-color:#b91c1c; }
    body.dark-mode .rv-btn-ghost { background:#111827; border-color:#4b5563; color:#f87171; }
    body.dark-mode .rv-btn-ghost:hover:not(:disabled), body.dark-mode .rv-btn-ghost[aria-pressed="true"] { background:#3a1f1f; border-color:#f87171; }
    body.dark-mode .rv-btn-quiet { color:#9ca3af; }
    body.dark-mode .rv-status .rv-btn[aria-pressed="true"], body.dark-mode .rv-status .rv-btn[aria-pressed="true"]:hover { background:#dc2626; border-color:#dc2626; color:#fff; }
    body.dark-mode .rv-btn-quiet:hover:not(:disabled) { background:#374151; color:#f3f4f6; }
    body.dark-mode #rvTable code.rv-pwval { background:#3a1f1f; color:#fca5a5; }
    body.dark-mode .de-card-panel { background:#1f2937; }
    body.dark-mode .de-input { background:#111827; border-color:#374151; color:#e5e7eb; }
    body.dark-mode .de-preview-header { color:#e5e7eb; border-color:#374151; }
    body.dark-mode .de-preview-toggle { background:#111827; }
    body.dark-mode .de-preview-frame-wrap { background:#0f172a; }
    body.dark-mode .note-editor.note-frame { border-color:#374151; }
    body.dark-mode .note-toolbar { background:#111827; }

    /* ── Delivery settings ── */
    .de-radio-row { display:flex; flex-wrap:wrap; gap:10px; margin-top:4px; }
    .de-radio {
        display:flex; align-items:center; gap:6px; font-size:.85rem; font-weight:500; color:#444;
        background:#f9f6f6; border:1px solid #eee; border-radius:8px; padding:8px 14px; cursor:pointer; margin:0;
        transition:border-color .15s, background .15s;
    }
    .de-radio input { accent-color:#a02626; margin:0; }
    .de-radio:has(input:checked) { border-color:#a02626; background:#fdeeee; color:#a02626; }
    .de-chip-list { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; max-height:160px; overflow-y:auto; padding:2px; }
    .de-chip {
        display:flex; align-items:center; gap:6px; font-size:.8rem; background:#f4f4f4; border:1px solid #e7e7e7;
        border-radius:20px; padding:5px 12px; cursor:pointer; margin:0;
    }
    .de-chip input { accent-color:#a02626; margin:0; }
    .de-chip:has(input:checked) { background:#fdeeee; border-color:#e8c5c5; color:#a02626; font-weight:600; }
    .de-auto-box { background:#fbf7f7; border:1px solid #f0e0e0; border-radius:10px; padding:14px 16px; margin-top:10px; }

    body.dark-mode .de-radio { background:#111827; border-color:#374151; color:#d1d5db; }
    body.dark-mode .de-radio:has(input:checked) { border-color:#f87171; background:#3a1f1f; color:#f87171; }
    body.dark-mode .de-chip { background:#111827; border-color:#374151; color:#d1d5db; }
    body.dark-mode .de-chip:has(input:checked) { background:#3a1f1f; border-color:#7a1f1f; color:#f87171; }
    body.dark-mode .de-auto-box { background:#111827; border-color:#374151; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>
<script>
$(function () {

    // ── Summernote editor ─────────────────────────────────────────────────────
    $('#bodyEditor').summernote({
        height: 320,
        toolbar: [
            ['style',  ['bold', 'italic', 'underline', 'clear']],
            ['font',   ['strikethrough']],
            ['para',   ['ul', 'ol', 'paragraph']],
            ['insert', ['link', 'hr']],
            ['view',   ['codeview']],
        ],
        callbacks: {
            onChange: function () { updatePreview(); }
        }
    });
    $('#subjectInput').on('input', updatePreview);

    // ── Visibility / recipient / automation toggles ─────────────────────────
    $('input[name=visibility]').on('change', function () {
        $('#visibleUsersBox').toggleClass('d-none', $(this).val() !== 'selected');
    });
    $('input[name=send_mode]').on('change', function () {
        $('#automationBox').toggleClass('d-none', $(this).val() !== 'automatic');
    });
    $('#recipientGroup').on('change', function () {
        $('#customRecipientsBox').toggleClass('d-none', $(this).val() !== 'custom');
    });

    // ── Import CSV (name, email — either column order, with or without a
    //    header row) — parsed client-side and appended as "Name <email>"
    //    lines into the same textarea used for manually-typed recipients,
    //    so both paths feed the one field the form actually submits.
    document.getElementById('customRecipientsFile').addEventListener('change', function (e) {
        var file = e.target.files[0];
        if (!file) return;
        var status = document.getElementById('customImportStatus');
        var reader = new FileReader();
        reader.onload = function () {
            var lines = String(reader.result).split(/\r?\n/).filter(function (l) { return l.trim() !== ''; });
            var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            var added = 0;
            var out = [];
            lines.forEach(function (line) {
                var cols = line.split(',').map(function (c) { return c.trim().replace(/^"|"$/g, ''); });
                var email = cols.find(function (c) { return emailRe.test(c); });
                if (!email) return; // skip header row / junk lines
                var name = cols.find(function (c) { return c && c !== email; }) || '';
                out.push((name ? name + ' ' : '') + '<' + email + '>');
                added++;
            });
            var $ta = $('#customRecipientsText');
            var existing = $ta.val().trim();
            $ta.val((existing ? existing + '\n' : '') + out.join('\n'));
            status.textContent = added + ' recipient(s) imported.';
            $('#recipientGroup').val('custom').trigger('change');
        };
        reader.readAsText(file);
    });

    $('#insertNameBtn').on('click', function () {
        $('#bodyEditor').summernote('editor.focus');
        $('#bodyEditor').summernote('editor.insertText', '[Name]');
        updatePreview();
    });

    // ── Desktop / mobile preview toggle ─────────────────────────────────────
    $('.de-preview-toggle button').on('click', function () {
        $('.de-preview-toggle button').removeClass('active');
        $(this).addClass('active');
        $('#previewFrame').css('width', $(this).data('width') + 'px');
    });

    // ── Live preview ─────────────────────────────────────────────────────────
    var headerHtml = `
      <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#a02626;">
        <tr>
          <td style="padding:18px 28px; vertical-align:middle; width:76px;">
            <img src="{{ asset('dist/img/Cosecsa_Logo.png') }}" width="56" height="56" style="display:block; border:0;">
          </td>
          <td style="padding:18px 12px 18px 0; vertical-align:middle;">
            <div style="color:#fff; font-family:Arial,sans-serif;">
              <div style="font-size:18px; font-weight:700;">COSECSA</div>
              <div style="font-size:11px; color:#f5c6c6; margin-top:2px;">College of Surgeons of East, Central and Southern Africa</div>
            </div>
          </td>
        </tr>
      </table>
      <div style="height:4px; background:#FEC503;"></div>`;

    var footerHtml = `
      <div style="background:#f9f9f9; border-top:1px solid #e8e8e8; padding:20px 28px; font-family:Arial,sans-serif;">
        <table cellpadding="0" cellspacing="0" border="0"><tr>
          <td style="width:44px; vertical-align:middle; padding-right:10px;">
            <img src="{{ asset('dist/img/Cosecsa_Logo.png') }}" width="34" height="34" style="display:block;">
          </td>
          <td style="vertical-align:middle; font-size:13px; font-weight:700; color:#a02626;">
            COSECSA
          </td>
        </tr></table>
        <hr style="border:none; border-top:1px solid #e0e0e0; margin:10px 0;">
        <p style="font-size:11px; color:#888; margin:0; line-height:1.6;">
          College of Surgeons of East, Central and Southern Africa<br>
          Email: <a href="mailto:{{ config('mail.from.address') }}" style="color:#a02626;">{{ config('mail.from.address') }}</a>
          &nbsp;|&nbsp; Web: <a href="https://www.cosecsa.org" style="color:#a02626;">www.cosecsa.org</a>
        </p>
      </div>`;

    function esc(s) {
        return $('<div>').text(s || '').html();
    }

    // Samples for the Fellow Card & Voting Details draft's own placeholders.
    @include('admin.draft_emails._fellow_card_preview')

    function updatePreview() {
        var subject = ($('#subjectInput').val() || '(no subject)').replace(/\[Name\]/g, 'Dr. Example').replace(/\{\{specialty\}\}/gi, 'FCS General Surgery');
        var body = $('#bodyEditor').summernote('code')
                        // the editor wraps a lone placeholder in a paragraph, which a card does not belong in
                        .replace(/<p[^>]*>\s*(\{\{(?:fellow_card|how_to_vote)\}\})\s*<\/p>/gi, '$1')
                        .replace(/\{\{fellow_card\}\}/g, function () { return sampleBlocks.fellow_card; })
                        .replace(/\{\{how_to_vote\}\}/g, function () { return sampleBlocks.how_to_vote; })
                        .replace(/\{\{year\}\}/g, '2026')
                        .replace(/\{\{login_url\}\}/g, 'https://voting.cosecsamis.org/login')
                        .replace(/\[Name\]/g, '<strong>Dr. Example</strong>')
                        .replace(/\{\{number\}\}/g, '<strong>25</strong>')
                        .replace(/\{\{username_label\}\}/g, 'Fellowship No')
                        .replace(/\{\{username\}\}/g, '0735')
                        .replace(/\{\{password\}\}/g, 'Kx7mP3')
                        .replace(/\{\{specialty\}\}/gi, '<strong>FCS General Surgery</strong>')
                        // the preview shows both passages, each labelled with who gets it
                        .replace(/\{\{#general_surgery\}\}/g, '<small style="color:#a02626;">[Only General Surgery examiners]</small>')
                        .replace(/\{\{#other_specialties\}\}/g, '<small style="color:#a02626;">[Only examiners of other specialties]</small>')
                        .replace(/\{\{#new_login\}\}/g, '<small style="color:#a02626;">[Only people given a new login]</small>')
                        .replace(/\{\{#current_login\}\}/g, '<small style="color:#a02626;">[Only people who already have a login]</small>')
                        .replace(/\{\{\/(general_surgery|other_specialties|new_login|current_login)\}\}/g, '');

        var mailHead = `
          <div style="max-width:580px; margin:0 auto; background:#fff; border:1px solid #e6e6e6;
                      border-bottom:none; border-radius:8px 8px 0 0; font-family:Arial,sans-serif; overflow:hidden;">
            <div style="padding:10px 16px; border-bottom:1px solid #f0f0f0; font-size:12px; color:#888;">
              <strong style="color:#444;">From:</strong> {{ Auth::user()?->name ?? 'Secretariat' }} via COSECSA &lt;{{ config('mail.from.address') }}&gt;
            </div>
            <div style="padding:10px 16px; border-bottom:1px solid #f0f0f0; font-size:12px; color:#888;">
              <strong style="color:#444;">Reply-To:</strong> {{ Auth::user()?->email ?? config('mail.from.address') }}
            </div>
            <div style="padding:10px 16px; border-bottom:1px solid #f0f0f0; font-size:12px; color:#888;">
              <strong style="color:#444;">To:</strong> Dr. Example &lt;dr.example@email.com&gt;
            </div>
            <div style="padding:12px 16px;">
              <div style="font-size:10px; color:#999; text-transform:uppercase; letter-spacing:.04em;">Subject</div>
              <div style="font-size:14px; font-weight:600; color:#2d2d2d;">${esc(subject)}</div>
            </div>
          </div>`;

        var full = `<!DOCTYPE html><html><head><meta charset="UTF-8">
          <style>
            body { margin:0; background:#f4f4f4; font-family:Arial,sans-serif; }
            .container { max-width:580px; margin:0 auto 16px; background:#fff; border-radius:0 0 8px 8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.1); }
            .body { padding:28px 28px 20px; color:#2d2d2d; font-size:14px; line-height:1.7; }
            .body p { margin:0 0 12px; }
          </style></head><body>
          ${mailHead}
          <div class="container">
            ${headerHtml}
            <div class="body">${body}</div>
            ${footerHtml}
          </div></body></html>`;

        document.getElementById('previewFrame').srcdoc = full;
    }

    updatePreview(); // Initial render

    // ── Review & Send ────────────────────────────────────────────────────────
    @if($draftEmail)
    (function () {
        var url = @json(url('admin/draft-emails/'.$draftEmail->id.'/review'));
        var timer = null, last = null, pw = null, selSending = false, status = '', onlyMarked = false; // status: '' all, '0' pending, '1' sent // pw: email -> {username, password} while passwords are shown

        function num(n) { return Number(n || 0).toLocaleString(); }
        function card(value, label, tone) {
            return '<div class="col-6 col-md-3 mb-2"><div class="border rounded py-2" style="background:#fafafa;">'
                 + '<div style="font-size:1.6rem; font-weight:700; line-height:1.1; color:' + (tone || '#222') + ';">' + value + '</div>'
                 + '<div class="small text-muted">' + label + '</div></div></div>';
        }

        function render(d) {
            last = d;
            var cards = card(num(d.will_send), 'will receive it', '#a02626')
                      + card(num(d.total), 'in the ' + esc(d.group_label) + ' group');
            if (d.credentials) {
                cards += card(num(d.sent_last_24h), 'already sent (last 24 h)', d.sent_last_24h ? '#198754' : '#222');
                cards += card('~' + d.estimated_minutes + ' min', 'to send');
            } else {
                cards += card(num(d.sent_last_24h), 'sent in the last 24 h');
            }
            $('#rvCards').html(cards);

            $('#rvCredWarn').toggleClass('d-none', !d.credentials);
            $('.rv-cred').toggleClass('d-none', !d.credentials);
            $('.rv-pw, #rvPwBox').toggleClass('d-none', !d.can_see_passwords);
            if (d.can_see_passwords) {
                var todo = d.will_send;
                $('#rvPwState').html(d.prepared >= todo && todo > 0
                    ? '<span class="rv-pill rv-pill-ok"><i class="fas fa-check"></i>' + num(d.prepared) + ' of ' + num(todo) + ' prepared</span><span class="rv-pwbox-sub">Ready to send</span>'
                    : (d.prepared > 0
                        ? '<span class="rv-pill rv-pill-warn">' + num(d.prepared) + ' of ' + num(todo) + ' prepared</span><span class="rv-pwbox-sub">The rest get a new one when sent</span>'
                        : '<span class="rv-pill rv-pill-none">None prepared yet</span><span class="rv-pwbox-sub">Each gets a new one when sent</span>'));
                $('#rvPrepare, #rvRegen').prop('disabled', !!d.running);
                $('#rvPrepare').toggleClass('d-none', d.prepared >= todo && todo > 0).find('span').text(d.prepared > 0 ? 'Prepare the rest' : 'Prepare passwords');
                $('#rvRegen').toggleClass('d-none', !(d.prepared > 0));
                $('#rvPwToggle').toggleClass('d-none', !(d.prepared > 0 || d.sent_last_24h > 0));
            }

            var left = [];
            if (d.username_types) {
                left.push('<strong>Usernames:</strong> ' + Object.keys(d.username_types).map(function (k) {
                    return num(d.username_types[k]) + ' &times; ' + esc(k);
                }).join(' &middot; '));
            }
            if (d.left_out) {
                left.push('<strong>Not included:</strong> ' + num(d.left_out.not_available) + ' answered Not Available for '
                    + esc(d.left_out.year || '') + ' &middot; ' + num(d.left_out.not_confirmed) + ' active examiners with no availability given'
                    + ' &middot; ' + num(d.left_out.not_active) + ' inactive/deceased'
                    + (d.left_out.confirmed_no_email ? ' &middot; ' + num(d.left_out.confirmed_no_email) + ' available but without an email' : ''));
            }
            $('#rvLeftOut').html(left.join('<br>'));

            if (d.running) {
                $('#rvRunning').removeClass('d-none').html(d.queued && !d.sent_last_24h
                    ? '<i class="fas fa-hourglass-half mr-1"></i><strong>Queued</strong> (since ' + esc(d.running_since || '') + '): sending starts within a minute. This page refreshes itself.'
                    : '<i class="fas fa-spinner fa-spin mr-1"></i><strong>Sending in progress</strong> (started ' + esc(d.running_since || '') + '): '
                    + num(d.sent_last_24h) + ' of ' + num(d.total) + ' sent. This page refreshes itself.');
            } else {
                $('#rvRunning').addClass('d-none');
            }

            // examiners drafts: a Specialty column and a filter, to send one specialty at a time
            var specs = {};
            d.recipients.forEach(function (r) { if (r.specialty !== undefined) specsOf(r.specialty).forEach(function (n) { specs[n] = (specs[n] || 0) + 1; }); });
            var names = Object.keys(specs).sort(), chosen = $('#rvSpec').val() || '';
            $('.rv-spec, #rvSpec').toggleClass('d-none', !names.length);
            $('#rvSpec').html('<option value="">All specialties</option>' + names.map(function (n) { return '<option value="' + esc(n) + '">' + esc(n) + ' (' + specs[n] + ')</option>'; }).join('')).val(specs[chosen] ? chosen : '');

            var rows = d.recipients.map(function (r, i) {
                // who it has gone to, and when (any time, not only the last day)
                var status = r.sent_at
                    ? '<span class="badge badge-success">Sent</span> <span class="text-muted small">' + esc(r.sent_at.slice(0, 16)) + '</span>'
                    : '<span class="badge badge-light border">Not sent yet</span>';
                var locked = d.running || (d.credentials && r.sent);   // a credential email is never sent twice within a day
                var pick = '<td><input type="checkbox" class="rv-pick" data-email="' + esc(r.email) + '" data-name="' + esc(r.name) + '" data-sent="' + (r.sent_at ? 1 : 0) + '" data-ready="' + (r.password_ready ? 1 : 0) + '"'
                         + (locked ? ' disabled title="' + (d.running ? 'A send is running' : 'Already sent in the last 24 hours') + '"' : '') + '></td>';
                var user = d.credentials
                    ? '<td><code>' + esc(r.username) + '</code></td>' : '';
                var pass = '';
                if (d.can_see_passwords) {
                    var shown = pw && pw[r.email] && pw[r.email].password;
                    pass = '<td>' + (!r.has_password ? '<span class="text-muted small">' + (r.sent ? 'not kept' : 'not prepared') + '</span>'
                        : (shown ? '<code class="rv-pwval">' + esc(shown) + '</code>' : '<span class="rv-pwdots">&bull;&bull;&bull;&bull;&bull;&bull;</span>')) + '</td>';
                }
                var spec = names.length ? '<td>' + esc(r.specialty) + '</td>' : '';
                return '<tr data-s="' + esc((r.name + ' ' + r.email + ' ' + (r.country || '') + ' ' + (r.username || '')).toLowerCase()) + '" data-spec="|' + esc(specsOf(r.specialty).join('|')) + '|" data-done="' + (r.sent_at ? 1 : 0) + '" data-marked="' + (r.marked ? 1 : 0) + '">'
                     + pick + '<td class="text-muted">' + (i + 1) + '</td><td>' + esc(r.name) + (r.marked ? ' <span class="badge badge-warning">Marked</span>' : '') + (r.new_login ? ' <span class="badge badge-info">New login</span>' : '') + '</td><td>' + esc(r.email) + '</td><td>' + esc(r.country || '') + '</td>' + spec
                     + user + pass + '<td class="rv-st">' + status + '</td>'
                     + '</tr>';
            });
            // the button appears only for an email that has a marked list
            var marked = d.recipients.some(function (r) { return r.marked !== undefined; });
            if (!marked) { onlyMarked = false; }
            $('#rvMarked').toggleClass('d-none', !marked).attr('aria-pressed', onlyMarked ? 'true' : 'false');
            $('#rvTable tbody').html(rows.join(''));
            $('#rvPickAll').prop('checked', false);
            filter();
            updatePicked();

            // everyone has had it: the button says so (people can still be re-sent one by one by ticking them)
            var everyone = d.total > 0 && (d.credentials ? d.will_send === 0 : d.sent_total >= d.total);
            var canSend = !d.running && !everyone && d.will_send > 0;
            $('#rvSendBtn').prop('disabled', !canSend).find('span').text(
                d.running ? 'Sending\u2026' : (everyone ? 'Sent to everyone' : (d.will_send > 0 ? 'Send to ' + num(d.will_send) + ' ' + (d.will_send === 1 ? 'person' : 'people') : 'Nothing to send'))
            );

            $('#rvLoading').addClass('d-none');
            $('#rvError').addClass('d-none');
            $('#rvContent').removeClass('d-none');

            clearTimeout(timer);
            if (d.running && $('#reviewModal').hasClass('show')) { timer = setTimeout(load, 5000); }
        }

        // someone on two exam lists comes as "A and B": they are counted and found under both
        function specsOf(text) { return text ? String(text).split(' and ') : []; }

        function updatePicked() {
            var n = $('#rvTable .rv-pick:checked').length;
            $('#rvSendSelected').prop('disabled', !n || selSending || !!(last && last.running))
                .find('span').text(selSending ? 'Sending\u2026' : (n ? 'Send to ' + n + ' selected' : 'Send to selected'));
            $('#rvSelHint').text(last && last.running ? 'A send is running: ticking is off until it finishes.' : (!n && !selSending ? 'Tick people in the list to send to them only.' : ''));
        }
        $('#rvTable').on('change', '.rv-pick', updatePicked);
        $('#rvPickAll').on('change', function () {
            var on = this.checked;
            $('#rvTable tbody tr:visible .rv-pick:not(:disabled)').prop('checked', on);
            updatePicked();
        });

        // Send to the ticked people, one after another (each is about two seconds); each row says Sending, then Sent or Failed as it goes.
        // The question is asked on the page itself (not with a browser pop-up, which some browsers and embedded panes block).
        function picked() {
            return $('#rvTable .rv-pick:checked').map(function () { return { email: $(this).data('email'), name: $(this).data('name'), again: String($(this).data('sent')) === '1', ready: String($(this).data('ready')) === '1', $row: $(this).closest('tr') }; }).get();
        }
        $('#rvSendSelected').on('click', function () {
            var list = picked();
            if (!list.length || selSending) { return; }
            var again = list.filter(function (p) { return p.again; }).length;
            var lines = ['Send this email to the ' + list.length + ' selected ' + (list.length === 1 ? 'person' : 'people') + ' now?'];
            if (last && last.credentials) {
                var fresh = list.filter(function (p) { return !p.ready; }).length;
                lines.push(fresh === 0
                    ? (list.length === 1 ? 'They are sent the password already set for them; it is not changed.' : 'Each is sent the password already set for them; none is changed.')
                    : (fresh === list.length
                        ? 'No password is set for ' + (list.length === 1 ? 'them' : 'them yet') + ': a new one is made, set and emailed.'
                        : (list.length - fresh) + ' are sent the password already set for them; ' + fresh + ' have none yet, so a new one is made for them.'));
            }
            if (again) { lines.push(again + ' of them already received it and will get it again.'); }
            $('#rvSelResult').empty();
            $('#rvSelConfirm').html('<div class="alert alert-warning py-2 mb-0"><div class="mb-2">' + lines.map(esc).join('<br>') + '</div>'
                + '<button type="button" class="btn btn-danger btn-sm mr-1" id="rvSelGo"><i class="fas fa-paper-plane mr-1"></i>Yes, send</button>'
                + '<button type="button" class="btn btn-light border btn-sm" id="rvSelCancel">Cancel</button></div>');
            $('#rvSelConfirm')[0].scrollIntoView({ block: 'nearest' });
        });
        $('#rvSelConfirm').on('click', '#rvSelCancel', function () { $('#rvSelConfirm').empty(); });
        $('#rvSelConfirm').on('click', '#rvSelGo', function () {
            var list = picked();
            $('#rvSelConfirm').empty();
            if (list.length && !selSending) { sendPicked(list); }
        });

        function sendPicked(list) {
            selSending = true; updatePicked();
            $('#rvSendForm button, #rvRefresh').prop('disabled', true);
            $('#rvSelResult').empty();
            var ok = 0, failed = [];
            (function next(i) {
                if (i >= list.length) { finish(); return; }
                var p = list[i], $st = p.$row.find('.rv-st');
                $st.html('<span class="badge badge-info"><i class="fas fa-spinner fa-spin mr-1"></i>Sending</span>');
                $.ajax({ method: 'POST', url: @json(url('admin/draft-emails/'.$draftEmail->id.'/send-to')), dataType: 'json',
                         headers: { 'X-CSRF-TOKEN': @json(csrf_token()) }, data: { email: p.email } })
                .done(function (res) {
                    ok++;
                    $st.html('<span class="badge badge-success">Sent</span> <span class="text-muted small">' + esc((res.sent_at || '').slice(0, 16)) + '</span>');
                    // counted as sent from now; the row stays in view until the list reloads at the end
                    p.$row.attr('data-done', '1');
                    p.$row.find('.rv-pick').prop({ checked: false, disabled: !!(last && last.credentials) });
                })
                .fail(function (xhr) {
                    var why = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not send.';
                    failed.push(p.name + ': ' + why);
                    $st.html('<span class="badge badge-danger" title="' + esc(why) + '">Failed</span>');
                })
                .always(function () { next(i + 1); });
            })(0);

            function finish() {
                selSending = false;
                $('#rvSelResult').html('<div class="alert alert-' + (failed.length ? (ok ? 'warning' : 'danger') : 'success') + ' py-2 mb-0 small">'
                    + '<strong>' + ok + ' of ' + list.length + ' sent.</strong>'
                    + (failed.length ? '<ul class="mb-0 pl-3 mt-1">' + failed.map(function (f) { return '<li>' + esc(f) + '</li>'; }).join('') + '</ul>' : '') + '</div>');
                $('#rvRefresh').prop('disabled', false);
                // the list refreshes from the server (the real record of who has it), keeping the passwords shown if they were
                if (pw) { $.getJSON(@json(url('admin/draft-emails/'.$draftEmail->id.'/credentials'))).done(function (c) { pw = c.logins || {}; }).always(load); } else { load(); }
            }
        }

        function filter() {
            var q = ($('#rvSearch').val() || '').trim().toLowerCase(), spec = $('#rvSpec').val() || '', shown = 0, total = 0;
            var listed = 0;
            var counts = { '': 0, '0': 0, '1': 0 };   // within the search and specialty, whatever status is chosen
            $('#rvTable tbody tr').each(function () {
                total++;
                var match = (!q || $(this).data('s').toString().indexOf(q) !== -1)
                         && (!spec || String($(this).attr('data-spec')).indexOf('|' + spec + '|') !== -1);
                var isMarked = String($(this).attr('data-marked')) === '1';
                if (match && isMarked) { listed++; }
                match = match && (!onlyMarked || isMarked);
                var done = String($(this).attr('data-done'));
                if (match) { counts['']++; counts[done]++; }
                var ok = match && (status === '' || done === status);
                $(this).toggle(ok);
                if (ok) shown++;
            });
            $('#rvStatus .rv-btn').each(function () { $(this).find('.rv-n').text('(' + num(counts[String($(this).attr('data-status'))]) + ')'); });
            $('#rvMarked .rv-n').text('(' + num(listed) + ')');
            $('#rvShown').text(!(q || spec || status !== '' || onlyMarked) ? (total + ' recipients')
                : (shown ? 'Showing ' + shown + ' of ' + total + '. To send only to these, tick them and use "Send to selected".' : 'No one matches. ' + total + ' recipients in all.'));
        }

        function load(done) {
            $.getJSON(url).done(function (d) {
                try { render(d); $('#rvUpdated').text('Updated ' + new Date().toLocaleTimeString()); }
                catch (e) {   // say so on the page instead of leaving it looking unchanged
                    $('#rvLoading').addClass('d-none');
                    $('#rvError').removeClass('d-none').text('The list could not be shown: ' + e.message);
                }
            }).always(function () { if (typeof done === 'function') { done(); } }).fail(function (xhr) {
                $('#rvLoading').addClass('d-none');
                $('#rvContent').addClass('d-none');
                $('#rvError').removeClass('d-none').text((xhr.responseJSON && xhr.responseJSON.message) || 'Could not load the recipients. Please try again.');
            });
        }

        $('#reviewBtn').on('click', function () {
            $('#rvLoading').removeClass('d-none');
            $('#rvContent, #rvError').addClass('d-none');
            $('#reviewModal').modal('show');
            load();
        });
        // Show/Hide passwords: they are fetched only when shown and dropped from the page when hidden.
        function setPwButton(on) {
            $('#rvPwToggle').attr('aria-pressed', on ? 'true' : 'false').find('span').text(on ? 'Hide passwords' : 'Show passwords')
                .end().find('i').attr('class', on ? 'fas fa-eye-slash' : 'fas fa-eye');
        }
        $('#rvPwToggle').on('click', function () {
            if (pw) { pw = null; setPwButton(false); if (last) render(last); return; }
            var btn = $(this).prop('disabled', true);
            $.getJSON(@json(url('admin/draft-emails/'.$draftEmail->id.'/credentials'))).done(function (res) {
                pw = res.logins || {};
                setPwButton(true);
                if (last) render(last);
            }).fail(function (xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Could not load the passwords.');
            }).always(function () { btn.prop('disabled', false); });
        });
        $('#reviewModal').on('hidden.bs.modal', function () { pw = null; setPwButton(false); });

        // Prepare: make and store a password for everyone (nothing is emailed), then show the list.
        function prepare(regenerate) {
            var btns = $('#rvPrepare, #rvRegen').prop('disabled', true);
            $.ajax({ method: 'POST', url: @json(url('admin/draft-emails/'.$draftEmail->id.'/prepare-logins')), dataType: 'json',
                     headers: { 'X-CSRF-TOKEN': @json(csrf_token()) }, data: { regenerate: regenerate ? 1 : 0 } })
            .done(function (res) {
                $.getJSON(@json(url('admin/draft-emails/'.$draftEmail->id.'/credentials'))).done(function (c) {
                    pw = c.logins || {}; setPwButton(true); load();
                }).fail(function () { load(); });
            }).fail(function (xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Could not prepare the passwords.');
            }).always(function () { btns.prop('disabled', false); });
        }
        $('#rvPrepare').on('click', function () { prepare(false); });
        $('#rvRegen').on('click', function () {
            if (confirm('Replace every prepared password that has not been sent with a new one?\n\nUse this only if the list you looked at should not be used.')) { prepare(true); }
        });
        $('#rvRefresh').on('click', function () {
            var $b = $(this).prop('disabled', true);
            $b.find('i').addClass('fa-spin');
            $('#rvUpdated').text('Refreshing\u2026');
            load(function () { $b.prop('disabled', false).find('i').removeClass('fa-spin'); });
        });
        $('#rvSearch').on('input', filter);
        $('#rvMarked').on('click', function () {
            onlyMarked = !onlyMarked; $(this).attr('aria-pressed', onlyMarked ? 'true' : 'false');
            $('#rvTable .rv-pick, #rvPickAll').prop('checked', false); filter(); updatePicked();
        });
        // choosing a status clears the ticks too
        $('#rvStatus').on('click', '.rv-btn', function () {
            status = String($(this).attr('data-status'));
            $('#rvStatus .rv-btn').attr('aria-pressed', 'false'); $(this).attr('aria-pressed', 'true');
            $('#rvTable .rv-pick, #rvPickAll').prop('checked', false); filter(); updatePicked();
        });
        // changing the specialty clears the ticks, so nobody hidden is sent to by mistake
        $('#rvSpec').on('change', function () { $('#rvTable .rv-pick, #rvPickAll').prop('checked', false); filter(); updatePicked(); });
        $('#reviewModal').on('hidden.bs.modal', function () { clearTimeout(timer); });

        $('#rvSendForm').on('submit', function () {
            if (!last) { return false; }
            var msg = last.credentials
                ? 'Send to ' + num(last.will_send) + ' people now?\n\n' + (last.ready_count >= last.will_send
                    ? 'Each is sent the password already set for them; none is changed.'
                    : num(last.ready_count) + ' are sent the password already set for them; ' + num(last.will_send - last.ready_count) + ' have none yet, so a new one is made for them (it replaces their current one and cannot be undone in bulk).')
                : 'Send this draft to ' + num(last.will_send) + ' people now?' + (last.sent_total ? '\n\n' + num(last.sent_total) + ' of them already received it and will get it again. To send only to some people, tick them in the list and use "Send to selected".' : '');
            return confirm(msg);
        });
    })();
    @endif

});
</script>
@endpush
