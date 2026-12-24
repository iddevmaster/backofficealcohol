<?php

use App\Models\User;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo('2026-12-24 10:00:00');
});

function signedInUser(): User
{
    return User::create([
        'username' => 'u'.Str::random(8),
        'password' => 'secret123',
        'prefix_id' => '1',
        'first_name' => 'Test',
        'last_name' => 'User',
        'role_id' => '1',
    ]);
}

it('does not export the Excel report to visitors who are not signed in', function () {
    Excel::fake();

    $this->get('/report/alcohol/export')->assertRedirect('/login');
});

it('does not export the PDF report to visitors who are not signed in', function () {
    $this->get('/report/alcohol/pdf')->assertRedirect('/login');
});

it('still exports the Excel report for a signed-in user', function () {
    Excel::fake();

    $this->actingAs(signedInUser())->get('/report/alcohol/export')->assertOk();

    Excel::assertDownloaded('alcohol_report_20261224_100000.xlsx');
});

it('does not publish account credentials on the login page', function () {
    $this->get('/login')
        ->assertOk()
        ->assertDontSee('superadmin')
        ->assertDontSee('12345678');
});

it('does not load the rocket.new script on the login page', function () {
    $this->get('/login')->assertOk()->assertDontSee('rocket.new', false);
});

it('does not load the rocket.new script on signed-in pages', function () {
    $this->actingAs(signedInUser())->get('/dashboard')->assertOk()->assertDontSee('rocket.new', false);
});
