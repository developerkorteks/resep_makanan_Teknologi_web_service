<?php
/**
 * Views Integrasi API Pihak Ketiga (F6).
 */
class IntegrationViews
{
    public static function inspirasi(Request $request): void
    {
        $q = trim((string)($request->query['q'] ?? 'Rendang'));
        $pdo = Database::getConnection();
        $result = MealDbService::search($pdo, $q);

        if (!$result['ok']) {
            Response::error(
                'Layanan inspirasi resep (TheMealDB) sedang tidak dapat dihubungi',
                503,
                ['detail' => $result['error']],
                $result['log_note']
            );
            return;
        }

        Response::json([
            'status' => 'success',
            'source' => 'TheMealDB (https://www.themealdb.com)',
            'cached' => $result['cached'],
            'query' => $q,
            'data' => $result['data'],
        ], 200, $result['log_note']);
    }

    public static function infoNegaraResep(Request $request, array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID resep tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $resep = ResepModel::findById($pdo, $id);
        if ($resep === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        $result = CountryService::getByCountryName($pdo, $resep['asal_negara']);
        if (!$result['ok']) {
            Response::error(
                'Layanan informasi negara (REST Countries) sedang tidak dapat dihubungi',
                503,
                ['detail' => $result['error']],
                $result['log_note']
            );
            return;
        }

        Response::json([
            'status' => 'success',
            'source' => 'REST Countries (https://restcountries.com)',
            'cached' => $result['cached'],
            'resep_id' => $id,
            'asal_negara' => $resep['asal_negara'],
            'data' => $result['data'],
        ], 200, $result['log_note']);
    }
}
