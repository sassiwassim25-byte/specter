<?php
/**
 * Spectre — Save generated workout plan to database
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
if (!is_array($input) || !verify_csrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.', 'data' => null]);
    exit;
}

$plan = $input['plan'] ?? null;
if (!is_array($plan) || empty($plan['days'])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid plan data.', 'data' => null]);
    exit;
}

try {
    require_once dirname(__DIR__) . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    $bodyType = sanitize_input((string) ($plan['body_type'] ?? 'mesomorph'));
    $focus    = sanitize_input((string) ($plan['focus'] ?? 'strength'));
    $frequency = (int) ($plan['frequency'] ?? 3);

    $title = sprintf(
        '%d-Day %s Plan (%s)',
        $frequency,
        ucfirst($focus),
        ucfirst($bodyType)
    );

    $json = json_encode($plan, JSON_THROW_ON_ERROR);

    $stmt = $pdo->prepare(
        'INSERT INTO workouts (user_id, title, workout_type, body_type_target, difficulty,
         exercises_json, workout_date)
         VALUES (:user_id, :title, :workout_type, :body_type_target, :difficulty,
         :exercises_json, :workout_date)'
    );

    $userLevel = 'beginner';
    $u = $pdo->prepare('SELECT level FROM users WHERE id = :id');
    $u->execute(['id' => $userId]);
    $row = $u->fetch();
    if ($row) {
        $userLevel = $row['level'];
    }

    $stmt->execute([
        'user_id'          => $userId,
        'title'            => $title,
        'workout_type'     => $focus,
        'body_type_target' => in_array($bodyType, ['ectomorph', 'mesomorph', 'endomorph'], true)
            ? $bodyType : 'mesomorph',
        'difficulty'       => $userLevel,
        'exercises_json'   => $json,
        'workout_date'     => date('Y-m-d'),
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Workout plan saved.',
        'data'    => ['workout_id' => (int) $pdo->lastInsertId()],
    ]);
} catch (Throwable $e) {
    error_log('Workout save: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save plan.', 'data' => null]);
}
