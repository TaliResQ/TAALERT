
<?php
/**
 * TALIRESQ - LIVE INCIDENT API
 * PHP 7.4+ | Supabase PostgreSQL | PDO
 */

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function sendResponse($success, $data = [], $message = '', $code = 200)
{
    http_response_code($code);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'count' => count($data),
        'data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}

try {

    require_once __DIR__ . '/../../config/db.php';

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception('Invalid database connection.');
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get the actual columns from public.incidents.
    $columnQuery = $pdo->prepare("
        SELECT column_name
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'incidents'
    ");

    $columnQuery->execute();

    $columns = $columnQuery->fetchAll(PDO::FETCH_COLUMN);

    if (!$columns) {
        throw new Exception('The public.incidents table was not found.');
    }

    $has = function ($name) use ($columns) {
        return in_array($name, $columns, true);
    };

    $choose = function ($names) use ($has) {
        foreach ($names as $name) {
            if ($has($name)) {
                return $name;
            }
        }
        return null;
    };

    $column = function ($name) {
        return '"' . str_replace('"', '""', $name) . '"';
    };

    // Support either incident_id or id as the primary key.
    $idColumn = $choose(['incident_id', 'id']);

    if (!$idColumn) {
        throw new Exception('Incident primary key was not found.');
    }

    if (!$has('resolved_at')) {
        throw new Exception('The resolved_at column is required.');
    }

    $optional = [
        'report_id' => ['report_id'],
        'category' => ['category', 'incident_type', 'type'],
        'location' => ['location', 'address'],
        'description' => ['description', 'details'],
        'latitude' => ['latitude', 'lat'],
        'longitude' => ['longitude', 'lng', 'long'],
        'priority_level' => ['priority_level', 'priority'],
        'report_status' => ['status', 'incident_status'],
        'resident_status' => ['resident_status'],
        'photo_url' => ['photo_url', 'image_url'],
        'created_at' => ['created_at']
    ];

    $select = [];

    $select[] = $column($idColumn) . ' AS id';

    foreach ($optional as $alias => $candidates) {

        $actualColumn = $choose($candidates);

        if ($actualColumn) {

            $select[] =
                $column($actualColumn) . ' AS "' . $alias . '"';

        } else {

            $select[] =
                'NULL AS "' . $alias . '"';

        }
    }

    $select[] = "'Active' AS incident_status";

    $select[] = $column('resolved_at') . ' AS resolved_at';

    $orderBy = $has('created_at')
        ? $column('created_at') . ' DESC'
        : $column($idColumn) . ' DESC';

    $sql = "
        SELECT " . implode(",\n", $select) . "
        FROM public.incidents
        WHERE resolved_at IS NULL
        ORDER BY {$orderBy}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($incidents as &$incident) {

        $incident['id'] = (int) $incident['id'];

        $incident['latitude'] =
            is_numeric($incident['latitude'])
                ? (float) $incident['latitude']
                : null;

        $incident['longitude'] =
            is_numeric($incident['longitude'])
                ? (float) $incident['longitude']
                : null;

        $incident['category'] =
            $incident['category'] ?? 'Incident';

        $incident['priority_level'] =
            $incident['priority_level'] ?? 'Unspecified';

        $incident['report_status'] =
            $incident['report_status'] ?? 'Active';

    }

    unset($incident);

    sendResponse(true, $incidents, 'Incidents retrieved successfully.');

} catch (Throwable $e) {

    error_log(
        '[TaliResQ Live Incidents] ' . $e->getMessage()
    );

    sendResponse(
        false,
        [],
        'Unable to retrieve incident reports. Check the database configuration.',
        500
    );
}
