<?php
/**
 * Spectre — Generate personalized workout plan (JSON)
 */
declare(strict_types=1);

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/workout-helper.php';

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
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.', 'data' => null]);
    exit;
}

if (!verify_csrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.', 'data' => null]);
    exit;
}

$frequency = (int) ($input['frequency'] ?? 0);
$duration  = (int) ($input['duration'] ?? 0);
$focus     = sanitize_input((string) ($input['focus'] ?? ''));

if (!in_array($frequency, [3, 4, 5], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid training frequency.', 'data' => null]);
    exit;
}

if (!in_array($duration, [30, 45, 60], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid session duration.', 'data' => null]);
    exit;
}

if (!in_array($focus, ['strength', 'skill', 'conditioning'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid focus.', 'data' => null]);
    exit;
}

try {
    require_once dirname(__DIR__) . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    $userStmt = $pdo->prepare(
        'SELECT body_type, level FROM users WHERE id = :id LIMIT 1'
    );
    $userStmt->execute(['id' => $userId]);
    $user = $userStmt->fetch();

    if (!$user || empty($user['body_type'])) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Body type required. Complete assessment first.', 'data' => null]);
        exit;
    }

    $bodyType = $user['body_type'];
    $level    = $user['level'] ?? 'beginner';
    $difficulties = allowed_difficulties_for_level($level);
    $params = body_type_training_params($bodyType);
    $templates = workout_day_templates($focus, $bodyType);
    $templates = array_slice($templates, 0, $frequency);

    $placeholders = implode(',', array_fill(0, count($difficulties), '?'));
    $exStmt = $pdo->prepare(
        "SELECT id, name, category, difficulty
         FROM exercises
         WHERE difficulty IN ($placeholders)
         ORDER BY category, name"
    );
    $exStmt->execute($difficulties);
    $allExercises = $exStmt->fetchAll();

    $byCategory = [];
    foreach ($allExercises as $ex) {
        $byCategory[$ex['category']][] = $ex;
    }

    $exerciseCount = match ($duration) {
        30 => 4,
        45 => 5,
        60 => 6,
        default => 5,
    };

    if ($bodyType === 'endomorph' && $focus !== 'skill') {
        $exerciseCount++;
    }

    $usedIds = [];
    $days = [];

    foreach ($templates as $index => $template) {
        $dayExercises = [];
        $categories = $template['categories'];

        if ($bodyType === 'ectomorph') {
            usort($categories, function ($a, $b) use ($params) {
                $weight = ['pull' => 3, 'push' => 2, 'legs' => 1, 'core' => 1, 'skill' => 2];
                return ($weight[$b] ?? 0) <=> ($weight[$a] ?? 0);
            });
        }

        foreach ($categories as $category) {
            if (count($dayExercises) >= $exerciseCount) {
                break;
            }
            $pool = $byCategory[$category] ?? [];
            if (count($pool) === 0) {
                continue;
            }

            shuffle($pool);
            foreach ($pool as $candidate) {
                if (in_array((int) $candidate['id'], $usedIds, true)) {
                    continue;
                }
                $sets = random_int($params['sets_min'], $params['sets_max']);
                $dayExercises[] = [
                    'id'       => (int) $candidate['id'],
                    'name'     => $candidate['name'],
                    'category' => $candidate['category'],
                    'sets'     => $sets,
                    'reps'     => $params['reps'],
                    'rest'     => $params['rest'],
                ];
                $usedIds[] = (int) $candidate['id'];
                break;
            }
        }

        while (count($dayExercises) < $exerciseCount) {
            $remaining = array_filter($allExercises, fn($e) => !in_array((int) $e['id'], $usedIds, true));
            if (count($remaining) === 0) {
                break;
            }
            $pick = $remaining[array_rand($remaining)];
            $sets = random_int($params['sets_min'], $params['sets_max']);
            $dayExercises[] = [
                'id'       => (int) $pick['id'],
                'name'     => $pick['name'],
                'category' => $pick['category'],
                'sets'     => $sets,
                'reps'     => $params['reps'],
                'rest'     => $params['rest'],
            ];
            $usedIds[] = (int) $pick['id'];
        }

        $days[] = [
            'day'        => $index + 1,
            'title'      => $template['title'],
            'exercises'  => $dayExercises,
        ];
    }

    $plan = [
        'frequency'       => $frequency,
        'duration'        => $duration,
        'focus'           => $focus,
        'body_type'       => $bodyType,
        'level'           => $level,
        'sets_range'      => $params['sets_min'] . '-' . $params['sets_max'],
        'reps'            => $params['reps'],
        'rest'            => $params['rest'],
        'days'            => $days,
        'generated_at'    => date('c'),
    ];

    echo json_encode([
        'success' => true,
        'message' => 'Workout plan generated.',
        'data'    => ['plan' => $plan],
    ]);
} catch (Throwable $e) {
    error_log('Workout generator: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to generate workout.', 'data' => null]);
}
