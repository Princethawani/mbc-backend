<?php

namespace App\Http\Controllers;

use Exception;
use App\Helpers\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    //
    public function index(Request $request) {
        if($request->ajax()) {
            $totalPermissions = DB::table('role_has_permissions')
                ->selectRaw("COUNT(*)")
                ->whereColumn('role_id',  "roles.id");

            $totalUsers = DB::table('model_has_roles')
                ->selectRaw("COUNT(*)")
                ->whereColumn('role_id',  "roles.id");

            $roles = Role::select("roles.*")
                ->selectSub($totalPermissions, "total_permissions")
                ->selectSub($totalUsers, "total_users")
                ->get()->toArray();

            $total = count($roles);

            return Helper::dataTableResponse(
                $roles, "{$total}", "{$total}",
                isset($request->draw) ?? ''
            );
        }
        return view('access_control.role.index');
    }

    public function permissions(Request $request, $role_id="") {
        $role = Role::findById((int) $request->role_id, "web");

        if($request->ajax()) {
            $rolePermissions = $role->permissions()->get()->toArray();

            $total = count($rolePermissions);

            return Helper::dataTableResponse(
                $rolePermissions, "{$total}", "{$total}",
                isset($request->draw) ?? ''
            );
        }
        return view('access_control.role.permissions', compact("role"));
    }

    public function removePermission(Request $request) {
        try {
            if(empty($request->permission_id) || empty($request->role_id)) {
                throw new Exception("oops something went wrong");
            }

            $permission = Permission::findById((int) $request->permission_id, 'web');

            $role = Role::findById((int) $request->role_id, 'web');

            $role->revokePermissionTo($permission);
        }
        catch (Exception $exception) {
            return redirect()->back()->withErrors(['exception'=> $exception->getMessage()]);
        }

        return redirect()->back()->with('message', "{$permission->name} permission has been removed from {$role->name} role successfully");
    }

    public function assignPermissionsForm(Request $request) {
        try {
            if(empty($request->role_id)) {
                throw new Exception("oops something went wrong");
            }

            $role = Role::findById((int) $request->role_id, 'web');

            $assignedPermissions = $role->permissions()->get();

            $unAssignedPermissions = Permission::whereNotIn('id', $assignedPermissions->pluck('id'))->get();
        }
        catch (Exception $exception) {
            return redirect()->back()->withErrors(['exception'=> $exception->getMessage()]);
        }

        return view('access_control.role.assign-permission', compact('assignedPermissions', 'unAssignedPermissions', 'role'));
    }

    public function assignPermissions(Request $request) {

        DB::beginTransaction();
        try {
            if(empty($request->permissions) || empty($request->role_id)) {
                throw new Exception("oops something went wrong");
            }

            $totalPermissions = 0;

            $permissions = $request->permissions;

            $role = Role::findById((int) $request->role_id, "web");

            $role->syncPermissions($permissions);

            DB::commit();
        }
        catch (Exception $exception) {
            DB::rollBack();
            if($request->ajax()) {
                return Helper::apiResponse(0, $exception->getMessage(), HTTP_FAILED);
            }
            return redirect()->back()->withErrors(['exception'=> $exception->getMessage()]);
        }

        if($request->ajax()) {
            return Helper::apiResponse(1, "{$totalPermissions} permissions have been assigned to {$role->name} role successfully", HTTP_SUCCESS, ['url'=>route("role_permissions")."/{$request->role_id}"]);
        }
        return redirect(route("role_permissions")."/{$request->role_id}")->with('message', "{$totalPermissions} permissions have been assigned to {$role->name} role successfully");

    }
}
