<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use App\Http\Requests\DepartmentRequest;
use App\Models\Branches;
use App\Models\Department;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DepartmentController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list departments', only: ['index']),
            new Middleware('permission:create departments', only: ['create', 'store']),
            new Middleware('permission:edit departments', only: ['edit', 'update']),
            new Middleware('permission:show departments', only: ['show']),
            new Middleware('permission:delete departments', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $q = (string) $request->get('q', '');

        $departments = Department::with('branches')
            ->when(!$isAdmin, fn($qq) => $qq->whereHas('branches', fn($bq) => $bq->where('org_id', $user->org_id)))
            ->when($q, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('dpm_id', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%")
                        ->orWhereHas('branches', function ($q2) use ($q) {
                            $q2->where('brn_id', 'like', "%{$q}%")
                                ->orWhere('name', 'like', "%{$q}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('departments.index', compact('departments', 'q'));
    }

    public function create(): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $department = new Department();
        $branches = Branches::query()
            ->when(!$isAdmin, fn($q) => $q->where('org_id', $user->org_id))
            ->orderBy('name')
            ->get();

        return view('departments.create', compact('department', 'branches'));
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $this->ensureOwnCompany(Branches::find($request->validated('brn_id'))?->org_id);

        $data = $request->validated();

        // ดึงสาขาเพื่อหา org_id
        $branch = Branches::findOrFail($data['brn_id']);
        $org = Organization::findOrFail($branch->org_id);
        $orgCode = $org->org_code;

        // เลขลำดับถัดจากรหัสสูงสุดของบริษัท (นับจำนวนอย่างเดียวจะได้รหัสซ้ำหลังลบฝ่าย)
        $last = Department::whereHas('branches', function ($q) use ($org) {
            $q->where('org_id', $org->id);
        })->pluck('dpm_id')
            ->map(fn($code) => preg_match('/D(\d+)$/', $code, $m) ? (int) $m[1] : 0)
            ->max();

        // เจน dpm_id: org_code + D + ลำดับ (IDDD001)
        $data['dpm_id'] = $orgCode . 'D' . str_pad($last + 1, 3, '0', STR_PAD_LEFT);

        Department::create($data);
        return redirect()->route('departments.index')->with('success', 'บันทึกข้อมูลสำเร็จ');
    }

    public function show(Department $department): View
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        return view('departments.show', compact('department'));
    }

    public function edit(Department $department): View
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $branches = Branches::query()
            ->when(!$isAdmin, fn($q) => $q->where('org_id', $user->org_id))
            ->orderBy('name')
            ->get();

        return view('departments.edit', compact('department', 'branches'));
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        $this->ensureOwnCompany(Branches::find($request->validated('brn_id'))?->org_id);
        $department->update($request->validated());
        return redirect()->route('departments.index')->with('success', 'อัปเดตข้อมูลสำเร็จ');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->ensureOwnCompany($department->branches?->org_id);
        $department->delete();
        return redirect()->route('departments.index')->with('success', 'ลบข้อมูลสำเร็จ');
    }
}
