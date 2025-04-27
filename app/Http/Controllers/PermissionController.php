<?php

namespace App\Http\Controllers;

use Exception;
use App\Helpers\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function index(Request $request) {
        if ($request->ajax()) {
            $permissionsRoles = DB::table('role_has_permissions')
                ->selectRaw("COUNT(*)")
                ->whereColumn('permission_id',  "permissions.id");

            $permissionsUsers = DB::table('model_has_permissions')
                ->selectRaw("COUNT(*)")
                ->whereColumn('permission_id',  "permissions.id");

            $permissions = Permission::select("permissions.*")
                ->selectSub($permissionsRoles, "total_roles")
                ->selectSub($permissionsUsers, "total_users")
                ->get()->toArray();

            $total = count($permissions);

            return Helper::dataTableResponse(
                $permissions, "{$total}", "{$total}",
                isset($request->draw) ? $request->draw : ''
            );
        }
        return view('access_control.permission.index');
    }

    public function create(Request $request) {
        return view('access_control.permission.index');
    }

    public function assignToRole(Request $request) {
        $validation_rules = [
            'permission_id' => 'required|int|exists:permissions,id',
        ];

        $validator = Validator::make(['permission_id'=> $request->permission_id], $validation_rules);

        // Check if there are any errors
        if($validator->fails()) {
            $errors = $validator->errors()->toArray();
            return redirect()->back()->withInput()->with(['error'=> Helper::FirstValidationError($errors)]);
        }

        try {
            $permission_id = $request->permission_id;
            $permission = Permission::findById((int) $permission_id, 'web');

            $assignedRoles = $permission->roles()->get();

            $unAssignedRoles = Role::whereNotIn('id', $assignedRoles->pluck('id'))->get();
        }
        catch (Exception $exception) {
            return view('access_control.error_404', ['error'=> $exception->getMessage()]);
        }
        return view('access_control.permission.assign-to-role', compact('permission', 'assignedRoles', 'unAssignedRoles'));
    }

    public function assignToRoleStore(Request $request) {
        $validation_rules = [
            'permission_id' => 'required|int|exists:permissions,id',
        ];

        $validator = Validator::make(['permission_id'=> $request->permission_id], $validation_rules);

        // Check if there are any errors
        if($validator->fails()) {
            $errors = $validator->errors()->toArray();
            return redirect()->back()->withInput()->with(['error'=> $errors[0][0]]);
        }

        DB::beginTransaction();
        try {
            if(empty($request->permission_id) || empty($request->roles)) {
                throw new Exception("oops something went wrong");
            }

            $totalRoles = 0;
            $permission = Permission::findById($request->permission_id, "web");

            foreach ($request->roles as $role) {
                $roleObj = Role::findById($role, "web");
                $roleObj->givePermissionTo($permission);
            }


//            $permission->ass
//            $role = Role::findById((int) $request->role_id, "web");
//
//            $role->ass($permissions);

            DB::commit();
        }
        catch (Exception $exception) {
            DB::rollBack();
            if($request->ajax()) {
                return Helper::apiResponse(0, $exception->getMessage(), HTTP_FAILED, ['payload'=>$request->all()]);
            }
            return redirect()->back()->withErrors(['exception'=> $exception->getMessage()]);
        }

        if($request->ajax()) {
            return Helper::apiResponse(1, "{$totalPermissions} permissions have been assigned to all roles successfully", HTTP_SUCCESS, ['url'=>route("assign_permission_roles")."/{$request->permission_id}"]);
        }
        return redirect(route("assign_permission_roles")."/{$request->permission_id}")->with('message', "permissions have been assigned to all roles successfully");

    }

    public function assignToUser(Request $request) {
        return view('access_control.permission.index');
    }

    public function assignToUserStore(Request $request) {
        return view('access_control.permission.index');
    }
}
