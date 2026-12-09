<?php

function workout_response(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

function workout_routine(array $row): array
{
    return [
        'id' => 'saved-' . $row['id'],
        'name' => $row['name'],
        'exercises' => json_decode($row['exercises'], true, flags: JSON_THROW_ON_ERROR),
    ];
}

function workout_entry(array $row): array
{
    $row['exercises'] = json_decode($row['exercises'], true, flags: JSON_THROW_ON_ERROR);
    return $row;
}

function workout_data(string $path, string $key): array
{
    return json_decode(file_get_contents(__DIR__ . '/../frontend/' . $path), true, flags: JSON_THROW_ON_ERROR)[$key];
}

function workout_catalog(): array
{
    return array_column(workout_data('images-db/exercises.json', 'exercises'), null, 'id');
}

function create_workout(PDO $pdo, int $userId, array $input): array
{
    $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
    $ids = $input['exercise_ids'] ?? null;
    if (!preg_match('/\A[^\x00\r\n]{1,80}\z/u', $name)) {
        workout_response(['error' => 'Enter a workout name of up to 80 characters.'], 422);
    }
    if (!is_array($ids) || !array_is_list($ids) || !$ids) {
        workout_response(['error' => 'Choose at least one exercise.'], 422);
    }

    $catalog = workout_catalog();
    $exercises = [];
    foreach ($ids as $id) {
        if (!is_string($id) || isset($exercises[$id]) || empty($catalog[$id]['frames'])) {
            workout_response(['error' => 'Choose distinct exercises from the image catalog.'], 422);
        }

        $exercise = $catalog[$id];
        $hasImage = false;
        foreach ($exercise['frames'] as $frame) {
            $path = $exercise['images'][$frame] ?? '';
            if ($path !== '' && is_file(__DIR__ . '/../frontend/images-db/' . $path)) {
                $hasImage = true;
                break;
            }
        }
        if (!$hasImage) {
            workout_response(['error' => 'One of those exercises has no available images.'], 422);
        }
        $exercises[$id] = ['exercise_id' => $id];
    }

    $stmt = $pdo->prepare('INSERT INTO workout_routines (user_id, request_id, name, exercises)
        VALUES (?, ?, ?, ?)
        ON CONFLICT (user_id, request_id) DO UPDATE SET request_id = EXCLUDED.request_id
        RETURNING id, name, exercises');
    $stmt->execute([
        $userId,
        $input['request_id'],
        $name,
        json_encode(array_values($exercises), JSON_THROW_ON_ERROR),
    ]);
    return workout_routine($stmt->fetch());
}

function log_workout(PDO $pdo, int $userId, array $input): array
{
    $date = $input['completed_on'] ?? null;
    $notes = $input['notes'] ?? '';
    $id = $input['workout_id'] ?? null;
    $parsedDate = is_string($date) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $date)
        : false;
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || (int) $parsedDate->format('Y') < 1) {
        workout_response(['error' => 'Enter a valid workout date.'], 422);
    }
    if (!is_string($notes) || !preg_match('/\A[^\x00]{0,500}\z/u', $notes)) {
        workout_response(['error' => 'Keep workout notes to 500 characters.'], 422);
    }
    if (!is_string($id)) {
        workout_response(['error' => 'Choose a workout first.'], 422);
    }

    if (preg_match('/\Asaved-([1-9][0-9]{0,9})\z/', $id, $match) && (int) $match[1] <= 2147483647) {
        $stmt = $pdo->prepare('SELECT id, name, exercises FROM workout_routines WHERE user_id = ? AND id = ?');
        $stmt->execute([$userId, $match[1]]);
        $row = $stmt->fetch();
        $workout = $row ? workout_routine($row) : null;
    } else {
        $presets = array_column(workout_data('workouts.json', 'workouts'), null, 'id');
        $workout = $presets[$id] ?? null;
    }
    if (empty($workout['exercises'])) {
        workout_response(['error' => 'That workout is unavailable.'], 404);
    }

    $catalog = workout_catalog();
    $names = [];
    foreach ($workout['exercises'] as $exercise) {
        $exerciseId = $exercise['exercise_id'];
        $names[] = $catalog[$exerciseId]['name'] ?? ucwords(str_replace('-', ' ', $exerciseId));
    }

    $stmt = $pdo->prepare('INSERT INTO workout_history (user_id, request_id, name, exercises, completed_on, notes)
        VALUES (?, ?, ?, ?, ?, ?)
        ON CONFLICT (user_id, request_id) DO UPDATE SET request_id = EXCLUDED.request_id
        RETURNING id, name, exercises, completed_on, notes');
    $stmt->execute([
        $userId,
        $input['request_id'],
        $workout['name'],
        json_encode($names, JSON_THROW_ON_ERROR),
        $date,
        trim($notes),
    ]);
    return workout_entry($stmt->fetch());
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!$loggedIn) {
    workout_response(['error' => 'Log in to save workouts or view your history.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    workout_response(['error' => 'Method unavailable.'], 405);
}
if ($method === 'POST') {
    if (!hash_equals($csrfToken, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        workout_response(['error' => 'Refresh the page before trying again.'], 403);
    }
    $body = file_get_contents('php://input', false, null, 0, 16385);
    $input = $body !== false && strlen($body) <= 16384 ? json_decode($body, true) : null;
    if (!is_array($input) || !is_string($input['request_id'] ?? null)
        || !preg_match('/\A[0-9a-f]{32}\z/', $input['request_id'])) {
        workout_response(['error' => 'Invalid workout request.'], 400);
    }
}

try {
    http_response_code(503);
    require __DIR__ . '/db.php';

    if ($method === 'POST') {
        $result = match ($input['action'] ?? null) {
            'create' => ['workout' => create_workout($pdo, $userId, $input)],
            'log' => ['entry' => log_workout($pdo, $userId, $input)],
            default => ['error' => 'Invalid workout action.'],
        };
        workout_response($result, isset($result['error']) ? 400 : 200);
    }

    $routines = $pdo->prepare('SELECT id, name, exercises FROM workout_routines WHERE user_id = ? ORDER BY id');
    $routines->execute([$userId]);
    $history = $pdo->prepare('SELECT id, name, exercises, completed_on, notes FROM workout_history
        WHERE user_id = ? ORDER BY completed_on DESC, id DESC');
    $history->execute([$userId]);
    workout_response([
        'workouts' => array_map('workout_routine', $routines->fetchAll()),
        'history' => array_map('workout_entry', $history->fetchAll()),
    ]);
} catch (Throwable $error) {
    error_log('FitTrack workout request failed: ' . $error->getMessage());
    workout_response(['error' => 'Workout storage is unavailable. Try again later.'], 503);
}
