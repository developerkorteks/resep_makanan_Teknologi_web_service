<?php
/**
 * Permission Ulasan: Object-level ownership (F2).
 * Anggota hanya boleh melihat/mengubah/menghapus ulasan miliknya pada endpoint /ulasan.
 */
class UlasanPermissions
{
    public static function isPrivileged(array $authUser): bool
    {
        return in_array($authUser['role'] ?? '', ['admin', 'moderator'], true);
    }

    public static function canAccess(array $authUser, array $ulasan): bool
    {
        if (self::isPrivileged($authUser)) {
            return true;
        }
        return (int)$authUser['sub'] === (int)$ulasan['user_id'];
    }
}
