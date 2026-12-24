<?php

// SRS F36/F37, SDS UC07: รายงานที่ส่งออกต้องเป็นข้อมูลของบริษัทผู้ใช้เท่านั้น

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    // MySQL มี CONCAT อยู่แล้ว ส่วน SQLite ที่ใช้ทดสอบยังไม่มี
    DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', fn (...$parts) => implode('', $parts));

    $this->travelTo('2026-06-20 10:00:00');

    $this->orgA = specOrg('AAA');
    $this->orgB = specOrg('BBB');
    specTest(specEmployee(specDepartment(specBranch($this->orgA)), 'สมชาย', 'AAAE00001', 1), 0, '2026-05-02 08:00:00');
    specTest(specEmployee(specDepartment(specBranch($this->orgB)), 'มานะ', 'BBBE00001', 1), 0, '2026-05-02 08:00:00');
});

function exportedCodes(): array
{
    $codes = [];
    Excel::assertDownloaded('alcohol_report_20260620_100000.xlsx', function ($export) use (&$codes) {
        $codes = $export->collection()->pluck('emp_id')->sort()->values()->all();

        return true;
    });

    return $codes;
}

it('exports only the company of a company user', function () {
    Excel::fake();

    $this->actingAs(specUser($this->orgA))->get('/report/alcohol/export?org_id='.$this->orgB->id)->assertOk();

    expect(exportedCodes())->toBe(['AAAE00001']);
});

it('exports nothing for a user with no company', function () {
    Excel::fake();

    $this->actingAs(specUser())->get('/report/alcohol/export')->assertOk();

    expect(exportedCodes())->toBe([]);
});

it('exports every company for an administrator', function () {
    Excel::fake();

    $this->actingAs(specUser(role: 'admin'))->get('/report/alcohol/export')->assertOk();

    expect(exportedCodes())->toBe(['AAAE00001', 'BBBE00001']);
});
