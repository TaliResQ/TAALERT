
<?php
// admin/assets/live-incidents.php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    // Adjust this path if your config/db.php is located elsewhere.
    require_once __DIR__ . '/../../config/db.php';

    // Uses the PDO connection from config/db.php.
    $sql = "
        SELECT
            id,
            report_id,
            category,
            location,
            description,
            photo_url,
            latitude,
            longitude,
            priority AS priority_level,
            created_at,
            CASE
                WHEN resolved_at IS NULL THEN 'Active'
                ELSE 'Resolved'
            END AS incident_status
        FROM public.incidents
        ORDER BY created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $incidents
    ], JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {
    error_log('Live incidents API error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve submitted incident reports.'
    ]);
}
