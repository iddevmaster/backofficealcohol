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

class UsersByUsersController extends Controller
{
    use ScopesToCompany;

    /**
     * Display a listing of the resource.
     */
      public function index(Request $request)
    {
      

    $q = (string) $request->get('q', '');
    $orgId = auth()->user()->org_id ?? null;

$users = User::query()
    ->with('role','organize') // ผูก role มาพร้อมกัน ป้องกัน N+1
    ->when($orgId, fn($qq) => $qq->where('org_id', $orgId))
    ->when($q, function ($qr) use ($q) {
        $qr->where(function ($w) use ($q) {
            $w->where('username', 'like', "%{$q}%")
              ->orWhere('first_name', 'like', "%{$q}%")
              ->orWhere('last_name', 'like', "%{$q}%")
              ->orWhere('role_id', 'like', "%{$q}%")
              ->orWhere('org_id', 'like', "%{$q}%");
        });
    })
    ->latest('id')
    ->paginate(10)
    ->withQueryString();

        return view('usersUser.index', compact('users','q'));
    }

    public function create()
    {
    
         $orgId = auth()->user()->org_id ?? null;
         return view('users.create', [
        'roles' => Role::where('org_id',$orgId)->orderBy('name')->get(),
        'orgs'  => Organization::where('id',$orgId)->orderBy('id')->get(),
        'departments'  => Department::orderBy('name')->get(),
        'prefixs'  => Prefixes::orderBy('id')->get(),
    ]);
    }

    public function store(UserRequest $request)
    {
        $this->ensureOwnCompany($request->validated('org_id'));
        abort_if($this->isCompanyUser() && !Role::where('org_id', auth()->user()->org_id)->whereKey($request->validated('role_id'))->exists(), 403);
        $data = $request->validated();
        $data['status'] = 1;

        User::create($data);

        return redirect()->route('usersUser.index')->with('success','สร้างผู้ใช้สำเร็จ');
    }

    public function show(User $user)
    {
        $this->ensureOwnCompany($user->org_id);
        abort_if($this->isCompanyUser() && $user->hasRole(['super-admin', 'admin']), 403);
        return view('usersUser.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->ensureOwnCompany($user->org_id);
        abort_if($this->isCompanyUser() && $user->hasRole(['super-admin', 'admin']), 403);

   
       $orgId = auth()->user()->org_id ?? null;
        return view('usersUser.edit', [
        'user'  => $user,
        'roles' => Role::where('org_id',$orgId)->orderBy('name')->get(),
        'orgs'  => Organization::where('id',$orgId)->orderBy('id')->get(),
        'departments'  => Department::orderBy('name')->get(),
        'prefixs'  => Prefixes::orderBy('id')->get(),
    ]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->ensureOwnCompany($user->org_id);
        abort_if($this->isCompanyUser() && $user->hasRole(['super-admin', 'admin']), 403);
        $this->ensureOwnCompany($request->validated('org_id'));
        abort_if($this->isCompanyUser() && !Role::where('org_id', auth()->user()->org_id)->whereKey($request->validated('role_id'))->exists(), 403);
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

        return redirect()->route('usersUser.index')->with('success','อัปเดตผู้ใช้สำเร็จ');
    }

    public function destroy(User $user)
    {
        $this->ensureOwnCompany($user->org_id);
        abort_if($this->isCompanyUser() && $user->hasRole(['super-admin', 'admin']), 403);
        $user->delete();
        return redirect()->route('usersUser.index')->with('success','ลบผู้ใช้สำเร็จ');
    }
}
