<?php

// SRS F32: รายการเครื่องเป่าแสดงรุ่น สถานะ และความพร้อมใช้งาน

use App\Models\Device;
use App\Models\OrgDevice;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-06-20 10:00:00');

    $org = specOrg('AAA');
    $branch = specBranch($org);
    $this->staff = specUser($org, ['list org_devices']);

    foreach (['SN-ON' => now()->subMinute(), 'SN-OFF' => now()->subDay()] as $serial => $seen) {
        Device::create(['model' => 'EBS-010', 'serial_num' => $serial, 'created_date' => now(),
            'last_calibration' => now(), 'status' => 1, 'lastseen_at' => $seen]);
        OrgDevice::create(['name' => "ตู้ {$serial}", 'serial_num' => $serial, 'brn_id' => $branch->id, 'org_id' => $org->id]);
    }
});

it('shows the model, status and availability of each breathalyzer', function () {
    $this->actingAs($this->staff)->get('/admin/org-devices')
        ->assertOk()
        ->assertSee('EBS-010')
        ->assertSee('ใช้งาน')
        ->assertSee('ออนไลน์')
        ->assertSee('ออฟไลน์');
});
