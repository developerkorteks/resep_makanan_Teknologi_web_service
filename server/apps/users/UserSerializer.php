<?php
/**
 * Serializer & Validator User (mirip DRF Serializer).
 */
class UserSerializer
{
    public const ALLOWED_ROLES = ['admin', 'moderator', 'anggota'];

    public static function validateRegister(array $input): array
    {
        $errors = [];

        $nama = trim((string)($input['nama'] ?? ''));
        $username = trim((string)($input['username'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');

        if ($nama === '') {
            $errors['nama'] = 'Nama wajib diisi';
        } elseif (mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama maksimal 100 karakter';
        }

        if ($username === '') {
            $errors['username'] = 'Username wajib diisi';
        } elseif (!preg_match('/^[a-zA-Z0-9]{4,30}$/', $username)) {
            $errors['username'] = 'Username harus 4-30 karakter huruf atau angka';
        }

        if ($email === '') {
            $errors['email'] = 'Email wajib diisi';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        }

        if ($password === '') {
            $errors['password'] = 'Password wajib diisi';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'nama' => $nama,
                'username' => $username,
                'email' => strtolower($email),
                'password' => $password,
            ],
        ];
    }

    public static function validateLogin(array $input): array
    {
        $username = trim((string)($input['username'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $errors = [];

        if ($username === '') {
            $errors['username'] = 'Username wajib diisi';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'username' => $username,
                'password' => $password,
            ],
        ];
    }

    public static function validateRoleUpdate(array $input): array
    {
        $role = trim((string)($input['role'] ?? ''));
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return [
                'valid' => false,
                'errors' => ['role' => 'Role harus salah satu dari: admin, moderator, anggota'],
            ];
        }
        return [
            'valid' => true,
            'role' => $role,
        ];
    }

    public static function serialize(array $user): array
    {
        return [
            'id' => (int)$user['id'],
            'nama' => $user['nama'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'created_at' => $user['created_at'],
        ];
    }
}
