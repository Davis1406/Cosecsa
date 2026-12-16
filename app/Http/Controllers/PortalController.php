<?php

namespace App\Http\Controllers;

use App\Services\PortalData;
use Illuminate\Support\Facades\Auth;

/**
 * Landing pages for the roles that have no working area of their own in the MIS: Candidate, Programme
 * Director, Country Representative and Member. Each shows that person's own record and what they oversee.
 */
class PortalController extends Controller
{
    public function __construct(private PortalData $data) {}

    public function candidate()
    {
        return $this->show('portal.candidate', 'My Exam Entry', $this->data->candidate(Auth::id()));
    }

    public function member()
    {
        return $this->show('portal.member', 'My Membership', $this->data->member(Auth::id()));
    }

    public function programmeDirector()
    {
        return $this->show('portal.programme-director', 'My Hospital', $this->data->programmeDirector(Auth::id()) + ['reviewShared' => ApplicationReviewController::sharedWithProgrammeDirector()]);
    }

    public function countryRep()
    {
        // Applications from their countries waiting for them (Salesforce writes "Tanzania, United Republic of" where the MIS says "Tanzania")
        $names = \Illuminate\Support\Facades\DB::table('country_reps')->join('countries', 'countries.id', '=', 'country_reps.country_id')
            ->where('country_reps.user_id', Auth::id())->where('country_reps.status', 'active')->pluck('countries.country_name')->all();
        $waiting = $names ? \Illuminate\Support\Facades\DB::table('salesforce_applications')
            ->whereIn('application_stage', ['Application Received', 'In the Approval Process', 'Question'])
            ->whereBetween('date_of_application', ['2026-07-01', '2027-06-30'])
            ->where(function ($q) use ($names) {
                foreach ($names as $n) {
                    $q->orWhere('country', $n)->orWhere('country', 'like', str_replace(['%', '_'], ['\\%', '\\_'], $n) . ',%');
                }
            })->selectRaw("sum(application_stage != 'Question') as todo, sum(application_stage = 'Question') as asked")->first() : null;

        return $this->show('portal.country-rep', 'My Country', $this->data->countryRep(Auth::id()) + ['reviewWaiting' => $waiting]);
    }

    private function show(string $view, string $title, array $data)
    {
        $user = Auth::user();

        return view($view, $data + [
            'header_title' => $title,
            'userRoles' => $user->getRoles(),
            'activeRole' => $user->getActiveRole(),
            'photo' => $user->photoUrl(),
        ]);
    }
}
