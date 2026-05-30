<?php
/**
 * Spectre — Update skill progression stage
 */
declare(strict_types=1);

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/skills-data.php';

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

$skillName = sanitize_input((string) ($input['skill_name'] ?? ''));
$stageIndex = (int) ($input['stage_index'] ?? -1);
$completed = (bool) ($input['completed'] ?? false);

$definitions = get_skill_definitions();
if (!isset($definitions[$skillName])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid skill.', 'data' => null]);
    exit;
}

$stages = $definitions[$skillName];
$total = count($stages);

if ($stageIndex < 0 || $stageIndex >= $total) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid stage index.', 'data' => null]);
    exit;
}

try {
    require_once dirname(__DIR__) . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    $stmt = $pdo->prepare(
        'SELECT id, current_stage, stages_json FROM skill_progressions
         WHERE user_id = :user_id AND skill_name = :skill_name LIMIT 1'
    );
    $stmt->execute(['user_id' => $userId, 'skill_name' => $skillName]);
    $row = $stmt->fetch();

    if (!$row) {
        $insert = $pdo->prepare(
            'INSERT INTO skill_progressions (user_id, skill_name, current_stage, stages_json)
             VALUES (:user_id, :skill_name, 0, :stages_json)'
        );
        $insert->execute([
            'user_id'     => $userId,
            'skill_name'  => $skillName,
            'stages_json' => default_stages_json($stages),
        ]);
        $row = [
            'id'            => (int) $pdo->lastInsertId(),
            'current_stage' => 0,
            'stages_json'   => default_stages_json($stages),
        ];
    }

    $parsed = parse_skill_progression($row);
    $completedList = $parsed['completed'];

    $firstIncomplete = $total - 1;
    for ($i = 0; $i < $total; $i++) {
        if (!in_array($i, $completedList, true)) {
            $firstIncomplete = $i;
            break;
        }
    }

    if ($completed && $stageIndex !== $firstIncomplete) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Complete stages in order.', 'data' => null]);
        exit;
    }

    if (!$completed && !in_array($stageIndex, $completedList, true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Stage is not completed.', 'data' => null]);
        exit;
    }

    if ($completed) {
        if (!in_array($stageIndex, $completedList, true)) {
            $completedList[] = $stageIndex;
        }
        sort($completedList);
    } else {
        $completedList = array_values(array_filter(
            $completedList,
            fn(int $i) => $i !== $stageIndex
        ));
    }

    $currentStage = $total - 1;
    for ($i = 0; $i < $total; $i++) {
        if (!in_array($i, $completedList, true)) {
            $currentStage = $i;
            break;
        }
    }

    $stagesJson = json_encode([
        'stages'    => $stages,
        'completed' => $completedList,
    ], JSON_THROW_ON_ERROR);

    $update = $pdo->prepare(
        'UPDATE skill_progressions
         SET current_stage = :current_stage, stages_json = :stages_json
         WHERE user_id = :user_id AND skill_name = :skill_name'
    );
    $update->execute([
        'current_stage' => $currentStage,
        'stages_json'   => $stagesJson,
        'user_id'       => $userId,
        'skill_name'    => $skillName,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Skill progression updated.',
        'data'    => [
            'skill_name'     => $skillName,
            'current_stage'  => $currentStage,
            'completed'      => $completedList,
            'total_stages'   => $total,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Skill update: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Update failed.', 'data' => null]);
}
