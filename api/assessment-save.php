<?php
/**
 * Spectre — Save body type assessment result to session
 */
declare(strict_types=1);

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.', 'data' => null]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request body.', 'data' => null]);
    exit;
}

$csrf = $input['csrf_token'] ?? '';
if (!verify_csrf(is_string($csrf) ? $csrf : null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.', 'data' => null]);
    exit;
}

$bodyType = sanitize_input((string) ($input['body_type'] ?? ''));
$allowed = ['ectomorph', 'mesomorph', 'endomorph'];

if (!in_array($bodyType, $allowed, true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid body type.', 'data' => null]);
    exit;
}

$_SESSION['body_type'] = $bodyType;
$_SESSION['assessment_completed'] = true;

echo json_encode([
    'success' => true,
    'message' => 'Body type saved.',
    'data'    => ['body_type' => $bodyType],
]);
