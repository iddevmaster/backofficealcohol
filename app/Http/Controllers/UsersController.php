<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\Organization;
use App\Models\Prefixes;
use App\Models\Role;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UsersController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list users', only: ['index']),
            new Middleware('permission:create users', only: ['create']),
            new Middleware('permission:store users', only: ['store']),
            new Middleware('permission:edit users', only: ['edit']),
            new Middleware('permission:update users', only: ['update', 'toggleStatus']),
            new Middleware('permission:show users', only: ['show']),
            new Middleware('permission:delete users', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {


        $q = (string) $request->get('q', '');

        $users = User::query()
            ->with('role', 'organize') // ผูก role มาพร้อมกัน ป้องกัน N+1
            ->when($this->isCompanyUser(), fn($qr) => $qr->where('org_id', auth()->user()->org_id ?: 0))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('username', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('role_id', 'like', "%{$q}%")
                        ->orWhere('org_id', 'like', "%{$q}%")
                        // ค้นหาจากชื่่อ role ด้วย
                        ->orWhereHas('role', function ($r) use ($q) {
                            $r->where('name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('organize', function ($s) use ($q) {
                            $s->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'q'));
    }

    private function getRoleName($roleId)
    {
        $role = Role::find($roleId);
        return $role->name;
    }

    /** ตำแหน่งที่ผู้ใช้คนนี้มอบให้เจ้าหน้าที่ได้ */
    private function assignableRoles()
    {
        return Role::query()->when($this->isCompanyUser(), fn($query) => $query
            ->whereNotIn('name', ['super-admin', 'admin'])
            ->where(fn($w) => $w->whereNull('org_id')->orWhere('org_id', auth()->user()->org_id ?: 0)));
    }

    private function ensureAssignableRole($roleId): void
    {
        abort_if($this->isCompanyUser() && !$this->assignableRoles()->whereKey($roleId)->exists(), 403);
    }

    private function ensureManageable(User $user): void
    {
        $this->ensureOwnCompany($user->org_id);
        abort_if($this->isCompanyUser() && $user->hasRole(['super-admin', 'admin']), 403);
    }

    public function create()
    {

        return view('users.create', [
            'roles' => $this->assignableRoles()->orderBy('name')->get(),
            'orgs' => Organization::when($this->isCompanyUser(), fn($q) => $q->where('id', auth()->user()->org_id ?: 0))->orderBy('id')->get(),
            'departments' => Department::orderBy('name')->get(),
            'prefixs' => Prefixes::orderBy('id')->get(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $this->ensureOwnCompany($request->validated('org_id'));
        $this->ensureAssignableRole($request->validated('role_id'));

        $data = $request->validated();
        $data['status'] = 1;

        $newuser = User::create($data);

        if ($newuser && !empty($request->role_id)) {
            $newuser->assignRole($this->getRoleName($request->role_id));
        }

        return redirect()->route('users.index')->with('success', 'สร้างผู้ใช้สำเร็จ');
    }

    public function show(User $user)
    {
        $this->ensureManageable($user);
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->ensureManageable($user);

        return view('users.edit', [
            'user' => $user,
            'roles' => $this->assignableRoles()->orderBy('name')->get(),
            'orgs' => Organization::when($this->isCompanyUser(), fn($q) => $q->where('id', auth()->user()->org_id ?: 0))->orderBy('id')->get(),
            'departments' => Department::orderBy('name')->get(),
            'prefixs' => Prefixes::orderBy('id')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->ensureManageable($user);
        $this->ensureOwnCompany($request->validated('org_id'));
        $this->ensureAssignableRole($request->validated('role_id'));

        $data = $request->validated();
        // ฟอร์มแก้ไขไม่มีช่องสถานะ เปลี่ยนสถานะเฉพาะเมื่อส่งค่ามา
        if ($request->has('status')) {
            $data['status'] = $request->boolean('status');
        }

        // ถ้าไม่กรอกรหัสผ่านใหม่ อย่าทับของเดิม
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        // ตำแหน่งใหม่แทนที่ตำแหน่งเดิม ไม่ใช่เพิ่มซ้อน
        if ($user && !empty($request->role_id)) {
            $user->syncRoles([$this->getRoleName($request->role_id)]);
        }

        return redirect()->route('users.index')->with('success', 'อัปเดตผู้ใช้สำเร็จ');
    }

    public function destroy(User $user)
    {
        $this->ensureManageable($user);
        $user->delete();
        return redirect()->route('users.index')->with('success', 'ลบผู้ใช้สำเร็จ');
    }

    /**
     * Toggle the user's active status.
     */
    public function toggleStatus(User $user)
    {
        $this->ensureManageable($user);
        $user->status = !$user->status;
        $user->save();

        return redirect()->back()->with('success', 'เปลี่ยนสถานะผู้ใช้สำเร็จ');
    }
}
