<?php
/**
 * Permission Classes untuk Users (mirip DRF BasePermission).
 */
class UserPermissions
{
    public static function requireAdmin(Request $request): array
    {
        $user = JwtAuth::requireAuth($request);
        if (($user['role'] ?? '') !== 'admin') {
            Response::error('Akses ditolak: khusus role admin', 403);
            exit;
        }
        return $user;
    }
}
