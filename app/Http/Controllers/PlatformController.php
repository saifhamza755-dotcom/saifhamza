<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformController extends Controller
{
    /** يبني صفحة المنصة ويحقن إعدادات JavaScript وبيانات التكليف الفعّال. */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $assignments = $user?->activeAssignments()->with(['role.permissions', 'university', 'college'])->get() ?? collect();
        $assignment = $assignments->first();
        if ($assignment && ! $request->session()->has('active_assignment_id')) {
            $request->session()->put('active_assignment_id', $assignment->id);
        }

        $platformUser = $user && $assignment ? [
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $assignment->role->key,
            'permissions' => $assignment->role->permissions->pluck('key')->values(),
            'universityId' => $assignment->university_id ? 'u'.$assignment->university_id : '',
            'collegeId' => $assignment->college_id ? 'c'.$assignment->college_id : '',
            'mustChange' => $user->must_change_password,
            'activeAssignmentId' => $assignment->id,
            'assignments' => $assignments->map(fn ($item) => [
                'id' => $item->id,
                'role' => $item->role->key,
                'roleName' => $item->role->name_ar,
                'universityId' => $item->university_id ? 'u'.$item->university_id : '',
                'universityName' => $item->university?->name_ar,
                'collegeId' => $item->college_id ? 'c'.$item->college_id : '',
                'collegeName' => $item->college?->name_ar,
            ])->values(),
        ] : null;

        return view('platform.index', [
            'platformConfig' => [
                'user' => $platformUser,
                'loginUrl' => route('platform.session.store'),
                'logoutUrl' => route('platform.session.destroy'),
                'logoutPageUrl' => route('platform.session.destroy-page'),
                'directoryUrl' => route('platform.api.directory'),
                'usersUrl' => url('/platform/api/users'),
                'institutionsUrl' => url('/platform/api/institutions'),
                'collegeQualityManagersUrl' => url('/platform/api/college-quality-managers'),
                'qualityUrl' => url('/platform/api/quality'),
                'assessmentsUrl' => url('/platform/api/assessments'),
                'universityReportsUrl' => url('/platform/api/university-reports'),
                'evaluationTeamsUrl' => url('/platform/api/evaluation-teams'),
                'externalEvaluationsUrl' => url('/platform/api/external-evaluations'),
                'improvementUrl' => url('/platform/api/improvement-actions'),
                'accreditationUrl' => url('/platform/api/accreditation-requests'),
                'reportsUrl' => url('/platform/api/reports'),
                'reportDownloadUrl' => url('/platform/api/reports/download'),
                'reportSummaryDownloadUrl' => url('/platform/api/reports/download/summary'),
                'activityUrl' => url('/platform/api/activity'),
                'accountRequestsUrl' => url('/platform/api/account-requests'),
                'passwordResetRequestsUrl' => url('/platform/api/password-reset-requests'),
                'profileUrl' => url('/platform/api/profile'),
                'rolesUrl' => url('/platform/api/roles'),
                'csrfToken' => csrf_token(),
                'sessionExpired' => (bool) $request->session()->get('session_expired'),
            ],
        ]);
    }
}
