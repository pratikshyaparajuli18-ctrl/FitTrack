<?php

$handler = match ($_GET['action'] ?? '') {
    'sign-in' => 'auth/sign_in.php',
    'sign-up' => 'auth/sign_up.php',
    'sign-out' => 'auth/sign_out.php',
    'save-goal' => 'save_goal.php',
    'update-goal' => 'update_goal.php',
    'delete-goal' => 'delete_goal.php',
    default => null,
};

if ($handler === null) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../backend/' . $handler;
