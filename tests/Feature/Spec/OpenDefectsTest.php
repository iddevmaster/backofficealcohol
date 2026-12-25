<?php

// ข้อบกพร่องที่ยังเปิดใน Bug Report (Project Closure Report ข้อ 4)

use App\Helpers\HashidsHelper;
use App\Models\AnonymousTest;
use App\Models\Branches;
use App\Models\Department;
use App\Models\Device;
use App\Models\Devieslog;
use App\Models\Fingerprints;
use App\Models\OrgDevice;
use App\Models\Prefixes;
use App\Models\TestHistory;
use Spatie\Permission\Models\Role;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
    Role::create(['name' => 'ตำแหน่งทั่วไป', 'guard_name' => 'web']); // role_id 1 ที่ header ใช้แสดง

    foreach (['A', 'B'] as $k) {
        $this->{"org$k"} = specOrg($k.$k.$k, "บริษัท $k");
        $this->{"branch$k"} = specBranch($this->{"org$k"}, "สาขา $k");
        $this->{"department$k"} = specDepartment($this->{"branch$k"}, "ฝ่าย $k");
        $this->{"employee$k"} = specEmployee($this->{"department$k"}, "พนักงาน$k", $k.$k.$k.'E00001', 1);
        $this->{"test$k"} = specTest($this->{"employee$k"}, 0.5, '2026-05-01 08:00:00');
    }

    Device::factory()->create(['serial_num' => 'SN-B', 'status' => 1]);
    $this->deviceB = OrgDevice::create(['name' => 'เครื่อง B', 'serial_num' => 'SN-B', 'org_id' => $this->orgB->id, 'brn_id' => $this->branchB->id]);
    $this->anonB = AnonymousTest::create([
        'org_id' => $this->orgB->id, 'device_id' => 'SN-B', 'user_id' => 'บุคคลภายนอกของบี',
        'scan_type' => 'alcohol', 'result' => 'pass', 'value' => 0, 'scanned_at' => '2026-05-01 08:00:00',
    ]);
    $this->fingerB = Fingerprints::create(['emp_id' => $this->employeeB->id, 'finger_no' => '1', 'fingerprint_code' => 'code-b', 'note' => '', 'timestamp' => now()]);

    $this->staffA = specUser($this->orgA, [
        'list anonymous-tests', 'list histories', 'create histories', 'edit histories', 'delete histories',
        'list finger', 'list org_devices', 'edit org_devices', 'delete org_devices', 'create org_devices',
        'list branches', 'create branches', 'store branches', 'edit branches', 'update branches', 'show branches', 'destroy branches', 'delete branches',
        'list departments', 'store departments', 'show departments', 'delete departments',
        'list roles', 'delete roles', 'list users', 'show users', 'delete users', 'edit users', 'update users',
    ]);
    $this->nobody = specUser($this->orgA);
    $this->root = specUser(null, [], 'super-admin');
});

/* BUG-009 */
it('requires sign-in on the legacy fingerprint and result services', function (string $method, string $url) {
    $this->json($method, $url, ['id' => $this->employeeB->id])->assertUnauthorized();
    expect(Fingerprints::count())->toBe(1);
})->with([
    ['get', '/api/filteremploy'], ['get', '/api/filteremphm'], ['post', '/api/savefinger'],
    ['post', '/api/delall'], ['post', '/api/delallone'], ['post', '/api/em/checkfinger'], ['get', '/api/testacl'],
]);

it('lets the finger page use the legacy services with its session, inside its company', function () {
    $this->actingAs($this->staffA)->getJson('/api/filteremploy')->assertOk()->assertJsonMissing(['emp_id' => 'BBBE00001']);
    $this->actingAs($this->staffA)->postJson('/api/savefinger', ['id' => $this->employeeA->id, 'finger_index' => 2, 'fingerprint_code' => 'x'])->assertOk();
    $this->actingAs($this->staffA)->postJson('/api/delall', ['id' => $this->employeeB->id])->assertForbidden();
    $this->actingAs($this->staffA)->postJson('/api/delallone', ['id' => $this->fingerB->id])->assertForbidden();
    expect($this->fingerB->fresh())->not->toBeNull();
});

/* BUG-012 */
it('reports the real number of enrolled fingers', function () {
    $this->actingAs($this->root)->postJson('/api/em/checkfinger', ['emp_id' => 'BBBE00001'])
        ->assertOk()->assertJsonPath('data.0.enrolled', 1);
});

/* BUG-025 */
it('keeps an account active when it is edited', function (string $base) {
    $target = specUser($this->orgA);
    $role = Role::create(['name' => 'บทบาท A', 'guard_name' => 'web', 'org_id' => $this->orgA->id]);

    $this->actingAs($this->staffA)->put("$base/{$target->id}", [
        'username' => $target->username, 'prefix_id' => '1', 'first_name' => 'ใหม่', 'last_name' => 'ทดสอบ',
        'role_id' => (string) $role->id, 'org_id' => (string) $this->orgA->id,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($target->fresh()->first_name)->toBe('ใหม่')->and($target->fresh()->status)->toBeTrue();
})->with(['/admin/users', '/usersUser']);

/* BUG-032, 038, 039, 040, 041 */
it('keeps another company\'s data out of reach', function (string $method, Closure $url) {
    $this->actingAs($this->staffA)->{$method}($url->call($this))->assertForbidden();
})->with([
    'anonymous show' => ['get', fn () => '/anonymous-tests/'.HashidsHelper::encode($this->anonB->id)],
    'anonymous receipt' => ['get', fn () => '/anonymous-test/receipt/'.HashidsHelper::encode($this->anonB->id)],
    'anonymous delete' => ['delete', fn () => '/anonymous-tests/'.HashidsHelper::encode($this->anonB->id)],
    'history show' => ['get', fn () => '/histories/'.HashidsHelper::encode($this->testB->id)],
    'history receipt' => ['get', fn () => '/history/receipt/'.HashidsHelper::encode($this->testB->id)],
    'history edit' => ['get', fn () => '/histories/'.HashidsHelper::encode($this->testB->id).'/edit'],
    'history delete' => ['delete', fn () => '/histories/'.HashidsHelper::encode($this->testB->id)],
    'device edit' => ['put', fn () => '/admin/org-devices/'.$this->deviceB->id],
    'device delete' => ['delete', fn () => '/admin/org-devices/'.$this->deviceB->id],
    'device password' => ['put', fn () => '/admin/org-devices/'.$this->deviceB->id.'/set-pwd'],
    'employee list' => ['get', fn () => '/api/orgs/'.$this->orgB->id.'/employee'],
    'branch list' => ['get', fn () => '/api/orgs/'.$this->orgB->id.'/branches'],
    'department list' => ['get', fn () => '/api/branches/'.$this->branchB->id.'/departments'],
]);

it('lists only its own anonymous tests', function () {
    $this->actingAs($this->staffA)->get('/anonymous-tests')->assertOk()->assertDontSee('บุคคลภายนอกของบี');
});

it('does not add a test result for another company', function () {
    $this->actingAs($this->staffA)->post('/histories', ['tester_id' => (string) $this->employeeB->id, 'org_id' => (string) $this->orgB->id])->assertForbidden();
    $this->actingAs($this->staffA)->post('/histories', ['tester_id' => (string) $this->employeeB->id, 'org_id' => (string) $this->orgA->id])->assertForbidden();
    expect(TestHistory::count())->toBe(2);
});

it('checks permissions on writing actions', function (string $method, Closure $url) {
    $this->actingAs($this->nobody)->{$method}($url->call($this))->assertForbidden();
})->with([
    'history create' => ['get', fn () => '/histories/create'],
    'history delete' => ['delete', fn () => '/histories/'.HashidsHelper::encode($this->testA->id)],
    'device edit' => ['put', fn () => '/admin/org-devices/'.$this->deviceB->id],
    'log create' => ['get', fn () => '/admin/deviceslog/create'],
    'log store' => ['post', fn () => '/admin/deviceslog'],
    'log delete' => ['delete', fn () => '/admin/deviceslog/'.Devieslog::create(['serial_num' => 'x', 'tested_count' => 0])->id],
]);

/* BUG-033 */
it('limits a kiosk token to the company of its device', function () {
    $this->artisan('kiosk:token', ['token_name' => 'kiosk-a', '--org' => 'AAA'])->assertSuccessful();
    $token = trim(file_get_contents(storage_path('app/tokens/kiosk-a.txt')));
    unlink(storage_path('app/tokens/kiosk-a.txt'));

    $this->withToken($token)->getJson('/api/device/employees/'.$this->orgA->org_id)->assertOk();
    $this->withToken($token)->getJson('/api/device/employees/'.$this->orgB->org_id)->assertForbidden();
    $this->withToken($token)->postJson('/api/device/employee/fingerprint', ['employee_id' => $this->employeeB->id, 'finger_index' => 3, 'fingerprint_code' => 'x'])->assertForbidden();
    $this->withToken($token)->postJson('/api/device/heartbeat', ['device_id' => 'SN-B', 'status' => 'ok'])->assertForbidden();
    $this->withToken($token)->postJson('/api/delall', ['id' => $this->employeeB->id])->assertForbidden();
});

it('refuses to issue a kiosk token without a company', function () {
    $this->artisan('kiosk:token', ['token_name' => 'kiosk-x'])->assertFailed();
});

/* BUG-010 */
it('edits and deletes a test result', function () {
    $hash = HashidsHelper::encode($this->testA->id);

    $this->actingAs($this->staffA)->get('/histories')->assertOk()->assertSee("histories/$hash/edit");
    $this->actingAs($this->staffA)->get("/histories/$hash/edit")->assertOk();
    $this->actingAs($this->staffA)->put("/histories/$hash", [
        'tester_id' => $this->employeeA->id, 'alcohol_level' => 0, 'testing_date' => '2026-05-02T09:30',
    ])->assertSessionHasNoErrors()->assertRedirect('/histories');
    expect((float) $this->testA->fresh()->alcohol_level)->toBe(0.0);

    $this->actingAs($this->staffA)->delete("/histories/$hash")->assertRedirect('/histories');
    expect(TestHistory::find($this->testA->id))->toBeNull();
});

/* BUG-011, 026, 027 */
it('saves, adds, opens and deletes on the company staff pages', function () {
    $data = ['name' => 'สาขาแก้แล้ว', 'address' => 'ที่อยู่', 'tambon_id' => 1, 'amphur_id' => 1, 'province_id' => 1, 'org_id' => (string) $this->orgA->id];
    $this->actingAs($this->staffA)->put('/branches/'.$this->branchA->id, $data)->assertRedirect('/branches');
    expect($this->branchA->fresh()->name)->toBe('สาขาแก้แล้ว');

    $this->actingAs($this->staffA)->post('/branches', ['name' => 'สาขาใหม่'] + $data)->assertRedirect('/branches');
    $branch = Branches::where('name', 'สาขาใหม่')->first();
    expect($branch->brn_id)->toBe('AAAB002');

    $this->actingAs($this->staffA)->post('/departments', ['name' => 'ฝ่ายใหม่', 'brn_id' => (string) $branch->id])->assertRedirect('/departments');
    $department = Department::where('name', 'ฝ่ายใหม่')->first();
    expect($department->dpm_id)->toStartWith('AAAD');

    $role = Role::create(['name' => 'ลบได้', 'guard_name' => 'web', 'org_id' => $this->orgA->id]);
    $user = specUser($this->orgA);

    $this->actingAs($this->staffA)->get(route('departmentsUser.show', $department))->assertOk()->assertSee('ฝ่ายใหม่');
    $this->actingAs($this->staffA)->get(route('branchesUser.show', $branch))->assertOk()->assertSee('สาขาใหม่');
    $this->actingAs($this->staffA)->get(route('usersUser.show', $user))->assertOk()->assertSee($user->username);

    $this->actingAs($this->staffA)->delete('/departments/'.$department->id)->assertRedirect('/departments');
    $this->actingAs($this->staffA)->delete('/branches/'.$branch->id)->assertRedirect('/branches');
    $this->actingAs($this->staffA)->delete('/roles/'.$role->id)->assertRedirect('/roles');
    $this->actingAs($this->staffA)->delete('/usersUser/'.$user->id)->assertRedirect('/usersUser');
    expect($department->fresh())->toBeNull()->and($branch->fresh())->toBeNull()
        ->and($role->fresh())->toBeNull()->and($user->fresh())->toBeNull();
});

/* BUG-028 */
it('opens the position menu for company staff', function () {
    $this->actingAs($this->staffA)->get('/admin/access')->assertOk()->assertDontSee('Add Permission');
});

/* BUG-029, 030, 036 */
it('renders the prefix and detail pages with the right headings', function () {
    $this->actingAs($this->root)->get('/admin/prefixes/create')->assertOk()->assertSee('เพิ่มคำนำหน้า');
    $this->actingAs($this->root)->get('/admin/branches/'.$this->branchA->id)->assertOk()->assertSee('รายละเอียดสาขา');
    $this->actingAs($this->root)->get('/admin/departments/'.$this->departmentA->id)->assertOk()->assertSee('รายละเอียดแผนก');
    $this->actingAs($this->root)->get('/admin/users/create')->assertOk()->assertSee('เพิ่มผู้ใช้');
    $this->actingAs($this->root)->get('/admin/organizations/'.$this->orgA->id.'/edit')->assertOk()->assertSee('แก้ไขบริษัท');
});

/* BUG-037 */
it('shows names instead of ids on user and position pages', function () {
    $prefix = Prefixes::create(['name' => 'คุณหญิง']);
    $role = Role::create(['name' => 'หัวหน้ากะ', 'guard_name' => 'web', 'org_id' => $this->orgA->id]);
    $user = specUser($this->orgA);
    $user->update(['prefix_id' => $prefix->id, 'role_id' => $role->id, 'brn_id' => $this->branchA->id, 'dpm_id' => $this->departmentA->id]);

    $this->actingAs($this->root)->get('/admin/users/'.$user->id)->assertOk()
        ->assertSeeInOrder(['คุณหญิง', 'หัวหน้ากะ', 'ฝ่าย A', 'สาขา A', 'บริษัท A']);
    $this->actingAs($this->root)->get('/admin/roles/'.$role->id)->assertOk()->assertSee('บริษัท A');
});

/* BUG-031 */
it('has no self-registration or password-reset pages', function (string $url) {
    $this->get($url)->assertNotFound();
})->with(['/register', '/forgot-password', '/reset-password/abc']);

/* BUG-034 */
it('keeps sample data seeders behind a faker check', function () {
    expect(file_get_contents(database_path('seeders/DatabaseSeeder.php')))->toContain('class_exists(\Faker\Factory::class)');
});

/* BUG-035, 023 */
it('links the settings menu to the profile page and provides alert boxes on the finger page', function () {
    $this->actingAs($this->staffA)->get('/finger')->assertOk()
        ->assertSee(route('profile.edit'), false)->assertSee('window.Swal = window.Swal ||', false);
    $this->actingAs($this->staffA)->get('/profile')->assertOk();
});

/* BUG-024 */
it('counts today by Thailand time', function () {
    $this->travelTo('2026-05-01 20:00:00'); // 2 พ.ค. 03:00 น. ในไทย
    specTest($this->employeeA, 0, '2026-05-02 01:00:00');
    specTest($this->employeeA, 0, '2026-05-02 02:00:00');

    $this->actingAs($this->staffA)->get('/dashboard')->assertOk()->assertViewHas('totalTestsToday', 2);
});

