<?php

// SDS FD02-FD31: ตรวจข้อมูลซ้ำ และข้อความแจ้งเมื่อบันทึกไม่สำเร็จ

use App\Models\Branches;
use App\Models\Department;
use App\Models\Device;
use App\Models\Employee;
use App\Models\Organization;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();

    $this->org = specOrg('AAA', 'บริษัท ตัวอย่าง');
    $this->branch = specBranch($this->org, 'สำนักงานใหญ่');
    $this->department = specDepartment($this->branch, 'ฝ่ายเดินรถ');
    $this->admin = specUser(role: 'admin', permissions: [
        'create organizations', 'edit organizations', 'create branches', 'create departments',
        'store roles', 'store users', 'store employees', 'store devices',
    ]);
});

function branchData(Organization $org, string $name): array
{
    return ['org_id' => (string) $org->id, 'name' => $name, 'address' => '1 ถนนทดสอบ',
        'tambon_id' => 1, 'amphur_id' => 1, 'province_id' => 1];
}

it('rejects a company name that already exists', function () {
    $this->actingAs($this->admin)
        ->post('/admin/organizations', ['org_code' => 'ZZZ', 'name' => 'บริษัท ตัวอย่าง', 'status' => 1])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มบริษัทได้ เนื่องจากชื่อบริษัทซ้ำ']);

    expect(Organization::count())->toBe(1);
});

it('rejects a company abbreviation that already exists instead of crashing', function () {
    $this->actingAs($this->admin)
        ->post('/admin/organizations', ['org_code' => 'AAA', 'name' => 'บริษัทใหม่', 'status' => 1])
        ->assertSessionHasErrors('org_code');
});

it('lets a company be saved again under its own name', function () {
    $this->actingAs($this->admin)
        ->put('/admin/organizations/'.$this->org->id, ['org_code' => 'AAA', 'name' => 'บริษัท ตัวอย่าง', 'status' => 1])
        ->assertSessionHasNoErrors();
});

it('rejects a branch name that already exists in the same company', function () {
    $this->actingAs($this->admin)
        ->post('/admin/branches', branchData($this->org, 'สำนักงานใหญ่'))
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มสาขาได้ เนื่องจากชื่อสาขาซ้ำ']);
});

it('allows the same branch name in another company', function () {
    $this->actingAs($this->admin)
        ->post('/admin/branches', branchData(specOrg('BBB'), 'สำนักงานใหญ่'))
        ->assertSessionHasNoErrors();
});

it('rejects a department name that already exists in the same branch', function () {
    $this->actingAs($this->admin)
        ->post('/admin/departments', ['brn_id' => (string) $this->branch->id, 'name' => 'ฝ่ายเดินรถ'])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มฝ่ายได้ เนื่องจากชื่อฝ่ายซ้ำ']);
});

it('rejects a position name that already exists', function () {
    Role::create(['name' => 'หัวหน้างาน', 'guard_name' => 'web']);

    $this->actingAs($this->admin)
        ->post('/admin/roles', ['name' => 'หัวหน้างาน', 'guard_name' => 'web'])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มตำแหน่งได้ เนื่องจากชื่อตำแหน่งซ้ำ']);
});

it('says the staff member could not be added when the data is incomplete', function () {
    $this->actingAs($this->admin)
        ->post('/admin/users', [])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มเจ้าหน้าที่ได้']);
});

it('says the employee could not be added when the data is incomplete', function () {
    $this->actingAs($this->admin)
        ->post('/employees', [])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มพนักงานได้']);
});

it('says the breathalyzer could not be added when the serial number exists', function () {
    Device::create(['model' => 'EBS-010', 'serial_num' => 'SN1', 'created_date' => now(), 'last_calibration' => now(), 'status' => 1]);

    $this->actingAs($this->admin)
        ->post('/admin/devices', ['model' => 'EBS-010', 'serial_num' => 'SN1'])
        ->assertSessionHasErrors(['sds' => 'ไม่สามารถเพิ่มเครื่องเป่าแอลกอฮอล์ได้ เนื่องจากหมายเลขเครื่องซ้ำ']);
});

it('shows the error message on the page', function () {
    $this->actingAs($this->admin)
        ->from('/admin/organizations/create')
        ->followingRedirects()
        ->post('/admin/organizations', ['org_code' => 'ZZZ', 'name' => 'บริษัท ตัวอย่าง', 'status' => 1])
        ->assertSee('ไม่สามารถเพิ่มบริษัทได้ เนื่องจากชื่อบริษัทซ้ำ');
});

it('asks for both login fields in Thai', function () {
    $this->post('/login', [])->assertSessionHasErrors([
        'username' => 'กรุณากรอกข้อมูลในช่องนี้',
        'password' => 'กรุณากรอกข้อมูลในช่องนี้',
    ]);
});

it('can add an employee after the newest one was deleted', function () {
    specEmployee($this->department, 'คนแรก', 'AAAE00001', 1);
    specEmployee($this->department, 'คนล่าสุด', 'AAAE00002', 2)->delete();

    $this->actingAs($this->admin)
        ->post('/employees', ['prefix_id' => '1', 'first_name' => 'คนใหม่', 'last_name' => 'ทดสอบ',
            'org_id' => $this->org->id, 'fingerprint_registered' => 0, 'status' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Employee::where('first_name', 'คนใหม่')->value('emp_id'))->toBe('AAAE00003');
});

it('does not reuse a branch code after a branch is deleted', function () {
    $second = specBranch($this->org, 'สาขา 2');
    specBranch($this->org, 'สาขา 3');
    $second->delete();

    $this->actingAs($this->admin)->post('/admin/branches', branchData($this->org, 'สาขา 4'));

    expect(Branches::where('name', 'สาขา 4')->value('brn_id'))->toBe('AAAB004');
});

it('does not reuse a department code after a department is deleted', function () {
    $post = fn (string $name) => $this->actingAs($this->admin)
        ->post('/admin/departments', ['brn_id' => (string) $this->branch->id, 'name' => $name]);
    $post('หนึ่ง');
    $post('สอง');
    Department::where('name', 'หนึ่ง')->first()->delete();
    $post('สาม');

    expect(Department::where('name', 'สาม')->value('dpm_id'))->not->toBe(Department::where('name', 'สอง')->value('dpm_id'));
});
