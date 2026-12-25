<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;   // ✅ ต้อง use ของ Laravel

class Branches extends Model
{
    /** @use HasFactory<\Database\Factories\BranchesFactory> */
    use HasFactory;


        protected $fillable = [
        'brn_id', 'name', 'address',
        'tambon_id', 'amphur_id', 'province_id',
        'org_id',
    ];


    /** รหัสสาขาถัดไปของบริษัท เช่น IDDB001 (นับจากรหัสสูงสุด กันรหัสซ้ำหลังลบ) */
    public static function nextCode(Organization $org): string
    {
        $last = static::where('org_id', $org->id)->pluck('brn_id')
            ->map(fn ($code) => preg_match('/B(\d+)$/', (string) $code, $m) ? (int) $m[1] : 0)
            ->max();

        return $org->org_code.'B'.str_pad($last + 1, 3, '0', STR_PAD_LEFT);
    }

      public function organize(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'org_id', 'id');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'id');
    }

        public function amphur(): BelongsTo
    {
        return $this->belongsTo(Amphurs::class, 'amphur_id', 'id');
    }

        public function tambon(): BelongsTo
    {
        return $this->belongsTo(Tambon::class, 'tambon_id', 'id');
    }
}
