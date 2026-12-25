<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();


     $this->call(UserSeeder::class);
      $this->call([
        RolesAndPermissionsSeeder::class,
        
        
        // RoleSeeder::class,
        // CreateAdminUserSeeder::class,
    ]);
      $this->call(\Database\Seeders\OrganizeSeeder::class);
      $this->call(\Database\Seeders\ProvinceSeeder::class);
      $this->call(\Database\Seeders\TambonSeeder::class);
      $this->call(\Database\Seeders\AmphursSeeder::class);
         $this->call(\Database\Seeders\PrefixesSeeder::class);

        // ข้อมูลตัวอย่างใช้ factory ซึ่งต้องมีแพ็กเกจ faker (ไม่มีเมื่อติดตั้งแบบ --no-dev)
        if (class_exists(\Faker\Factory::class)) {
            $this->call([DepartmentSeeder::class, BranchesSeeder::class, DevicesSeeder::class]);
        }

  $this->call(\Database\Seeders\EmoSeeder::class);
   $this->call(\Database\Seeders\FingerSeeder::class);
  
    }
}
