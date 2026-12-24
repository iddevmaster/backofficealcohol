<?php

namespace App\Http\Controllers\Concerns;

/** เจ้าหน้าที่บริษัทจัดการได้เฉพาะข้อมูลภายในบริษัทของตัวเอง (SDS UC02-UC04) */
trait ScopesToCompany
{
    protected function isCompanyUser(): bool
    {
        return ! auth()->user()->hasRole(['super-admin', 'admin']);
    }

    protected function ensureOwnCompany($orgId): void
    {
        abort_if($this->isCompanyUser() && (! $orgId || (int) $orgId !== (int) auth()->user()->org_id), 403);
    }
}
