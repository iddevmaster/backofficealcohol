<?php

namespace App\Support;

use Laravel\Sanctum\PersonalAccessToken;

/** บริษัทที่คำขอปัจจุบันถูกจำกัดไว้ ใช้ทั้งหน้าเว็บและบริการ API */
class CompanyScope
{
    /** @return int|null id ของบริษัท; null = เห็นทุกบริษัท */
    public static function id(): ?int
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            foreach ((array) $token->abilities as $ability) {
                if (str_starts_with((string) $ability, 'org:')) {
                    return (int) substr($ability, 4);
                }
            }

            // token ที่ออกก่อนการผูกบริษัท: จำกัดได้เมื่อเจ้าของ token สังกัดบริษัทเท่านั้น
            return $isAdmin || ! $user->org_id ? null : (int) $user->org_id;
        }

        return $isAdmin ? null : (int) $user->org_id;
    }

    public static function ensure($orgId): void
    {
        $scope = self::id();

        abort_if($scope !== null && (! $orgId || (int) $orgId !== $scope), 403);
    }
}
