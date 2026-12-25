<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    // สิทธิ์เพิ่ม/แก้ไข/ลบผลการทดสอบ (SoW 3.1.13) ให้ผู้ดูแลระบบเป็นค่าเริ่มต้น
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(['create histories', 'edit histories', 'delete histories'])
            ->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));

        Role::whereIn('name', ['super-admin', 'admin'])->where('guard_name', 'web')->get()
            ->each(fn ($role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', ['create histories', 'edit histories', 'delete histories'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
