<?php

// SRS F14-F21: ตำแหน่งของแต่ละบริษัท และการเปลี่ยนตำแหน่งของเจ้าหน้าที่

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();

    $this->org = specOrg('AAA', 'บริษัท ตัวอย่าง');
    $this->admin = specUser(role: 'admin', permissions: [
        'list roles', 'list permissions', 'store roles', 'update roles', 'update users',
    ]);
});

it('records which company a position belongs to', function () {
    $this->actingAs($this->admin)
        ->post('/admin/roles', ['name' => 'หัวหน้างาน', 'guard_name' => 'web', 'org_id' => $this->org->id])
        ->assertSessionHasNoErrors();

    expect((int) Role::where('name', 'หัวหน้างาน')->value('org_id'))->toBe($this->org->id);
});

it('shows the company of each position in the list', function () {
    Role::create(['name' => 'หัวหน้างาน', 'guard_name' => 'web', 'org_id' => $this->org->id]);

    $this->actingAs($this->admin)->get('/admin/access')
        ->assertOk()
        ->assertSee('บริษัท ตัวอย่าง')
        ->assertSee('name="org_id"', false);
});

it('applies changed position permissions straight away', function () {
    $role = Role::create(['name' => 'หัวหน้างาน', 'guard_name' => 'web']);
    $permission = Permission::firstOrCreate(['name' => 'list histories', 'guard_name' => 'web']);
    $staff = specUser($this->org);
    $staff->assignRole($role);
    expect($staff->fresh()->can('list histories'))->toBeFalse();

    $this->actingAs($this->admin)->put('/admin/roles/'.$role->id, [
        'name' => 'หัวหน้างาน', 'guard_name' => 'web', 'permissions' => [$permission->id],
    ]);

    expect(User::find($staff->id)->can('list histories'))->toBeTrue();
});

it('replaces the old position when a staff member gets a new one', function () {
    $old = Role::create(['name' => 'ตำแหน่งเดิม', 'guard_name' => 'web']);
    $new = Role::create(['name' => 'ตำแหน่งใหม่', 'guard_name' => 'web']);
    $staff = specUser($this->org);
    $staff->assignRole($old);

    $this->actingAs($this->admin)->put('/admin/users/'.$staff->id, [
        'username' => $staff->username, 'prefix_id' => '1', 'first_name' => 'ก', 'last_name' => 'ข',
        'role_id' => (string) $new->id, 'org_id' => (string) $this->org->id, 'status' => 1,
    ])->assertSessionHasNoErrors();

    expect(User::find($staff->id)->getRoleNames()->all())->toBe(['ตำแหน่งใหม่']);
});

it('returns to the position list after deleting a position', function () {
    $role = Role::create(['name' => 'ตำแหน่งที่จะลบ', 'guard_name' => 'web']);
    $admin = specUser(role: 'admin', permissions: ['delete roles']);

    $this->actingAs($admin)->delete('/admin/roles/'.$role->id)->assertRedirect('/admin/access');

    expect(Role::find($role->id))->toBeNull();
});

it('opens the position pages', function () {
    $role = Role::create(['name' => 'หัวหน้างาน', 'guard_name' => 'web']);
    $admin = specUser(role: 'admin', permissions: ['show roles', 'create roles', 'edit roles']);

    $this->actingAs($admin)->get('/admin/roles/'.$role->id)->assertOk();
    $this->actingAs($admin)->get('/admin/roles/create')->assertOk();
    $this->actingAs($admin)->get('/admin/roles/'.$role->id.'/edit')->assertOk();
});
