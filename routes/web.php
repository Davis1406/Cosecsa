<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssociateNoteController;
use App\Http\Controllers\AssociatePreviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\DraftEmailsController;
use App\Http\Controllers\ProgrammesController;
use App\Http\Controllers\HospitalProgrammesController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TraineeController;
use App\Http\Controllers\CandidatesController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\ProgrammeDirectorController;
use App\Http\Controllers\CountryRepsController;
use App\Http\Controllers\FellowsController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\MembersController;
use App\Http\Controllers\ExamsController;
use App\Http\Controllers\FellowLabelController;
use App\Http\Controllers\CapsuleSyncController;
use App\Http\Controllers\SalesforceSyncController;
use App\Http\Controllers\ElectionApplicationsController;
use App\Http\Controllers\FeesController;
use App\Http\Controllers\CountryController;


// Route::get('/', [AuthController::class,'login'])->name('login');
// Picture guide to reviewing applications: public so the link works from an e-mail without logging in
Route::view('guide/application-review', 'review.guide')->name('guide.application-review');
// Route::post('login', [AuthController::class,'AuthLogin']);
// Route::get('logout', [AuthController::class,'logout']);

Route::get('/', [AuthController::class,'login'])->name('login');
Route::post('login', [AuthController::class,'AuthLogin']);
Route::get('logout', [AuthController::class,'logout']);
Route::get('forget-password', [AuthController::class,'forgetpassword']);
// The CEO's private report link (emailed by "Share with CEO"): the long random
// token in the URL is the credential — no login. See CeoReportLinkController.
Route::prefix('ceo-report/{token}')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\CeoReportLinkController::class, 'show'])->name('ceo-report.show');
    Route::post('/tasks/add', [\App\Http\Controllers\CeoReportLinkController::class, 'addTask'])->name('ceo-report.tasks.add');
    Route::post('/tasks/{taskId}/update', [\App\Http\Controllers\CeoReportLinkController::class, 'updateTask'])->name('ceo-report.tasks.update');
    Route::post('/tasks/{taskId}/delete', [\App\Http\Controllers\CeoReportLinkController::class, 'deleteTask'])->name('ceo-report.tasks.delete');
    Route::post('/submit', [\App\Http\Controllers\CeoReportLinkController::class, 'submit'])->name('ceo-report.submit');
});

// The QR code on a Fellow's certificate opens this: a public page that confirms the person is a COSECSA Fellow.
// No login; the long random token is the key. See FellowVerifyController.
Route::get('verify/{token}', [\App\Http\Controllers\FellowVerifyController::class, 'show'])->middleware('throttle:60,1')->name('fellow.verify');

Route::post('forget-password', [AuthController::class,'PostForgetPassword'])->middleware('throttle:5,1');
Route::get('reset/{token}', [AuthController::class,'ResetPassword']);
Route::post('reset/{token}', [AuthController::class,'PostReset'])->middleware('throttle:10,1');

// ADD THESE NEW ROUTES:
// Route::get('select-role', [AuthController::class, 'showRoleSelection'])->middleware('auth')->name('select.role');
// Route::post('select-role', [AuthController::class, 'selectRole'])->middleware('auth');
Route::post('switch-role', [AuthController::class, 'switchRole'])->middleware('auth')->name('switch.role');

Route::get('select-role', [AuthController::class, 'showRoleSelection'])->name('select.role');
Route::post('select-role', [AuthController::class, 'selectRole']);
Route::get('change-role', [AuthController::class, 'changeRole'])->name('change.role');

// Runs while logged in AS the impersonated (non-admin) user, so this can't
// sit behind the 'admin' middleware — stop() itself checks the
// impersonator_id session key set by ImpersonationController::start().
Route::middleware('auth')->get('impersonate/stop', [\App\Http\Controllers\ImpersonationController::class, 'stop'])->name('impersonate.stop');

// Internal messaging — available to every logged-in user regardless of role
// (staff, fellows, trainees, examiners, ...), not just admin-type accounts.
Route::middleware('auth')->group(function () {
    Route::get('messages', [\App\Http\Controllers\MessagingController::class, 'index'])->name('messages.index');
    Route::get('messages/search-users', [\App\Http\Controllers\MessagingController::class, 'searchUsers'])->name('messages.search-users');
    Route::post('messages/start', [\App\Http\Controllers\MessagingController::class, 'startDirect'])->name('messages.start');

    Route::get('messages/groups', [\App\Http\Controllers\MessagingController::class, 'groupsIndex'])->name('messages.groups.index');
    Route::get('messages/groups/create', [\App\Http\Controllers\MessagingController::class, 'groupCreate'])->name('messages.groups.create');
    Route::post('messages/groups/create', [\App\Http\Controllers\MessagingController::class, 'groupStore'])->name('messages.groups.store');
    Route::get('messages/groups/{id}/edit', [\App\Http\Controllers\MessagingController::class, 'groupEdit'])->name('messages.groups.edit');
    Route::post('messages/groups/{id}/edit', [\App\Http\Controllers\MessagingController::class, 'groupUpdate'])->name('messages.groups.update');
    Route::post('messages/groups/{id}/delete', [\App\Http\Controllers\MessagingController::class, 'groupDelete'])->name('messages.groups.delete');

    Route::get('messages/tasks', [\App\Http\Controllers\TaskController::class, 'index'])->name('messages.tasks.index');
    Route::get('messages/tasks/poll', [\App\Http\Controllers\TaskController::class, 'poll'])->name('messages.tasks.poll');
    Route::post('messages/tasks/{id}/status', [\App\Http\Controllers\TaskController::class, 'updateStatus'])->name('messages.tasks.status');
    Route::get('messages/tasks/{id}/open', [\App\Http\Controllers\TaskController::class, 'open'])->name('messages.tasks.open');

    Route::get('messages/poll-summary', [\App\Http\Controllers\MessagingController::class, 'pollSummary'])->name('messages.poll-summary');

    Route::get('messages/{id}', [\App\Http\Controllers\MessagingController::class, 'show'])->name('messages.show');
    Route::get('messages/{id}/poll', [\App\Http\Controllers\MessagingController::class, 'pollThread'])->name('messages.poll-thread');
    Route::post('messages/{id}/send', [\App\Http\Controllers\MessagingController::class, 'send'])->name('messages.send');
    Route::post('messages/{id}/delete-conversation', [\App\Http\Controllers\MessagingController::class, 'deleteConversation'])->name('messages.conversation.delete');
    Route::post('messages/{conversationId}/messages/{messageId}/edit', [\App\Http\Controllers\MessagingController::class, 'editMessage'])->name('messages.message.edit');
    Route::post('messages/{conversationId}/messages/{messageId}/delete', [\App\Http\Controllers\MessagingController::class, 'deleteMessage'])->name('messages.message.delete');
    Route::post('messages/{conversationId}/tasks', [\App\Http\Controllers\TaskController::class, 'store'])->name('messages.tasks.store');
});

// Progressive (Secretariat) Reports — available to every staff account with
// a section on the report; fine-grained authorization happens inside the
// controller (own section vs Administrative Officer / Super Admin).
Route::middleware('auth')->prefix('progressive-reports')->group(function () {
    $prc = \App\Http\Controllers\ProgressiveReportController::class;

    Route::get('/', [$prc, 'index'])->name('progressive-reports.index');
    Route::get('/my', [$prc, 'myReport'])->name('progressive-reports.my');
    Route::post('/open', [$prc, 'openPeriod'])->name('progressive-reports.open');

    Route::get('/templates', [$prc, 'templatesIndex'])->name('progressive-reports.templates.index');
    Route::post('/templates/add-blank', [$prc, 'templateAddBlank'])->name('progressive-reports.templates.add-blank');
    Route::post('/templates/{id}/update', [$prc, 'templateUpdate'])->name('progressive-reports.templates.update');
    Route::post('/templates/{id}/delete', [$prc, 'templateDelete'])->name('progressive-reports.templates.delete');

    Route::get('/settings', [$prc, 'settingsEdit'])->name('progressive-reports.settings.edit');
    Route::post('/settings', [$prc, 'settingsUpdate'])->name('progressive-reports.settings.update');

    Route::post('/access-requests/{id}/approve', [$prc, 'approveAccessRequest'])->name('progressive-reports.access.approve');
    Route::post('/access-requests/{id}/deny', [$prc, 'denyAccessRequest'])->name('progressive-reports.access.deny');

    Route::get('/{periodId}', [$prc, 'show'])->name('progressive-reports.show');
    Route::get('/{periodId}/download', [$prc, 'downloadPdf'])->name('progressive-reports.download');
    Route::get('/{periodId}/download-docx', [$prc, 'downloadDocx'])->name('progressive-reports.download-docx');
    Route::post('/{periodId}/consolidate', [$prc, 'consolidate'])->name('progressive-reports.consolidate');
    Route::post('/{periodId}/unconsolidate', [$prc, 'unconsolidate'])->name('progressive-reports.unconsolidate');
    Route::post('/{periodId}/delete', [$prc, 'deletePeriod'])->name('progressive-reports.delete');
    Route::post('/{periodId}/share-ceo', [$prc, 'shareWithCeo'])->name('progressive-reports.share-ceo');
    Route::get('/{periodId}/preview-email', [$prc, 'previewEmail'])->name('progressive-reports.preview-email');
    Route::get('/{periodId}/preview-docx', [$prc, 'previewDocx'])->name('progressive-reports.preview-docx');

    Route::post('/{periodId}/tasks/{taskId}/update', [$prc, 'updateTask'])->name('progressive-reports.tasks.update');
    Route::post('/{periodId}/tasks/{taskId}/delete', [$prc, 'deleteTaskRow'])->name('progressive-reports.tasks.delete');
    Route::post('/{periodId}/participants/{participantId}/tasks/add', [$prc, 'addTaskRow'])->name('progressive-reports.tasks.add');
    Route::post('/{periodId}/participants/{participantId}/submit', [$prc, 'submitSection'])->name('progressive-reports.submit');
    Route::post('/{periodId}/participants/{participantId}/copy-forward', [$prc, 'copyForward'])->name('progressive-reports.copy-forward');
    Route::post('/{periodId}/participants/{participantId}/request-access', [$prc, 'requestAccess'])->name('progressive-reports.request-access');
});


// Public examiner availability form (no login required — shareable link)
Route::get('examiner-availability', [ExamsController::class, 'availabilityForm'])->name('examiner.availability.form');
Route::post('examiner-availability', [ExamsController::class, 'availabilitySubmit'])->name('examiner.availability.submit');

// Email open tracking pixel (public, no auth — called by email clients loading the image)
Route::get('track/open/{token}', [ExamsController::class, 'trackEmailOpen'])->name('email.track.open');

// Admin Routes
Route::group(['middleware' => ['admin', 'permission']], function(){

    // Find A Surgeon (FindASurgeon mobile app: patients, directory stats, hospital review, Fellow changes)
    Route::prefix('admin/find-a-surgeon')->name('admin.findasurgeon.')->group(function () {
        $c = \App\Http\Controllers\FindASurgeonController::class;
        Route::get('/',                         [$c, 'overview'])->name('overview');
        Route::get('/patients',                 [$c, 'patients'])->name('patients');
        Route::get('/fellows',                  [$c, 'fellows'])->name('fellows');
        Route::get('/patients/{id}',            [$c, 'patient'])->whereNumber('id')->name('patient');
        Route::get('/hospitals',                [$c, 'hospitals'])->name('hospitals');
        Route::post('/hospitals/link',          [$c, 'hospitalLink'])->name('hospitals.link');
        Route::post('/hospitals/add',           [$c, 'hospitalAdd'])->name('hospitals.add');
        Route::post('/hospitals/dismiss',       [$c, 'hospitalDismiss'])->name('hospitals.dismiss');
        Route::post('/hospitals/restore',       [$c, 'hospitalRestore'])->name('hospitals.restore');
        Route::get('/changes',                  [$c, 'changes'])->name('changes');
    });

    Route::get('admin/roles/list', [\App\Http\Controllers\RoleController::class, 'list']);
    Route::get('admin/roles/add',  [\App\Http\Controllers\RoleController::class, 'add']);
    Route::post('admin/roles/add', [\App\Http\Controllers\RoleController::class, 'insert']);
    Route::get('admin/roles/edit/{id}',  [\App\Http\Controllers\RoleController::class, 'edit']);
    Route::post('admin/roles/edit/{id}', [\App\Http\Controllers\RoleController::class, 'update']);
    Route::get('admin/roles/delete/{id}', [\App\Http\Controllers\RoleController::class, 'delete']);

    Route::get('admin/logs', [\App\Http\Controllers\SystemLogsController::class, 'index'])->name('admin.logs.index');
    Route::get('admin/logs/emails/{id}', [\App\Http\Controllers\SystemLogsController::class, 'showEmail'])->name('admin.logs.show-email');

    Route::get('admin/reports', [\App\Http\Controllers\ReportBuilderController::class, 'index'])->name('admin.reports.index');
    Route::get('admin/reports/fields/{type}', [\App\Http\Controllers\ReportBuilderController::class, 'fields'])->name('admin.reports.fields');
    Route::post('admin/reports/generate', [\App\Http\Controllers\ReportBuilderController::class, 'generate'])->name('admin.reports.generate');
    Route::get('admin/reports/export', [\App\Http\Controllers\ReportBuilderController::class, 'export'])->name('admin.reports.export');

    Route::get('admin/impersonate/{id}', [\App\Http\Controllers\ImpersonationController::class, 'start'])->name('admin.impersonate.start');

    Route::get('admin/transcripts', [\App\Http\Controllers\TranscriptController::class, 'search'])->name('admin.transcripts.search');
    Route::get('admin/transcripts/search-live', [\App\Http\Controllers\TranscriptController::class, 'searchLive'])->name('admin.transcripts.search-live');
    Route::get('admin/transcripts/edit/{userId}', [\App\Http\Controllers\TranscriptController::class, 'edit'])->name('admin.transcripts.edit');
    Route::post('admin/transcripts/edit/{userId}', [\App\Http\Controllers\TranscriptController::class, 'save'])->name('admin.transcripts.save');
    Route::post('admin/transcripts/preview/{userId}', [\App\Http\Controllers\TranscriptController::class, 'preview'])->name('admin.transcripts.preview');
    Route::get('admin/transcripts/copy/{userId}', [\App\Http\Controllers\TranscriptController::class, 'sentCopy'])->name('admin.transcripts.copy');
    Route::get('admin/transcripts/profile/{userId}', [\App\Http\Controllers\TranscriptController::class, 'profile'])->name('admin.transcripts.profile');
    Route::post('admin/transcripts/delete/{userId}', [\App\Http\Controllers\TranscriptController::class, 'destroy'])->name('admin.transcripts.delete');
    Route::post('admin/transcripts/delete/{userId}/share/{dispatchId}', [\App\Http\Controllers\TranscriptController::class, 'destroyShare'])->name('admin.transcripts.delete-share');
    Route::get('admin/transcripts/pdf/{userId}', [\App\Http\Controllers\TranscriptController::class, 'pdf'])->name('admin.transcripts.pdf');
    // certify a transcript: the stamp and date placed on it, downloaded and shared with the Country Co-ordinators
    // documents (certificates) uploaded to be certified the same way
    Route::get('admin/transcripts/documents', [\App\Http\Controllers\CertifyDocumentController::class, 'index'])->name('admin.transcripts.documents');
    Route::post('admin/transcripts/documents', [\App\Http\Controllers\CertifyDocumentController::class, 'store'])->name('admin.transcripts.documents.store');
    Route::get('admin/transcripts/documents/{id}', [\App\Http\Controllers\CertifyDocumentController::class, 'page'])->whereNumber('id')->name('admin.transcripts.documents.page');
    Route::get('admin/transcripts/documents/{id}/pdf', [\App\Http\Controllers\CertifyDocumentController::class, 'pdf'])->whereNumber('id')->name('admin.transcripts.documents.pdf');
    Route::get('admin/transcripts/documents/{id}/list', [\App\Http\Controllers\CertifyDocumentController::class, 'list'])->whereNumber('id')->name('admin.transcripts.documents.list');
    Route::post('admin/transcripts/documents/{id}/certify', [\App\Http\Controllers\CertifyDocumentController::class, 'certify'])->whereNumber('id')->name('admin.transcripts.documents.certify');
    Route::get('admin/transcripts/certify/recipients', [\App\Http\Controllers\TranscriptCertifyController::class, 'recipients'])->name('admin.transcripts.certify.recipients');
    Route::get('admin/transcripts/certify/{userId}', [\App\Http\Controllers\TranscriptCertifyController::class, 'page'])->whereNumber('userId')->name('admin.transcripts.certify');
    Route::get('admin/transcripts/certify/{userId}/stamp', [\App\Http\Controllers\TranscriptCertifyController::class, 'stamp'])->whereNumber('userId')->name('admin.transcripts.certify.stamp');
    Route::get('admin/transcripts/certify/{userId}/list', [\App\Http\Controllers\TranscriptCertifyController::class, 'list'])->whereNumber('userId')->name('admin.transcripts.certify.list');
    Route::post('admin/transcripts/certify/{userId}', [\App\Http\Controllers\TranscriptCertifyController::class, 'certify'])->whereNumber('userId')->name('admin.transcripts.certify.make');
    Route::get('admin/transcripts/certified/{id}', [\App\Http\Controllers\TranscriptCertifyController::class, 'file'])->whereNumber('id')->name('admin.transcripts.certified');
    Route::post('admin/transcripts/certified/{id}/share', [\App\Http\Controllers\TranscriptCertifyController::class, 'share'])->whereNumber('id')->name('admin.transcripts.certified.share');
    // what was shared with the signed-in staff member (not a module of its own: each person sees only their own)
    Route::get('admin/certified-documents', [\App\Http\Controllers\TranscriptCertifyController::class, 'mine'])->name('admin.certified-documents');
    Route::get('admin/certified-documents/{id}', [\App\Http\Controllers\TranscriptCertifyController::class, 'mineFile'])->whereNumber('id')->name('admin.certified-documents.file');
    Route::delete('admin/transcripts/certified/{id}/share/{userId}', [\App\Http\Controllers\TranscriptCertifyController::class, 'unshare'])->whereNumber(['id', 'userId'])->name('admin.transcripts.certified.unshare');

    Route::get('admin/settings/transcript-templates', [\App\Http\Controllers\TranscriptTemplateController::class, 'list'])->name('admin.transcript_templates.list');
    Route::get('admin/settings/transcript-templates/add', [\App\Http\Controllers\TranscriptTemplateController::class, 'add']);
    Route::post('admin/settings/transcript-templates/add', [\App\Http\Controllers\TranscriptTemplateController::class, 'insert']);
    Route::get('admin/settings/transcript-templates/edit/{id}', [\App\Http\Controllers\TranscriptTemplateController::class, 'edit']);
    Route::post('admin/settings/transcript-templates/edit/{id}', [\App\Http\Controllers\TranscriptTemplateController::class, 'update']);
    Route::get('admin/settings/transcript-templates/delete/{id}', [\App\Http\Controllers\TranscriptTemplateController::class, 'delete']);
    Route::get('admin/settings/transcript-templates/preview/{id}', [\App\Http\Controllers\TranscriptTemplateController::class, 'preview'])->name('admin.transcript_templates.preview');

    Route::get('admin/letters/letterhead', [\App\Http\Controllers\LetterController::class, 'letterheadEdit'])->name('admin.letters.letterhead.edit');
    Route::post('admin/letters/letterhead', [\App\Http\Controllers\LetterController::class, 'letterheadUpdate'])->name('admin.letters.letterhead.update');
    Route::get('admin/letters/letterhead/preview', [\App\Http\Controllers\LetterController::class, 'letterheadPreview'])->name('admin.letters.letterhead.preview');
    Route::get('admin/letters/report', [\App\Http\Controllers\LetterController::class, 'report'])->name('admin.letters.report');
    Route::get('admin/letters/dispatch/{id}', [\App\Http\Controllers\LetterController::class, 'dispatchShow'])->whereNumber('id')->name('admin.letters.dispatch.show');
    Route::get('admin/letters/officers', [\App\Http\Controllers\LetterController::class, 'officersEdit'])->name('admin.letters.officers');
    Route::post('admin/letters/officers', [\App\Http\Controllers\LetterController::class, 'officersUpdate'])->name('admin.letters.officers.update');
    Route::get('admin/letters/for/{source}/{recordId}', [\App\Http\Controllers\LetterController::class, 'forProfile'])->name('admin.letters.for');
    Route::get('admin/letters/sent/{id}/view', [\App\Http\Controllers\LetterController::class, 'sentView'])->name('admin.letters.sent.view');
    Route::get('admin/letters/sent/{id}/peek', [\App\Http\Controllers\LetterController::class, 'sentPeek'])->name('admin.letters.sent.peek');
    Route::get('admin/letters/sent/{id}/pdf', [\App\Http\Controllers\LetterController::class, 'sentPdf'])->name('admin.letters.sent.pdf');
    Route::get('admin/letters/sent/{id}/pdf-source', [\App\Http\Controllers\LetterController::class, 'sentPdfSource'])->name('admin.letters.sent.pdf-source');
    Route::get('admin/letters/sent/{id}/original', [\App\Http\Controllers\LetterController::class, 'downloadOriginalSentPdf'])->name('admin.letters.sent.original');
    Route::post('admin/letters/sent/{id}/pdf', [\App\Http\Controllers\LetterController::class, 'saveSentPdf'])->name('admin.letters.sent.save-pdf');
    Route::post('admin/letters/sent/{id}/resend', [\App\Http\Controllers\LetterController::class, 'resend'])->name('admin.letters.sent.resend');
    Route::post('admin/letters/sent/{id}/sync-details', [\App\Http\Controllers\LetterController::class, 'syncDetails'])->whereNumber('id')->name('admin.letters.sent.sync-details');
    Route::post('admin/letters/trainees/{id}/sync-details', [\App\Http\Controllers\LetterController::class, 'syncTraineeDetails'])->whereNumber('id')->name('admin.letters.trainees.sync-details');
    Route::post('admin/letters/sync-details', [\App\Http\Controllers\LetterController::class, 'syncAllDetails'])->name('admin.letters.sync-details');
    Route::post('admin/letters/sent/{id}/preview', [\App\Http\Controllers\LetterController::class, 'previewSentEdits'])->name('admin.letters.sent.preview');
    Route::post('admin/letters/sent/{id}/edits', [\App\Http\Controllers\LetterController::class, 'saveSentEdits'])->name('admin.letters.sent.edits');
    Route::get('admin/letters/{id}/compose', [\App\Http\Controllers\LetterController::class, 'compose'])->name('admin.letters.compose');
    Route::post('admin/letters/{id}/test', [\App\Http\Controllers\LetterController::class, 'sendTest'])->name('admin.letters.test');
    Route::get('admin/letters/sent/{id}/download', [\App\Http\Controllers\LetterController::class, 'downloadSentPdf'])->name('admin.letters.sent.download');
    Route::get('admin/letters/create', [\App\Http\Controllers\LetterController::class, 'create'])->name('admin.letters.create');
    Route::post('admin/letters', [\App\Http\Controllers\LetterController::class, 'store'])->name('admin.letters.store');
    Route::post('admin/letters/preview-html', [\App\Http\Controllers\LetterController::class, 'livePreview'])->name('admin.letters.live-preview');
    Route::get('admin/letters/{id}/edit', [\App\Http\Controllers\LetterController::class, 'edit'])->name('admin.letters.edit');
    Route::get('admin/letters/{id}/preview', [\App\Http\Controllers\LetterController::class, 'templatePreview'])->name('admin.letters.preview');
    Route::post('admin/letters/{id}/update', [\App\Http\Controllers\LetterController::class, 'update'])->name('admin.letters.update');
    Route::post('admin/letters/{id}/delete', [\App\Http\Controllers\LetterController::class, 'destroy'])->name('admin.letters.delete');
    Route::get('admin/letters/{id}/recipients', [\App\Http\Controllers\LetterController::class, 'recipients'])->name('admin.letters.recipients');
    Route::post('admin/letters/{id}/dispatch', [\App\Http\Controllers\LetterController::class, 'dispatch'])->name('admin.letters.dispatch');
    Route::post('admin/letters/{id}/dispatch-batch', [\App\Http\Controllers\LetterController::class, 'dispatchBatch'])->name('admin.letters.dispatch-batch');
    Route::get('admin/letters', [\App\Http\Controllers\LetterController::class, 'index'])->name('admin.letters.index');

    Route::get('admin/global-search', [DashboardController::class,'globalSearch'])->name('admin.global.search');

    Route::get('admin/dashboard', [DashboardController::class,'dashboard']);
    Route::get('admin/list ', [AdminController::class,'list']);
    // Users directory on the same page: every login by type, change name / email / password across a person's logins.
    Route::get('admin/list/users', [AdminController::class,'directory']);
    Route::get('admin/list/users/new-password', [AdminController::class,'directoryNewPassword']);
    Route::get('admin/list/users/{id}', [AdminController::class,'directoryShow'])->whereNumber('id');
    Route::post('admin/list/users/{id}', [AdminController::class,'directoryUpdate'])->whereNumber('id');
    Route::get('admin/add ', [AdminController::class,'add']);
    Route::post('admin/add ', [AdminController::class,'insert']);
    Route::get('admin/edit/{id} ', [AdminController::class,'edit']);
    Route::post('admin/edit/{id} ', [AdminController::class,'update']);
    Route::get('admin/delete/{id} ', [AdminController::class,'delete']);

    // Country Routes
    Route::get('admin/countries/list', [CountryController::class, 'list']);
    Route::get('admin/countries/view/{id}', [CountryController::class, 'view']);
    Route::get('admin/countries/report/{id?}', [CountryController::class, 'report'])->whereNumber('id')->name('countries.report');

    //Hospital Routes;
    Route::get('admin/hospital/dashboard', [HospitalController::class,'dashboard']);
    Route::post('admin/hospital/reminders/send-bulk', [HospitalController::class,'sendBulkReminders']);
    Route::post('admin/hospital/reminders/{id}/send', [HospitalController::class,'sendReminder']);
    Route::post('admin/hospital/pd/{id}/save', [HospitalController::class,'savePd']);
    Route::get('admin/draft-emails', [DraftEmailsController::class,'list']);
    Route::get('admin/draft-emails/add', [DraftEmailsController::class,'add']);
    Route::post('admin/draft-emails/add', [DraftEmailsController::class,'insert']);
    Route::get('admin/draft-emails/edit/{id}', [DraftEmailsController::class,'edit']);
    Route::post('admin/draft-emails/edit/{id}', [DraftEmailsController::class,'update']);
    Route::get('admin/draft-emails/delete/{id}', [DraftEmailsController::class,'delete']);
    Route::get('admin/draft-emails/{id}/review', [DraftEmailsController::class,'review']);
    Route::get('admin/draft-emails/{id}/credentials', [DraftEmailsController::class,'credentials']);
    Route::post('admin/draft-emails/{id}/prepare-logins', [DraftEmailsController::class,'prepareLogins']);
    Route::post('admin/draft-emails/{id}/send-to', [DraftEmailsController::class,'sendTo']);
    Route::post('admin/draft-emails/{id}/send-now', [DraftEmailsController::class,'sendNow']);
    Route::post('admin/hospital/{id}/programmes', [HospitalController::class,'addProgramme']);
    Route::post('admin/hospital/{id}/quick-type', [HospitalController::class,'quickUpdateType']);
    Route::post('admin/hospital/{id}/fellows', [HospitalController::class,'mapFellow']);
    Route::delete('admin/hospital/{id}/fellows/{fellowId}', [HospitalController::class,'unmapFellow']);
    Route::post('admin/hospital/reaccredit', [HospitalController::class,'reaccredit']);
    Route::post('admin/hospital/mark-expired', [HospitalController::class,'markExpired']);
    Route::get('admin/hospital/{id}/programmes-json', [HospitalController::class,'programmesJson']);
    Route::get('admin/hospital/list ', [HospitalController::class,'hospital']);
    Route::get('admin/hospital/add ',  [HospitalController::class,'add']);
    Route::post('admin/hospital/add', [HospitalController::class,'insert']);
    Route::get('admin/hospital/view_hospital/{id}', [HospitalController::class,'view']);
    Route::get('admin/hospital/edit_hospital/{id} ', [HospitalController::class,'edit']);
    Route::post('admin/hospital/edit_hospital/{id} ', [HospitalController::class,'update']);
    Route::get('admin/hospital/delete/{id} ', [HospitalController::class,'delete']);

   //Programmes Routes
   Route::get('admin/programmes/list', [ProgrammesController::class, 'list']);
   Route::get('admin/programmes/view/{id}', [ProgrammesController::class, 'view']);
   Route::get('admin/programmes/add_programmes', [ProgrammesController::class, 'add']);
   Route::post('admin/programmes/add_programmes', [ProgrammesController::class, 'insert']);
   Route::get('admin/programmes/edit_programmes/{id}', [ProgrammesController::class, 'edit']);
   Route::post('admin/programmes/edit_programmes/{id}', [ProgrammesController::class, 'update']);
   Route::get('admin/programmes/delete/{id} ', [ProgrammesController::class,'delete']);

 //HospitalProgrammes Routes
  Route::get('admin/hospitalprogrammes/list', [HospitalProgrammesController::class, 'list']);
  Route::get('admin/hospitalprogrammes/add', [HospitalProgrammesController::class, 'add']);
  Route::post('admin/hospitalprogrammes/add', [HospitalProgrammesController::class, 'insert']);
  Route::get('admin/hospitalprogrammes/import',  [HospitalProgrammesController::class,'import']);
  Route::post('admin/hospitalprogrammes/import', [HospitalProgrammesController::class, 'importData'])->name('hospitalprogrammes.import.data');
  Route::get('admin/hospitalprogrammes/edit/{id}', [HospitalProgrammesController::class, 'edit']);
  Route::post('admin/hospitalprogrammes/edit/{id} ', [HospitalProgrammesController::class,'update']);
  Route::get('admin/hospitalprogrammes/delete/{id} ', [HospitalProgrammesController::class,'delete']);

  //Profile Settings
  Route::get('profile/change_password', [UserController::class, 'changePassword']);
  Route::post('profile/change_password', [UserController::class, 'updatePassword']);
  Route::post('profile/signature', [UserController::class, 'updateSignature'])->name('profile.signature.update');
  Route::post('profile/update', [UserController::class, 'updateProfile'])->name('profile.update');

  // Associates > Intake Reports (one entry per person, programme and PEN year)
  Route::get('admin/associates/intake-reports',         [\App\Http\Controllers\IntakeReportController::class,'index'])->name('intake.reports');
  Route::get('admin/associates/intake-reports/data',    [\App\Http\Controllers\IntakeReportController::class,'data'])->name('intake.reports.data');
  Route::get('admin/associates/intake-reports/entries', [\App\Http\Controllers\IntakeReportController::class,'entries'])->name('intake.reports.entries');

  //Trainees Route
  Route::get('admin/associates/trainees/trainees',      [TraineeController::class,'list']);
  Route::get('admin/associates/trainees/list-rows',     [TraineeController::class,'listRows']);
  Route::get('admin/associates/trainees/reports',       [TraineeController::class,'reports'])->name('trainees.reports');
  Route::get('admin/associates/trainees/reports/data',  [TraineeController::class,'reportsData'])->name('trainees.reports.data');
  Route::get('admin/associates/trainees/reports/list',  [TraineeController::class,'reportsList'])->name('trainees.reports.list');
  Route::get('admin/associates/trainees/add',           [TraineeController::class,'add']);
  Route::post('admin/associates/trainees/add',          [TraineeController::class,'insert'])->name('admin.associates.trainees.add');
  Route::get('admin/associates/trainees/import',        [TraineeController::class,'import']);
  Route::post('admin/associates/trainees/import',       [TraineeController::class,'importData'])->name('trainees.import.data');
  Route::get('admin/associates/trainees/bulk-update',   [TraineeController::class,'bulkUpdate'])->name('trainees.bulk.update');
  Route::post('admin/associates/trainees/bulk-update',  [TraineeController::class,'bulkUpdateProcess'])->name('trainees.bulk.update.process');
  Route::get('admin/associates/trainees/view/{id}',     [TraineeController::class,'view'])->name('trainees.view');
  Route::post('admin/associates/trainees/{id}/notes', [AssociateNoteController::class,'store'])->name('trainee.notes.store')->defaults('type', 'trainee');
  Route::post('admin/associates/trainees/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('trainee.notes.destroy')->defaults('type', 'trainee');
  Route::get('admin/associates/trainees/edit/{id}',     [TraineeController::class,'edit']);
  Route::post('admin/associates/trainees/edit/{id}',    [TraineeController::class,'update']);
  Route::get('admin/associates/trainees/delete/{id}',   [TraineeController::class,'delete']);
  Route::post('admin/associates/trainees/{id}/quick-update', [TraineeController::class,'quickUpdate'])->name('trainees.quick.update');

  //Candidates Route
  Route::get('admin/associates/candidates/list', [CandidatesController::class,'list']);
  Route::get('admin/associates/candidates/list-rows', [CandidatesController::class,'listRows']);
  Route::get('admin/associates/candidates/add',  [CandidatesController::class,'add']);
  Route::post('admin/associates/candidates/add', [CandidatesController::class,'insert'])->name('admin.associates.candidates.add');
  Route::get('admin/associates/candidates/import',  [CandidatesController::class,'import']);
  Route::post('admin/associates/candidates/import', [CandidatesController::class, 'importData'])->name('candidates.import.data');
  Route::post('admin/associates/candidates/import/part-two-groups', [CandidatesController::class, 'importGroupSheet'])->name('candidates.import.part-two-groups');
  // Part I results upload (preview → confirm) and Part II promotion
  Route::get('admin/associates/candidates/part-one',          [\App\Http\Controllers\PartOneResultsController::class, 'upload']);
  Route::post('admin/associates/candidates/part-one/preview', [\App\Http\Controllers\PartOneResultsController::class, 'preview']);
  Route::post('admin/associates/candidates/part-one/import',  [\App\Http\Controllers\PartOneResultsController::class, 'import']);
  Route::post('admin/associates/candidates/part-two-bulk',    [\App\Http\Controllers\PartOneResultsController::class, 'bulkPartTwo']);
  Route::post('admin/associates/candidates/part-two/{id}',    [\App\Http\Controllers\PartOneResultsController::class, 'setPartTwo']);
  Route::get('admin/associates/candidates/view/{id}',  [CandidatesController::class,'view'])->name('candidates.view');
  Route::post('admin/associates/candidates/{id}/notes', [AssociateNoteController::class,'store'])->name('candidate.notes.store')->defaults('type', 'candidate');
  Route::post('admin/associates/candidates/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('candidate.notes.destroy')->defaults('type', 'candidate');
  Route::post('admin/associates/candidates/{id}/status', [CandidatesController::class,'setStatus'])->name('candidates.status');
  Route::post('admin/associates/candidates/{id}/quick-update', [CandidatesController::class,'quickUpdate'])->name('candidates.quick.update');
  Route::get('admin/associates/candidates/edit/{id} ', [CandidatesController::class,'edit']);
  Route::post('admin/associates/candidates/edit/{id} ', [CandidatesController::class,'update']);
  Route::get('admin/associates/candidates/delete/{id}', [CandidatesController::class,'delete']);
  Route::get('admin/associates/candidates/reports',      [CandidatesController::class,'reports'])->name('candidates.reports');
  Route::get('admin/associates/candidates/reports/data', [CandidatesController::class,'reportsData'])->name('candidates.reports.data');

//Programme Directors Route (formerly "Trainers" — see ProgrammeDirectorController)
Route::get('admin/associates/programme-directors/list', [ProgrammeDirectorController::class,'list']);
Route::get('admin/associates/programme-directors/add',  [ProgrammeDirectorController::class,'add']);
Route::post('admin/associates/programme-directors/add', [ProgrammeDirectorController::class,'insert'])->name('admin.associates.programme-directors.add');
Route::get('admin/associates/programme-directors/import',  [ProgrammeDirectorController::class,'import']);
Route::post('admin/associates/programme-directors/import', [ProgrammeDirectorController::class, 'importData'])->name('programme-directors.import.data');
Route::get('admin/associates/programme-directors/view/{id}',  [ProgrammeDirectorController::class,'view'])->name('programme-directors.view');
Route::post('admin/associates/programme-directors/{id}/notes', [AssociateNoteController::class,'store'])->name('programme_director.notes.store')->defaults('type', 'programme_director');
Route::post('admin/associates/programme-directors/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('programme_director.notes.destroy')->defaults('type', 'programme_director');
Route::post('admin/associates/programme-directors/{id}/quick-update', [ProgrammeDirectorController::class,'quickUpdate'])->name('programme-directors.quick.update');
Route::post('admin/associates/programme-directors/{id}/ajax-update', [ProgrammeDirectorController::class,'ajaxUpdate'])->name('programme-directors.ajax.update');
Route::get('admin/associates/programme-directors/edit/{id} ', [ProgrammeDirectorController::class,'edit']);
Route::post('admin/associates/programme-directors/edit/{id} ', [ProgrammeDirectorController::class,'update']);
Route::get('admin/associates/programme-directors/delete/{id}', [ProgrammeDirectorController::class,'delete']);

//Trainers Route (COSECSA ToT roster — distinct from Programme Directors above)
Route::get('admin/associates/trainers/list', [TrainerController::class,'list']);
Route::get('admin/associates/trainers/export', [TrainerController::class,'export'])->name('trainers.export');
Route::get('admin/associates/trainers/view/{id}',  [TrainerController::class,'view'])->name('trainers.view');
Route::post('admin/associates/trainers/{id}/notes', [AssociateNoteController::class,'store'])->name('trainer.notes.store')->defaults('type', 'trainer');
Route::post('admin/associates/trainers/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('trainer.notes.destroy')->defaults('type', 'trainer');
Route::post('admin/associates/trainers/{id}/quick-update', [TrainerController::class,'quickUpdate'])->name('trainers.quick.update');
Route::get('admin/associates/trainers/edit/{id}', [TrainerController::class,'edit'])->name('trainers.edit');
Route::post('admin/associates/trainers/edit/{id}', [TrainerController::class,'update'])->name('trainers.update');
Route::get('admin/associates/trainers/delete/{id}', [TrainerController::class,'delete'])->name('trainers.delete');


//CR's Route
Route::get('admin/associates/reps/list', [CountryRepsController::class,'list']);
Route::get('admin/associates/reps/add',  [CountryRepsController::class,'add']);
Route::get('admin/associates/reps/associates', [CountryRepsController::class,'associates']);
Route::post('admin/associates/reps/add', [CountryRepsController::class,'insert'])->name('admin.associates.reps.add');
Route::get('admin/associates/reps/import',  [CountryRepsController::class,'import']);
Route::post('admin/associates/reps/import', [CountryRepsController::class, 'importData'])->name('reps.import.data');
Route::get('admin/associates/reps/view/{id}',  [CountryRepsController::class,'view'])->name('reps.view');
Route::post('admin/associates/reps/{id}/notes', [AssociateNoteController::class,'store'])->name('country_rep.notes.store')->defaults('type', 'country_rep');
Route::post('admin/associates/reps/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('country_rep.notes.destroy')->defaults('type', 'country_rep');
Route::post('admin/associates/reps/{id}/quick-update', [CountryRepsController::class,'quickUpdate'])->name('reps.quick.update');
Route::get('admin/associates/reps/edit/{id} ', [CountryRepsController::class,'edit']);
Route::post('admin/associates/reps/edit/{id} ', [CountryRepsController::class,'update']);
Route::get('admin/associates/reps/delete/{id}', [CountryRepsController::class,'delete']);


//Fellows's Route
Route::get('admin/associates/fellows/list', [FellowsController::class,'list']);
// FCS graduates promoted to Fellows by examination
Route::get('admin/associates/fellows/graduates', [\App\Http\Controllers\FellowGraduatesController::class,'index'])->name('fellows.graduates');
Route::post('admin/associates/fellows/graduates/compare', [\App\Http\Controllers\FellowGraduatesController::class,'compare'])->name('fellows.graduates.compare');
Route::post('admin/associates/fellows/graduates/promote', [\App\Http\Controllers\FellowGraduatesController::class,'promote'])->name('fellows.graduates.promote');
Route::get('admin/associates/fellows/list-rows', [FellowsController::class,'listRows']);
Route::get('admin/associates/fellows/certificate-batch', [FellowsController::class,'certificateBatch'])->name('fellows.certificate-batch');
Route::get('admin/associates/fellows/qr-settings',  [FellowsController::class,'qrSettings'])->name('fellows.qr-settings');
Route::post('admin/associates/fellows/qr-settings', [FellowsController::class,'saveQrSettings'])->name('fellows.qr-settings.save');
Route::post('admin/associates/fellows/qr-scans/reset', [FellowsController::class,'resetQrScans'])->name('fellows.qr-scans.reset');

Route::get('admin/associates/fellows/add',  [FellowsController::class,'add']);
Route::post('admin/associates/fellows/add', [FellowsController::class,'insert'])->name('admin.associates.fellows.add');
Route::get('admin/associates/fellows/import_fellows', [FellowsController::class,'import']);
Route::get('admin/associates/fellows/import/template', [FellowsController::class,'downloadTemplate'])->name('fellows.import.template');
Route::post('admin/associates/fellows/import', [FellowsController::class, 'importFellows'])->name('fellows.import.data');
Route::get('admin/associates/fellows/view/{id}',  [FellowsController::class,'view'])->name('fellows.view');
// Side-drawer summary of an associate, opened from the Associates lists (permission by URL prefix, like notes)
Route::get('admin/associates/trainees/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('trainees.preview')->defaults('type', 'trainee');
Route::get('admin/associates/candidates/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('candidates.preview')->defaults('type', 'candidate');
Route::get('admin/associates/fellows/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('fellows.preview')->defaults('type', 'fellow');
Route::get('admin/associates/members/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('members.preview')->defaults('type', 'member');
Route::get('admin/associates/programme-directors/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('programme-directors.preview')->defaults('type', 'programme_director');
Route::get('admin/associates/reps/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('reps.preview')->defaults('type', 'country_rep');
Route::post('admin/associates/fellows/{id}/notes', [AssociateNoteController::class,'store'])->name('fellow.notes.store')->defaults('type', 'fellow');
Route::post('admin/associates/fellows/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('fellow.notes.destroy')->defaults('type', 'fellow');
Route::get('admin/associates/fellows/edit/{id}', [FellowsController::class,'edit']);
Route::post('admin/associates/fellows/edit/{id}', [FellowsController::class,'update']);
Route::put('admin/associates/fellows/labels/{id}', [FellowsController::class,'updateLabels'])->name('fellows.labels.update');
Route::post('admin/associates/fellows/{id}/quick-update', [FellowsController::class,'quickUpdate'])->name('fellows.quick.update');
Route::post('admin/associates/fellows/{id}/add-role', [FellowsController::class,'addRole'])->name('fellows.add-role');
Route::get('admin/associates/fellows/search', [FellowsController::class,'search'])->name('fellows.search');
Route::post('admin/associates/fellows/quick-create', [FellowsController::class,'quickCreate'])->name('fellows.quick-create');
// Inline "add a hospital" from the fellow add/edit form (creates a real hospital via cosecsa-api).
Route::post('admin/associates/fellows/quick-add-hospital', [FellowsController::class,'quickAddHospital'])->name('fellows.quick-add-hospital');
// Add a fellow from an existing Examiner/Country Rep/Member (reuses their login).
Route::get('admin/associates/fellows/search-associates', [FellowsController::class,'searchAssociates'])->name('fellows.search-associates');
Route::post('admin/associates/fellows/from-associate', [FellowsController::class,'addFromAssociate'])->name('fellows.from-associate');
Route::get('admin/associates/fellows/{id}/merge/search',  [FellowsController::class,'mergeSearch'])->whereNumber('id')->name('fellows.merge.search');
Route::get('admin/associates/fellows/{id}/merge/preview', [FellowsController::class,'mergePreview'])->whereNumber('id')->name('fellows.merge.preview');
Route::post('admin/associates/fellows/{id}/merge',        [FellowsController::class,'mergeProfiles'])->whereNumber('id')->name('fellows.merge');
Route::get('admin/associates/fellows/delete/{id}', [FellowsController::class,'delete']);
Route::post('admin/associates/fellows/{id}/approve', [FellowsController::class,'approveTentative'])->whereNumber('id')->name('fellows.approve');
Route::post('admin/associates/fellows/{id}/unapprove', [FellowsController::class,'unapproveFellow'])->whereNumber('id')->name('fellows.unapprove');
Route::post('admin/associates/fellows/tentative/{id}/confirm', [FellowsController::class,'confirmTentative'])->whereNumber('id')->name('fellows.tentative.confirm');
Route::get('admin/associates/fellows/tentative/delete/{id}', [FellowsController::class,'deleteTentative'])->whereNumber('id')->name('fellows.tentative.delete');
Route::get('admin/associates/fellows/reports', [FellowsController::class,'reports'])->name('fellows.reports');
Route::get('admin/associates/fellows/reports/data', [FellowsController::class,'reportsData'])->name('fellows.reports.data');

// Subscription management (more-specific routes before wildcard)
Route::put('admin/associates/fellows/subscriptions/update/{sub_id}',    [FellowsController::class,'updateSubscription'])->name('fellows.subscriptions.update');
Route::delete('admin/associates/fellows/subscriptions/delete/{sub_id}', [FellowsController::class,'deleteSubscription'])->name('fellows.subscriptions.delete');
Route::get('admin/associates/fellows/subscriptions/{id}',  [FellowsController::class,'subscriptions'])->name('fellows.subscriptions');
Route::post('admin/associates/fellows/subscriptions/{id}', [FellowsController::class,'storeSubscription'])->name('fellows.subscriptions.store');

// Capsule CRM Integration
Route::get('admin/capsule',                  [CapsuleSyncController::class, 'index'])->name('admin.capsule.index');
Route::get('admin/capsule/contacts',         [CapsuleSyncController::class, 'contacts'])->name('admin.capsule.contacts');
Route::get('admin/capsule/differences',      [CapsuleSyncController::class, 'differences'])->name('admin.capsule.differences');
Route::post('admin/capsule/import-contacts', [CapsuleSyncController::class, 'importContacts'])->name('admin.capsule.import');
Route::get('admin/capsule/count',            [CapsuleSyncController::class, 'capsuleCount'])->name('admin.capsule.count');
Route::get('admin/capsule/status',           [CapsuleSyncController::class, 'status'])->name('admin.capsule.status');
Route::post('admin/capsule/sync',            [CapsuleSyncController::class, 'sync'])->name('admin.capsule.sync');
Route::post('admin/capsule/sync/{id}',       [CapsuleSyncController::class, 'syncOne'])->name('admin.capsule.sync.one');

// Fellowship by Election: applications from the Wufoo form (permissions: the Fellows module, see config/admin_permissions.php)
Route::get('admin/fellowship-by-election',                   [ElectionApplicationsController::class, 'index'])->name('admin.election.index');
Route::post('admin/fellowship-by-election/sync',             [ElectionApplicationsController::class, 'sync'])->name('admin.election.sync');
Route::post('admin/fellowship-by-election/bulk-approve',     [ElectionApplicationsController::class, 'bulkApprove'])->name('admin.election.bulk');
Route::get('admin/fellowship-by-election/{id}',              [ElectionApplicationsController::class, 'show'])->whereNumber('id')->name('admin.election.show');
Route::post('admin/fellowship-by-election/{id}/review',      [ElectionApplicationsController::class, 'review'])->whereNumber('id')->name('admin.election.review');
Route::post('admin/fellowship-by-election/{id}/approve',     [ElectionApplicationsController::class, 'approve'])->whereNumber('id')->name('admin.election.approve');
Route::post('admin/fellowship-by-election/{id}/fill-fellow', [ElectionApplicationsController::class, 'fillFellow'])->whereNumber('id')->name('admin.election.fill');
Route::get('admin/fellowship-by-election/{id}/file/{slot}',  [ElectionApplicationsController::class, 'file'])->whereNumber('id')->where('slot', 'motivation|reference1|reference2|cv|photo')->name('admin.election.file');

// Salesforce CRM Integration
Route::get('admin/salesforce',           [SalesforceSyncController::class, 'index'])->name('admin.salesforce.index');
Route::post('admin/salesforce/sync',     [SalesforceSyncController::class, 'sync'])->name('admin.salesforce.sync');
Route::get('admin/salesforce/view/{id}', [SalesforceSyncController::class, 'show'])->name('admin.salesforce.show');
// Review queue (the Secretariat sees every country; Country Representatives use country-rep/applications)
Route::get('admin/salesforce/review', [\App\Http\Controllers\ApplicationReviewController::class, 'queue'])->name('admin.salesforce.review');
Route::get('admin/salesforce/review/export/list', [\App\Http\Controllers\ApplicationReviewController::class, 'exportList'])->name('admin.salesforce.review.export.list');
Route::get('admin/salesforce/review/export/documents', [\App\Http\Controllers\ApplicationReviewController::class, 'exportDocuments'])->name('admin.salesforce.review.export.documents');
Route::get('admin/salesforce/review/remind', [\App\Http\Controllers\ApplicationReviewController::class, 'remindPage'])->name('admin.salesforce.review.remind');
Route::post('admin/salesforce/review/reminders/recipients', [\App\Http\Controllers\ApplicationReviewController::class, 'addRecipient'])->name('admin.salesforce.review.reminders.add');
Route::post('admin/salesforce/review/reminders/recipients/remove', [\App\Http\Controllers\ApplicationReviewController::class, 'removeRecipient'])->name('admin.salesforce.review.reminders.remove');
Route::get('admin/salesforce/review/reminders', [\App\Http\Controllers\ApplicationReviewController::class, 'reminders'])->name('admin.salesforce.review.reminders');
Route::post('admin/salesforce/review/reminders', [\App\Http\Controllers\ApplicationReviewController::class, 'sendReminders'])->name('admin.salesforce.review.reminders.send');
Route::get('admin/salesforce/review/tour', [\App\Http\Controllers\ApplicationReviewController::class, 'tourPeople'])->name('admin.salesforce.review.tour');
Route::post('admin/salesforce/review/tour/reset', [\App\Http\Controllers\ApplicationReviewController::class, 'tourReset'])->name('admin.salesforce.review.tour.reset');
Route::post('admin/salesforce/review/tour/seen', [\App\Http\Controllers\ApplicationReviewController::class, 'tourSeen'])->name('admin.salesforce.review.tour.seen');
Route::get('admin/salesforce/review/file/{fileId}', [\App\Http\Controllers\ApplicationReviewController::class, 'file'])->whereNumber('fileId')->name('admin.salesforce.review.file');
Route::post('admin/salesforce/review/undo/{reviewId}', [\App\Http\Controllers\ApplicationReviewController::class, 'undo'])->whereNumber('reviewId')->name('admin.salesforce.review.undo');
Route::post('admin/salesforce/review/push/{reviewId?}', [\App\Http\Controllers\ApplicationReviewController::class, 'push'])->whereNumber('reviewId')->name('admin.salesforce.review.push');
Route::get('admin/salesforce/review/{id}', [\App\Http\Controllers\ApplicationReviewController::class, 'show'])->whereNumber('id')->name('admin.salesforce.review.show');
Route::post('admin/salesforce/review/{id}/decision', [\App\Http\Controllers\ApplicationReviewController::class, 'decide'])->whereNumber('id')->name('admin.salesforce.review.decide');
Route::post('admin/salesforce/review/{id}/message', [\App\Http\Controllers\ApplicationReviewController::class, 'messageApplicant'])->whereNumber('id')->name('admin.salesforce.review.message');
Route::post('admin/salesforce/review/{id}/reply', [\App\Http\Controllers\ApplicationReviewController::class, 'reply'])->whereNumber('id')->name('admin.salesforce.review.reply');
Route::post('admin/salesforce/review/{id}/refresh', [\App\Http\Controllers\ApplicationReviewController::class, 'refresh'])->whereNumber('id')->name('admin.salesforce.review.refresh');
Route::get('admin/salesforce/populate-trainees',  [SalesforceSyncController::class, 'populateTraineesPreview'])->name('admin.salesforce.populate-trainees.preview');
Route::post('admin/salesforce/populate-trainees', [SalesforceSyncController::class, 'populateTraineesApply'])->name('admin.salesforce.populate-trainees.apply');

// Fees
Route::get('admin/fees',                      [FeesController::class, 'manage'])->name('admin.fees.index');
Route::get('admin/fees/catalogue',            [FeesController::class, 'catalogue'])->name('admin.fees.catalogue');
Route::get('admin/fees/search-payer',         [FeesController::class, 'searchPayer'])->name('admin.fees.search-payer');
Route::post('admin/fees/record-payment',      [FeesController::class, 'recordPayment'])->name('admin.fees.record-payment');
Route::put('admin/fees/payment/{rowKey}',     [FeesController::class, 'updatePayment'])->name('admin.fees.payment.update')->where('rowKey', '.*');
Route::delete('admin/fees/payment/{rowKey}',  [FeesController::class, 'destroyPayment'])->name('admin.fees.payment.destroy')->where('rowKey', '.*');
Route::post('admin/fees/types',               [FeesController::class, 'storeFeeType'])->name('admin.fees.types.store');
Route::put('admin/fees/types/{id}',           [FeesController::class, 'updateFeeType'])->name('admin.fees.types.update');
Route::delete('admin/fees/types/{id}',        [FeesController::class, 'destroyFeeType'])->name('admin.fees.types.destroy');
Route::get('admin/fees/subscriptions/report', [FeesController::class, 'subscriptionReport'])->name('admin.fees.subscriptions.report');
Route::post('admin/fees/subscriptions/remind', [FeesController::class, 'sendSubscriptionReminders'])->name('admin.fees.subscriptions.remind');
Route::get('admin/fees/subscriptions/fellow/{id}', [FeesController::class, 'subscriptionFellow'])->name('admin.fees.subscriptions.fellow');
Route::get('admin/fees/subscriptions/export', [FeesController::class, 'exportSubscriptions'])->name('admin.fees.subscriptions.export');

// Fellow Labels Settings (Admin)
Route::get('admin/settings/fellow-labels',          [FellowLabelController::class,'index'])->name('admin.settings.fellow-labels');
Route::post('admin/settings/fellow-labels',         [FellowLabelController::class,'store']);
Route::put('admin/settings/fellow-labels/{id}',     [FellowLabelController::class,'update']);
Route::delete('admin/settings/fellow-labels/{id}',  [FellowLabelController::class,'destroy']);


//Members's Route
Route::get('admin/associates/members/list', [MembersController::class,'list']);
Route::get('admin/associates/members/add',  [MembersController::class,'add']);
Route::post('admin/associates/members/add', [MembersController::class,'insert'])->name('admin.associates.members.add');
Route::get('admin/associates/members/import_members', [MembersController::class,'import']);
Route::post('admin/associates/members/import', [MembersController::class, 'importMembers'])->name('members.import.data');
Route::get('admin/associates/members/view/{id}',  [MembersController::class,'view'])->name('members.view');
Route::post('admin/associates/members/{id}/notes', [AssociateNoteController::class,'store'])->name('member.notes.store')->defaults('type', 'member');
Route::post('admin/associates/members/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('member.notes.destroy')->defaults('type', 'member');
Route::post('admin/associates/members/{id}/quick-update', [MembersController::class,'quickUpdate'])->name('members.quick.update');
Route::get('admin/associates/members/edit/{id}', [MembersController::class,'edit']);
Route::post('admin/associates/members/edit/{id}', [MembersController::class,'update']);
Route::get('admin/associates/members/delete/{id}', [MembersController::class,'delete']);

//Examiners's Route
Route::get('admin/exams/examiners', [ExamsController::class,'list']);
// "Add / send login" on the Examiners pages: add on a faculty, confirm, set the password and e-mail it.
Route::prefix('admin/exams/invite-examiners')->name('admin.exams.invite')->controller(\App\Http\Controllers\ExaminerInviteController::class)->group(function () {
    Route::get('options', 'options')->name('.options');
    Route::get('search', 'search')->name('.search');
    Route::post('people', 'people')->name('.people');
    Route::post('send', 'send')->name('.send');
});
Route::get('admin/exams/examiners/preview/{id}', [AssociatePreviewController::class,'show'])->whereNumber('id')->name('examiners.preview')->defaults('type', 'examiner');
// Examiner Training (learning) — content and progress live in cosecsa-api (internal/learning/*)
Route::prefix('admin/exams/learning')->name('admin.exams.learning')->controller(\App\Http\Controllers\Learning\AdminLearningController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('reminders/settings', 'saveReminderSettings')->name('.reminders.settings');
    Route::post('reminders/send', 'sendReminders')->name('.reminders.send');
    Route::get('users/{id}', 'userProgress')->whereNumber('id')->name('.user');
    Route::post('users/{id}/reset', 'resetUserProgress')->whereNumber('id')->name('.user.reset');
    Route::get('course', 'course')->name('.course');
    Route::get('print', 'printCourse')->name('.print');
    Route::get('certificate', 'certificate')->name('.certificate');
    Route::get('certificate/modal', 'certificateModal')->name('.certificate.modal');
    Route::post('certificate', 'saveCertificate')->name('.certificate.save');
    Route::post('certificate/signature', 'uploadSignature')->name('.certificate.signature');
    Route::post('certificate/signature/remove', 'removeSignature')->name('.certificate.signature.remove');
    Route::get('modules/{id}', 'module')->whereNumber('id')->name('.module');
    Route::post('modules/{id}/preview', 'pagePreview')->whereNumber('id')->name('.module.preview');
    Route::post('modules/{id}/page', 'savePage')->whereNumber('id')->name('.page.save');
    Route::post('modules/{id}/page/reset', 'resetPage')->whereNumber('id')->name('.page.reset');
    Route::post('modules/{id}/image', 'uploadPageImage')->whereNumber('id')->name('.page.image');
    Route::get('video-library', 'videoLibrary')->name('.video-library');
    Route::post('video-library', 'uploadLibraryVideo')->name('.video-library.upload');
    Route::post('modules/{id}/texts', 'saveText')->whereNumber('id')->name('.text.save');
    Route::post('modules/{id}/texts/reset', 'resetText')->whereNumber('id')->name('.text.reset');
    Route::get('blocks/{id}/edit', 'editBlock')->whereNumber('id')->name('.block');
    Route::post('blocks', 'addBlock')->name('.block.store');
    Route::get('blocks/{id}/editor', 'editorFragment')->whereNumber('id')->name('.block.editor');
    Route::post('blocks/{id}/preview', 'previewBlock')->whereNumber('id')->name('.block.preview');
    Route::post('blocks/{id}/image', 'uploadBlockImage')->whereNumber('id')->name('.block.image');
    Route::post('blocks/{id}/list-items', 'listItems')->whereNumber('id')->name('.block.list-items');
    Route::post('blocks/{id}/duplicate', 'duplicateBlock')->whereNumber('id')->name('.block.duplicate');
    Route::post('blocks/{id}/delete', 'deleteBlock')->whereNumber('id')->name('.block.delete');
    Route::post('blocks/{id}/move', 'moveBlock')->whereNumber('id')->name('.block.move');
    Route::post('blocks/{id}/quiz', 'updateQuiz')->whereNumber('id')->name('.block.quiz');    Route::post('blocks/{id}', 'updateBlock')->whereNumber('id')->name('.block.update');
    Route::get('preview', 'previewCover')->name('.preview');
    Route::get('preview/{slug}', 'previewModule')->name('.preview.module');
    Route::get('preview/{slug}/quiz', 'previewQuiz')->name('.preview.quiz');
    Route::post('preview/{slug}/quiz/check', 'previewQuizCheck')->name('.preview.quiz.check');
    Route::get('videos', 'videos')->name('.videos');
    Route::post('videos', 'uploadVideo')->name('.videos.upload');
    Route::post('videos/new', 'addVideo')->name('.videos.add');
    Route::post('logo', 'uploadLogo')->name('.logo');
    Route::post('logo/remove', 'removeLogo')->name('.logo.remove');
});
Route::get('admin/exams/add_examiner',  [ExamsController::class,'add']);
Route::post('admin/exams/add_examiner', [ExamsController::class,'insert'])->name('examiners.add');
Route::post('admin/exams/import', [ExamsController::class, 'importExaminers'])->name('exams.import.data');;
Route::get('admin/exams/import', [ExamsController::class, 'import']);
Route::match(['GET', 'POST'], 'admin/exams/view_examiner/{id}', [ExamsController::class, 'view'])->name('examiner.view');
Route::get('admin/exams/edit_examiner/{id}', [ExamsController::class,'edit']);
Route::post('admin/exams/edit_examiner/{id}', [ExamsController::class,'update'])->name('examiner.update');
// Exam groups (candidates + examiners) and stations of each exam type
Route::get('admin/exams/gs_rotation', [\App\Http\Controllers\ExamSetupController::class, 'rotation']);
// FCS results with the MCS settings, the Excel results sheet and the printable exam report
Route::prefix('admin/exams/fcs_report')->controller(\App\Http\Controllers\FcsReportController::class)->group(function () {
    Route::get('{exam}', 'index')->where('exam', '[a-z_]+');
    Route::get('{exam}/excel', 'excel')->where('exam', '[a-z_]+');
    Route::get('{exam}/print', 'printable')->where('exam', '[a-z_]+');
    Route::get('{exam}/emails', 'emails')->where('exam', '[a-z_]+');
    // one candidate's marks and comments at every station: the drawer's data, and the printable score sheets
    Route::get('{exam}/candidate/{candidate}', 'candidate')->where(['exam' => '[a-z_]+', 'candidate' => '[0-9]+']);
    Route::get('{exam}/candidate/{candidate}/sheet', 'sheet')->where(['exam' => '[a-z_]+', 'candidate' => '[0-9]+']);
    Route::get('{exam}/sheets', 'sheets')->where('exam', '[a-z_]+');
    Route::post('{exam}/emails/{do}', 'emailAction')->where(['exam' => '[a-z_]+', 'do' => '[a-z]+']);
    Route::post('{exam}/{action}', 'update')->where(['exam' => '[a-z_]+', 'action' => '[a-z-]+']);
});
// Exam Simulation: the real marking forms and results screens over separate simulation marks
Route::prefix('admin/exams/simulation')->controller(\App\Http\Controllers\ExamSimulationController::class)->name('admin.exams.simulation.')->group(function () {
    Route::get('/', 'simIndex')->name('index');
    Route::post('fill', 'simFill')->name('fill');
    Route::post('clear', 'simClear')->name('clear');
    Route::get('results/{exam}', 'simResults')->name('results');
    Route::get('results/{exam}/station/{candidate}/{station}/{format?}', 'simStation')->whereNumber(['candidate', 'station'])->name('station');
    Route::prefix('as/{simExaminer}')->whereNumber('simExaminer')->group(function () {
        Route::get('form/{exam}/{format?}', 'simForm')->name('form');
        Route::get('candidates/{exam}/{groupId}', 'simCandidates')->whereNumber('groupId')->name('candidates');
        Route::get('examined/{kind}', 'simExamined')->name('examined');
        Route::post('mark/{exam}', 'simMark')->name('mark');
    });
});
Route::prefix('admin/exams/setup')->controller(\App\Http\Controllers\ExamSetupController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('overview', 'overview');
    Route::post('current-exam', 'currentExamUpdate');
    Route::post('examiner-landing', 'examinerLandingUpdate');
    Route::post('viva', 'vivaUpdate');
    Route::post('gs-session', 'gsSessionUpdate');
    Route::get('exam-control', 'examControl');
    Route::post('exam-control', 'examControlUpdate');
    Route::get('groups/{id}', 'group')->whereNumber('id');
    Route::post('groups', 'groupStore');
    Route::post('groups/{id}', 'groupUpdate')->whereNumber('id');
    Route::post('groups/{id}/delete', 'groupDestroy')->whereNumber('id');
    Route::post('groups/{id}/examiners', 'examinersAdd')->whereNumber('id');
    Route::post('groups/{id}/examiners/{examinerId}/remove', 'examinerRemove')->whereNumber(['id', 'examinerId']);
    Route::post('groups/{id}/examiners/{examinerId}/station', 'examinerStation')->whereNumber(['id', 'examinerId']);
    Route::post('groups/{id}/move-candidates', 'candidatesMove')->whereNumber('id');
    Route::get('forms', 'forms');
    Route::post('forms', 'formUpdate');
    Route::post('forms/reset', 'formReset');
    Route::get('stations', 'stations');
    Route::post('stations', 'stationStore');
    Route::post('stations/{id}', 'stationUpdate')->whereNumber('id');
    Route::post('stations/{id}/delete', 'stationDestroy')->whereNumber('id');
});
Route::get('admin/exams/examiner-confirmation', [ExamsController::class, 'ExaminerconfirmationView'])->name('examiner.examiner_confirmation');
Route::get('admin/exams/access', [\App\Http\Controllers\ExamAccessController::class, 'index']);
Route::post('admin/exams/access/{action}', [\App\Http\Controllers\ExamAccessController::class, 'update'])->whereIn('action', ['revoke', 'restore']);
Route::post('admin/exams/send-bulk-email', [ExamsController::class, 'sendBulkEmail'])->name('examiners.bulk.email');
Route::post('admin/exams/examiner/{id}/send-confirmation', [ExamsController::class, 'sendConfirmationEmail'])->name('examiner.send.confirmation');
Route::post('admin/exams/examiner/{id}/quick-update', [ExamsController::class, 'quickUpdate'])->name('examiner.quick.update');
Route::get('admin/exams/email-template',  [ExamsController::class, 'emailTemplate'])->name('exams.email.template');
Route::post('admin/exams/email-template', [ExamsController::class, 'saveEmailTemplate'])->name('exams.email.template.save');
Route::get('admin/exams/upload-confirmation',  [ExamsController::class, 'uploadConfirmationForm'])->name('exams.upload.confirmation');
Route::post('admin/exams/upload-confirmation', [ExamsController::class, 'processConfirmationUpload'])->name('exams.upload.confirmation.process');
Route::get('admin/exams/bulk-upload-docs',  [ExamsController::class, 'bulkUploadDocsView'])->name('examiners.bulk.upload.docs');
Route::post('admin/exams/bulk-upload-docs', [ExamsController::class, 'bulkUploadDocs'])->name('examiners.bulk.upload.docs.process');
Route::get('admin/exams/delete/{id}', [ExamsController::class,'delete']);
Route::get('admin/exams/overall_results', [ExamsController::class,'overallResults']);
Route::get('admin/exams/exam_results', [ExamsController::class,'adminResults']);
Route::get('admin/exams/exam_results/candidate/{candidate}', [\App\Http\Controllers\FcsReportController::class, 'mcsCandidate'])->whereNumber('candidate');
Route::post('admin/exams/exam_results/pass-marks', [ExamsController::class,'saveMcsPassMarks']);
Route::post('admin/exams/exam_results/clear', [ExamsController::class,'clearMcsMarks']);
Route::post('admin/exams/exam_results/absent', [ExamsController::class,'setMcsAbsent']);
Route::post('admin/exams/exam_results/group-stations', [ExamsController::class,'setMcsGroupStations']);
Route::post('admin/exams/exam_results/candidate-stations', [ExamsController::class,'setMcsCandidateStations']);
Route::get('admin/exams/gs_results', [ExamsController::class,'gsResults']);
Route::get('admin/exams/test_results', [ExamsController::class,'testResults']); // Examiner App test clone — expires 2026-08-20
Route::post('admin/exams/test_results/{specialty}/{id}/destroy', [ExamsController::class, 'destroyTestResult'])->name('test_results.destroy.record');
Route::post('admin/exams/test_results/destroy', [ExamsController::class, 'destroyAllTestResults'])->name('test_results.destroy.all');
Route::post('admin/exams/station_results/move', [ExamsController::class, 'moveMcsMarks']);
Route::post('admin/exams/station_results/delete', [ExamsController::class, 'deleteMcsMarkScores']);
Route::post('admin/exams/marks/move', [ExamsController::class, 'moveFcsMarks']);
Route::post('admin/exams/marks/delete', [ExamsController::class, 'deleteFcsMarks']);
Route::post('admin/exams/marks/candidate', [ExamsController::class, 'moveMarkCandidate']);
Route::post('admin/exams/marks/duplicate', [ExamsController::class, 'duplicateMark']);
Route::post('admin/exams/marks/second-examiner', [ExamsController::class, 'secondEntryExaminer']);
Route::post('admin/exams/marks/question', [ExamsController::class, 'removeMarkQuestion']);
Route::post('admin/exams/marks/edit', [ExamsController::class, 'editMark']);
// examiners whose marks are not showing, and the reminder e-mail to the ones picked
Route::get('admin/exams/missing_marks', [\App\Http\Controllers\ExamMissingMarksController::class, 'index']);
Route::post('admin/exams/missing_marks/preview', [\App\Http\Controllers\ExamMissingMarksController::class, 'preview']);
Route::post('admin/exams/missing_marks/send', [\App\Http\Controllers\ExamMissingMarksController::class, 'send']);
Route::post('admin/exams/missing_marks/unavailable', [\App\Http\Controllers\ExamMissingMarksController::class, 'unavailable']);
Route::get('admin/exams/station_results/{candidate_id}/{station_id}', [ExamsController::class, 'viewCandidateStationResult']);
Route::get('admin/exams/gs_station_results/{candidate_id}/{station_id}', [ExamsController::class, 'viewGsStationResult']);
// FCS Programme Results
    Route::get('admin/exams/fcs_cardiothoracic_results', [ExamsController::class, 'cardiothoracicResults']);
    Route::get('admin/exams/fcs_urology_results', [ExamsController::class, 'urologyResults']);
    Route::get('admin/exams/fcs_paediatric_results', [ExamsController::class, 'paediatricResults']);
    Route::get('admin/exams/fcs_ent_results', [ExamsController::class, 'entResults']);
    Route::get('admin/exams/fcs_plastic_surgery_results', [ExamsController::class, 'plasticSurgeryResults']);
    Route::get('admin/exams/fcs_neurosurgery_results', [ExamsController::class, 'neurosurgeryResults']);
    Route::get('admin/exams/fcs_orthopaedics_results', [ExamsController::class, 'orthopaedicsResults']);
    Route::get('admin/exams/fcs_paediatric_ortho_results', [ExamsController::class, 'paediatricOrthopaedicsResults']);

// FCS Station Results
    Route::get('admin/exams/fcs-station-results/{candidate_id}/{station_id}/{exam_format}/{table}', [ExamsController::class, 'viewFcsStationResults']);

// Examiner → Candidate results (AJAX JSON)
Route::get('admin/exams/examiner/{examiner_id}/candidate/{candidate_id}/results', [ExamsController::class, 'examinerCandidateResults'])->name('examiner.candidate.results');

// Delete / reset routes
Route::post('admin/exams/examiner/{id}/reset-confirmation', [ExamsController::class, 'resetExaminerConfirmation'])->name('examiner.reset.confirmation');
Route::post('admin/exams/examiner/{id}/destroy',            [ExamsController::class, 'destroyExaminer'])->name('examiner.destroy');
Route::post('admin/exams/examiner/{id}/notes', [AssociateNoteController::class,'store'])->name('examiner.notes.store')->defaults('type', 'examiner');
Route::post('admin/exams/examiner/notes/{noteId}/delete', [AssociateNoteController::class,'destroy'])->name('examiner.notes.destroy')->defaults('type', 'examiner');
Route::post('admin/exams/attendance/date/destroy',          [ExamsController::class, 'destroyAttendanceByDate'])->name('attendance.destroy.date');
Route::post('admin/exams/attendance/{id}/destroy',          [ExamsController::class, 'destroyAttendanceRecord'])->name('attendance.destroy.record');


// Attendance list page
Route::get('admin/exams/attendance', [ExamsController::class, 'attendanceList'])->name('exams.attendance.list');
// Manage participation history (from view_examiner modal)
Route::post('admin/exams/manage-participation/{examiner_id}', [ExamsController::class, 'manageParticipation'])->name('exams.manage.participation');
Route::post('admin/exams/examiner/{id}/upload-cv',    [ExamsController::class, 'uploadCv'])->name('examiner.upload.cv');
Route::post('admin/exams/examiner/{id}/upload-photo', [ExamsController::class, 'uploadPhoto'])->name('examiner.upload.photo');
Route::post('admin/exams/examiner/{id}/memo',         [ExamsController::class, 'saveMemo'])->name('examiner.save.memo');
Route::post('admin/exams/examiner/{id}/documents',              [ExamsController::class, 'uploadDocument'])->name('examiner.upload.document');
Route::post('admin/exams/examiner/{id}/documents/{docId}/delete', [ExamsController::class, 'deleteDocument'])->name('examiner.delete.document');
Route::get('admin/exams/mass-update-specialty',       [ExamsController::class, 'massUpdateSpecialtyForm'])->name('exams.mass.specialty');
Route::post('admin/exams/mass-update-specialty',      [ExamsController::class, 'massUpdateSpecialtyProcess'])->name('exams.mass.specialty.process');
// Designation options admin
Route::get('admin/settings/designations',             [ExamsController::class, 'designationsIndex'])->name('admin.designations');
Route::post('admin/settings/designations',            [ExamsController::class, 'designationsStore'])->name('admin.designations.store');
Route::get('admin/settings/designations/{id}/delete', [ExamsController::class, 'designationsDelete'])->name('admin.designations.delete');
// Show attendance confirmation page (GET)
Route::get('admin/exams/confirm-attendance/{examiner_id}', [ExamsController::class, 'showAttendanceConfirmation'])->name('exams.confirm.attendance');
// Register attendance via Form (POST) - with CSRF protection
Route::post('admin/exams/confirm-attendance-registration/{examiner_id}', [ExamsController::class, 'confirmAttendanceRegistration'])->name('exams.register.attendance');
// Add these routes to your routes/web.php file (or wherever your admin routes are defined)
Route::get('admin/exams/visual_report', [ExamsController::class, 'generateVisualReport'])->name('admin.exams.visual_report');
Route::get('admin/exams/export_report_csv', [ExamsController::class, 'exportReportCSV'])->name('admin.exams.export_report_csv');



//Promotion Route
Route::get('admin/associates/promotion/promote_trainees',     [PromotionController::class,'promotion']);
Route::get('admin/associates/promotion/promote_candidates',   [PromotionController::class,'cadidatesPromotion']);
Route::post('admin/associates/promotion/promote_trainees',    [PromotionController::class,'update']);
Route::get('admin/associates/promotion/promote-to-candidates',[PromotionController::class,'promoteToCandidate']);
Route::post('admin/associates/promotion/promote-to-candidates',[PromotionController::class,'promoteToCandidate_post']);
Route::get('admin/associates/promotion/trainees-preview',      [PromotionController::class,'traineesPreview']);


});


Route::group(['middleware' => 'trainee'], function(){

    Route::get('trainee/dashboard ', [DashboardController::class,'dashboard']);

});

//Examiner Routes
Route::group(['middleware' => 'examiner'], function(){

    Route::get('examiner/dashboard ', [DashboardController::class,'examinerform'])->name('dashboard');
    Route::get('examiner/examiner_form ', [CandidatesController::class,'mcsexaminerform']);
    Route::get('examiner/exam-status', [CandidatesController::class,'examStatus']);
    Route::get('examiner/general_surgery ', [CandidatesController::class,'gsexaminerform']);

    // Separate routes for question-based and FCS results viewing
    Route::get('examiner/view_results/{candidate_id}/{station_id}', [CandidatesController::class, 'viewCandidateResults'])->name('examiner.view.results');
    Route::get('examiner/view_fcs_results/{candidate_id}', [CandidatesController::class, 'viewFcsResults'])->name('examiner.view.fcs.results');

    Route::get('examiner/results', [CandidatesController::class,'results']);

    // Separate resubmit routes for question-based and FCS
    Route::get('examiner/resubmit/{candidate_id}/{station_id}', [CandidatesController::class, 'resubmit'])->name('examiner.resubmit');
    Route::post('examiner/resubmit/{candidate_id}/{station_id}', [CandidatesController::class, 'updateEvaluation'])->name('candidateform.update');

    Route::post('examiner/examiner_form', [CandidatesController::class, 'storeEvaluation'])->name('examiner.add');
    Route::post('examiner/general_surgery', [CandidatesController::class, 'storegsEvaluation'])->name('gs.add');
    Route::get('examiner/profile_settings', [ExamsController::class, 'examinerProfile'])->name('examiner.profile');
    Route::post('examiner/password/update', [ExamsController::class, 'examinerChangePassword'])->name('examiner.password.update');
    Route::get('/get-candidates', [CandidatesController::class, 'getGsCandidatesByGroup']);
    Route::get('/get-mcs-candidates/{groupId}', [CandidatesController::class, 'getMcsCandidatesByGroup']);
    Route::get('/examiner/examined/{kind}', [CandidatesController::class, 'examinedMarks'])->name('examiner.examined');
    Route::get('/get-gs-candidates/{groupId}', [CandidatesController::class, 'getGsCandidatesByGroup']);
    Route::get('examiner/edit_info/{id}', [ExamsController::class, 'examinerEdit'])->name('examiner.edit');
    Route::post('examiner/edit_info/{id}', [ExamsController::class, 'examinerUpdate'])->name('examiner.selfUpdate');
    Route::get('examiner/badge', [ExamsController::class, 'examinerBadge'])->name('examiner.badge');
    // Examiner Training course (content/progress via cosecsa-api internal/learning/*)
    Route::prefix('examiner/learning')->name('examiner.learning')->controller(\App\Http\Controllers\Learning\ExaminerLearningController::class)->group(function () {
        Route::get('/', 'cover');
        Route::get('certificate', 'certificate')->name('.certificate');
        Route::get('certificate/modal', 'certificateModal')->name('.certificate.modal');
        Route::get('{slug}', 'module')->name('.module');
        Route::post('{slug}/next', 'advance')->name('.advance');
        Route::post('{slug}/topics', 'topicsRead')->name('.topics');
        Route::get('{slug}/quiz', 'quiz')->name('.quiz');
        Route::post('{slug}/quiz', 'submit')->name('.submit');
        Route::post('{slug}/quiz/check', 'check')->name('.check');
        Route::get('{slug}/quiz/result', 'result')->name('.result');
    });

    // Exam type selection pages
    Route::get('examiner/cardiothoracic', [CandidatesController::class, 'cardiothoracicSelection'])->name('examiner.cardiothoracic');
    Route::get('examiner/urology', [CandidatesController::class, 'urologySelection'])->name('examiner.urology');
    Route::get('examiner/paediatric', [CandidatesController::class, 'paediatricSelection'])->name('examiner.paediatric');
    Route::get('examiner/orthopaedic', [CandidatesController::class, 'orthopaedicSelection'])->name('examiner.orthopaedic');
    Route::get('examiner/ent', [CandidatesController::class, 'entSelection'])->name('examiner.ent');
    Route::get('examiner/plastic_surgery', [CandidatesController::class, 'plasticSurgerySelection'])->name('examiner.plastic_surgery');
    Route::get('examiner/neurosurgery', [CandidatesController::class, 'neurosurgerySelection'])->name('examiner.neurosurgery');
    Route::get('examiner/paediatric_orthopaedics', [CandidatesController::class, 'paediatricOrthopaedicsSelection'])->name('examiner.paediatric_orthopaedics');

    // Exam forms - Clinical
    Route::get('examiner/cardiothoracic/clinical', [CandidatesController::class, 'cardiothoracicClinicalForm'])->name('examiner.cardiothoracic.clinical');
    Route::get('examiner/urology/clinical', [CandidatesController::class, 'urologyClinicalForm'])->name('examiner.urology.clinical');
    Route::get('examiner/paediatric/clinical', [CandidatesController::class, 'paediatricClinicalForm'])->name('examiner.paediatric.clinical');
    Route::get('examiner/ent/clinical', [CandidatesController::class, 'entClinicalForm'])->name('examiner.ent.clinical');
    Route::get('examiner/plastic_surgery/clinical', [CandidatesController::class, 'plasticSurgeryClinicalForm'])->name('examiner.plastic_surgery.clinical');
    Route::get('examiner/neurosurgery/clinical', [CandidatesController::class, 'neurosurgeryClinicalForm'])->name('examiner.neurosurgery.clinical');
    Route::get('examiner/orthopaedic/clinical', [CandidatesController::class, 'orthopaedicClinicalForm'])->name('examiner.orthopaedic.clinical');
    Route::get('examiner/paediatric_orthopaedics/clinical', [CandidatesController::class, 'paediatricOrthopaedicsClinicalForm'])->name('examiner.paediatric_orthopaedics.clinical');

    // Exam forms - Viva
    Route::get('examiner/cardiothoracic/viva', [CandidatesController::class, 'cardiothoracicVivaForm'])->name('examiner.cardiothoracic.viva');
    Route::get('examiner/urology/viva', [CandidatesController::class, 'urologyVivaForm'])->name('examiner.urology.viva');
    Route::get('examiner/paediatric/viva', [CandidatesController::class, 'paediatricVivaForm'])->name('examiner.paediatric.viva');
    Route::get('examiner/ent/viva', [CandidatesController::class, 'entVivaForm'])->name('examiner.ent.viva');
    Route::get('examiner/plastic_surgery/viva', [CandidatesController::class, 'plasticSurgeryVivaForm'])->name('examiner.plastic_surgery.viva');
    Route::get('examiner/orthopaedic/viva', [CandidatesController::class, 'orthopaedicVivaForm'])->name('examiner.orthopaedic.viva');
    Route::get('examiner/neurosurgery/viva', [CandidatesController::class, 'neurosurgeryVivaForm'])->name('examiner.neurosurgery.viva');
    Route::get('examiner/paediatric_orthopaedics/viva', [CandidatesController::class, 'paediatricOrthopaedicsVivaForm'])->name('examiner.paediatric_orthopaedics.viva');

    // FCS Resubmit routes
    Route::get('examiner/fcs-resubmit/{candidate_id}', [CandidatesController::class, 'showFcsResubmitSelection'])->name('examiner.fcs.resubmit.selection');
    Route::get('examiner/fcs-resubmit/{candidate_id}/{exam_format}/{station?}', [CandidatesController::class, 'showFcsResubmitForm'])->name('examiner.fcs.resubmit.form')->where('station', '[0-9]+');
    Route::post('examiner/fcs-resubmit/{candidate_id}', [CandidatesController::class, 'updateEvaluationFcs'])->name('examiner.update_evaluation.fcs');

    // Form submission routes
    Route::post('examiner/submit-exam', [CandidatesController::class, 'submitExamEvaluation'])->name('examiner.submit.exam');

    // Offline marking support: what to cache, and a fresh CSRF token for syncing queued marks
    Route::get('examiner/offline/manifest', [\App\Http\Controllers\ExaminerOfflineController::class, 'manifest'])->name('examiner.offline.manifest');
    Route::get('examiner/offline/token', [\App\Http\Controllers\ExaminerOfflineController::class, 'token'])->name('examiner.offline.token');

    // Get candidates by group for specific exam
    Route::get('get-exam-candidates/{examType}/{groupId}', [CandidatesController::class, 'getExamCandidatesByGroup']);

});

Route::get('examiner/confirm-attendance/{examiner_id}', [ExamsController::class, 'showExaminerAttendanceConfirmation'])->name('examiner.confirm.attendance');
Route::post('examiner/confirm-attendance-registration/{examiner_id}', [ExamsController::class, 'confirmExaminerAttendanceRegistration'])->name('examiner.register.attendance');

// Candidate / Programme Director / Country Representative / Member dashboards
Route::group(['middleware' => 'portal:3'], function () {
    Route::get('candidate/dashboard', [\App\Http\Controllers\PortalController::class, 'candidate'])->name('candidate.dashboard');
});
Route::group(['middleware' => 'portal:4'], function () {
    Route::get('programme-director/dashboard', [\App\Http\Controllers\PortalController::class, 'programmeDirector'])->name('programme-director.dashboard');

    // Applications shared with a Programme Director where their country has no working Country Representative (the API decides who and which).
    $review = \App\Http\Controllers\ApplicationReviewController::class;
    Route::get('programme-director/applications', [$review, 'queue'])->name('programme-director.applications');
    Route::get('programme-director/applications/file/{fileId}', [$review, 'file'])->whereNumber('fileId')->name('programme-director.applications.file');
    Route::post('programme-director/applications/tour/seen', [$review, 'tourSeen'])->name('programme-director.applications.tour.seen');
    Route::post('programme-director/applications/undo/{reviewId}', [$review, 'undo'])->whereNumber('reviewId')->name('programme-director.applications.undo');
    Route::get('programme-director/applications/{id}', [$review, 'show'])->whereNumber('id')->name('programme-director.applications.show');
    Route::post('programme-director/applications/{id}/decision', [$review, 'decide'])->whereNumber('id')->name('programme-director.applications.decide');
    Route::post('programme-director/applications/{id}/refresh', [$review, 'refresh'])->whereNumber('id')->name('programme-director.applications.refresh');
});
Route::group(['middleware' => 'portal:5'], function () {
    Route::get('country-rep/dashboard', [\App\Http\Controllers\PortalController::class, 'countryRep'])->name('country-rep.dashboard');

    // Reviewing applications from Salesforce inside the MIS (their own countries only; the API re-checks).
    $review = \App\Http\Controllers\ApplicationReviewController::class;
    Route::get('country-rep/applications', [$review, 'queue'])->name('country-rep.applications');
    Route::get('country-rep/applications/file/{fileId}', [$review, 'file'])->whereNumber('fileId')->name('country-rep.applications.file');
    Route::post('country-rep/applications/tour/seen', [$review, 'tourSeen'])->name('country-rep.applications.tour.seen');
    Route::post('country-rep/applications/undo/{reviewId}', [$review, 'undo'])->whereNumber('reviewId')->name('country-rep.applications.undo');
    Route::get('country-rep/applications/{id}', [$review, 'show'])->whereNumber('id')->name('country-rep.applications.show');
    Route::post('country-rep/applications/{id}/decision', [$review, 'decide'])->whereNumber('id')->name('country-rep.applications.decide');
    Route::post('country-rep/applications/{id}/refresh', [$review, 'refresh'])->whereNumber('id')->name('country-rep.applications.refresh');
});
Route::group(['middleware' => 'portal:8'], function () {
    Route::get('member/dashboard', [\App\Http\Controllers\PortalController::class, 'member'])->name('member.dashboard');
});

// Fellow Routes
Route::group(['middleware' => 'fellow'], function () {
    Route::get('fellow/dashboard', [DashboardController::class, 'dashboard'])->name('fellow.dashboard');
    Route::get('fellow/change_password', [UserController::class, 'changePassword']);
    Route::post('fellow/change_password', [UserController::class, 'updatePassword']);
});

