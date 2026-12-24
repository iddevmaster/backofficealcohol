<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use Illuminate\Http\Request;
use App\Models\{Role, Permission, User};
use App\Http\Requests\RoleRequest;

class RoleUserController extends Controller
{
    use ScopesToCompany;

    /**
     * Display a listing of the resource.
     */
      public function index(Request $request) {

        $q = (string) $request->get('q', '');
        $orgId = auth()->user()->org_id ?? null;
        $roles = Role::withCount('permissions')
        ->when($orgId, fn($qq) => $qq->where('org_id', $orgId))
          ->when($request->q, fn($q)=>$q->where('name','like',"%{$request->q}%"))
          
          ->orderByDesc('id')->paginate(10)->withQueryString();
        return view('rolesUser.index', compact('roles','q'));




    }

    public function create() {
        $permissions = Permission::orderBy('name')->get();
        $orgId = auth()->user()->org_id ?? null;
        return view('rolesUser.create', ['permissions'=>$permissions, 'guards'=>['web','api'],'org_id' =>$orgId]);
    }

    public function store(RoleRequest $request) {
        $data = $request->validated();
        $perms = $data['permissions'] ?? [];
        unset($data['permissions']);
        if ($this->isCompanyUser()) {
            $data['org_id'] = auth()->user()->org_id;
            $perms = array_values(array_intersect($perms, auth()->user()->getAllPermissions()->pluck('id')->all()));
        }
        $role = Role::create($data);
        if ($perms) $role->permissions()->sync($perms);
        return redirect()->route('rolesUser.index')->with('success','สร้าง Role สำเร็จ');
    }

    public function show(Role $role) {
        $this->ensureOwnCompany($role->org_id);
        $role->load('permissions');
       
        return view('rolesUser.show', compact('role'));
    }

    public function edit(Role $role) {


        $orgId = auth()->user()->org_id ?? null;
        $checkorg = Role::where('id',$role->id)->first();
        if($orgId != $checkorg->org_id){
           return redirect()->route('rolesUser.index')->with('error','ไม่อนุญาต');
        }
        $permissions = Permission::orderBy('name')->get();
        $role->load('permissions');
        $selected = $role->permissions->pluck('id')->toArray();
        return view('rolesUser.edit', [
          'role'=>$role, 'permissions'=>$permissions, 'guards'=>['web','api'], 'selected'=>$selected
        ]);
    }

    public function update(RoleRequest $request, Role $role) {
        $this->ensureOwnCompany($role->org_id);
    
        $data = $request->validated();
        $perms = $data['permissions'] ?? [];
        unset($data['permissions']);
        if ($this->isCompanyUser()) {
            $data['org_id'] = $role->org_id;
            $held = auth()->user()->getAllPermissions()->pluck('id')->all();
            $perms = array_values(array_merge(array_intersect($perms, $held), array_diff($role->permissions()->pluck('permissions.id')->all(), $held)));
        }
      
        $role->update($data);
        $role->permissions()->sync($perms);
  
        return redirect()->route('rolesUser.index')
       ->with('success', 'บันทึกการแก้ไขแล้ว');
    }

    public function destroy(Role $role) {
        $this->ensureOwnCompany($role->org_id);
        $role->delete();
        return redirect()->route('rolesUser.index')->with('success','ลบ Role แล้ว');
    }

    // มอบ role ให้ผู้ใช้ (ตัวอย่าง)
    public function syncUserRoles(Request $request, User $user) {
        $ids = $request->input('roles', []);
        $user->roles()->sync($ids);
        return back()->with('success','อัปเดต Roles ให้ผู้ใช้แล้ว');
    }
}
