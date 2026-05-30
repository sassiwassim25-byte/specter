<?php
/**
 * Spectre — Save progress metric entry
 */
declare(strict_types=1);

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.', 'data' => null]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.', 'data' => null]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!verify_csrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.', 'data' => null]);
    exit;
}

$metricType = sanitize_input((string) ($input['metric_type'] ?? ''));
$metricName = sanitize_input((string) ($input['metric_name'] ?? ''));
$value      = (float) ($input['value'] ?? 0);
$unit       = sanitize_input((string) ($input['unit'] ?? ''));
$recordedDate = sanitize_input((string) ($input['recorded_date'] ?? ''));
$notes      = sanitize_input((string) ($input['notes'] ?? ''));

$allowedTypes = ['strength', 'skill', 'body'];
if (!in_array($metricType, $allowedTypes, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid metric type.', 'data' => null]);
    exit;
}

$metricsByType = [
    'strength' => ['Pull-Ups', 'Dips', 'Push-Ups', 'Weighted Pull-Ups', 'Weighted Dips'],
    'skill'    => ['Handstand Hold (sec)', 'Front Lever Hold (sec)', 'Planche Hold (sec)'],
    'body'     => ['Weight (kg)', 'Height (cm)', 'Body Fat %'],
];

if (!in_array($metricName, $metricsByType[$metricType], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid metric name.', 'data' => null]);
    exit;
}

if ($value <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Value must be greater than zero.', 'data' => null]);
    exit;
}

if ($recordedDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $recordedDate)) {
    $recordedDate = date('Y-m-d');
}

try {
    require_once dirname(__DIR__) . '/includes/db.php';
    $pdo = get_db();

    $stmt = $pdo->prepare(
        'INSERT INTO progress (user_id, metric_type, metric_name, value, unit, recorded_date, notes)
         VALUES (:user_id, :metric_type, :metric_name, :value, :unit, :recorded_date, :notes)'
    );
    $stmt->execute([
        'user_id'       => (int) $_SESSION['user_id'],
        'metric_type'   => $metricType,
        'metric_name'   => $metricName,
        'value'         => $value,
        'unit'          => $unit !== '' ? $unit : '—',
        'recorded_date' => $recordedDate,
        'notes'         => $notes !== '' ? $notes : null,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Progress logged successfully.',
        'data'    => ['id' => (int) $pdo->lastInsertId()],
    ]);
} catch (Throwable $e) {
    error_log('Progress save: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save progress.', 'data' => null]);
}
