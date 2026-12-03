<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlatformSessionController extends Controller
{
    /** يتحقق من بيانات الدخول وينشئ جلسة آمنة ويختار أول تكليف نشط للمستخدم. */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'active' => true,
        ])) {
            return response()->json([
                'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة، أو الحساب معطل.',
            ], 422);
        }

        // Keep the page token valid for the SPA after rotating the session ID.
        $request->session()->regenerate(false);
        /** @var User $user */
        $user = $request->user();
        $assignments = $user->activeAssignments()->with(['role.permissions', 'university', 'college'])->get();
        $assignment = $assignments->first();

        if (! $assignment) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'لا يوجد تكليف فعال لهذا الحساب.',
            ], 403);
        }

        $request->session()->put('active_assignment_id', $assignment->id);

        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'auth.login',
            'metadata' => ['interface' => 'original-spa'],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'csrfToken' => csrf_token(),
            'user' => [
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
            ],
        ]);
    }

    /** ينهي جلسة API الحالية ويزيل بيانات المصادقة من Laravel. */
    public function destroy(Request $request): JsonResponse
    {
        if ($request->user()) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'auth.logout',
                'metadata' => ['interface' => 'original-spa'],
                'ip_address' => $request->ip(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'تم تسجيل الخروج.']);
    }

    /** ينهي الجلسة ثم يعيد المتصفح إلى الصفحة الرئيسية للمنصة. */
    public function destroyPage(Request $request): RedirectResponse
    {
        if ($request->user()) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'auth.logout',
                'metadata' => ['interface' => 'original-spa-page'],
                'ip_address' => $request->ip(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform')->with('session_expired', $request->boolean('expired'));
    }
}
