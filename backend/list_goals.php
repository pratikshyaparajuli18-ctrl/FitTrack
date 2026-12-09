<?php
session_start();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/db.php';

$user_id = $_SESSION["userkey"] ?? null;

if (!$user_id) {
    http_response_code(403);
    exit("Please log in to view your goals.");
}

$stmt = $pdo->prepare(
    "SELECT goal_id, goal_type, target_value,
            current_value, status, created_at
     FROM fitness_goals
     WHERE user_id = ?
     ORDER BY created_at DESC, goal_id DESC"
);

$stmt->execute([$user_id]);
$goals = $stmt->fetchAll(PDO::FETCH_ASSOC);
