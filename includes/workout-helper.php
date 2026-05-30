<?php
/**
 * Spectre — Workout generation helpers
 */
declare(strict_types=1);

/**
 * @return list<string>
 */
function allowed_difficulties_for_level(string $level): array
{
    return match ($level) {
        'advanced'     => ['beginner', 'intermediate', 'advanced'],
        'intermediate' => ['beginner', 'intermediate'],
        default        => ['beginner'],
    };
}

/**
 * Training parameters by body type.
 *
 * @return array{sets_min: int, sets_max: int, reps: string, rest: string, pull_weight: int}
 */
function body_type_training_params(string $bodyType): array
{
    return match ($bodyType) {
        'ectomorph' => [
            'sets_min'    => 3,
            'sets_max'    => 4,
            'reps'        => '6-8',
            'rest'        => '90-120s',
            'pull_weight' => 3,
        ],
        'endomorph' => [
            'sets_min'    => 4,
            'sets_max'    => 5,
            'reps'        => '12-15',
            'rest'        => '45-60s',
            'pull_weight' => 1,
        ],
        default => [
            'sets_min'    => 3,
            'sets_max'    => 4,
            'reps'        => '8-12',
            'rest'        => '60-90s',
            'pull_weight' => 2,
        ],
    };
}

/**
 * Day templates by focus.
 *
 * @return list<array{title: string, categories: list<string>}>
 */
function workout_day_templates(string $focus, string $bodyType): array
{
    if ($focus === 'skill') {
        return [
            ['title' => 'Skill A — Balance & Lever', 'categories' => ['skill', 'core']],
            ['title' => 'Skill B — Pull Strength', 'categories' => ['pull', 'skill']],
            ['title' => 'Active Recovery', 'categories' => ['core', 'push']],
            ['title' => 'Skill C — Push & Handstand', 'categories' => ['skill', 'push']],
            ['title' => 'Full Skill Session', 'categories' => ['skill', 'pull', 'core']],
        ];
    }

    if ($focus === 'conditioning') {
        $days = [
            ['title' => 'HIIT Circuit A', 'categories' => ['legs', 'core', 'push']],
            ['title' => 'HIIT Circuit B', 'categories' => ['pull', 'legs', 'core']],
            ['title' => 'Metabolic Finisher', 'categories' => ['core', 'legs', 'push']],
            ['title' => 'Conditioning + Core', 'categories' => ['core', 'legs', 'pull']],
            ['title' => 'Full Body Burn', 'categories' => ['push', 'pull', 'legs', 'core']],
        ];
        if ($bodyType === 'endomorph') {
            return $days;
        }
        return array_slice($days, 0, 4);
    }

    // strength default
    if ($bodyType === 'ectomorph') {
        return [
            ['title' => 'Compound Pull Power', 'categories' => ['pull', 'core']],
            ['title' => 'Push Strength', 'categories' => ['push', 'core']],
            ['title' => 'Legs & Recovery', 'categories' => ['legs', 'core']],
            ['title' => 'Pull Volume', 'categories' => ['pull', 'push']],
            ['title' => 'Upper Strength', 'categories' => ['pull', 'push', 'core']],
        ];
    }

    if ($bodyType === 'endomorph') {
        return [
            ['title' => 'Strength + Core', 'categories' => ['push', 'core']],
            ['title' => 'Pull & Conditioning', 'categories' => ['pull', 'core', 'legs']],
            ['title' => 'Legs & HIIT Finisher', 'categories' => ['legs', 'core']],
            ['title' => 'Circuit Strength', 'categories' => ['push', 'pull', 'core']],
            ['title' => 'Full Body Conditioning', 'categories' => ['legs', 'core', 'push', 'pull']],
        ];
    }

    return [
        ['title' => 'Pull & Skill', 'categories' => ['pull', 'skill']],
        ['title' => 'Push Focus', 'categories' => ['push', 'core']],
        ['title' => 'Legs & Core', 'categories' => ['legs', 'core']],
        ['title' => 'Balanced Upper', 'categories' => ['pull', 'push']],
        ['title' => 'Skill Integration', 'categories' => ['skill', 'pull', 'push']],
    ];
}

/**
 * Calculate consecutive workout day streak.
 *
 * @param list<string> $dates Y-m-d strings, newest first
 */
function calculate_workout_streak(array $dates): int
{
    if (count($dates) === 0) {
        return 0;
    }

    $unique = array_values(array_unique($dates));
    rsort($unique);

    $streak = 0;
    $expected = new DateTimeImmutable($unique[0]);

    foreach ($unique as $dateStr) {
        $d = new DateTimeImmutable($dateStr);
        if ($d->format('Y-m-d') === $expected->format('Y-m-d')) {
            $streak++;
            $expected = $expected->modify('-1 day');
        } else {
            break;
        }
    }

    return $streak;
}
