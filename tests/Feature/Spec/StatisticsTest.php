<?php

// SRS F35, SDS FD34: จำนวนการทดสอบต่อวัน อัตราผลเป็นศูนย์ และผู้มีผลเกินกำหนด กรองตามวันที่หรือเดือน

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-06-20 10:00:00');

    $this->orgA = specOrg('AAA');
    $this->orgB = specOrg('BBB');
    $department = specDepartment(specBranch($this->orgA));
    $somchai = specEmployee($department, 'สมชาย', 'AAAE00001', 1);
    $wichai = specEmployee($department, 'วิชัย', 'AAAE00002', 2);
    $other = specEmployee(specDepartment(specBranch($this->orgB)), 'มานะ', 'BBBE00001', 1);

    specTest($somchai, 0, '2026-05-02 08:00:00');
    specTest($wichai, 0.2, '2026-05-02 09:00:00');
    specTest($wichai, 0.35, '2026-05-03 08:00:00');
    specTest($somchai, 0, '2026-05-03 09:00:00');
    specTest($other, 0.5, '2026-05-04 08:00:00');
    specTest($somchai, 0, '2026-06-10 08:00:00');

    $this->admin = specUser(role: 'admin');
});

it('summarises the selected month', function () {
    $stats = $this->actingAs($this->admin)->get('/dashboard?month=2026-05')->assertOk()->viewData('stats');

    expect($stats['total'])->toBe(5)
        ->and($stats['zero'])->toBe(2)
        ->and($stats['zeroRate'])->toBe(40.0);
});

it('counts the tests of each day', function () {
    $stats = $this->actingAs($this->admin)->get('/dashboard?month=2026-05')->viewData('stats');

    expect($stats['daily']->pluck('total', 'date')->all())
        ->toBe(['2026-05-02' => 2, '2026-05-03' => 2, '2026-05-04' => 1]);
});

it('lists each person over the limit once', function () {
    $response = $this->actingAs($this->admin)->get('/dashboard?month=2026-05');
    $over = $response->viewData('stats')['over'];

    expect($over->pluck('emp_id')->all())->toBe(['BBBE00001', 'AAAE00002'])
        ->and($over->last()['times'])->toBe(2)
        ->and($over->last()['max'])->toBe(0.35);

    $response->assertSee('ผู้มีผลเกินกำหนด')->assertSee('AAAE00002');
});

it('filters by a date range', function () {
    $stats = $this->actingAs($this->admin)
        ->get('/dashboard?date_from=2026-05-03&date_to=2026-05-04')
        ->viewData('stats');

    expect($stats['total'])->toBe(3);
});

it('shows the current month when no filter is chosen', function () {
    $stats = $this->actingAs($this->admin)->get('/dashboard')->viewData('stats');

    expect($stats['total'])->toBe(1)->and($stats['from'])->toBe('2026-06-01');
});

it('counts only the company of a company user', function () {
    $stats = $this->actingAs(specUser($this->orgB))->get('/dashboard?month=2026-05')->viewData('stats');

    expect($stats['total'])->toBe(1);
});
