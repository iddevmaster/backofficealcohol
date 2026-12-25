<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use Illuminate\Http\Request;
use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Branches;
use App\Models\Organization;

class DepartmentUserController extends Controller
{
    use ScopesToCompany;

    /**
     * Display a listing of the resource.
     */
   public function index(Request $request): View
    {

    

$orgId = auth()->user()->org_id ?? null;
$q     = request('q');

$departments = Department::with('branches')
    ->when($orgId, fn($qq) => $qq->whereRelation('branches', 'org_id', $orgId))
    ->when($q, function ($query) use ($q) {
        $query->where(function ($w) use ($q) {
            $w->where('dpm_id', 'like', "%{$q}%")
              ->orWhere('name',   'like', "%{$q}%")
              ->orWhere('brn_id', 'like', "%{$q}%")
              ->orWhereHas('branches', function ($b) use ($q) {
                  $b->where('id',   'like', "%{$q}%")
                    ->orWhere('name','like', "%{$q}%");
              });
        });
    })
    ->orderByDesc('id')
    ->paginate(10)
    ->withQueryString();
        return view('departmentsUser.index', compact('departments', 'q'));
    }

     public function create(): View
    {
        $department = new Department();
        $orgId = auth()->user()->org_id ?? null;
        $branches = Branches::where('org_id',$orgId)->orderBy('name')->get();

        return view('departmentsUser.create', compact('department', 'branches'));
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $this->ensureOwnCompany(Branches::find($request->validated('brn_id'))?->org_id);

        $data = $request->validated();
        $data['dpm_id'] = Department::nextCode(Organization::findOrFail(Branches::findOrFail($data['brn_id'])->org_id));
        Department::create($data);
        return redirect()->route('departmentsUser.index')->with('success', 'บันทึกข้อมูลสำเร็จ');
    }

    public function show(Department $department): View
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        return view('departmentsUser.show', compact('department'));
    }

    public function edit(Department $department): View|RedirectResponse
    {
       
        $orgId = auth()->user()->org_id ?? null;
        $branches = Branches::where('org_id',$orgId)->orderBy('name')->get();
        $checkorg = Branches::where('id',$department->brn_id)->first();
        if($orgId != $checkorg->org_id){
           return redirect()->route('departmentsUser.index')->with('error','ไม่อนุญาต');
        }
        return view('departmentsUser.edit', compact('department', 'branches'));
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        $this->ensureOwnCompany(Branches::find($request->validated('brn_id'))?->org_id);
        $department->update($request->validated());
        return redirect()->route('departmentsUser.index')->with('success', 'อัปเดตข้อมูลสำเร็จ');
    }

    

    public function destroy(Department $department): RedirectResponse
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        $department->delete();
        return redirect()->route('departmentsUser.index')->with('success', 'ลบข้อมูลสำเร็จ');
    }
}
