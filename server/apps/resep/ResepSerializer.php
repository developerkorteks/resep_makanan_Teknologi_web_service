<?php
/**
 * Serializer & Validator Resep (ala DRF ModelSerializer).
 */
class ResepSerializer
{
    public const ALLOWED_STATUS = ['aktif', 'ditinjau', 'arsip'];

    public static function validateCreate(array $input): array
    {
        $errors = [];
        $judul = trim((string)($input['judul'] ?? ''));
        $kategori = trim((string)($input['kategori'] ?? ''));
        $asalNegara = trim((string)($input['asal_negara'] ?? 'Indonesia'));
        $bahan = trim((string)($input['bahan'] ?? ''));
        $langkah = trim((string)($input['langkah'] ?? ''));

        if ($judul === '') {
            $errors['judul'] = 'Judul resep wajib diisi';
        } elseif (mb_strlen($judul) > 150) {
            $errors['judul'] = 'Judul maksimal 150 karakter';
        }
        if ($kategori === '') {
            $errors['kategori'] = 'Kategori wajib diisi';
        }
        if ($asalNegara === '') {
            $errors['asal_negara'] = 'Asal negara wajib diisi';
        }
        if ($bahan === '') {
            $errors['bahan'] = 'Bahan-bahan wajib diisi';
        }
        if ($langkah === '') {
            $errors['langkah'] = 'Langkah pembuatan wajib diisi';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'judul' => $judul,
                'kategori' => $kategori,
                'asal_negara' => $asalNegara,
                'bahan' => $bahan,
                'langkah' => $langkah,
            ],
        ];
    }

    public static function validateUpdate(array $input, bool $canModerate): array
    {
        $errors = [];
        $data = [];

        if (array_key_exists('judul', $input)) {
            $val = trim((string)$input['judul']);
            if ($val === '' || mb_strlen($val) > 150) {
                $errors['judul'] = 'Judul harus 1-150 karakter';
            } else {
                $data['judul'] = $val;
            }
        }
        foreach (['kategori', 'asal_negara', 'bahan', 'langkah'] as $field) {
            if (array_key_exists($field, $input)) {
                $val = trim((string)$input[$field]);
                if ($val === '') {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' tidak boleh kosong';
                } else {
                    $data[$field] = $val;
                }
            }
        }
        if (array_key_exists('status_moderasi', $input)) {
            if (!$canModerate) {
                $errors['status_moderasi'] = 'Hanya moderator atau admin yang dapat mengubah status moderasi';
            } else {
                $val = trim((string)$input['status_moderasi']);
                if (!in_array($val, self::ALLOWED_STATUS, true)) {
                    $errors['status_moderasi'] = 'Status moderasi harus: aktif, ditinjau, atau arsip';
                } else {
                    $data['status_moderasi'] = $val;
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $data,
        ];
    }

    public static function serialize(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'user_id' => (int)$row['user_id'],
            'penulis' => [
                'username' => $row['penulis_username'] ?? null,
                'nama' => $row['penulis_nama'] ?? null,
            ],
            'judul' => $row['judul'],
            'kategori' => $row['kategori'],
            'asal_negara' => $row['asal_negara'],
            'bahan' => $row['bahan'],
            'langkah' => $row['langkah'],
            'status_moderasi' => $row['status_moderasi'],
            'rata_rating' => $row['rata_rating'] !== null ? (float)$row['rata_rating'] : null,
            'total_ulasan' => (int)($row['total_ulasan'] ?? 0),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
