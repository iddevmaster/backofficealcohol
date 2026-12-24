<?php

// ข้อมูลตั้งต้นที่ test ตาม SRS/SDS ใช้ร่วมกัน

use App\Models\Branches;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Organization;
use App\Models\TestHistory;
use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function specOrg(string $code, ?string $name = null): Organization
{
    return Organization::create([
        'org_id' => (string) Str::uuid(),
        'org_code' => $code,
        'name' => $name ?? "บริษัท {$code}",
        'status' => true,
    ]);
}

function specBranch(Organization $org, string $name = 'สำนักงานใหญ่'): Branches
{
    return Branches::create([
        'brn_id' => $org->org_code.'B'.str_pad((string) (Branches::where('org_id', $org->id)->count() + 1), 3, '0', STR_PAD_LEFT),
        'name' => $name,
        'address' => '99 ถนนตัวอย่าง',
        'tambon_id' => 1,
        'amphur_id' => 1,
        'province_id' => 1,
        'org_id' => $org->id,
    ]);
}

function specDepartment(Branches $branch, string $name = 'ฝ่ายเดินรถ'): Department
{
    return Department::create([
        'dpm_id' => 'D'.Str::random(6),
        'name' => $name,
        'brn_id' => $branch->id,
    ]);
}

function specEmployee(Department $department, string $firstName, string $empId, int $empNo): Employee
{
    $branch = Branches::find($department->brn_id);

    return Employee::create([
        'emp_id' => $empId,
        'emp_no' => $empNo,
        'prefix_id' => '1',
        'first_name' => $firstName,
        'last_name' => 'ทดสอบ',
        'status' => true,
        'fingerprint_registered' => false,
        'dpm_id' => $department->id,
        'brn_id' => $branch->id,
        'org_id' => $branch->org_id,
    ]);
}

function specTest(Employee $employee, float $level, string $at): TestHistory
{
    return TestHistory::create([
        'tester_id' => $employee->id,
        'device_sn' => 'SN-'.$employee->org_id,
        'alcohol_level' => $level,
        'testing_date' => $at,
        'org_id' => $employee->org_id,
        'brn_id' => $employee->brn_id,
    ]);
}

/** ผู้ใช้ของบริษัทหนึ่ง พร้อมสิทธิ์ที่ระบุ; $role = 'admin' คือผู้ดูแลที่เห็นทุกบริษัท */
function specUser(?Organization $org = null, array $permissions = [], ?string $role = null): User
{
    $user = User::create([
        'username' => 'u'.Str::random(10),
        'password' => 'secret123',
        'prefix_id' => '1',
        'first_name' => 'ผู้ใช้',
        'last_name' => 'ทดสอบ',
        'role_id' => '1',
        'org_id' => $org?->id,
        'status' => true,
    ]);

    foreach ($permissions as $name) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }

    if ($role) {
        $user->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']));
    }

    return $user;
}
