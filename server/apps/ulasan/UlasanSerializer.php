<?php
/**
 * Serializer & Validator Ulasan.
 */
class UlasanSerializer
{
    public static function validateCreate(array $input, ?int $resepIdFromPath = null): array
    {
        $errors = [];
        $resepId = $resepIdFromPath ?? (int)($input['resep_id'] ?? 0);
        $rating = isset($input['rating']) ? (int)$input['rating'] : 0;
        $komentar = trim((string)($input['komentar'] ?? ''));

        if ($resepId <= 0) {
            $errors['resep_id'] = 'resep_id wajib diisi dengan angka valid';
        }
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Rating harus angka antara 1 sampai 5';
        }
        if ($komentar === '') {
            $errors['komentar'] = 'Komentar wajib diisi';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => [
                'resep_id' => $resepId,
                'rating' => $rating,
                'komentar' => $komentar,
            ],
        ];
    }

    public static function validateUpdate(array $input): array
    {
        $errors = [];
        $data = [];

        if (array_key_exists('rating', $input)) {
            $rating = (int)$input['rating'];
            if ($rating < 1 || $rating > 5) {
                $errors['rating'] = 'Rating harus angka antara 1 sampai 5';
            } else {
                $data['rating'] = $rating;
            }
        }
        if (array_key_exists('komentar', $input)) {
            $komentar = trim((string)$input['komentar']);
            if ($komentar === '') {
                $errors['komentar'] = 'Komentar tidak boleh kosong';
            } else {
                $data['komentar'] = $komentar;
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
            'resep_id' => (int)$row['resep_id'],
            'resep_judul' => $row['resep_judul'] ?? null,
            'user_id' => (int)$row['user_id'],
            'pengulas' => [
                'username' => $row['pengulas_username'] ?? null,
                'nama' => $row['pengulas_nama'] ?? null,
            ],
            'rating' => (int)$row['rating'],
            'komentar' => $row['komentar'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
