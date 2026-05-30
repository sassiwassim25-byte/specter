<?php
/**
 * Spectre — Skill progression definitions
 */
declare(strict_types=1);

/**
 * @return array<string, list<string>>
 */
function get_skill_definitions(): array
{
    return [
        'Handstand' => [
            'Wall Handstand',
            'Chest-to-Wall',
            'Freestanding',
            'Finger Balance',
        ],
        'Front Lever' => [
            'Tuck',
            'Advanced Tuck',
            'One Leg',
            'Straddle',
            'Full',
        ],
        'Planche' => [
            'Frog Stand',
            'Tuck',
            'Advanced Tuck',
            'Straddle',
            'Full',
        ],
        'Muscle-Up' => [
            'Pull-Up Strength',
            'Explosive Pull-Ups',
            'Transition Drills',
            'Full Muscle-Up',
        ],
        'Human Flag' => [
            'Side Lever',
            'Tuck Flag',
            'Half Flag',
            'Full Flag',
        ],
    ];
}

/**
 * Default stages_json for a new skill row.
 *
 * @param list<string> $stages
 */
function default_stages_json(array $stages): string
{
    return json_encode([
        'stages'    => $stages,
        'completed' => [],
    ], JSON_THROW_ON_ERROR);
}

/**
 * @param array<string, mixed> $row
 * @return array{stages: list<string>, completed: list<int>, current_stage: int}
 */
function parse_skill_progression(array $row): array
{
    $data = json_decode($row['stages_json'] ?? '{}', true);
    if (!is_array($data)) {
        $data = [];
    }

    $stages = $data['stages'] ?? [];
    $completed = $data['completed'] ?? [];
    if (!is_array($stages)) {
        $stages = [];
    }
    if (!is_array($completed)) {
        $completed = [];
    }

    $completed = array_map('intval', $completed);
    $current = (int) ($row['current_stage'] ?? 0);

    return [
        'stages'        => $stages,
        'completed'     => $completed,
        'current_stage' => $current,
    ];
}

/**
 * Body-type training recommendations.
 */
function get_body_type_recommendation(string $bodyType): string
{
    return match ($bodyType) {
        'ectomorph' => 'Focus on muscle gain. Prioritize compound pulls, longer rest periods, caloric surplus.',
        'mesomorph' => 'Balanced strength and skill work. Moderate volume, moderate recovery.',
        'endomorph' => 'Higher conditioning volume. HIIT circuits, fat-loss focus, shorter rest.',
        default     => 'Complete your body type assessment to unlock personalized recommendations.',
    };
}
