<?php

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TambonController;
use App\Http\Controllers\FingerController;
use App\Http\Controllers\HistoriesController;
use App\Http\Controllers\Api\DeviceApiController;

Route::get('/provinces', [TambonController::class , 'getProvinces' ]);
Route::get('/amphoes', [TambonController::class , 'getAmphoes' ]);
Route::get('/tambons', [TambonController::class , 'getTambons' ]);

// บริการรุ่นเดิม: ใช้ session ของหน้าเว็บ หรือ Sanctum token อย่างใดอย่างหนึ่ง
Route::middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, 'auth:sanctum'])->group(function () {
    Route::middleware('permission:list finger')->group(function () {
        Route::get('/filteremploy', [FingerController::class , 'filteredUsers' ]);
        Route::get('/filteremphm', [FingerController::class , 'filteredUsersFromHm' ]);
        Route::post('/savefinger', [FingerController::class , 'saveFinger' ]);
        Route::post('/delall', [FingerController::class , 'delfingerall' ]);
        Route::post('/delallone', [FingerController::class , 'delfingerone' ]);
        Route::post('/em/checkfinger', [FingerController::class , 'checkFinger' ]);
    });

    Route::get('/testacl', [HistoriesController::class , 'filteredUsersTest' ])->middleware('permission:list histories');
});

// Device API — protected by Sanctum personal access token
Route::middleware('auth:sanctum')->prefix('device')->group(function () {
    Route::post('/register', [DeviceApiController::class, 'register']);
    Route::post('/heartbeat', [DeviceApiController::class, 'heartbeat']);
    Route::get('/employee/{org_id}/{emp_id}', [DeviceApiController::class, 'getEmployee']);
    Route::get('/employees/{org_id}',          [DeviceApiController::class, 'getEmployees']);
    Route::post('/employee/fingerprint',      [DeviceApiController::class, 'storeFingerprint']);
    Route::post('/scans/{org_id}',            [DeviceApiController::class, 'storeScan']);
    Route::post('/scans/anonymous/{org_id}',  [DeviceApiController::class, 'storeAnonymousScan']);
    Route::post('/test',                      [DeviceApiController::class, 'storeTest']);
});