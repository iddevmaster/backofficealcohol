<?php

// SRS F33/F34, SDS FD33

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();

    $this->orgA = specOrg('AAA');
    $this->orgB = specOrg('BBB');
    $this->head = specBranch($this->orgA, 'สำนักงานใหญ่');
    $this->bangna = specBranch($this->orgA, 'สาขาบางนา');

    $this->somchai = specEmployee(specDepartment($this->head), 'สมชาย', 'AAAE00001', 1);
    $this->wichai = specEmployee(specDepartment($this->bangna), 'วิชัย', 'AAAE00002', 2);
    $this->other = specEmployee(specDepartment(specBranch($this->orgB)), 'มานะ', 'BBBE00001', 1);

    $this->somchaiTest = specTest($this->somchai, 0, '2026-01-10 08:00:00');
    $this->wichaiTest = specTest($this->wichai, 0.2, '2026-02-10 08:00:00');
    $this->otherTest = specTest($this->other, 0, '2026-03-10 08:00:00');

    $this->admin = specUser(permissions: ['list histories'], role: 'admin');
});

function historyIds($response): array
{
    return collect($response->viewData('test')->items())->pluck('id')->sort()->values()->all();
}

it('finds tests by employee code', function () {
    $response = $this->actingAs($this->admin)->get('/histories?q=AAAE00002')->assertOk();

    expect(historyIds($response))->toBe([$this->wichaiTest->id]);
});

it('finds tests by employee name', function () {
    $response = $this->actingAs($this->admin)->get('/histories?q='.urlencode('สมชาย'))->assertOk();

    expect(historyIds($response))->toBe([$this->somchaiTest->id]);
});

it('filters tests by branch', function () {
    $response = $this->actingAs($this->admin)->get('/histories?brn_id='.$this->bangna->id)->assertOk();

    expect(historyIds($response))->toBe([$this->wichaiTest->id]);
});

it('offers the branches as a filter', function () {
    $this->actingAs($this->admin)->get('/histories')
        ->assertOk()
        ->assertSee('name="brn_id"', false)
        ->assertSee('สาขาบางนา');
});

it('shows a company user only the tests and branches of that company', function () {
    $response = $this->actingAs(specUser($this->orgB, ['list histories']))->get('/histories')
        ->assertOk()
        ->assertDontSee('สาขาบางนา');

    expect(historyIds($response))->toBe([$this->otherTest->id]);
});

it('shows the employee code in the list', function () {
    $this->actingAs($this->admin)->get('/histories')->assertSee('AAAE00002');
});

it('says nothing was found when a search matches no test', function () {
    $this->actingAs($this->admin)->get('/histories?q=ZZZ')->assertOk()->assertSee('ไม่พบข้อมูลที่ค้นหา');
});

it('finds tests by first and last name together', function () {
    $response = $this->actingAs($this->admin)->get('/histories?q='.urlencode('สมชาย ทดสอบ'))->assertOk();

    expect(historyIds($response))->toBe([$this->somchaiTest->id]);
});
