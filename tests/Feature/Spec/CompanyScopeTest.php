<?php

// SDS UC02-UC04: เจ้าหน้าที่บริษัทจัดการได้เฉพาะข้อมูลภายในบริษัทของตัวเอง

use App\Models\Employee;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();

    $this->orgA = specOrg('AAA', 'บริษัท เอ');
    $this->orgB = specOrg('BBB', 'บริษัท บี');
    $this->branchB = specBranch($this->orgB, 'สาขาของบี');
    $this->departmentB = specDepartment($this->branchB);
    $this->employeeB = specEmployee($this->departmentB, 'มานะ', 'BBBE00001', 1);
    Role::create(['name' => 'ตำแหน่งทั่วไป', 'guard_name' => 'web']); // role_id 1 ที่ header ใช้แสดง
    $this->staffB = specUser($this->orgB);
    $this->roleB = Role::create(['name' => 'ตำแหน่งของบี', 'guard_name' => 'web', 'org_id' => $this->orgB->id]);

    $this->staffA = specUser($this->orgA, [
        'list users', 'show users', 'edit users', 'update users', 'delete users', 'store users',
        'show employees', 'update employees', 'delete employees', 'store employees',
        'show organizations', 'list organizations', 'edit organizations',
        'edit branches', 'delete branches', 'create branches',
        'edit departments', 'delete departments',
        'list roles', 'list permissions', 'edit roles', 'delete roles', 'store roles',
    ]);
});

it('lists only the staff of the same company', function () {
    $this->actingAs($this->staffA)->get('/admin/users')
        ->assertOk()
        ->assertDontSee($this->staffB->username);
});

it('does not let company staff open or delete another company\'s records', function (string $method, Closure $url) {
    $this->actingAs($this->staffA)->{$method}($url->call($this))->assertForbidden();
})->with([
    'view staff' => ['get', fn () => '/admin/users/'.$this->staffB->id],
    'edit staff' => ['get', fn () => '/admin/users/'.$this->staffB->id.'/edit'],
    'delete staff' => ['delete', fn () => '/admin/users/'.$this->staffB->id],
    'view employee' => ['get', fn () => '/employees/'.$this->employeeB->id],
    'delete employee' => ['delete', fn () => '/employees/'.$this->employeeB->id],
    'view company' => ['get', fn () => '/admin/organizations/'.$this->orgB->id],
    'edit company' => ['get', fn () => '/admin/organizations/'.$this->orgB->id.'/edit'],
    'edit branch' => ['get', fn () => '/admin/branches/'.$this->branchB->id.'/edit'],
    'delete branch' => ['delete', fn () => '/admin/branches/'.$this->branchB->id],
    'delete department' => ['delete', fn () => '/admin/departments/'.$this->departmentB->id],
    'edit position' => ['get', fn () => '/admin/roles/'.$this->roleB->id.'/edit'],
    'delete position' => ['delete', fn () => '/admin/roles/'.$this->roleB->id],
]);

it('does not let company staff add an employee to another company', function () {
    $this->actingAs($this->staffA)->post('/employees', [
        'prefix_id' => '1', 'first_name' => 'แทรก', 'last_name' => 'ทดสอบ',
        'org_id' => $this->orgB->id, 'fingerprint_registered' => 0, 'status' => 1,
    ])->assertForbidden();

    expect(Employee::where('first_name', 'แทรก')->exists())->toBeFalse();
});

it('does not let company staff create an administrator', function () {
    $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $this->actingAs($this->staffA)->post('/admin/users', [
        'username' => 'sneaky', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        'prefix_id' => '1', 'first_name' => 'ก', 'last_name' => 'ข',
        'role_id' => (string) $admin->id, 'org_id' => (string) $this->orgA->id,
    ])->assertForbidden();

    expect(User::where('username', 'sneaky')->exists())->toBeFalse();
});

it('creates positions only inside the own company, with permissions the creator holds', function () {
    $held = Permission::where('name', 'list users')->first();
    $notHeld = Permission::firstOrCreate(['name' => 'delete devices', 'guard_name' => 'web']);

    $this->actingAs($this->staffA)->post('/admin/roles', [
        'name' => 'ตำแหน่งของเอ', 'guard_name' => 'web', 'org_id' => $this->orgB->id,
        'permissions' => [$held->id, $notHeld->id],
    ]);

    $role = Role::where('name', 'ตำแหน่งของเอ')->first();

    expect((int) $role->org_id)->toBe($this->orgA->id)
        ->and($role->permissions()->pluck('name')->all())->toBe(['list users']);
});

it('does not list the positions of another company', function () {
    $this->actingAs($this->staffA)->get('/admin/access')->assertOk()->assertDontSee('ตำแหน่งของบี');
});

it('still lets company staff manage their own company', function () {
    $this->actingAs($this->staffA)->get('/admin/organizations/'.$this->orgA->id)->assertOk();
    $this->actingAs($this->staffA)->get('/admin/users/'.$this->staffA->id)->assertOk();
});

it('keeps another company out of the search results', function (string $url, Closure $hidden) {
    $this->actingAs($this->staffA)->get($url.'?q='.urlencode('บริษัท'))
        ->assertOk()
        ->assertDontSee($hidden->call($this));
})->with([
    'staff' => ['/admin/users', fn () => $this->staffB->username],
    'company' => ['/admin/organizations', fn () => 'บริษัท บี'],
]);
