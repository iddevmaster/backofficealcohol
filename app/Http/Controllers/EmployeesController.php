<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use Illuminate\Http\Request;
use App\Models\{Employee, Branches, Department, Organization, Prefixes};

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Http\Requests\EmployeeRequest;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EmployeesController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list employees', only: ['index']),
            new Middleware('permission:create employees', only: ['create']),
            new Middleware('permission:store employees', only: ['store']),
            new Middleware('permission:edit employees', only: ['edit']),
            new Middleware('permission:update employees', only: ['update']),
            new Middleware('permission:show employees', only: ['show']),
            new Middleware('permission:delete employees', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $q = $request->get('q');
        $orgId = $request->get('org_id');

        $employees = Employee::query()
            ->with(['organization', 'branches', 'department'])
            ->when(!$isAdmin, fn($qq) => $qq->where('org_id', $user->org_id))
            ->when($isAdmin && $orgId, fn($qq) => $qq->where('org_id', $orgId))
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('emp_id', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhereHas('branches', fn($b) => $b->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('department', fn($d) => $d->where('name', 'like', "%{$q}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $organizations = Organization::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('id', $user->org_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('employees.index', compact('employees', 'organizations', 'q', 'orgId'));
    }

    public function create(): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $organizations = Organization::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('id', $user->org_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $branches = Branches::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('org_id', $user->org_id))
            ->orderBy('name')
            ->get(['id', 'name', 'org_id']);

        $departments = Department::query()
            ->when(!$isAdmin, fn($qq) => $qq->whereHas('branches', fn($bq) => $bq->where('org_id', $user->org_id)))
            ->orderBy('name')
            ->get(['id', 'name', 'brn_id']);

        $prefixs = Prefixes::orderBy('id')->get();

        return view('employees.create', compact('organizations', 'branches', 'departments', 'prefixs'));
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $this->ensureOwnCompany($request->validated('org_id'));

        $data = $this->validatedData($request);

        $org = Organization::findOrFail($data['org_id']);

        // Generate Next Employee Number
        // รวมพนักงานที่ลบแล้ว (soft delete) เพราะรหัสเดิมยังอยู่ในตาราง
        $lastEmployee = Employee::withTrashed()->where('org_id', $org->id)->orderByDesc('emp_no')->first();
        $nextNo = $lastEmployee ? $lastEmployee->emp_no + 1 : 1;

        //  Generate Employee Code
        $employeeCode = $org->org_code . 'E' . str_pad($nextNo, 5, '0', STR_PAD_LEFT);

        $data['emp_id'] = $employeeCode;
        $data['emp_no'] = $nextNo;

        // upload image
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('employees', 'public');
        }

        $emp = Employee::create($data);

        return redirect()->route('employees.show', $emp)->with('success', 'สร้างพนักงานสำเร็จ');
    }

    public function show(Employee $employee): View
    {
        $this->ensureOwnCompany($employee->org_id);
        $employee->load(['organization', 'branches', 'department']);
        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee): View
    {
        $this->ensureOwnCompany($employee->org_id);
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $organizations = Organization::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('id', $user->org_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $branches = Branches::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('org_id', $user->org_id))
            ->orderBy('name')
            ->get(['id', 'name', 'org_id']);

        $departments = Department::query()
            ->when(!$isAdmin, fn($qq) => $qq->whereHas('branches', fn($bq) => $bq->where('org_id', $user->org_id)))
            ->orderBy('name')
            ->get(['id', 'name', 'brn_id']);

        $prefixs = Prefixes::orderBy('id')->get();

        return view('employees.edit', compact('employee', 'organizations', 'branches', 'departments', 'prefixs'));
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->ensureOwnCompany($employee->org_id);
        $this->ensureOwnCompany($request->validated('org_id'));

        $data = $this->validatedData($request);

        if ($request->hasFile('image')) {
            // ลบไฟล์เก่า (ถ้ามี)
            if ($employee->image) {
                Storage::disk('public')->delete($employee->image);
            }
            $data['image'] = $request->file('image')->store('employees', 'public');
        }

        $employee->update($data);


        return redirect()->route('employees.show', $employee)->with('success', 'บันทึกการแก้ไขแล้ว');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $this->ensureOwnCompany($employee->org_id);
        // ถ้าต้องการลบไฟล์จริง ๆ ตอนลบ (แม้ soft delete) ให้เปิดใช้ 2 บรรทัดนี้:
        // if ($employee->image) Storage::disk('public')->delete($employee->image);

        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'ลบพนักงานแล้ว');
    }

    private function validatedData(EmployeeRequest $request): array
    {
        $data = $request->validated();

        // จัดการ boolean จาก checkbox
        $data['fingerprint_registered'] = $request->boolean('fingerprint_registered');
        $data['status'] = $request->boolean('status');

        return $data;
    }
}
