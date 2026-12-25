<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;   // ✅ ต้อง use ของ Laravel


class Department extends Model
{
    /** @use HasFactory<\Database\Factories\DepartmentFactory> */
    use HasFactory;

        protected $fillable = [
        'dpm_id',
        'name',
        'brn_id',
    ];


    /** รหัสฝ่ายถัดไปของบริษัท เช่น IDDD001 */
    public static function nextCode(Organization $org): string
    {
        $last = static::whereHas('branches', fn ($q) => $q->where('org_id', $org->id))->pluck('dpm_id')
            ->map(fn ($code) => preg_match('/D(\d+)$/', (string) $code, $m) ? (int) $m[1] : 0)
            ->max();

        return $org->org_code.'D'.str_pad($last + 1, 3, '0', STR_PAD_LEFT);
    }

        public function branches(): BelongsTo
    {
        return $this->belongsTo(Branches::class, 'brn_id', 'id');
    }
}
