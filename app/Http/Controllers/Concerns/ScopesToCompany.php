<?php

namespace App\Http\Controllers\Concerns;

use App\Support\CompanyScope;

/** เจ้าหน้าที่บริษัทจัดการได้เฉพาะข้อมูลภายในบริษัทของตัวเอง (SDS UC02-UC04) */
trait ScopesToCompany
{
    protected function isCompanyUser(): bool
    {
        return CompanyScope::id() !== null;
    }

    protected function ensureOwnCompany($orgId): void
    {
        CompanyScope::ensure($orgId);
    }
}
