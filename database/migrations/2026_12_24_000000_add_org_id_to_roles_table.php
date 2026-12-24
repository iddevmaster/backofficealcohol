<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // บางฐานข้อมูลมี column นี้อยู่แล้ว (SDS: Roles(name, org_id))
        if (! Schema::hasColumn('roles', 'org_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unsignedBigInteger('org_id')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        // ไม่ลบ column เพราะบางฐานข้อมูลมีมาก่อน migration นี้และมีข้อมูลแล้ว
    }
};
