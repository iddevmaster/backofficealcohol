<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use Illuminate\Http\Request;
use App\Models\{Role, Permission, User, Organization};
use Spatie\Permission\PermissionRegistrar;
use App\Http\Requests\RoleRequest;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RoleController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list roles', only: ['index']),
            new Middleware('permission:create roles', only: ['create']),
            new Middleware('permission:store roles', only: ['store']),
            new Middleware('permission:edit roles', only: ['edit']),
            new Middleware('permission:update roles', only: ['update']),
            new Middleware('permission:show roles', only: ['show']),
            new Middleware('permission:delete roles', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function dashboard(Request $request)
    {


        $q = (string) $request->get('q', '');

        $roles = $this->visibleRoles()
            ->when($q, function ($query) use ($q) {
                $query->where(fn($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('guard_name', 'like', "%{$q}%"));
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
        $permissions = $this->grantablePermissions();
        return view('access.index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'guards' => ['web', 'api'],
            'orgs' => $this->selectableOrganizations(),
            // ตัวอย่าง (เลือกผู้ใช้เป้าหมายหากมี)
            'targetUser' => null,
            'userRoleIds' => [],
        ]);
    }

    public function index(Request $request)
    {
        $roles = $this->visibleRoles()
            ->when($request->q, fn($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->orderByDesc('id')->paginate(10)->withQueryString();
        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        return view('roles.create', [
            'permissions' => $this->grantablePermissions(),
            'guards' => ['web', 'api'],
            'orgs' => $this->selectableOrganizations(),
        ]);
    }

    public function store(RoleRequest $request)
    {
        $data = $request->validated();
        $perms = $data['permissions'] ?? [];
        unset($data['permissions']);

        if ($this->isCompanyUser()) {
            $this->ensureOwnCompany(auth()->user()->org_id);
            $data['org_id'] = auth()->user()->org_id;
            $perms = array_values(array_intersect($perms, $this->grantablePermissions()->pluck('id')->all()));
        }

        $role = Role::create($data);
        if ($perms)
            $role->permissions()->sync($perms);
        $this->forgetPermissionCache();
        return redirect()->route('access.dashboard')->with('success', 'สร้าง Role สำเร็จ');
    }

    public function show(Role $role)
    {
        $this->ensureOwnCompany($role->org_id);
        $role->load('permissions');
        return view('roles.show', compact('role'));
    }

    public function edit(Role $role)
    {
        $this->ensureOwnCompany($role->org_id);
        $permissions = $this->grantablePermissions();
        $role->load('permissions');
        $selected = $role->permissions->pluck('id')->toArray();
        return view('roles.edit', [
            'role' => $role,
            'permissions' => $permissions,
            'guards' => ['web', 'api'],
            'selected' => $selected,
            'orgs' => $this->selectableOrganizations(),
        ]);
    }

    public function update(RoleRequest $request, Role $role)
    {
        $this->ensureOwnCompany($role->org_id);

        $data = $request->validated();
        $perms = $data['permissions'] ?? [];
        unset($data['permissions']);

        if ($this->isCompanyUser()) {
            $data['org_id'] = $role->org_id;
            $held = $this->grantablePermissions()->pluck('id')->all();
            // สิทธิ์ที่ผู้แก้ไขไม่มี ให้คงไว้ตามเดิม
            $kept = array_diff($role->permissions()->pluck('permissions.id')->all(), $held);
            $perms = array_values(array_merge(array_intersect($perms, $held), $kept));
        }

        $role->update($data);
        $role->permissions()->sync($perms);
        $this->forgetPermissionCache();

        return redirect()->route('access.dashboard')
            ->with('success', 'บันทึกการแก้ไขแล้ว');
    }

    public function destroy(Role $role)
    {
        $this->ensureOwnCompany($role->org_id);
        $role->delete();
        $this->forgetPermissionCache();
        return redirect()->route('access.dashboard')->with('success', 'ลบ Role แล้ว');
    }

    private function visibleRoles()
    {
        return Role::withCount('permissions')->with('organization')
            ->when($this->isCompanyUser(), fn($q) => $q->where('org_id', auth()->user()->org_id ?: 0));
    }

    /** เจ้าหน้าที่บริษัทมอบได้เฉพาะสิทธิ์ที่ตัวเองมี */
    private function grantablePermissions()
    {
        return Permission::query()
            ->when($this->isCompanyUser(), fn($q) => $q->whereIn('id', auth()->user()->getAllPermissions()->pluck('id')))
            ->orderBy('name')
            ->get();
    }

    private function selectableOrganizations()
    {
        // เจ้าหน้าที่บริษัทไม่ต้องเลือก ระบบผูกกับบริษัทของตัวเองให้
        return $this->isCompanyUser() ? collect() : Organization::orderBy('name')->get(['id', 'name']);
    }

    // Role ของแอปไม่ได้ล้าง cache ของ spatie เอง ถ้าไม่ล้าง สิทธิ์ใหม่จะยังไม่มีผล
    private function forgetPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    // มอบ role ให้ผู้ใช้ (ตัวอย่าง)
    public function syncUserRoles(Request $request, User $user)
    {
        $ids = $request->input('roles', []);
        $user->roles()->sync($ids);
        return back()->with('success', 'อัปเดต Roles ให้ผู้ใช้แล้ว');
    }
}
