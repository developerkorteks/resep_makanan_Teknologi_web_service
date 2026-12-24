<?php
/**
 * Permission Resep: pemilik atau moderator/admin.
 */
class ResepPermissions
{
    public static function canModify(array $authUser, array $resep): bool
    {
        $role = $authUser['role'] ?? '';
        if (in_array($role, ['admin', 'moderator'], true)) {
            return true;
        }
        return (int)$authUser['sub'] === (int)$resep['user_id'];
    }

    public static function canModerate(array $authUser): bool
    {
        return in_array($authUser['role'] ?? '', ['admin', 'moderator'], true);
    }
}
