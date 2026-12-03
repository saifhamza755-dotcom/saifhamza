<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PlatformRoleController extends Controller
{
    /** يعرض كتالوج الأدوار والصلاحيات للمدير فقط. */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);

        return response()->json([
            'roles' => Role::with('permissions')->orderBy('id')->get()->map(fn (Role $role) => $this->roleData($role)),
            'permissions' => Permission::orderBy('group')->orderBy('name_ar')->get()->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'key' => $permission->key,
                'name' => $permission->name_ar,
                'group' => $permission->group,
            ]),
        ]);
    }

    /** يحفظ اسم الدور وقائمة صلاحياته مع حماية صلاحيات مدير النظام الأساسية. */
    public function update(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->hasPermission('roles.manage'), 403);
        $data = $request->validate([
            'nameAr' => ['required', 'string', 'max:255'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $permissionIds = collect($data['permissions'])->map(fn ($id) => (int) $id)->unique()->values();
        if ($role->key === 'admin') {
            $requiredIds = Permission::whereIn('key', ['users.manage', 'roles.manage'])->pluck('id');
            if ($requiredIds->diff($permissionIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'permissions' => 'لا يمكن إزالة صلاحية إدارة المستخدمين أو إدارة الأدوار من مدير النظام.',
                ]);
            }
        }

        $role->update(['name_ar' => trim($data['nameAr'])]);
        $role->permissions()->sync($permissionIds);
        $this->audit($request, 'roles.permissions_updated', $role, ['permissions' => $permissionIds->count()]);

        return response()->json(['role' => $this->roleData($role->fresh('permissions'))]);
    }

    private function roleData(Role $role): array
    {
        return [
            'id' => $role->id,
            'key' => $role->key,
            'name' => $role->name_ar,
            'scope' => $role->scope,
            'isSystem' => $role->is_system,
            'permissionIds' => $role->permissions->pluck('id')->values(),
        ];
    }

    private function audit(Request $request, string $action, Role $role, array $metadata): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'target_type' => Role::class,
            'target_id' => $role->id,
            'metadata' => $metadata + ['role' => $role->key],
            'ip_address' => $request->ip(),
        ]);
    }
}
